package net.deepworld.core;

import com.google.gson.JsonObject;
import net.minecraft.commands.CommandSourceStack;
import net.minecraft.network.chat.Component;
import net.minecraft.resources.ResourceLocation;
import net.minecraft.server.MinecraftServer;
import net.minecraft.server.level.ServerPlayer;
import net.minecraft.world.item.Item;
import net.minecraft.world.item.ItemStack;
import net.minecraftforge.registries.ForgeRegistries;

import java.util.Locale;
import java.util.Set;

/** Executes commands claimed from the website on the Minecraft server thread. */
public final class DeepWorldCommandExecutor {
    /**
     * Website roles that are mirrored into permanent LuckPerms groups.
     * Expand this set when more staff ranks are wired up.
     */
    private static final Set<String> SYNCED_STAFF_ROLES = Set.of("admin");

    public record Result(boolean success, JsonObject data, String error) {
        public static Result ok(String message) {
            JsonObject data = new JsonObject();
            data.addProperty("message", message);
            return new Result(true, data, "");
        }
        public static Result fail(String message) {
            return new Result(false, new JsonObject(), message);
        }
    }

    private final MinecraftServer server;
    private final DeepWorldConfig config;

    public DeepWorldCommandExecutor(MinecraftServer server, DeepWorldConfig config) {
        this.server = server;
        this.config = config;
    }

    public Result execute(String type, String playerName, JsonObject payload) {
        return switch (type == null ? "" : type.toLowerCase(Locale.ROOT)) {
            case "broadcast" -> broadcast(payload);
            case "kick_player" -> kick(playerName, payload);
            case "give_item" -> giveItem(playerName, payload);
            case "grant_permission" -> grantPermission(playerName, payload);
            case "grant_group" -> grantGroup(playerName, payload);
            case "revoke_group" -> revokeGroup(playerName, payload);
            case "run_console" -> runConsole(payload);
            case "sync_player" -> syncPlayer(playerName, payload);
            case "reload_config" -> Result.ok("Environment configuration is read at server start; restart required for secret changes");
            default -> Result.fail("Unsupported Bridge command: " + type);
        };
    }

    private Result broadcast(JsonObject payload) {
        String message = text(payload, "message", 500);
        if (message.isBlank()) return Result.fail("Broadcast message is empty");
        server.getPlayerList().broadcastSystemMessage(Component.literal(message), false);
        return Result.ok("Broadcast delivered to " + server.getPlayerCount() + " players");
    }

    private Result kick(String playerName, JsonObject payload) {
        ServerPlayer player = player(playerName);
        if (player == null) return Result.fail("Player is offline: " + playerName);
        String reason = text(payload, "reason", 300);
        if (reason.isBlank()) reason = "Disconnected by DeepWorld support";
        player.connection.disconnect(Component.literal(reason));
        return Result.ok("Player disconnected: " + player.getGameProfile().getName());
    }

    private Result giveItem(String playerName, JsonObject payload) {
        ServerPlayer player = player(playerName);
        if (player == null) return Result.fail("Player is offline: " + playerName);
        String itemId = text(payload, "item", 150);
        if (itemId.isBlank()) itemId = text(payload, "item_id", 150);
        ResourceLocation key = ResourceLocation.tryParse(itemId);
        Item item = key == null ? null : ForgeRegistries.ITEMS.getValue(key);
        if (item == null || key == null) {
            return Result.fail("Unknown item: " + itemId);
        }
        int count = number(payload, "count", 1, 1, 64 * 27);
        int delivered = 0;
        while (count > 0) {
            int stackSize = Math.min(count, item.getMaxStackSize());
            ItemStack stack = new ItemStack(item, stackSize);
            boolean added = player.getInventory().add(stack);
            if (!added || !stack.isEmpty()) player.drop(stack, false);
            delivered += stackSize;
            count -= stackSize;
        }
        JsonObject result = new JsonObject();
        result.addProperty("player", player.getGameProfile().getName());
        result.addProperty("item", key.toString());
        result.addProperty("count", delivered);
        return new Result(true, result, "");
    }

    private Result grantPermission(String playerName, JsonObject payload) {
        String permission = text(payload, "permission", 200);
        if (playerName == null || playerName.isBlank() || permission.isBlank()) {
            return Result.fail("Player and permission are required");
        }
        String command = config.permissionCommandTemplate()
            .replace("{player}", safeCommandPart(playerName))
            .replace("{permission}", safeCommandPart(permission));
        return executeConsole(command, true);
    }

    /** Shop (temp) or staff (permanent) LuckPerms parent grant via templates. */
    private Result grantGroup(String playerName, JsonObject payload) {
        String group = text(payload, "group", 80);
        if (playerName == null || playerName.isBlank() || group.isBlank()) {
            return Result.fail("Player and group are required");
        }
        String duration = text(payload, "duration", 40);
        String playerPart = safeCommandPart(playerName);
        String groupPart = safeCommandPart(group);
        if (isPermanentDuration(duration)) {
            String command = config.groupCommandPermanentTemplate()
                .replace("{player}", playerPart)
                .replace("{group}", groupPart);
            return executeConsole(command, true);
        }
        if (duration.isBlank()) duration = "30d";
        String command = config.groupCommandTemplate()
            .replace("{player}", playerPart)
            .replace("{group}", groupPart)
            .replace("{duration}", safeCommandPart(duration));
        return executeConsole(command, true);
    }

