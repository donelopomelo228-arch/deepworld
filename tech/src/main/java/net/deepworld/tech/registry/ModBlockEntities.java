package net.deepworld.tech.registry;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.machines.MachineBlockEntity;
import net.minecraft.world.level.block.entity.BlockEntityType;
import net.minecraftforge.registries.DeferredRegister;
import net.minecraftforge.registries.ForgeRegistries;
import net.minecraftforge.registries.RegistryObject;

public final class ModBlockEntities {
    public static final DeferredRegister<BlockEntityType<?>> BLOCK_ENTITIES =
            DeferredRegister.create(ForgeRegistries.BLOCK_ENTITY_TYPES, DeepWorldTech.MOD_ID);

    public static final RegistryObject<BlockEntityType<MachineBlockEntity>> MACHINE = BLOCK_ENTITIES.register(
            "machine",
            () -> BlockEntityType.Builder.of(MachineBlockEntity::new,
                    ModBlocks.RESEARCH_BENCH.get(), ModBlocks.ASSEMBLY_CONTROLLER.get(), ModBlocks.INDUSTRIAL_ASSEMBLER.get(),
                    ModBlocks.CRUSHER.get(), ModBlocks.WASHER.get(), ModBlocks.SMELTER.get(), ModBlocks.ALLOYER.get(), ModBlocks.ASSEMBLER.get(),
                    ModBlocks.RESOURCE_GENERATOR_ORE.get(), ModBlocks.RESOURCE_GENERATOR_GEM.get(), ModBlocks.RESOURCE_GENERATOR_ORGANIC.get(),
                    ModBlocks.RESOURCE_GENERATOR_NETHER.get(), ModBlocks.TRADING_TERMINAL.get(), ModBlocks.VENDING_MACHINE.get(),
                    ModBlocks.SIGNATURE_CABLE.get(), ModBlocks.SOLAR_ARRAY.get(), ModBlocks.REACTOR_CORE.get(), ModBlocks.VOIDER.get(),
                    ModBlocks.PLAYER_DETECTOR.get(), ModBlocks.ITEM_LINKER.get(), ModBlocks.INDUSTRIAL_HIVE.get()).build(null)
    );

    private ModBlockEntities() {}
}
