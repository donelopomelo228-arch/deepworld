package net.deepworld.tech.progress;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.api.TechModule;
import net.minecraftforge.eventbus.api.IEventBus;

/** Ages, research bench, blueprint unlocks, KubeJS/quest keys — Phase 1. */
public final class ProgressModule implements TechModule {
    @Override
    public String id() {
        return "progress";
    }

    @Override
    public void register(IEventBus modBus) {
        DeepWorldTech.LOGGER.debug("Progress module online (scaffold).");
    }
}
