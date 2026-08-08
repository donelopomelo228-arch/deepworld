package net.deepworld.tech.machines;

import net.deepworld.tech.progress.Progression;
import net.deepworld.tech.registry.ModBlocks;
import net.minecraft.core.BlockPos;
import net.minecraft.network.chat.Component;
import net.minecraft.server.level.ServerPlayer;
import net.minecraft.world.InteractionHand;
import net.minecraft.world.InteractionResult;
import net.minecraft.world.entity.player.Player;
import net.minecraft.world.SimpleContainer;
import net.minecraft.world.SimpleMenuProvider;
import net.minecraft.world.inventory.ChestMenu;
import net.minecraft.world.level.BlockGetter;
import net.minecraft.world.level.Level;
import net.minecraft.world.level.block.BaseEntityBlock;
import net.minecraft.world.level.block.RenderShape;
import net.minecraft.world.level.block.entity.BlockEntity;
import net.minecraft.world.level.block.entity.BlockEntityTicker;
import net.minecraft.world.level.block.entity.BlockEntityType;
import net.minecraft.world.level.block.state.BlockState;
import net.minecraft.world.level.block.state.StateDefinition;
import net.minecraft.world.level.block.state.properties.IntegerProperty;
import net.minecraft.world.phys.BlockHitResult;
import org.jetbrains.annotations.Nullable;

/** Shared tiered block for beta machines and utility infrastructure. */
public class MachineBlock extends BaseEntityBlock {
    public static final IntegerProperty TIER = IntegerProperty.create("tier", 1, 3);

    public MachineBlock(Properties properties) {
        super(properties);
        registerDefaultState(stateDefinition.any().setValue(TIER, 1));
    }

    @Override
    public InteractionResult use(BlockState state, Level level, BlockPos pos, Player player, InteractionHand hand, BlockHitResult hit) {
        if (level.isClientSide) return InteractionResult.SUCCESS;
        if (state.is(ModBlocks.RESEARCH_BENCH.get()) && player instanceof ServerPlayer serverPlayer) {
            Progression.unlockFromHeldItem(serverPlayer, player.getItemInHand(hand));
            return InteractionResult.CONSUME;
        }
        if (state.is(ModBlocks.ASSEMBLY_CONTROLLER.get())) {
            boolean valid = isAssemblyFrame(level, pos);
            player.displayClientMessage(Component.translatable(valid
                    ? "message.deepworldtech.assembly.valid" : "message.deepworldtech.assembly.invalid"), true);
            return InteractionResult.CONSUME;
        }
        if (state.is(ModBlocks.TRADING_TERMINAL.get()) || state.is(ModBlocks.VENDING_MACHINE.get())) {
            player.openMenu(new SimpleMenuProvider(
                    (id, inventory, ignoredPlayer) -> ChestMenu.threeRows(id, inventory, new SimpleContainer(27)),
                    Component.translatable(state.is(ModBlocks.TRADING_TERMINAL.get())
                            ? "block.deepworldtech.trading_terminal" : "block.deepworldtech.vending_machine")));
            return InteractionResult.CONSUME;
        }
        if (player.isShiftKeyDown()) {
            int tier = state.getValue(TIER) == 3 ? 1 : state.getValue(TIER) + 1;
            level.setBlock(pos, state.setValue(TIER, tier), 3);
            player.displayClientMessage(Component.translatable("message.deepworldtech.machine.tier", tier), true);
        }
        return InteractionResult.CONSUME;
    }

    /** A controller is valid when surrounded by eight Assembly Frames in its horizontal 3x3 ring. */
    private static boolean isAssemblyFrame(Level level, BlockPos center) {
        for (int x = -1; x <= 1; x++) for (int z = -1; z <= 1; z++) {
            if ((x != 0 || z != 0) && !level.getBlockState(center.offset(x, 0, z)).is(ModBlocks.ASSEMBLY_FRAME.get())) return false;
        }
        return true;
    }

    @Override public RenderShape getRenderShape(BlockState state) { return RenderShape.MODEL; }
    @Override public BlockEntity newBlockEntity(BlockPos pos, BlockState state) { return new MachineBlockEntity(pos, state); }
    @Override protected void createBlockStateDefinition(StateDefinition.Builder<net.minecraft.world.level.block.Block, BlockState> builder) { builder.add(TIER); }

    @Nullable
    @Override
    public <T extends BlockEntity> BlockEntityTicker<T> getTicker(Level level, BlockState state, BlockEntityType<T> type) {
        return level.isClientSide ? null : (ignoredLevel, ignoredPos, ignoredState, entity) -> {
            if (entity instanceof MachineBlockEntity machine) MachineBlockEntity.serverTick(machine);
        };
    }
}
