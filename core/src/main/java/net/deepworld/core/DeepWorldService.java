package net.deepworld.core;

import com.google.gson.Gson;
import com.google.gson.JsonArray;
import com.google.gson.JsonElement;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import com.mojang.logging.LogUtils;
import net.minecraft.server.MinecraftServer;
import net.minecraft.server.level.ServerLevel;
import net.minecraft.server.level.ServerPlayer;
import org.slf4j.Logger;

import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.time.Duration;
import java.time.Instant;
import java.util.ArrayList;
import java.util.List;
import java.util.Objects;
import java.util.Queue;
import java.util.concurrent.ConcurrentLinkedQueue;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;
import java.util.concurrent.atomic.AtomicBoolean;
import java.util.concurrent.atomic.AtomicLong;
import java.util.concurrent.atomic.AtomicReference;

/**
 * Background connection between a Forge server and the DeepWorld website.
 * Minecraft state is always read or mutated on the server thread; HTTP is sent
 * from a dedicated daemon thread.
 */
public final class DeepWorldService implements AutoCloseable {
    public static final String VERSION = "0.2.0-alpha";
    private static final Logger LOGGER = LogUtils.getLogger();
    private static final Gson GSON = new Gson();
    private static final int MAX_QUEUED_EVENTS = 500;

    private final DeepWorldConfig config;
    private final HttpClient http;
    private final ScheduledExecutorService scheduler;
    private final Queue<JsonObject> events = new ConcurrentLinkedQueue<>();
    private final AtomicBoolean cycleInFlight = new AtomicBoolean(false);
    private final AtomicBoolean running = new AtomicBoolean(false);
    private final AtomicLong lastHeartbeatAt = new AtomicLong(0);
    private final AtomicLong lastSuccessAt = new AtomicLong(0);
    private final AtomicReference<String> lastError = new AtomicReference<>("");
    private final AtomicReference<String> lastCommand = new AtomicReference<>("");
    private volatile MinecraftServer server;
    private volatile long startedAtMillis;

    public DeepWorldService() {
        this(DeepWorldConfig.fromEnvironment());
    }

    DeepWorldService(DeepWorldConfig config) {
        this.config = Objects.requireNonNull(config);
        this.http = HttpClient.newBuilder()
            .connectTimeout(Duration.ofSeconds(config.requestTimeoutSeconds()))
            .version(HttpClient.Version.HTTP_1_1)
            .build();
        this.scheduler = Executors.newSingleThreadScheduledExecutor(runnable -> {
            Thread thread = new Thread(runnable, "deepworld-bridge");
            thread.setDaemon(true);
            thread.setUncaughtExceptionHandler((ignored, error) -> LOGGER.error("DeepWorld Bridge thread crashed", error));
            return thread;
        });
    }

    public void start(MinecraftServer minecraftServer) {
        if (!running.compareAndSet(false, true)) return;
        this.server = Objects.requireNonNull(minecraftServer);
        this.startedAtMillis = System.currentTimeMillis();
        if (!config.configured()) {
            lastError.set("Bridge token is not configured");
            LOGGER.warn("DeepWorld Core is installed but DEEPWORLD_BRIDGE_TOKEN is empty; remote integration is disabled");
            return;
        }
        scheduler.scheduleWithFixedDelay(this::requestCycleSnapshot, 2, config.cycleIntervalSeconds(), TimeUnit.SECONDS);
        LOGGER.info("DeepWorld Core {} started for {} as {}", VERSION, config.serverSlug(), config.instanceId());
    }

    public void stop() {
        if (!running.compareAndSet(true, false)) return;
        scheduler.shutdown();
        try {
            if (!scheduler.awaitTermination(2, TimeUnit.SECONDS)) scheduler.shutdownNow();
        } catch (InterruptedException interrupted) {
            Thread.currentThread().interrupt();
            scheduler.shutdownNow();
        }
        server = null;
    }

    @Override
    public void close() {
        stop();
    }

