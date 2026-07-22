package net.deepworld.core;

import com.mojang.brigadier.CommandDispatcher;
import net.minecraft.commands.CommandSourceStack;
import net.minecraft.commands.Commands;
import net.minecraft.network.chat.Component;

public final class DeepWorldCommands {
    private DeepWorldCommands() {}

    public static void register(CommandDispatcher<CommandSourceStack> dispatcher, DeepWorldService service) {
        dispatcher.register(Commands.literal("deepworld")
            .requires(source -> source.hasPermission(2))
            .then(Commands.literal("status").executes(context -> {
                context.getSource().sendSuccess(() -> Component.literal("DeepWorld Core: " + service.status()), false);
                return 1;
            }))
            .then(Commands.literal("sync").executes(context -> {
                service.forceSync();
                context.getSource().sendSuccess(() -> Component.literal("DeepWorld synchronization requested."), true);
                return 1;
            })));
    }
}
