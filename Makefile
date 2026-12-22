# Makefile raíz · MultiCatálogo (Practica07)
#
# Orquestación de alto nivel sobre Docker Compose.
# Cada proyecto (backend/, frontend/) tiene su propio Makefile; aquí se delega.
#
#   make help            lista los targets
#   make up              levanta el stack endurecido (sin puertos de datos)
#   make db-migrate      aplica las migraciones dentro del contenedor
#   make db-reset        borra y recrea la base, luego aplica todo
#   make db-status       muestra tablas y conteos (verificación rápida)
#   make certs           genera certificados TLS locales para el perfil staging
#
# Credenciales: viven en .env (ver .env.example), nunca en este archivo.

SHELL := /bin/bash
.DEFAULT_GOAL := help

# ── Configuración ─────────────────────────────────────────────────────────────
# .env no se versiona; si existe, sus variables alimentan el Makefile.
-include .env
export

COMPOSE     := docker compose
COMPOSE_DEV := $(COMPOSE) -f docker-compose.yml -f docker-compose.dev.yml

DB_HOST     ?= localhost
DB_PORT     ?= 5433
DB_USER     ?= $(or $(POSTGRES_USER),multicatalogo)
DB_PASSWORD ?= $(POSTGRES_PASSWORD)
DB_NAME     ?= $(or $(POSTGRES_DB),multicatalogo)
TEST_DB_NAME ?= multicatalogo_test
DB_URL      ?= postgres://$(DB_USER):$(DB_PASSWORD)@$(DB_HOST):$(DB_PORT)/$(DB_NAME)?sslmode=disable
TEST_DB_URL ?= postgres://$(DB_USER):$(DB_PASSWORD)@$(DB_HOST):$(DB_PORT)/$(TEST_DB_NAME)?sslmode=disable

PSQL       := $(COMPOSE) exec -T postgres psql -U $(DB_USER) -d $(DB_NAME)
PSQL_ADMIN := $(COMPOSE) exec -T postgres psql -U $(DB_USER) -d postgres
MIGRATIONS_DIR := database/migrations

.PHONY: help up up-infra down ps logs db-up db-migrate db-reset db-psql db-status db-demo db-test \
        backend-test test-backend frontend-lint verify certs clean-volumes

help:
	@echo "MultiCatálogo · targets disponibles:"
	@echo ""
	@echo "  infra"
	@echo "    up              docker compose up -d --build (stack endurecido)"
	@echo "    up-infra        sólo postgres + redis"
	@echo "    down            docker compose down"
	@echo "    ps              estado de los contenedores"
	@echo "    logs            sigue los logs de todos los servicios"
	@echo "    certs           genera certs/cert.pem y certs/key.pem (perfil staging)"
	@echo ""
	@echo "  base de datos (dentro del contenedor, sin exponer puertos)"
	@echo "    db-up           levanta postgres y espera a que esté healthy"
	@echo "    db-migrate      aplica $(MIGRATIONS_DIR)/*.sql en orden"
	@echo "    db-reset        DESTRUCTIVO: borra la base y la reconstruye"
	@echo "    db-psql         shell psql contra la base de desarrollo"
	@echo "    db-status       tablas + conteos del seed"
	@echo "    db-test         crea $(TEST_DB_NAME) + migraciones para los tests"
	@echo ""
	@echo "  calidad"
	@echo "    verify          vet + build + tests (con DB de test) + lint + typecheck"
	@echo ""
	@echo "  danger"
	@echo "    clean-volumes   DESTRUCTIVO: borra los volúmenes de Docker"

# ── Infra ────────────────────────────────────────────────────────────────────
up:
	$(COMPOSE) up -d --build

up-infra:
	$(COMPOSE) up -d --build postgres redis

down:
	$(COMPOSE) down

ps:
	$(COMPOSE) ps -a

logs:
	$(COMPOSE) logs -f

# ── Base de datos ────────────────────────────────────────────────────────────
db-up: up-infra
	@echo "→ esperando a que Postgres acepte conexiones..."
	@for i in $$(seq 1 60); do \
		if $(COMPOSE) exec -T postgres pg_isready -U $(DB_USER) -d $(DB_NAME) >/dev/null 2>&1; then \
			echo "→ Postgres listo"; exit 0; \
		fi; \
		sleep 1; \
	done; \
	echo "✗ Postgres no respondió en 60s. Revisa: docker compose logs postgres"; exit 1