    public void recordLogin(ServerPlayer player) {
        JsonObject data = new JsonObject();
        data.addProperty("dimension", player.level().dimension().location().toString());
        queueEvent("player_login", player, data);
    }

    public void recordLogout(ServerPlayer player) {
        JsonObject data = new JsonObject();
        data.addProperty("dimension", player.level().dimension().location().toString());
        queueEvent("player_logout", player, data);
    }

    public void queueEvent(String type, ServerPlayer player, JsonObject payload) {
        while (events.size() >= MAX_QUEUED_EVENTS) events.poll();
        JsonObject event = new JsonObject();
        event.addProperty("type", sanitize(type, 64));
        if (player != null) {
            event.addProperty("player_uuid", player.getUUID().toString());
            event.addProperty("player_name", player.getGameProfile().getName());
        }
        event.add("payload", payload == null ? new JsonObject() : payload.deepCopy());
        event.addProperty("occurred_at", Instant.now().toString());
        events.offer(event);
    }

    public void forceSync() {
        requestCycleSnapshot();
    }

    public String status() {
        long successAge = lastSuccessAt.get() == 0 ? -1 : Math.max(0, (System.currentTimeMillis() - lastSuccessAt.get()) / 1000);
        String error = lastError.get();
        return "server=" + config.serverSlug()
            + ", instance=" + config.instanceId()
            + ", configured=" + config.configured()
            + ", lastSuccess=" + (successAge < 0 ? "never" : successAge + "s ago")
            + (error.isBlank() ? "" : ", lastError=" + error)
            + (lastCommand.get().isBlank() ? "" : ", lastCommand=" + lastCommand.get());
    }

    public DeepWorldConfig config() {
        return config;
    }

    private void requestCycleSnapshot() {
        MinecraftServer current = server;
        if (!running.get() || current == null || !config.configured() || !cycleInFlight.compareAndSet(false, true)) return;
        try {
            current.execute(() -> {
                JsonObject snapshot;
                try {
                    snapshot = buildCyclePayload(current);
                } catch (RuntimeException error) {
                    cycleInFlight.set(false);
                    rememberError("snapshot: " + error.getMessage());
                    return;
                }
                scheduler.execute(() -> sendCycle(snapshot, current));
            });
        } catch (RuntimeException error) {
            cycleInFlight.set(false);
            rememberError("schedule: " + error.getMessage());
        }
    }

    private JsonObject buildCyclePayload(MinecraftServer current) {
        JsonObject root = basePayload("cycle");
        root.addProperty("snapshot", true);
        root.addProperty("limit", 20);
        root.add("players", playerSnapshot(current));
        root.add("events", drainEvents());
        long now = System.currentTimeMillis();
        if (now - lastHeartbeatAt.get() >= config.heartbeatIntervalSeconds() * 1000L) {
            root.add("monitor", monitorSnapshot(current));
            lastHeartbeatAt.set(now);
        }
        return root;
    }

    private JsonObject basePayload(String action) {
        JsonObject root = new JsonObject();
        root.addProperty("action", action);
        root.addProperty("server", config.serverSlug());
        root.addProperty("instance_id", config.instanceId());
        root.addProperty("bridge_version", VERSION);
        JsonArray capabilities = new JsonArray();
        for (String capability : List.of("cycle-v2", "monitor", "players", "events", "broadcast", "kick", "give-item", "permission", "console")) {
            capabilities.add(capability);
        }
        root.add("capabilities", capabilities);
        return root;
    }

    private JsonArray playerSnapshot(MinecraftServer current) {
        JsonArray players = new JsonArray();
        for (ServerPlayer player : current.getPlayerList().getPlayers()) {
            JsonObject item = new JsonObject();
            item.addProperty("uuid", player.getUUID().toString());
            item.addProperty("name", player.getGameProfile().getName());
            item.addProperty("online", true);
            item.addProperty("dimension", player.level().dimension().location().toString());
            item.addProperty("health", Math.max(0.0F, player.getHealth()));
            item.addProperty("experience_level", Math.max(0, player.experienceLevel));
            players.add(item);
        }
        return players;
    }

