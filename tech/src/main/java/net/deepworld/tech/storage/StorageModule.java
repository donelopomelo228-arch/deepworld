package net.deepworld.tech.storage;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.api.TechModule;
import net.minecraftforge.eventbus.api.IEventBus;

/** Author AE / bulk cells — Phase 6 (soft-depend AE2). */
public final class StorageModule implements TechModule {
    @Override
    public String id() {
        return "storage";
    }

    @Override
    public void register(IEventBus modBus) {
        DeepWorldTech.LOGGER.debug("Storage module stub (Phase 6).");
    }
}