# Aplica cada migración en orden alfabético. ON_ERROR_STOP=1 para que un error
# en un archivo aborte en vez de dejar la base a medias.
db-migrate: db-up
	@for f in $(MIGRATIONS_DIR)/*.sql; do \
		echo "→ aplicando $$f"; \
		$(PSQL) -v ON_ERROR_STOP=1 -q < "$$f" || exit 1; \
	done
	@echo "→ migraciones aplicadas"

db-reset: db-up
	@echo "⚠  DESTRUCTIVO: se borra la base '$(DB_NAME)'"
	@$(PSQL_ADMIN) -v ON_ERROR_STOP=1 -q \
		-c "SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname='$(DB_NAME)' AND pid <> pg_backend_pid();" \
		-c "DROP DATABASE IF EXISTS $(DB_NAME);" \
		-c "CREATE DATABASE $(DB_NAME);"
	@$(MAKE) --no-print-directory db-migrate

db-psql: db-up
	$(COMPOSE) exec postgres psql -U $(DB_USER) -d $(DB_NAME)

# Datos de demostración: red de 3 niveles, catálogo amplio y ~90 pedidos en
# 120 días con su ledger. Idempotente (borra lo que creó antes).
db-demo: db-up
	@$(PSQL) -v ON_ERROR_STOP=1 < database/seeds/demo_data.sql

db-status: db-up
	@$(PSQL) -c "\dt" \
		-c "SELECT (SELECT count(*) FROM usuarios) AS usuarios, \
		    (SELECT count(*) FROM productos) AS productos, \
		    (SELECT count(*) FROM referidos) AS referidos, \
		    (SELECT count(*) FROM pedidos) AS pedidos, \
		    (SELECT count(*) FROM comisiones) AS comisiones;"

# db-test crea una base separada para los tests que pegan contra PostgreSQL y
# le aplica las migraciones. Motivo: los tests de integración insertan usuarios
# y nodos de referidos; si corrieran contra la base de desarrollo dejarían
# basura entre sesiones.
db-test: db-up
	@if ! $(PSQL_ADMIN) -tAc "SELECT 1 FROM pg_database WHERE datname='$(TEST_DB_NAME)'" | grep -q 1; then \
		$(PSQL_ADMIN) -v ON_ERROR_STOP=1 -q -c "CREATE DATABASE $(TEST_DB_NAME)"; \
	fi
	@for f in $(MIGRATIONS_DIR)/*.sql; do \
		echo "→ aplicando $$f en $(TEST_DB_NAME)"; \
		$(COMPOSE) exec -T postgres psql -U $(DB_USER) -d $(TEST_DB_NAME) -v ON_ERROR_STOP=1 -q < "$$f" || exit 1; \
	done
	@echo "→ base de test lista"

# ── Calidad ──────────────────────────────────────────────────────────────────
backend-test:
	@$(MAKE) -C backend vet build test

# test-backend apunta los tests de integración a la base de test. Los tests
# corren en el host, así que usa el overlay de desarrollo, que publica
# Postgres sólo en 127.0.0.1:5433.
test-backend: db-test
	@$(COMPOSE_DEV) up -d postgres redis >/dev/null
	@TEST_DATABASE_URL="$(TEST_DB_URL)" $(MAKE) -C backend test

frontend-lint:
	@$(MAKE) -C frontend lint typecheck

verify: test-backend frontend-lint
	@$(MAKE) -C backend vet build
	@echo "→ todo verde"

# ── TLS local ────────────────────────────────────────────────────────────────
# Los certificados NO se versionan (certs/ está en .gitignore).
certs:
	@mkdir -p certs
	openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
		-keyout certs/key.pem -out certs/cert.pem \
		-subj "/CN=localhost" \
		-addext "subjectAltName=DNS:localhost,IP:127.0.0.1"
	@echo "→ certs/cert.pem y certs/key.pem generados"

# ── Peligro ──────────────────────────────────────────────────────────────────
clean-volumes:
	@echo "⚠  DESTRUCTIVO: se borran multicatalogo_pgdata y multicatalogo_redisdata"
	$(COMPOSE) down -v
