package net.deepworld.core;

import com.mojang.logging.LogUtils;
import net.minecraftforge.common.MinecraftForge;
import net.minecraftforge.event.RegisterCommandsEvent;
import net.minecraftforge.event.entity.player.PlayerEvent;
import net.minecraftforge.event.server.ServerStartedEvent;
import net.minecraftforge.event.server.ServerStoppingEvent;
import net.minecraftforge.eventbus.api.SubscribeEvent;
import net.minecraftforge.fml.common.Mod;
import org.slf4j.Logger;

@Mod(DeepWorldCore.MOD_ID)
public final class DeepWorldCore {
    public static final String MOD_ID = "deepworldcore";
    private static final Logger LOGGER = LogUtils.getLogger();
    private static DeepWorldService service;

    public DeepWorldCore() {
        service = new DeepWorldService();
        DeepWorldNetwork.register();
        MinecraftForge.EVENT_BUS.register(this);
        LOGGER.info("DeepWorld Core {} initialized", DeepWorldService.VERSION);
    }

    public static DeepWorldService service() {
        DeepWorldService current = service;
        if (current == null) {
            throw new IllegalStateException("DeepWorld Core service is not initialized");
        }
        return current;
    }

    @SubscribeEvent
    public void onServerStarted(ServerStartedEvent event) {
        service.start(event.getServer());
    }

    @SubscribeEvent
    public void onServerStopping(ServerStoppingEvent event) {
        service.stop();
    }

    @SubscribeEvent
    public void onPlayerLogin(PlayerEvent.PlayerLoggedInEvent event) {
        if (event.getEntity() instanceof net.minecraft.server.level.ServerPlayer player) service.recordLogin(player);
    }

    @SubscribeEvent
    public void onPlayerLogout(PlayerEvent.PlayerLoggedOutEvent event) {
        if (event.getEntity() instanceof net.minecraft.server.level.ServerPlayer player) service.recordLogout(player);
    }

    @SubscribeEvent
    public void onRegisterCommands(RegisterCommandsEvent event) {
        DeepWorldCommands.register(event.getDispatcher(), service);
    }
}
