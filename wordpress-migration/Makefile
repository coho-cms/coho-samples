# The practice site, from start to finish. `make up`, then open http://localhost:8088.

COMPOSE := docker compose -f fixture/compose.yaml $(COMPOSE_EXTRA)
# A command runs as the web server's user, and at the address the database holds.
RUN     := $(COMPOSE) exec -T -u www-data -e SPALL_HOME=https://spallravel.example wordpress
SPALL   := $(RUN) wp --require=/fixture/seeder/command.php spall
AUDIT   := $(RUN) wp --require=/audit/coho-audit.php coho audit
DB      := $(COMPOSE) exec -T db
DIST    := fixture/dist

.PHONY: help up reset stop down dump audit item test repeat content facts

help: ## what each of these does
	@grep -hE '^[a-z]+:.*##' $(MAKEFILE_LIST) | sed -E 's/:[^#]*## /\t/' | expand -t 12

up: ## start the site, and seed it if it is new
	$(COMPOSE) up -d --build --wait
	@if $(RUN) wp core is-installed 2>/dev/null; then \
	  echo "The site is here already. 'make reset' builds it again."; \
	else \
	  $(MAKE) --no-print-directory reset; \
	fi

reset: ## empty the database and the uploads, and seed them again
	@$(DB) mariadb -uroot -ppractice-only -e 'DROP DATABASE IF EXISTS spallravel; CREATE DATABASE spallravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
	@$(COMPOSE) exec -T wordpress sh -c 'cd wp-content/uploads && find . -mindepth 1 -delete && chown www-data:www-data .'
	@$(RUN) /fixture/build.sh

stop: ## stop the site, and keep it
	$(COMPOSE) stop

down: ## remove the site, its database, and its uploads
	$(COMPOSE) down -v

audit: ## count what is on the site
	@$(AUDIT)

item: ## one item's rows: make item KEY=post-clay-pipe
	@$(SPALL) item $(KEY)

dump: ## write the database and the uploads to fixture/dist
	@mkdir -p $(DIST)
	@$(DB) mariadb-dump -uroot -ppractice-only --skip-dump-date --single-transaction spallravel | gzip -n > $(DIST)/spallravel.sql.gz
	@$(COMPOSE) exec -T wordpress tar -C wp-content -cz uploads > $(DIST)/uploads.tar.gz
	@ls -lh $(DIST)/*.gz

facts:
	@mkdir -p $(DIST)
	@$(SPALL) keys > $(DIST)/keys.json & \
	 $(SPALL) test --format=json > $(DIST)/tests.json & \
	 $(SPALL) item post-elm-street post-roundabout post-civil-works > $(DIST)/shared.json & \
	 $(AUDIT) --format=json > $(DIST)/audit.json & \
	 wait

content: facts ## write fixture/CONTENT.md, and the audit the tests expect
	@uv run -q tools/fixture.py content $(DIST)
	@cp $(DIST)/audit.json fixture/expected-audit.json

test: facts ## check the site against the manifest, the patterns, and the expected audit
	@uv run -q tools/fixture.py check $(DIST)
	@diff -u fixture/expected-audit.json $(DIST)/audit.json && echo "The audit is the one we expect."

repeat: ## seed again, and check that every table comes out the same
	@mkdir -p $(DIST)
	@$(SPALL) print > $(DIST)/first.txt
	@$(MAKE) --no-print-directory reset
	@$(SPALL) print > $(DIST)/second.txt
	@diff $(DIST)/first.txt $(DIST)/second.txt && echo "Two builds, one site."
