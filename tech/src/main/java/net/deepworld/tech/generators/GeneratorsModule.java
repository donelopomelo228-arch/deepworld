package net.deepworld.tech.generators;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.api.TechModule;
import net.minecraftforge.eventbus.api.IEventBus;

/** Passive resource generators with economy-safe limits — Phase 4. */
public final class GeneratorsModule implements TechModule {
    @Override
    public String id() {
        return "generators";
    }

    @Override
    public void register(IEventBus modBus) {
        DeepWorldTech.LOGGER.debug("Generators module stub (Phase 4).");
    }
}
