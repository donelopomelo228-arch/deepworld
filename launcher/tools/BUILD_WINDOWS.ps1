Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)

Write-Host 'DeepWorld Launcher: checking the build environment' -ForegroundColor Cyan
& node.exe --version
& npm.cmd --version
& rustc.exe --version
& cargo.exe --version

& npm.cmd ci
if ($LASTEXITCODE -ne 0) { throw 'npm ci failed.' }
& npm.cmd run check
if ($LASTEXITCODE -ne 0) { throw 'TypeScript checks failed.' }
& npm.cmd run build
if ($LASTEXITCODE -ne 0) { throw 'Web build failed.' }
& npm.cmd run desktop:build
if ($LASTEXITCODE -ne 0) { throw 'Tauri desktop build failed.' }

Write-Host ''
Write-Host 'Installers are available in src-tauri\target\release\bundle' -ForegroundColor Green
Get-ChildItem -Path 'src-tauri\target\release\bundle' -Recurse -File | Select-Object FullName, Length
