#!/usr/bin/env bash
set -euo pipefail

echo "🚀 [SM68] Atualizando código via GitHub..."
git pull origin main

echo "🐳 [SM68] Reconstruindo e reiniciando containers..."
docker compose up -d --build

echo "🗄️ [SM68] Executando migrations..."
docker compose exec -T sm68_app php artisan migrate --force

echo "⚡ [SM68] Otimizando caches do Laravel..."
docker compose exec -T sm68_app php artisan optimize
docker compose exec -T sm68_app php artisan queue:restart

echo "✅ [SM68] Deploy concluído com sucesso!"
