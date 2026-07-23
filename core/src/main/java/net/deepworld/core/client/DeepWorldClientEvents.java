package net.deepworld.core.client;

import net.deepworld.core.DeepWorldCore;
import net.deepworld.core.DeepWorldNetwork;
import net.minecraftforge.api.distmarker.Dist;
import net.minecraftforge.client.event.ClientPlayerNetworkEvent;
import net.minecraftforge.eventbus.api.SubscribeEvent;
import net.minecraftforge.fml.common.Mod;

import java.util.concurrent.atomic.AtomicBoolean;

/** Client-only launcher authentication bridge. */
@Mod.EventBusSubscriber(modid = DeepWorldCore.MOD_ID, bus = Mod.EventBusSubscriber.Bus.FORGE, value = Dist.CLIENT)
public final class DeepWorldClientEvents {
    private static final AtomicBoolean SENT = new AtomicBoolean(false);

    private DeepWorldClientEvents() {
    }

    @SubscribeEvent
    public static void onLoggingIn(ClientPlayerNetworkEvent.LoggingIn event) {
        if (!SENT.compareAndSet(false, true)) {
            return;
        }

        String token = readSessionToken();
        if (isValidToken(token)) {
            DeepWorldNetwork.sendAuthentication(token);
            return;
        }

        // The client cannot know whether this particular server currently
        // enforces launcher authentication. Send an empty proof and let the
        // server decide, avoiding a false warning while authentication is in
        // maintenance mode.
        DeepWorldNetwork.sendAuthentication("");
    }

    @SubscribeEvent
    public static void onLoggingOut(ClientPlayerNetworkEvent.LoggingOut event) {
        SENT.set(false);
    }

    private static String readSessionToken() {
        String value = System.getenv("DEEPWORLD_SESSION_TOKEN");
        if (value == null || value.isBlank()) {
            value = System.getProperty("deepworld.sessionToken", "");
            System.clearProperty("deepworld.sessionToken");
        }
        return value == null ? "" : value.trim();
    }

    private static boolean isValidToken(String token) {
        return token.length() >= 40
            && token.length() <= 200
            && token.matches("[A-Za-z0-9_-]+");
    }
}
