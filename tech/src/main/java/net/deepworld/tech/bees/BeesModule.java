package net.deepworld.tech.bees;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.api.TechModule;
import net.minecraftforge.eventbus.api.IEventBus;

/** Industrial bees — Phase 6. */
public final class BeesModule implements TechModule {
    @Override
    public String id() {
        return "bees";
    }

    @Override
    public void register(IEventBus modBus) {
        DeepWorldTech.LOGGER.debug("Bees module stub (Phase 6).");
    }
}
