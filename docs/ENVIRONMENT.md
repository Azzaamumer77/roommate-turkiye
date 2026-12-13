# Development Environment

| Item | Value |
|---|---|
| PHP | 8.5.13 at `%USERPROFILE%\tools\php85` (global PATH unchanged) |
| Composer | `%USERPROFILE%\.config\herd-lite\bin\composer.phar` |
| Framework | Laravel 13, Inertia 3, React 19, Pest 5 |
| MySQL | 8.4, own instance on port 3308 |
| Databases | `roommate_turkiye` (development), `roommate_turkiye_test` (wiped by every test run) |

In PowerShell run `. .\scripts\env.ps1` to use PHP 8.5 in that window.

PHP 8.5 needs a newer Visual C++ runtime than this machine had. `vcruntime140.dll`, `vcruntime140_1.dll` and `msvcp140.dll` (signed by Microsoft, copied from the Edge installation) were placed inside the `php85` folder only. Installing the current Visual C++ Redistributable is the cleaner fix; then delete those three files.

## Data setup
```
php artisan migrate --seed          # includes reference data
php artisan reference:import        # re-run the reference import
php artisan db:seed --class=SampleDataSeeder   # labelled sample listings; refuses in production
```
