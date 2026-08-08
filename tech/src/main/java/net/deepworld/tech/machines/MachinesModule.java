package net.deepworld.tech.machines;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.api.TechModule;
import net.minecraftforge.eventbus.api.IEventBus;

/** Ore processing, assemblers, multiblocks, upgrades — Phase 2. */
public final class MachinesModule implements TechModule {
    @Override
    public String id() {
        return "machines";
    }

    @Override
    public void register(IEventBus modBus) {
        DeepWorldTech.LOGGER.debug("Machines module stub (Phase 2).");
    }
}
