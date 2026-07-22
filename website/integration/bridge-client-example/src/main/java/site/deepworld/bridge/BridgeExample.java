package site.deepworld.bridge;

import com.fasterxml.jackson.core.type.TypeReference;
import com.fasterxml.jackson.databind.ObjectMapper;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.time.Duration;
import java.util.List;
import java.util.Map;

/**
 * Transport example only. Move network calls off the Minecraft server thread.
 */
public final class BridgeExample {
    private static final ObjectMapper JSON = new ObjectMapper();
    private static final HttpClient HTTP = HttpClient.newBuilder()
            .connectTimeout(Duration.ofSeconds(5))
            .build();

    private final URI endpoint;
    private final String token;
    private final String serverSlug;

    public BridgeExample(URI endpoint, String token, String serverSlug) {
        this.endpoint = endpoint;
        this.token = token;
        this.serverSlug = serverSlug;
    }

    public Map<String, Object> cycle(List<Map<String, Object>> players, List<Map<String, Object>> events) throws Exception {
        Map<String, Object> body = Map.of(
                "action", "cycle",
                "server", serverSlug,
                "instance_id", serverSlug + "-1",
                "bridge_version", "1.0.0",
                "capabilities", List.of("commands", "players", "events"),
                "snapshot", true,
                "players", players,
                "events", events
        );
        return post(body);
    }

    public Map<String, Object> acknowledge(long commandId, boolean success, Map<String, Object> result, String error) throws Exception {
        return post(Map.of(
                "action", "ack",
                "server", serverSlug,
                "command_id", commandId,
                "status", success ? "completed" : "failed",
                "result", result,
                "error", error == null ? "" : error
        ));
    }

    private Map<String, Object> post(Map<String, Object> body) throws Exception {
        HttpRequest request = HttpRequest.newBuilder(endpoint)
                .timeout(Duration.ofSeconds(10))
                .header("Authorization", "Bearer " + token)
                .header("Content-Type", "application/json")
                .POST(HttpRequest.BodyPublishers.ofString(JSON.writeValueAsString(body)))
                .build();
        HttpResponse<String> response = HTTP.send(request, HttpResponse.BodyHandlers.ofString());
        if (response.statusCode() / 100 != 2) {
            throw new IllegalStateException("Bridge HTTP " + response.statusCode() + ": " + response.body());
        }
        return JSON.readValue(response.body(), new TypeReference<>() {});
    }

    public static void main(String[] args) throws Exception {
        BridgeExample bridge = new BridgeExample(
                URI.create("https://deepworld.site/api/bridge.php"),
                System.getenv("DEEPWORLD_BRIDGE_TOKEN"),
                "industrial"
        );
        System.out.println(bridge.cycle(List.of(), List.of()));
    }
}
