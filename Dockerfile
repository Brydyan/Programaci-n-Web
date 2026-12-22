# syntax=docker/dockerfile:1
# ─────────────────────────────────────────────────────────────────────────────
# MultiCatálogo · imagen "todo en uno" (API Go + SPA compilada)
# Usada por heroku.yml. Para el despliegue con Compose se usa
# backend/Dockerfile (sólo API) + frontend/Dockerfile.
# ─────────────────────────────────────────────────────────────────────────────

# ── Etapa 1: build del frontend ──────────────────────────────────────────────
FROM node:20-alpine AS frontend-build
WORKDIR /app/frontend
COPY frontend/package.json frontend/pnpm-lock.yaml ./
RUN npm install -g pnpm && pnpm install --frozen-lockfile
COPY frontend/ .
ARG VITE_API_URL=https://brydyan.me
RUN VITE_API_URL=$VITE_API_URL pnpm build

# ── Etapa 2: build del backend ───────────────────────────────────────────────
FROM golang:1.26-alpine AS backend-build
WORKDIR /app
COPY backend/go.mod backend/go.sum ./
RUN go mod download
COPY backend/ .
COPY database/migrations ./database/migrations
RUN CGO_ENABLED=0 GOOS=linux go build -trimpath -ldflags="-s -w" -o main .

# ── Etapa 3: runtime sin root ────────────────────────────────────────────────
FROM alpine:3.22 AS runtime
RUN apk add --no-cache ca-certificates tzdata \
    && addgroup -S app \
    && adduser -S -G app -h /app app
WORKDIR /app
COPY --from=backend-build /app/main .
COPY --from=backend-build /app/database/migrations ./database/migrations
COPY --from=frontend-build /app/frontend/dist ./frontend/dist
USER app
EXPOSE 3000
HEALTHCHECK --interval=30s --timeout=3s --start-period=15s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:3000/api/health || exit 1
CMD ["./main"]
