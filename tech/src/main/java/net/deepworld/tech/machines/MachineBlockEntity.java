package net.deepworld.tech.machines;

import net.deepworld.tech.registry.ModBlockEntities;
import net.deepworld.tech.registry.ModBlocks;
import net.minecraft.core.BlockPos;
import net.minecraft.nbt.CompoundTag;
import net.minecraft.world.item.ItemStack;
import net.minecraft.world.item.Items;
import net.minecraft.world.level.block.entity.BlockEntity;
import net.minecraft.world.level.block.state.BlockState;
import net.minecraftforge.items.ItemStackHandler;

/**
 * Beta processing inventory: slot 0 is input and slot 1 is output.
 * Automation may access it through future Forge capability wiring.
 */
public final class MachineBlockEntity extends BlockEntity {
    private final ItemStackHandler inventory = new ItemStackHandler(2);
    private int workTicks;

    public MachineBlockEntity(BlockPos pos, BlockState state) {
        super(ModBlockEntities.MACHINE.get(), pos, state);
    }

    public ItemStackHandler inventory() { return inventory; }

    public static void serverTick(MachineBlockEntity machine) {
        if (++machine.workTicks < 100) return;
        machine.workTicks = 0;
        BlockState state = machine.getBlockState();
        ItemStack input = machine.inventory.getStackInSlot(0);
        ItemStack result = resultFor(state, input);
        if (result.isEmpty() || !machine.inventory.getStackInSlot(1).isEmpty()) return;
        machine.inventory.extractItem(0, 1, false);
        machine.inventory.setStackInSlot(1, result);
        machine.setChanged();
    }

    private static ItemStack resultFor(BlockState state, ItemStack input) {
        if (state.is(ModBlocks.CRUSHER.get()) && input.is(Items.IRON_ORE)) return new ItemStack(Items.RAW_IRON, 2);
        if (state.is(ModBlocks.WASHER.get()) && input.is(Items.RAW_IRON)) return new ItemStack(Items.IRON_NUGGET, 3);
        if (state.is(ModBlocks.SMELTER.get()) && input.is(Items.RAW_IRON)) return new ItemStack(Items.IRON_INGOT);
        if (state.is(ModBlocks.ALLOYER.get()) && input.is(Items.COPPER_INGOT)) return new ItemStack(Items.GOLD_NUGGET, 2);
        if (state.is(ModBlocks.ASSEMBLER.get()) && input.is(Items.IRON_INGOT)) return new ItemStack(Items.IRON_BLOCK);
        return ItemStack.EMPTY;
    }

    @Override
    protected void saveAdditional(CompoundTag tag) {
        super.saveAdditional(tag);
        tag.put("Inventory", inventory.serializeNBT());
        tag.putInt("WorkTicks", workTicks);
    }

    @Override
    public void load(CompoundTag tag) {
        super.load(tag);
        inventory.deserializeNBT(tag.getCompound("Inventory"));
        workTicks = tag.getInt("WorkTicks");
    }
}
