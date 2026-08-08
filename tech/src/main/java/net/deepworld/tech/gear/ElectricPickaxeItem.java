package net.deepworld.tech.gear;

import net.minecraft.tags.BlockTags;
import net.minecraft.world.item.DiggerItem;
import net.minecraft.world.item.ItemStack;
import net.minecraft.world.item.Tiers;

public final class ElectricPickaxeItem extends DiggerItem {
    public ElectricPickaxeItem(Properties properties) {
        super(6.0F, -2.8F, Tiers.DIAMOND, BlockTags.MINEABLE_WITH_PICKAXE, properties);
    }

    public static boolean hasModule(ItemStack stack, String moduleId) {
        return stack.getOrCreateTag().getBoolean("module." + moduleId);
    }
}
