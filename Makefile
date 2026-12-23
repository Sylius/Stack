.DEFAULT_GOAL := help

# Each package (src/<Package>) is tested on its own, with its own vendor directory, as on the CI.
SHADCN        := src/ShadcnAdminUi
BOOTSTRAP     := src/BootstrapAdminUi
SHADCN_APP    := $(SHADCN)/tests/Functional/.application

SHADCN_PORT ?= 8001

.PHONY: help \
	up down reset test \
	shadcn-install shadcn-assets test-app-shadcn test-shadcn \
	bootstrap-install test-bootstrap \
	test-app-shadcn-stop

# The Symfony CLI exposes the database of the Docker Compose stack to the console (DATABASE_URL).
CONSOLE := symfony console

help: ## Show the available targets
	@grep -hE '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-20s\033[0m %s\n", $$1, $$2}'

## Demo application

up: ## Install the dependencies, start the database, create it with the fixtures on the first run, and serve the demo application
	composer install --no-interaction
	docker compose up -d
	@echo "Waiting for the database..."
	@for i in $$(seq 1 30); do $(CONSOLE) dbal:run-sql -q 'SELECT 1' >/dev/null 2>&1 && exit 0; sleep 1; done; \
		echo "The database is not reachable." >&2; exit 1
	@if $(CONSOLE) dbal:run-sql -q 'SELECT 1 FROM "user" LIMIT 1' >/dev/null 2>&1; then \
		if ! $(CONSOLE) doctrine:schema:validate --skip-mapping -q >/dev/null 2>&1; then \
			echo "The database schema is outdated (the entities changed since it was created): run \"make reset\" to recreate it." >&2; \
			exit 1; \
		fi; \
		echo "Database already set up, keeping its data (run \"make reset\" to start over)."; \
	else \
		$(CONSOLE) doctrine:schema:create --no-interaction && \
		$(CONSOLE) doctrine:fixtures:load --no-interaction; \
	fi
	symfony serve -d
	@echo "Demo application: run \"symfony open:local --path=/admin\" (login: admin@example.com / admin)"

down: ## Stop the demo application and its database (the data is kept)
	-symfony server:stop
	docker compose stop

reset: ## Recreate the database of the demo application and load the fixtures again (its data is lost)
	$(CONSOLE) doctrine:schema:drop --force --full-database --no-interaction
	$(CONSOLE) doctrine:schema:create --no-interaction
	$(CONSOLE) doctrine:fixtures:load --no-interaction

test: ## Run the tests of the demo application and of the AdminUi, TwigExtra, TwigHooks and UiTranslations packages, as the CI does
	@if grep -q 'SyliusShadcnAdminUiBundle' config/bundles.php; then \
		echo "The demo application uses ShadcnAdminUi, but its tests expect BootstrapAdminUi: run \"bin/switch-admin-ui bootstrap\" first." >&2; \
		exit 1; \
	fi
	@$(CONSOLE) dbal:run-sql -q 'SELECT 1' >/dev/null 2>&1 || { echo "The database is not reachable: run \"make up\" first." >&2; exit 1; }
	symfony run vendor/bin/phpunit
	APP_LOCALE=fr symfony run vendor/bin/phpunit --testsuite=TranslationsTestSuite

## ShadcnAdminUi

shadcn-install: ## Install the dependencies of the ShadcnAdminUi package
	cd $(SHADCN) && composer update --no-interaction --no-scripts

shadcn-assets: ## Install the importmap packages and build the Tailwind stylesheet of the ShadcnAdminUi test application
	php $(SHADCN_APP)/bin/console importmap:install
	php $(SHADCN_APP)/bin/console tailwind:build

test-app-shadcn: shadcn-install shadcn-assets ## Reset the SQLite database with sample books and serve the ShadcnAdminUi test application (admin / admin)
	php $(SHADCN_APP)/bin/console doctrine:schema:drop --force --no-interaction
	php $(SHADCN_APP)/bin/console doctrine:schema:create --no-interaction
	php $(SHADCN_APP)/bin/console app:load-books --no-interaction
	symfony serve -d --no-tls --dir=$(SHADCN_APP) --port=$(SHADCN_PORT)
	@echo "ShadcnAdminUi test application: http://127.0.0.1:$(SHADCN_PORT)/admin/books (login: admin / admin)"

test-app-shadcn-stop: ## Stop the server of the ShadcnAdminUi test application
	symfony server:stop --dir=$(SHADCN_APP)

test-shadcn: shadcn-install shadcn-assets ## Run the ShadcnAdminUi test suite
	cd $(SHADCN) && vendor/bin/phpunit

## BootstrapAdminUi

bootstrap-install: ## Install the dependencies of the BootstrapAdminUi package
	cd $(BOOTSTRAP) && composer update --no-interaction --no-scripts

test-bootstrap: bootstrap-install ## Run the BootstrapAdminUi test suite
	cd $(BOOTSTRAP) && vendor/bin/phpunit
