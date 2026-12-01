# ==============================================================================
# Installs local Git hooks for master branch protection & DevSecOps guardrails
# ==============================================================================

$gitDir = Join-Path $PSScriptRoot "..\..\.git"
$hooksDir = Join-Path $gitDir "hooks"

if (!(Test-Path $hooksDir)) {
    New-Item -ItemType Directory -Path $hooksDir -Force | Out-Null
}

$hooks = @("pre-push", "pre-commit")

foreach ($hook in $hooks) {
    $src = Join-Path $PSScriptRoot $hook
    $dest = Join-Path $hooksDir $hook
    if (Test-Path $src) {
        if (Test-Path $dest) {
            Set-ItemProperty -Path $dest -Name IsReadOnly -Value $false -ErrorAction SilentlyContinue
            Remove-Item -Path $dest -Force -ErrorAction SilentlyContinue
        }
        Copy-Item -Path $src -Destination $dest -Force
        Write-Host "Installed Git hook: $hook -> $dest" -ForegroundColor Green
    }
}

Write-Host "Git branch protection guardrails successfully installed!" -ForegroundColor Cyan

