.DEFAULT_GOAL := help

# Each package (src/<Package>) is tested on its own, with its own vendor directory, as on the CI.
SHADCN        := src/ShadcnAdminUi
BOOTSTRAP     := src/BootstrapAdminUi
SHADCN_APP    := $(SHADCN)/tests/Functional/.application

SHADCN_PORT ?= 8001

.PHONY: help \
	shadcn-install shadcn-assets test-app-shadcn test-shadcn \
	bootstrap-install test-bootstrap \
	test-app-shadcn-stop

help: ## Show the available targets
	@grep -hE '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-20s\033[0m %s\n", $$1, $$2}'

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
