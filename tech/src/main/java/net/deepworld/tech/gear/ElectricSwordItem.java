package net.deepworld.tech.gear;

import net.minecraft.world.item.ItemStack;
import net.minecraft.world.item.SwordItem;
import net.minecraft.world.item.Tiers;

public final class ElectricSwordItem extends SwordItem {
    public ElectricSwordItem(Properties properties) {
        super(Tiers.DIAMOND, 4, -2.4F, properties);
    }

    public static int damageModules(ItemStack stack) {
        return stack.getOrCreateTag().getInt("damage_modules");
    }
}
