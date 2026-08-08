package net.deepworld.tech.registry;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.machines.MachineBlock;
import net.minecraft.world.level.block.Block;
import net.minecraft.world.level.block.SoundType;
import net.minecraft.world.level.block.state.BlockBehaviour;
import net.minecraft.world.level.material.MapColor;
import net.minecraftforge.registries.DeferredRegister;
import net.minecraftforge.registries.ForgeRegistries;
import net.minecraftforge.registries.RegistryObject;

public final class ModBlocks {
    public static final DeferredRegister<Block> BLOCKS =
            DeferredRegister.create(ForgeRegistries.BLOCKS, DeepWorldTech.MOD_ID);

    /** Multiblock frame — Phase 1 turns this into a real structure piece. */
    public static final RegistryObject<Block> ASSEMBLY_FRAME = BLOCKS.register(
            "assembly_frame",
            () -> new Block(BlockBehaviour.Properties.of()
                    .mapColor(MapColor.METAL)
                    .strength(3.5F, 6.0F)
                    .requiresCorrectToolForDrops()
                    .sound(SoundType.METAL))
    );

    public static final RegistryObject<Block> RESEARCH_BENCH = machine("research_bench", 2.5F);
    public static final RegistryObject<Block> ASSEMBLY_CONTROLLER = machine("assembly_controller", 3.5F);
    public static final RegistryObject<Block> INDUSTRIAL_ASSEMBLER = machine("industrial_assembler", 5.0F);

    public static final RegistryObject<Block> CRUSHER = machine("crusher", 3.5F);
    public static final RegistryObject<Block> WASHER = machine("washer", 3.5F);
    public static final RegistryObject<Block> SMELTER = machine("smelter", 4.0F);
    public static final RegistryObject<Block> ALLOYER = machine("alloyer", 4.0F);
    public static final RegistryObject<Block> ASSEMBLER = machine("assembler", 4.0F);

    public static final RegistryObject<Block> RESOURCE_GENERATOR_ORE = machine("ore_generator", 3.5F);
    public static final RegistryObject<Block> RESOURCE_GENERATOR_GEM = machine("gem_generator", 3.5F);
    public static final RegistryObject<Block> RESOURCE_GENERATOR_ORGANIC = machine("organic_generator", 3.5F);
    public static final RegistryObject<Block> RESOURCE_GENERATOR_NETHER = machine("nether_generator", 4.0F);
    public static final RegistryObject<Block> TRADING_TERMINAL = machine("trading_terminal", 3.0F);
    public static final RegistryObject<Block> VENDING_MACHINE = machine("vending_machine", 3.0F);

    public static final RegistryObject<Block> SIGNATURE_CABLE = machine("signature_cable", 1.0F);
    public static final RegistryObject<Block> SOLAR_ARRAY = machine("solar_array", 4.0F);
    public static final RegistryObject<Block> REACTOR_CORE = machine("reactor_core", 6.0F);
    public static final RegistryObject<Block> VOIDER = machine("voider", 3.0F);
    public static final RegistryObject<Block> PLAYER_DETECTOR = machine("player_detector", 3.0F);
    public static final RegistryObject<Block> ITEM_LINKER = machine("item_linker", 3.0F);
    public static final RegistryObject<Block> INDUSTRIAL_HIVE = machine("industrial_hive", 2.5F);

    private static RegistryObject<Block> machine(String name, float strength) {
        return BLOCKS.register(name, () -> new MachineBlock(BlockBehaviour.Properties.of()
                .mapColor(MapColor.METAL).strength(strength, strength * 2).sound(SoundType.METAL)));
    }

    private ModBlocks() {}
}
