# syntax=docker/dockerfile:1
# ─────────────────────────────────────────────────────────────────────────────
# MultiCatálogo · backend Go/Fiber · build multi-etapa sin root
#
# Contexto de build = raíz del repositorio:
#   docker build -f backend/Dockerfile -t multicatalogo-backend .
# (docker compose lo hace automáticamente: build.context: .)
# ─────────────────────────────────────────────────────────────────────────────

# ── Etapa 1: compilación ─────────────────────────────────────────────────────
FROM golang:1.26-alpine AS builder

WORKDIR /src

# Sólo los manifiestos primero: aprovecha la caché de capas de Docker.
COPY backend/go.mod backend/go.sum ./
RUN go mod download

# Código + migraciones SQL (necesarias en runtime si APP_ENV=production).
COPY backend/ ./
COPY database/migrations ./database/migrations

# Binario estático, sin símbolos ni rutas locales.
RUN CGO_ENABLED=0 GOOS=linux go build -trimpath -ldflags="-s -w" -o /out/server .

# ── Etapa 2: runtime mínimo ──────────────────────────────────────────────────
FROM alpine:3.22 AS runtime

# ca-certificates: TLS hacia servicios externos. tzdata: logs con hora local.
# wget (busybox) se usa en el HEALTHCHECK.
RUN apk add --no-cache ca-certificates tzdata \
    && addgroup -S app \
    && adduser -S -G app -h /app app

WORKDIR /app

COPY --from=builder /out/server ./server
COPY --from=builder /src/database/migrations ./database/migrations
# Plantilla de variables (NO contiene secretos reales).
COPY --from=builder /src/.env.example ./.env.example

# Ejecución sin privilegios: usuario/grupo del sistema `app`.
USER app

EXPOSE 3000

HEALTHCHECK --interval=30s --timeout=3s --start-period=15s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:3000/api/health || exit 1

ENTRYPOINT ["./server"]
