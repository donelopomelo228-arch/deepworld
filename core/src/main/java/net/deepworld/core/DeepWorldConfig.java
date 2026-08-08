package net.deepworld.core;

import java.net.URI;
import java.util.Locale;
import java.util.UUID;

/**
 * Runtime configuration for a dedicated DeepWorld server.
 *
 * Secrets are read from environment variables so they never need to be
 * committed to the mod JAR or server repository.
 */
public record DeepWorldConfig(
    URI apiBaseUri,
    String serverSlug,
    String bridgeToken,
    String instanceId,
    int cycleIntervalSeconds,
    int heartbeatIntervalSeconds,
    int requestTimeoutSeconds,
    boolean requireLauncherAuth,
    int authTimeoutSeconds,
    boolean allowConsoleCommands,
    String permissionCommandTemplate,
    String groupCommandTemplate,
    String groupCommandPermanentTemplate,
    String groupRevokeCommandTemplate
) {
    public static DeepWorldConfig fromEnvironment() {
        String api = env("DEEPWORLD_API_URL", "https://deepworld.site/api").replaceAll("/+$", "");
        String slug = env("DEEPWORLD_SERVER_SLUG", env("DEEPWORLD_SERVER_ID", "industrial"));
        String token = env("DEEPWORLD_BRIDGE_TOKEN", env("DEEPWORLD_BRIDGE_SECRET", ""));
        String instance = env("DEEPWORLD_INSTANCE_ID", slug + "-" + UUID.randomUUID().toString().substring(0, 8));
        return new DeepWorldConfig(
            URI.create(api + "/"),
            normalizeSlug(slug),
            token.trim(),
            sanitize(instance, 100),
            boundedInt("DEEPWORLD_CYCLE_SECONDS", 10, 5, 300),
            boundedInt("DEEPWORLD_HEARTBEAT_SECONDS", 30, 10, 600),
            // Host PHP/DB can take 5–8s; keep headroom to avoid false timeouts.
            boundedInt("DEEPWORLD_REQUEST_TIMEOUT_SECONDS", 20, 3, 60),
            bool("DEEPWORLD_REQUIRE_LAUNCHER_AUTH", false),
            boundedInt("DEEPWORLD_AUTH_TIMEOUT_SECONDS", 15, 5, 60),
            bool("DEEPWORLD_ALLOW_CONSOLE_COMMANDS", false),
            env("DEEPWORLD_PERMISSION_COMMAND", "lp user {player} permission set {permission} true"),
            env("DEEPWORLD_GROUP_COMMAND", "lp user {player} parent addtemp {group} {duration}"),
            env("DEEPWORLD_GROUP_COMMAND_PERMANENT", "lp user {player} parent add {group}"),
            env("DEEPWORLD_GROUP_REVOKE_COMMAND", "lp user {player} parent remove {group}")
        );
    }

    public URI endpoint(String path) {
        String clean = path == null ? "" : path.replaceFirst("^/+", "");
        return apiBaseUri.resolve(clean);
    }

    public boolean configured() {
        return !serverSlug.isBlank() && !bridgeToken.isBlank();
    }

    public boolean launcherAuthenticationReady() {
        return requireLauncherAuth && configured();
    }

    private static String normalizeSlug(String value) {
        String normalized = value == null ? "" : value.trim().toLowerCase(Locale.ROOT)
            .replaceAll("[^a-z0-9-]", "-").replaceAll("-+", "-")
            .replaceAll("^-|-$", "");
        return normalized.isBlank() ? "industrial" : normalized.substring(0, Math.min(100, normalized.length()));
    }

    private static String sanitize(String value, int max) {
        String clean = value == null ? "" : value.trim().replaceAll("[^A-Za-z0-9._-]", "-");
        if (clean.length() > max) clean = clean.substring(0, max);
        return clean.isBlank() ? "deepworld-instance" : clean;
    }

    private static String env(String key, String fallback) {
        String value = System.getenv(key);
        return value == null || value.isBlank() ? fallback : value.trim();
    }

    private static int boundedInt(String key, int fallback, int min, int max) {
        try {
            return Math.max(min, Math.min(max, Integer.parseInt(env(key, Integer.toString(fallback)))));
        } catch (NumberFormatException ignored) {
            return fallback;
        }
    }

    private static boolean bool(String key, boolean fallback) {
        String value = env(key, Boolean.toString(fallback)).toLowerCase(Locale.ROOT);
        return switch (value) {
            case "1", "true", "yes", "on" -> true;
            case "0", "false", "no", "off" -> false;
            default -> fallback;
        };
    }
}
