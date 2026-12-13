# Selects PHP 8.5 for the current PowerShell window only. Usage:  . .\scripts\env.ps1
$php = "$env:USERPROFILE\tools\php85"
if (-not (Test-Path "$php\php.exe")) { Write-Error "PHP 8.5 not found in $php"; return }
$env:PATH = "$php;$env:PATH"

function composer { php "$env:USERPROFILE\.config\herd-lite\bin\composer.phar" @args }

php -r "echo 'PHP ', PHP_VERSION, ' active in this window', PHP_EOL;"
