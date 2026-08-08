package net.deepworld.tech.energy;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.api.TechModule;
import net.minecraftforge.eventbus.api.IEventBus;

/** Signature power (reactor / solar array / backbone links) — Phase 5. */
public final class EnergyModule implements TechModule {
    @Override
    public String id() {
        return "energy";
    }

    @Override
    public void register(IEventBus modBus) {
        DeepWorldTech.LOGGER.debug("Energy module stub (Phase 5).");
    }
}
