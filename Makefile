export UID := $(shell id -u)
export GID := $(shell id -g)
export HTTP_PORT ?= 3400

COMPOSE := docker compose
EXEC := $(COMPOSE) exec php
PROD := docker compose -f compose.prod.yaml --env-file .env.prod.local

.DEFAULT_GOAL := help
.PHONY: help init up down restart php super-admin test prod-init prod-deploy prod-super-admin prod-logs prod-backup cs cs-check stan

help: ## Show available commands
	@grep -E '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk -F ':.*## ' '{printf "  make %-10s %s\n", $$1, $$2}'

init: ## Build, start, install dependencies and prepare the database
	$(COMPOSE) build --pull
	$(COMPOSE) up -d --wait
	$(EXEC) composer install --no-interaction
	$(EXEC) php bin/console doctrine:database:create --if-not-exists --no-interaction
	$(EXEC) php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
	@echo "Ready: http://localhost:$(HTTP_PORT)"

up: ## Start the containers
	$(COMPOSE) up -d --wait
	@echo "Ready: http://localhost:$(HTTP_PORT)"

down: ## Stop and remove the containers (database data is kept)
	$(COMPOSE) down --remove-orphans

restart: down up ## Recreate the containers

php: ## Open a bash shell in the PHP container
	$(EXEC) bash

super-admin: ## Create the super admin or reset their password (guided)
	$(COMPOSE) exec php php bin/console app:super-admin:create

test: ## Run the tests
	$(EXEC) php bin/phpunit

cs: ## Fix code style
	$(EXEC) vendor/bin/php-cs-fixer fix

cs-check: ## Check code style without changing files
	$(EXEC) vendor/bin/php-cs-fixer fix --dry-run --diff

stan: ## Run PHPStan
	$(EXEC) vendor/bin/phpstan analyse

prod-init: ## [server] Ask for the domain and generate the production secrets
	@sh docker/prod/init.sh

prod-deploy: ## [server] Build and start the current code, then update the database
	$(PROD) build --pull
	$(PROD) up -d --wait --remove-orphans
	$(PROD) ps

prod-super-admin: ## [server] Create the super admin or reset their password
	$(PROD) exec php php bin/console app:super-admin:create

prod-logs: ## [server] Follow the logs
	$(PROD) logs -f --tail 100

prod-backup: ## [server] Save the database and the photos in backups/
	@sh docker/prod/backup.sh
