package net.deepworld.tech.economy;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.api.TechModule;
import net.minecraftforge.eventbus.api.IEventBus;

/** Trading terminals / vending + Core currency hooks — Phase 4. */
public final class EconomyModule implements TechModule {
    @Override
    public String id() {
        return "economy";
    }

    @Override
    public void register(IEventBus modBus) {
        DeepWorldTech.LOGGER.debug("Economy module stub (Phase 4).");
    }
}
