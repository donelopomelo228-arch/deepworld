package net.deepworld.core;

import net.minecraft.resources.ResourceLocation;
import net.minecraftforge.network.NetworkDirection;
import net.minecraftforge.network.NetworkRegistry;
import net.minecraftforge.network.simple.SimpleChannel;

import java.util.Optional;

/**
 * Forge play-channel used by DeepWorld Core.
 *
 * The channel is intentionally mandatory on both sides: a DeepWorld server
 * must only accept clients that contain the matching DeepWorld Core build.
 */
public final class DeepWorldNetwork {
    private static final String PROTOCOL_VERSION = "1";

    public static final SimpleChannel CHANNEL = NetworkRegistry.newSimpleChannel(
        new ResourceLocation(DeepWorldCore.MOD_ID, "main"),
        () -> PROTOCOL_VERSION,
        PROTOCOL_VERSION::equals,
        PROTOCOL_VERSION::equals
    );

    private static int nextPacketId;
    private static boolean registered;

    private DeepWorldNetwork() {
    }

    public static synchronized void register() {
        if (registered) {
            return;
        }
        registered = true;

        CHANNEL.registerMessage(
            nextPacketId++,
            ClientAuthMessage.class,
            ClientAuthMessage::encode,
            ClientAuthMessage::decode,
            ClientAuthMessage::handle,
            Optional.of(NetworkDirection.PLAY_TO_SERVER)
        );
    }

    public static void sendAuthentication(String token) {
        CHANNEL.sendToServer(new ClientAuthMessage(token));
    }
}
