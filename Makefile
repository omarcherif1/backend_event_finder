# EventFinder API — Makefile
# Requires: PHP 8.2+, Composer, PostgreSQL 14+, make
# On Windows: install make via Chocolatey (choco install make)
#             or use Git Bash / WSL2

.PHONY: setup test test-coverage horizon fresh clear queue logs

## Install dependencies, run migrations and seed the database
setup:
	composer install --no-interaction
	php artisan key:generate --ansi
	php artisan storage:link
	php artisan migrate --force
	php artisan db:seed --force

## Run the full test suite
## Requires the eventfinder_test database to exist:
##   createdb -U postgres eventfinder_test
##   psql -U postgres -d eventfinder_test -f database/sql/enable_postgis.sql
test:
	php artisan test --parallel

## Run tests with code coverage (requires Xdebug or PCOV)
test-coverage:
	php artisan test --coverage --min=80

## Start Laravel Horizon queue dashboard (Linux/WSL2 only — requires Redis)
horizon:
	php artisan horizon

## Fresh database: drop all tables, re-migrate and re-seed
fresh:
	php artisan migrate:fresh --seed --force

## Clear all caches
clear:
	php artisan config:clear
	php artisan cache:clear
	php artisan route:clear
	php artisan view:clear
	php artisan event:clear

## Start the queue worker (alternative to Horizon, works on Windows)
queue:
	php artisan queue:work --queue=notifications,events,default --tries=3

## Start the development server
serve:
	php artisan serve --host=0.0.0.0 --port=8000

## Tail Laravel logs
logs:
	tail -f storage/logs/laravel.log