    private Result revokeGroup(String playerName, JsonObject payload) {
        String group = text(payload, "group", 80);
        if (playerName == null || playerName.isBlank() || group.isBlank()) {
            return Result.fail("Player and group are required");
        }
        String command = config.groupRevokeCommandTemplate()
            .replace("{player}", safeCommandPart(playerName))
            .replace("{group}", safeCommandPart(group));
        return executeConsole(command, true);
    }

    private Result runConsole(JsonObject payload) {
        if (!config.allowConsoleCommands()) {
            return Result.fail("Console commands are disabled by DEEPWORLD_ALLOW_CONSOLE_COMMANDS");
        }
        String command = text(payload, "command", 1000);
        if (command.startsWith("/")) command = command.substring(1);
        // Even when enabled, only allow LuckPerms maintenance — not arbitrary op/stop.
        String normalized = command.trim().toLowerCase(Locale.ROOT);
        if (!(normalized.startsWith("lp ") || normalized.startsWith("luckperms "))) {
            return Result.fail("Open console is limited to LuckPerms commands (lp …)");
        }
        return executeConsole(command, false);
    }

    /**
     * Mirror website role → in-game staff group (admin for now) + vanilla OP.
     * Payload may include {@code role}; otherwise no-op success.
     */
    private Result syncPlayer(String playerName, JsonObject payload) {
        String role = text(payload, "role", 40);
        if (role.isBlank()) {
            return Result.ok("Player profile sync acknowledged");
        }
        return syncStaffRole(playerName, role, true);
    }

    /**
     * Apply website staff role to LuckPerms + OP.
     *
     * @param revokeIfNotStaff when true (Bridge demotion), clear admin group + deop;
     *                         when false (login), only ensure admin if the site role is admin
     */
    public Result syncStaffRole(String playerName, String websiteRole, boolean revokeIfNotStaff) {
        String safePlayer = safeCommandPart(playerName);
        if (safePlayer.isBlank()) {
            return Result.fail("Player is required");
        }
        String role = websiteRole == null ? "" : websiteRole.trim().toLowerCase(Locale.ROOT);
        boolean shouldBeAdmin = SYNCED_STAFF_ROLES.contains(role) && "admin".equals(role);

        Result groupResult = Result.ok("no staff change");
        if (shouldBeAdmin) {
            groupResult = executeConsole(
                config.groupCommandPermanentTemplate()
                    .replace("{player}", safePlayer)
                    .replace("{group}", "admin"),
                true
            );
            // Vanilla OP covers commands that ignore LuckPerms; keep in sync with site admin.
            executeConsole("op " + safePlayer, true);
        } else if (revokeIfNotStaff) {
            groupResult = executeConsole(
                config.groupRevokeCommandTemplate()
                    .replace("{player}", safePlayer)
                    .replace("{group}", "admin"),
                true
            );
            executeConsole("deop " + safePlayer, true);
        }

        JsonObject data = groupResult.data() == null ? new JsonObject() : groupResult.data().deepCopy();
        data.addProperty("role", role.isBlank() ? "user" : role);
        data.addProperty("staff_admin", shouldBeAdmin);
        data.addProperty("revoked", !shouldBeAdmin && revokeIfNotStaff);
        data.addProperty("message", shouldBeAdmin
            ? "Staff role synced: admin"
            : (revokeIfNotStaff ? "Staff role synced: cleared admin" : "Staff role sync skipped (not admin)"));
        // LP remove on a player without the group may return 0 — treat sync as success anyway.
        return new Result(true, data, "");
    }

    private Result executeConsole(String command, boolean trustedTemplate) {
        if (command.isBlank()) return Result.fail("Console command is empty");
        if (!trustedTemplate && containsControl(command)) return Result.fail("Console command contains invalid characters");
        CommandSourceStack source = server.createCommandSourceStack().withPermission(4).withSuppressedOutput();
        int code = server.getCommands().performPrefixedCommand(source, command);
        JsonObject result = new JsonObject();
        result.addProperty("result_code", code);
        result.addProperty("command", command.length() > 160 ? command.substring(0, 160) : command);
        return new Result(code > 0, result, code > 0 ? "" : "Command returned result code 0");
    }

    private ServerPlayer player(String name) {
        return name == null || name.isBlank() ? null : server.getPlayerList().getPlayerByName(name);
    }

    private static boolean isPermanentDuration(String duration) {
        if (duration == null) return false;
        String value = duration.trim().toLowerCase(Locale.ROOT);
        return value.equals("permanent") || value.equals("forever") || value.equals("0");
    }

    private static String text(JsonObject payload, String key, int max) {
        if (payload == null || !payload.has(key) || payload.get(key).isJsonNull()) return "";
        String value;
        try { value = payload.get(key).getAsString().trim(); }
        catch (RuntimeException ignored) { return ""; }
        return value.length() > max ? value.substring(0, max) : value;
    }

    private static int number(JsonObject payload, String key, int fallback, int min, int max) {
        try {
            int value = payload != null && payload.has(key) ? payload.get(key).getAsInt() : fallback;
            return Math.max(min, Math.min(max, value));
        } catch (RuntimeException ignored) {
            return fallback;
        }
    }

    private static String safeCommandPart(String value) {
        return value.replaceAll("[^A-Za-z0-9_.:-]", "");
    }

    private static boolean containsControl(String value) {
        for (int i = 0; i < value.length(); i++) {
            if (Character.isISOControl(value.charAt(i))) return true;
        }
        return false;
    }
}
