# Package Deployment Script (Delegates to repack-deployment.ps1 for complete, clean build)
$script = Join-Path $PSScriptRoot "repack-deployment.ps1"
& $script
