package net.deepworld.tech.api;

import net.minecraftforge.eventbus.api.IEventBus;

/** One content pillar of DeepWorld Tech (machines, gear, economy, …). */
public interface TechModule {
    String id();

    /** Register deferred content on the mod bus. Safe to no-op until the phase lands. */
    default void register(IEventBus modBus) {}

    /** Common setup after registries freeze. */
    default void onCommonSetup() {}
}
