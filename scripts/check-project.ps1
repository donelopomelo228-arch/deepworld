Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot

Write-Host 'DeepWorld project checks' -ForegroundColor Cyan

if (Get-Command php.exe -ErrorAction SilentlyContinue) {
    Get-ChildItem (Join-Path $Root 'website\public_html') -Recurse -Filter '*.php' | ForEach-Object {
        & php.exe -l $_.FullName | Out-Host
        if ($LASTEXITCODE -ne 0) { throw "PHP syntax failed: $($_.FullName)" }
    }
}
else {
    Write-Warning 'PHP was not found. PHP syntax checks were skipped.'
}

if (Get-Command node.exe -ErrorAction SilentlyContinue) {
    & node.exe --check (Join-Path $Root 'website\public_html\script.js')
    if ($LASTEXITCODE -ne 0) { throw 'Website JavaScript check failed.' }
}
else {
    Write-Warning 'Node.js was not found. JavaScript checks were skipped.'
}

$PythonCommand = $null
$PythonArgs = @()
if (Get-Command py.exe -ErrorAction SilentlyContinue) {
    $PythonCommand = 'py.exe'
    $PythonArgs = @('-3')
}
elseif (Get-Command python.exe -ErrorAction SilentlyContinue) {
    $PythonCommand = 'python.exe'
}

if ($PythonCommand) {
    Push-Location (Join-Path $Root 'industrial')
    try {
        & $PythonCommand @PythonArgs -m unittest discover -s tests -v
        if ($LASTEXITCODE -ne 0) { throw 'Industrial tests failed.' }
    }
    finally {
        Pop-Location
    }

    & $PythonCommand @PythonArgs (Join-Path $Root 'scripts\check_repository.py')
    if ($LASTEXITCODE -ne 0) { throw 'Repository consistency checks failed.' }
}
else {
    Write-Warning 'Python was not found. Industrial tests were skipped.'
}

Write-Host 'All available checks completed.' -ForegroundColor Green
