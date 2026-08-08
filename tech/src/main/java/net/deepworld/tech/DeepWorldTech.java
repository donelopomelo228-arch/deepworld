package net.deepworld.tech;

import java.util.List;
import net.deepworld.tech.api.TechModule;
import net.deepworld.tech.bees.BeesModule;
import net.deepworld.tech.economy.EconomyModule;
import net.deepworld.tech.energy.EnergyModule;
import net.deepworld.tech.gear.GearModule;
import net.deepworld.tech.generators.GeneratorsModule;
import net.deepworld.tech.machines.MachinesModule;
import net.deepworld.tech.progress.ProgressModule;
import net.deepworld.tech.registry.ModBlocks;
import net.deepworld.tech.registry.ModBlockEntities;
import net.deepworld.tech.registry.ModCreativeTabs;
import net.deepworld.tech.registry.ModItems;
import net.deepworld.tech.storage.StorageModule;
import net.deepworld.tech.utility.UtilityModule;
import net.minecraftforge.common.MinecraftForge;
import net.minecraftforge.eventbus.api.IEventBus;
import net.minecraftforge.fml.common.Mod;
import net.minecraftforge.fml.event.lifecycle.FMLCommonSetupEvent;
import net.minecraftforge.fml.javafmlmod.FMLJavaModLoadingContext;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

@Mod(DeepWorldTech.MOD_ID)
public final class DeepWorldTech {
    public static final String MOD_ID = "deepworldtech";
    public static final Logger LOGGER = LoggerFactory.getLogger(MOD_ID);

    private static final List<TechModule> MODULES = List.of(
            new ProgressModule(),
            new MachinesModule(),
            new GearModule(),
            new GeneratorsModule(),
            new EconomyModule(),
            new EnergyModule(),
            new UtilityModule(),
            new StorageModule(),
            new BeesModule()
    );

    public DeepWorldTech() {
        IEventBus modBus = FMLJavaModLoadingContext.get().getModEventBus();
        ModBlocks.BLOCKS.register(modBus);
        ModBlockEntities.BLOCK_ENTITIES.register(modBus);
        ModItems.ITEMS.register(modBus);
        ModCreativeTabs.TABS.register(modBus);
        for (TechModule module : MODULES) {
            module.register(modBus);
        }
        modBus.addListener(this::onCommonSetup);
        MinecraftForge.EVENT_BUS.register(this);
        LOGGER.info("DeepWorld Tech loaded — modules: {}",
                MODULES.stream().map(TechModule::id).toList());
    }

    private void onCommonSetup(FMLCommonSetupEvent event) {
        event.enqueueWork(() -> {
            for (TechModule module : MODULES) {
                module.onCommonSetup();
            }
        });
    }
}
