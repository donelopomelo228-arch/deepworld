# Building DeepWorld Launcher for Windows

## Requirements

- Windows 10/11 x64;
- Node.js 22 LTS;
- Rust stable (MSVC target);
- Visual Studio Build Tools with Desktop development with C++;
- Microsoft Edge WebView2 Runtime.

## Build

```powershell
cd launcher
.\tools\BUILD_WINDOWS.ps1
```

NSIS/MSI bundles will be created under:

```text
launcher\src-tauri\target\release\bundle
```

Generate values for the website release form:

```powershell
python .\tools\release_info.py .\src-tauri\target\release\bundle\nsis\DeepWorld-Launcher_1.0.0_x64-setup.exe `
  --version 1.0.0 --platform windows-x64 --channel stable `
  --url https://cdn.deepworld.site/launcher/DeepWorld-Launcher_1.0.0_x64-setup.exe
```

Upload the installer to HTTPS storage, then add its URL, size and SHA-256 in `/pages/admin_launcher.php`.

For a public release, sign the Windows installer with an Authenticode certificate to avoid SmartScreen warnings.
