$env:Path = "$env:USERPROFILE\.config\herd-lite\bin;" + $env:Path
Set-Location $PSScriptRoot
composer run dev