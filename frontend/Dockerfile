# Multi-stage build para frontend
# Stage 1: Build
FROM node:20-alpine as builder

WORKDIR /app

# Copiar package files
COPY package.json pnpm-lock.yaml ./

# Instalar dependencias
RUN npm install -g pnpm && pnpm install --no-frozen-lockfile

# Build arg para la URL del backend (default: localhost)
ARG VITE_API_URL=http://localhost:3000

# Copiar código fuente
COPY . .

# Buildear con VITE_API_URL disponible para Vite
RUN VITE_API_URL=${VITE_API_URL} pnpm run build

# Stage 2: Serve
FROM node:20-alpine

WORKDIR /app

# Instalar serve: servidor Node.js con SPA fallback nativo
RUN npm install -g serve

# Copiar dist del stage anterior
COPY --from=builder /app/dist ./dist

# Ejecutar sin privilegios (usuario `node` de la imagen oficial).
USER node

# Exponer puerto
EXPOSE 5173

HEALTHCHECK --interval=30s --timeout=3s --start-period=10s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:5173/ || exit 1

# Servir con fallback automático a index.html
CMD ["serve", "-s", "dist", "-l", "5173"]
