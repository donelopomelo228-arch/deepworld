package net.deepworld.tech.utility;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.api.TechModule;
import net.minecraftforge.eventbus.api.IEventBus;

/** Voiders, detectors, teleporters — Phase 5. */
public final class UtilityModule implements TechModule {
    @Override
    public String id() {
        return "utility";
    }

    @Override
    public void register(IEventBus modBus) {
        DeepWorldTech.LOGGER.debug("Utility module stub (Phase 5).");
    }
}
