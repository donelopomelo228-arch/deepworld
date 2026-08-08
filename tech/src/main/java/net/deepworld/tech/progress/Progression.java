package net.deepworld.tech.progress;

import java.util.Locale;
import net.deepworld.tech.api.TechAge;
import net.minecraft.network.chat.Component;
import net.minecraft.server.level.ServerPlayer;
import net.minecraft.world.item.ItemStack;

/** Persistent per-player age state shared by research, quests, and KubeJS-facing key items. */
public final class Progression {
    private static final String AGE_TAG = "deepworldtech_age";

    public static TechAge age(ServerPlayer player) {
        int ordinal = player.getPersistentData().getInt(AGE_TAG);
        return TechAge.values()[Math.max(0, Math.min(ordinal, TechAge.values().length - 1))];
    }

    public static boolean hasAge(ServerPlayer player, TechAge required) {
        return age(player).atLeast(required);
    }

    public static void unlock(ServerPlayer player, TechAge age) {
        if (age.index() <= age(player).index()) return;
        player.getPersistentData().putInt(AGE_TAG, age.index());
        player.displayClientMessage(Component.translatable("message.deepworldtech.age.unlocked", Component.translatable("age.deepworldtech." + age.key())), true);
    }

    public static void unlockFromHeldItem(ServerPlayer player, ItemStack stack) {
        String value = stack.getOrCreateTag().getString("Age");
        if (value.isBlank()) value = stack.getItem().toString();
        for (TechAge age : TechAge.values()) {
            if (value.toLowerCase(Locale.ROOT).contains(age.key()) && age != TechAge.SCRAP) {
                unlock(player, age);
                return;
            }
        }
        unlock(player, TechAge.STEAM);
    }

    private Progression() {}
}
