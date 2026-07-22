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

/** Executes commands claimed from the website on the Minecraft server thread. */
public final class DeepWorldCommandExecutor {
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
            case "run_console" -> runConsole(payload);
            case "sync_player" -> Result.ok("Player profile sync acknowledged");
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

    private Result runConsole(JsonObject payload) {
        if (!config.allowConsoleCommands()) {
            return Result.fail("Console commands are disabled by DEEPWORLD_ALLOW_CONSOLE_COMMANDS");
        }
        String command = text(payload, "command", 1000);
        if (command.startsWith("/")) command = command.substring(1);
        return executeConsole(command, false);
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
