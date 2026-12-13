@echo off
REM Alochok — Windows local update script.
REM Double-click this file in the project folder to pull the latest
REM code from GitHub and apply any new dependencies / migrations.
REM Your .env, vendor, node_modules and storage files are NOT touched
REM by git pull (they are gitignored), so your local setup stays safe.
REM
REM NOTE (fixed 11 Dec 2026): do NOT use
REM   php artisan db:seed --class=A --class=B --class=C
REM --class takes only ONE value, so only the LAST seeder ran
REM (PremiumPlanSeeder and BlogSeeder were silently skipped, and the
REM admin user was never created). `migrate --seed` runs DatabaseSeeder,
REM which calls all six seeders — districts, admin user, sample
REM speakers, premium plans, sample blog posts, 20 prospects — and
REM every seeder is safe to run again (firstOrCreate / updateOrCreate).
cd /d %~dp0
echo Updating Alochok from GitHub...
git pull origin main
echo.
echo Installing PHP dependencies...
call composer install
echo.
echo Running new database migrations + seeding (safe to run again)...
call php artisan migrate --seed
echo.
echo Creating the public storage link (speaker photos need it to show)...
call php artisan storage:link
echo.
echo Building frontend assets...
call npm run build
echo.
echo Done! Start the site with: php artisan serve
echo For booking reminders, also keep this running in another terminal: php artisan schedule:work
pause
