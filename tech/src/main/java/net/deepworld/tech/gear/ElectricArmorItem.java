package net.deepworld.tech.gear;

import net.minecraft.sounds.SoundEvents;
import net.minecraft.world.item.ArmorItem;
import net.minecraft.world.item.ArmorMaterial;
import net.minecraft.world.item.crafting.Ingredient;

public final class ElectricArmorItem extends ArmorItem {
    private static final ArmorMaterial MATERIAL = new ArmorMaterial() {
        private static final int[] DEFENSE = {3, 6, 8, 3};
        @Override public int getDurabilityForType(Type type) {
            return switch (type) {
                case HELMET -> 330;
                case CHESTPLATE -> 480;
                case LEGGINGS -> 450;
                case BOOTS -> 390;
            };
        }
        @Override public int getDefenseForType(Type type) { return DEFENSE[type.ordinal()]; }
        @Override public int getEnchantmentValue() { return 18; }
        @Override public net.minecraft.sounds.SoundEvent getEquipSound() { return SoundEvents.ARMOR_EQUIP_IRON; }
        @Override public Ingredient getRepairIngredient() { return Ingredient.of(net.minecraft.world.item.Items.REDSTONE); }
        @Override public String getName() { return "deepworldtech:electric"; }
        @Override public float getToughness() { return 2.0F; }
        @Override public float getKnockbackResistance() { return 0.1F; }
    };

    public ElectricArmorItem(Type type, Properties properties) {
        super(MATERIAL, type, properties);
    }
}
