#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

fn main() {
    // Must run before WebKitGTK initializes — otherwise the window can
    // instantly die on Wayland / NVIDIA / dmabuf compositors.
    deepworld_launcher_lib::apply_linux_webview_env();
    deepworld_launcher_lib::run();
}