    private JsonObject monitorSnapshot(MinecraftServer current) {
        JsonObject monitor = new JsonObject();
        float mspt = Math.max(0.0F, current.getAverageTickTime());
        double tps = mspt <= 0.001F ? 20.0D : Math.min(20.0D, 1000.0D / mspt);
        int chunks = 0;
        for (ServerLevel level : current.getAllLevels()) {
            chunks += Math.max(0, level.getChunkSource().getLoadedChunksCount());
        }
        Runtime runtime = Runtime.getRuntime();
        long used = Math.max(0L, runtime.totalMemory() - runtime.freeMemory());
        monitor.addProperty("status", "online");
        monitor.addProperty("players", current.getPlayerCount());
        monitor.addProperty("max_players", current.getPlayerList().getMaxPlayers());
        monitor.addProperty("tps", Math.round(tps * 100.0D) / 100.0D);
        monitor.addProperty("mspt", Math.round(mspt * 100.0F) / 100.0F);
        monitor.addProperty("memory_used_mb", used / 1024L / 1024L);
        monitor.addProperty("memory_max_mb", runtime.maxMemory() / 1024L / 1024L);
        monitor.addProperty("uptime_seconds", Math.max(0L, (System.currentTimeMillis() - startedAtMillis) / 1000L));
        monitor.addProperty("loaded_chunks", chunks);
        monitor.addProperty("motd", current.getMotd());
        JsonArray names = new JsonArray();
        for (ServerPlayer player : current.getPlayerList().getPlayers()) names.add(player.getGameProfile().getName());
        monitor.add("player_list", names);
        return monitor;
    }

    private JsonArray drainEvents() {
        JsonArray result = new JsonArray();
        for (int index = 0; index < 100; index++) {
            JsonObject event = events.poll();
            if (event == null) break;
            result.add(event);
        }
        return result;
    }

    private void restoreEvents(JsonArray items) {
        List<JsonObject> copy = new ArrayList<>();
        for (JsonElement item : items) if (item.isJsonObject()) copy.add(item.getAsJsonObject());
        for (JsonObject event : copy) {
            events.offer(event);
        }
    }

    private void sendCycle(JsonObject payload, MinecraftServer current) {
        JsonArray sentEvents = payload.has("events") && payload.get("events").isJsonArray()
            ? payload.getAsJsonArray("events").deepCopy() : new JsonArray();
        try {
            HttpRequest request = HttpRequest.newBuilder(config.endpoint("bridge.php"))
                .timeout(Duration.ofSeconds(config.requestTimeoutSeconds()))
                .header("Accept", "application/json")
                .header("Content-Type", "application/json; charset=utf-8")
                .header("Authorization", "Bearer " + config.bridgeToken())
                .header("User-Agent", "DeepWorld-Core/" + VERSION)
                .POST(HttpRequest.BodyPublishers.ofString(GSON.toJson(payload)))
                .build();
            http.sendAsync(request, HttpResponse.BodyHandlers.ofString())
                .orTimeout(config.requestTimeoutSeconds() + 2L, TimeUnit.SECONDS)
                .whenComplete((response, failure) -> {
                    try {
                        if (failure != null) {
                            restoreEvents(sentEvents);
                            rememberError("network: " + failure.getMessage());
                            return;
                        }
                        if (response.statusCode() < 200 || response.statusCode() >= 300) {
                            restoreEvents(sentEvents);
                            rememberError("HTTP " + response.statusCode());
                            return;
                        }
                        JsonObject body = JsonParser.parseString(response.body()).getAsJsonObject();
                        if (!body.has("success") || !body.get("success").getAsBoolean()) {
                            restoreEvents(sentEvents);
                            rememberError(body.has("message") ? body.get("message").getAsString() : "API rejected cycle");
                            return;
                        }
                        lastSuccessAt.set(System.currentTimeMillis());
                        lastError.set("");
                        JsonArray commands = body.has("commands") && body.get("commands").isJsonArray()
                            ? body.getAsJsonArray("commands") : new JsonArray();
                        if (commands.size() > 0) current.execute(() -> executeCommands(current, commands));
                    } catch (RuntimeException parseError) {
                        restoreEvents(sentEvents);
                        rememberError("response: " + parseError.getMessage());
                    } finally {
                        cycleInFlight.set(false);
                    }
                });
        } catch (RuntimeException error) {
            restoreEvents(sentEvents);
            cycleInFlight.set(false);
            rememberError("request: " + error.getMessage());
        }
    }

