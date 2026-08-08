package net.deepworld.tech.storage;

import java.util.List;
import javax.annotation.Nullable;
import net.minecraft.nbt.CompoundTag;
import net.minecraft.network.chat.Component;
import net.minecraft.world.item.Item;
import net.minecraft.world.item.ItemStack;
import net.minecraft.world.item.TooltipFlag;
import net.minecraft.world.level.Level;

/** Portable DeepWorld bulk cell; count is intentionally stored in item NBT without an AE2 dependency. */
public final class BulkCellItem extends Item {
    public BulkCellItem(Properties properties) { super(properties); }

    public static void store(ItemStack cell, ItemStack contents) {
        CompoundTag tag = cell.getOrCreateTag();
        tag.putString("StoredItem", contents.getItem().toString());
        tag.putInt("StoredCount", Math.min(1_000_000, tag.getInt("StoredCount") + contents.getCount()));
    }

    @Override
    public void appendHoverText(ItemStack stack, @Nullable Level level, List<Component> tooltip, TooltipFlag flag) {
        CompoundTag tag = stack.getOrCreateTag();
        tooltip.add(Component.translatable("tooltip.deepworldtech.bulk_cell", tag.getString("StoredItem"), tag.getInt("StoredCount")));
    }
}
