package net.deepworld.tech.registry;

import net.deepworld.tech.DeepWorldTech;
import net.deepworld.tech.gear.ElectricArmorItem;
import net.deepworld.tech.gear.ElectricPickaxeItem;
import net.deepworld.tech.gear.ElectricSwordItem;
import net.deepworld.tech.progress.BlueprintItem;
import net.deepworld.tech.storage.BulkCellItem;
import net.minecraft.world.item.ArmorItem;
import net.minecraft.world.item.BlockItem;
import net.minecraft.world.item.Item;
import net.minecraftforge.registries.DeferredRegister;
import net.minecraftforge.registries.ForgeRegistries;
import net.minecraftforge.registries.RegistryObject;

public final class ModItems {
    public static final DeferredRegister<Item> ITEMS =
            DeferredRegister.create(ForgeRegistries.ITEMS, DeepWorldTech.MOD_ID);

    public static final RegistryObject<Item> BLUEPRINT = ITEMS.register(
            "blueprint",
            () -> new BlueprintItem(new Item.Properties().stacksTo(16))
    );

    public static final RegistryObject<Item> ASSEMBLY_FRAME = ITEMS.register(
            "assembly_frame",
            () -> new BlockItem(ModBlocks.ASSEMBLY_FRAME.get(), new Item.Properties())
    );

    public static final RegistryObject<Item> RESEARCH_BENCH = block("research_bench", ModBlocks.RESEARCH_BENCH);
    public static final RegistryObject<Item> ASSEMBLY_CONTROLLER = block("assembly_controller", ModBlocks.ASSEMBLY_CONTROLLER);
    public static final RegistryObject<Item> INDUSTRIAL_ASSEMBLER = block("industrial_assembler", ModBlocks.INDUSTRIAL_ASSEMBLER);
    public static final RegistryObject<Item> CRUSHER = block("crusher", ModBlocks.CRUSHER);
    public static final RegistryObject<Item> WASHER = block("washer", ModBlocks.WASHER);
    public static final RegistryObject<Item> SMELTER = block("smelter", ModBlocks.SMELTER);
    public static final RegistryObject<Item> ALLOYER = block("alloyer", ModBlocks.ALLOYER);
    public static final RegistryObject<Item> ASSEMBLER = block("assembler", ModBlocks.ASSEMBLER);
    public static final RegistryObject<Item> ORE_GENERATOR = block("ore_generator", ModBlocks.RESOURCE_GENERATOR_ORE);
    public static final RegistryObject<Item> GEM_GENERATOR = block("gem_generator", ModBlocks.RESOURCE_GENERATOR_GEM);
    public static final RegistryObject<Item> ORGANIC_GENERATOR = block("organic_generator", ModBlocks.RESOURCE_GENERATOR_ORGANIC);
    public static final RegistryObject<Item> NETHER_GENERATOR = block("nether_generator", ModBlocks.RESOURCE_GENERATOR_NETHER);
    public static final RegistryObject<Item> TRADING_TERMINAL = block("trading_terminal", ModBlocks.TRADING_TERMINAL);
    public static final RegistryObject<Item> VENDING_MACHINE = block("vending_machine", ModBlocks.VENDING_MACHINE);
    public static final RegistryObject<Item> SIGNATURE_CABLE = block("signature_cable", ModBlocks.SIGNATURE_CABLE);
    public static final RegistryObject<Item> SOLAR_ARRAY = block("solar_array", ModBlocks.SOLAR_ARRAY);
    public static final RegistryObject<Item> REACTOR_CORE = block("reactor_core", ModBlocks.REACTOR_CORE);
    public static final RegistryObject<Item> VOIDER = block("voider", ModBlocks.VOIDER);
    public static final RegistryObject<Item> PLAYER_DETECTOR = block("player_detector", ModBlocks.PLAYER_DETECTOR);
    public static final RegistryObject<Item> ITEM_LINKER = block("item_linker", ModBlocks.ITEM_LINKER);
    public static final RegistryObject<Item> INDUSTRIAL_HIVE = block("industrial_hive", ModBlocks.INDUSTRIAL_HIVE);

    public static final RegistryObject<Item> STEAM_KEY = item("steam_key");
    public static final RegistryObject<Item> POWER_KEY = item("power_key");
    public static final RegistryObject<Item> DIGITAL_KEY = item("digital_key");
    public static final RegistryObject<Item> HEAVY_KEY = item("heavy_key");
    public static final RegistryObject<Item> SINGULARITY_KEY = item("singularity_key");
    public static final RegistryObject<Item> SPEED_UPGRADE = item("speed_upgrade");
    public static final RegistryObject<Item> YIELD_UPGRADE = item("yield_upgrade");
    public static final RegistryObject<Item> ENERGY_UPGRADE = item("energy_upgrade");
    public static final RegistryObject<Item> AOE_MODULE = item("aoe_module");
    public static final RegistryObject<Item> SILK_MODULE = item("silk_module");
    public static final RegistryObject<Item> FORTUNE_MODULE = item("fortune_module");
    public static final RegistryObject<Item> VEIN_MODULE = item("vein_module");
    public static final RegistryObject<Item> DAMAGE_MODULE = item("damage_module");
    public static final RegistryObject<Item> INDUSTRIAL_BEE = item("industrial_bee");
    public static final RegistryObject<Item> BULK_CELL = ITEMS.register("bulk_cell", () -> new BulkCellItem(new Item.Properties().stacksTo(1)));
    public static final RegistryObject<Item> ELECTRIC_PICKAXE = ITEMS.register("electric_pickaxe", () -> new ElectricPickaxeItem(new Item.Properties().durability(2048)));
    public static final RegistryObject<Item> ELECTRIC_SWORD = ITEMS.register("electric_sword", () -> new ElectricSwordItem(new Item.Properties().durability(1800)));
    public static final RegistryObject<Item> ELECTRIC_HELMET = armor("electric_helmet", ArmorItem.Type.HELMET);
    public static final RegistryObject<Item> ELECTRIC_CHESTPLATE = armor("electric_chestplate", ArmorItem.Type.CHESTPLATE);
    public static final RegistryObject<Item> ELECTRIC_LEGGINGS = armor("electric_leggings", ArmorItem.Type.LEGGINGS);
    public static final RegistryObject<Item> ELECTRIC_BOOTS = armor("electric_boots", ArmorItem.Type.BOOTS);

    private static RegistryObject<Item> block(String name, RegistryObject<net.minecraft.world.level.block.Block> block) {
        return ITEMS.register(name, () -> new BlockItem(block.get(), new Item.Properties()));
    }

    private static RegistryObject<Item> item(String name) {
        return ITEMS.register(name, () -> new Item(new Item.Properties()));
    }

    private static RegistryObject<Item> armor(String name, ArmorItem.Type type) {
        return ITEMS.register(name, () -> new ElectricArmorItem(type, new Item.Properties()));
    }

    private ModItems() {}
}
