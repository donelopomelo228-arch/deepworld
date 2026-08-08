package net.deepworld.tech.api;

/** Industrial progression ages. Unlocks flow through research / blueprints / quests. */
public enum TechAge {
    SCRAP(0, "scrap"),
    STEAM(1, "steam"),
    POWER(2, "power"),
    DIGITAL(3, "digital"),
    HEAVY(4, "heavy"),
    SINGULARITY(5, "singularity");

    private final int index;
    private final String key;

    TechAge(int index, String key) {
        this.index = index;
        this.key = key;
    }

    public int index() {
        return index;
    }

    public String key() {
        return key;
    }

    public boolean atLeast(TechAge other) {
        return this.index >= other.index;
    }
}
