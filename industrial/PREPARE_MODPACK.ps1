param(
    [Parameter(Mandatory=$false)][string]$Source,
    [Parameter(Mandatory=$false)][string]$InstancePath,
    [string]$Version = '0.1.0-alpha',
    [string]$BaseUrl = 'https://cdn.deepworld.site/modpacks/industrial/0.1.0-alpha',
    [switch]$ResolveDownloads,
    [switch]$Strict
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $MyInvocation.MyCommand.Path

if (Get-Command py.exe -ErrorAction SilentlyContinue) {
    $PythonExe = 'py.exe'
    $PythonPrefix = @('-3')
}
elseif (Get-Command python.exe -ErrorAction SilentlyContinue) {
    $PythonExe = 'python.exe'
    $PythonPrefix = @()
}
else {
    Write-Host 'Python 3 was not found. Install it from python.org and enable Add Python to PATH.' -ForegroundColor Red
    exit 2
}

function Invoke-DeepWorldPython {
    param([Parameter(ValueFromRemainingArguments=$true)][string[]]$Arguments)
    & $script:PythonExe @script:PythonPrefix @Arguments
}

if ([string]::IsNullOrWhiteSpace($Source)) {
    $Source = Read-Host 'Enter a ZIP path, folder path, or public HTTPS URL'
}

if ($Source -match '^https://') {
    Write-Host 'Downloading the modpack archive...' -ForegroundColor Cyan
    $DownloadDir = Join-Path $Root 'build\downloads'
    $DownloadOutput = Invoke-DeepWorldPython (Join-Path $Root 'tools\download_source.py') $Source '--output' $DownloadDir
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
    $Source = ($DownloadOutput | Select-Object -Last 1).Trim()
}

if (-not (Test-Path -LiteralPath $Source)) {
    Write-Host "The file or folder was not found: $Source" -ForegroundColor Red
    exit 2
}

$Build = Join-Path $Root 'build\imported'
$ImportArgs = @(
    (Join-Path $Root 'tools\import_modpack.py'),
    $Source,
    '--output', $Build,
    '--slug', 'deepworld-industrial',
    '--name', 'DeepWorld Industrial',
    '--version', $Version,
    '--minecraft', '1.20.1',
    '--loader', 'forge',
    '--loader-version', '47.4.10'
)
if ($ResolveDownloads) { $ImportArgs += '--resolve-downloads' }
if ($Strict) { $ImportArgs += '--strict' }

Write-Host ''
Write-Host '[1/3] Importing and checking the modpack...' -ForegroundColor Cyan
Invoke-DeepWorldPython @ImportArgs
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$Audit = Join-Path $Build 'reports\AUDIT.md'
Write-Host "Audit report created: $Audit" -ForegroundColor Green

if ([string]::IsNullOrWhiteSpace($InstancePath)) {
    Write-Host ''
    Write-Host 'Import complete. Run this script again with -InstancePath to create a complete launch profile.' -ForegroundColor Yellow
    Write-Host 'InstancePath must point to a Minecraft instance that already starts successfully in Prism or CurseForge.' -ForegroundColor Yellow
    Start-Process explorer.exe (Split-Path -Parent $Audit)
    exit 0
}

if (-not (Test-Path -LiteralPath $InstancePath)) {
    Write-Host "The working Minecraft instance was not found: $InstancePath" -ForegroundColor Red
    exit 2
}

$Runtime = Join-Path $Build 'runtime-windows-x64'
$LaunchProfile = Join-Path $Build 'launch-profile.windows-x64.json'
Write-Host ''
Write-Host '[2/3] Extracting the working Forge launch profile...' -ForegroundColor Cyan
Invoke-DeepWorldPython (Join-Path $Root 'tools\extract_launch_profile.py') $InstancePath `
    '--platform' 'windows' '--arch' 'x64' '--output' $LaunchProfile '--copy-runtime-to' $Runtime
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

$Release = Join-Path $Root "build\release-$Version"
Write-Host ''
Write-Host '[3/3] Building the launcher manifest and CDN directory...' -ForegroundColor Cyan
Invoke-DeepWorldPython (Join-Path $Root 'tools\build_release.py') `
    '--client' (Join-Path $Build 'client') `
    '--runtime' $Runtime `
    '--import-profile' (Join-Path $Build 'import-profile.json') `
    '--launch-profile' $LaunchProfile `
    '--base-url' $BaseUrl `
    '--output' $Release `
    '--strict'
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

Write-Host ''
Write-Host 'Modpack release created successfully.' -ForegroundColor Green
Write-Host "CDN directory: $Release"
Write-Host "Website manifest: $(Join-Path $Release 'manifest.json')"
Start-Process explorer.exe $Release