    private void executeCommands(MinecraftServer current, JsonArray commands) {
        DeepWorldCommandExecutor executor = new DeepWorldCommandExecutor(current, config);
        for (JsonElement element : commands) {
            if (!element.isJsonObject()) continue;
            JsonObject command = element.getAsJsonObject();
            long id = getLong(command, "id", 0);
            String type = getString(command, "command_type", "");
            String player = getString(command, "player_name", "");
            JsonObject payload = command.has("payload") && command.get("payload").isJsonObject()
                ? command.getAsJsonObject("payload") : new JsonObject();
            DeepWorldCommandExecutor.Result result;
            try {
                result = executor.execute(type, player, payload);
            } catch (RuntimeException error) {
                result = DeepWorldCommandExecutor.Result.fail(error.getMessage() == null ? error.getClass().getSimpleName() : error.getMessage());
            }
            lastCommand.set(type + "#" + id + (result.success() ? ":ok" : ":failed"));
            acknowledge(id, result);
        }
    }

    private void acknowledge(long commandId, DeepWorldCommandExecutor.Result result) {
        if (commandId < 1) return;
        JsonObject payload = basePayload("ack");
        payload.addProperty("command_id", commandId);
        payload.addProperty("status", result.success() ? "completed" : "failed");
        payload.add("result", result.data());
        if (!result.error().isBlank()) payload.addProperty("error", sanitize(result.error(), 500));
        try {
            HttpRequest request = HttpRequest.newBuilder(config.endpoint("bridge.php"))
                .timeout(Duration.ofSeconds(config.requestTimeoutSeconds()))
                .header("Accept", "application/json")
                .header("Content-Type", "application/json; charset=utf-8")
                .header("Authorization", "Bearer " + config.bridgeToken())
                .header("User-Agent", "DeepWorld-Core/" + VERSION)
                .POST(HttpRequest.BodyPublishers.ofString(GSON.toJson(payload)))
                .build();
            http.sendAsync(request, HttpResponse.BodyHandlers.discarding())
                .orTimeout(config.requestTimeoutSeconds() + 2L, TimeUnit.SECONDS)
                .exceptionally(error -> {
                    rememberError("ack: " + error.getMessage());
                    return null;
                });
        } catch (RuntimeException error) {
            rememberError("ack request: " + error.getMessage());
        }
    }

    private void rememberError(String value) {
        String message = sanitize(value == null ? "unknown" : value, 500);
        lastError.set(message);
        LOGGER.warn("DeepWorld Bridge: {}", message);
    }

    private static String sanitize(String value, int max) {
        String clean = value == null ? "" : value.replaceAll("[\\p{Cntrl}&&[^\\r\\n\\t]]", "").trim();
        return clean.length() > max ? clean.substring(0, max) : clean;
    }

    private static String getString(JsonObject object, String key, String fallback) {
        try {
            return object.has(key) && !object.get(key).isJsonNull() ? object.get(key).getAsString() : fallback;
        } catch (RuntimeException ignored) {
            return fallback;
        }
    }

    private static long getLong(JsonObject object, String key, long fallback) {
        try {
            return object.has(key) && !object.get(key).isJsonNull() ? object.get(key).getAsLong() : fallback;
        } catch (RuntimeException ignored) {
            return fallback;
        }
    }
}
