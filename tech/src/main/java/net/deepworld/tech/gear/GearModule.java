package net.deepworld.tech.gear;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.api.TechModule;
import net.minecraftforge.eventbus.api.IEventBus;

/** Electric tools, weapons, armor, modules, sharpening — Phase 3. */
public final class GearModule implements TechModule {
    @Override
    public String id() {
        return "gear";
    }

    @Override
    public void register(IEventBus modBus) {
        DeepWorldTech.LOGGER.debug("Gear module stub (Phase 3).");
    }
}
