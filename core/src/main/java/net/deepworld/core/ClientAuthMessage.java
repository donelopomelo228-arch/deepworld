package net.deepworld.core;

import net.minecraft.network.FriendlyByteBuf;
import net.minecraft.server.level.ServerPlayer;
import net.minecraftforge.network.NetworkEvent;

import java.util.function.Supplier;

/** Launcher game-process session delivered from the client mod to the server mod. */
public record ClientAuthMessage(String token) {
    private static final int MAX_TOKEN_LENGTH = 200;

    public ClientAuthMessage {
        token = token == null ? "" : token.trim();
        if (token.length() > MAX_TOKEN_LENGTH) {
            token = token.substring(0, MAX_TOKEN_LENGTH);
        }
    }

    public static void encode(ClientAuthMessage message, FriendlyByteBuf buffer) {
        buffer.writeUtf(message.token(), MAX_TOKEN_LENGTH);
    }

    public static ClientAuthMessage decode(FriendlyByteBuf buffer) {
        return new ClientAuthMessage(buffer.readUtf(MAX_TOKEN_LENGTH));
    }

    public static void handle(ClientAuthMessage message, Supplier<NetworkEvent.Context> contextSupplier) {
        NetworkEvent.Context context = contextSupplier.get();
        ServerPlayer sender = context.getSender();
        if (sender != null) {
            context.enqueueWork(() -> DeepWorldCore.service().authenticatePlayer(sender, message.token()));
        }
        context.setPacketHandled(true);
    }
}
