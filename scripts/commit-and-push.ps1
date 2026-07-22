param([string]$Message = '')

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot

try {
    if (-not (Get-Command git.exe -ErrorAction SilentlyContinue)) {
        throw 'Git is not installed or is not available in PATH.'
    }
    if (-not (Test-Path -LiteralPath (Join-Path $Root '.git') -PathType Container)) {
        throw 'This folder is not a Git working copy. Publish the project first.'
    }
    if (-not $Message) {
        $Message = Read-Host 'Enter a short commit message'
    }
    if (-not $Message.Trim()) {
        throw 'The commit message cannot be empty.'
    }

    Push-Location -LiteralPath $Root
    try {
        & git.exe add -A
        if ($LASTEXITCODE -ne 0) { throw 'Git add failed.' }

        $pending = & git.exe status --porcelain
        if ($LASTEXITCODE -ne 0) { throw 'Git status failed.' }

        if (-not $pending) {
            Write-Host 'There are no changes to upload.' -ForegroundColor Yellow
            exit 0
        }

        & git.exe commit -m $Message
        if ($LASTEXITCODE -ne 0) { throw 'Git commit failed.' }

        & git.exe push
        if ($LASTEXITCODE -ne 0) { throw 'Git push failed.' }

        Write-Host 'Changes were uploaded to GitHub.' -ForegroundColor Green
    }
    finally {
        Pop-Location
    }
}
catch {
    Write-Host $_.Exception.Message -ForegroundColor Red
    exit 1
}
