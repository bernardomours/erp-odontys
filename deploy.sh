#!/usr/bin/env bash
#
# Deploy do ERP Odontys (Hostinger, via SSH).
#
#   cd ~/domains/SEU-DOMINIO/public_html && ./deploy.sh
#
# Faz na ordem certa o que `git pull` sozinho não faz: instala dependências novas,
# roda as migrations, recompila os assets e refaz os caches. E tira o site do ar
# durante a janela, para ninguém pegar o sistema em estado misto.
#
# `set -e`: qualquer passo que falhar interrompe o deploy. É de propósito — um
# `composer install` que falha e segue adiante deixa o site no ar quebrado, que é
# pior que deixá-lo em manutenção.
set -euo pipefail

BRANCH="${1:-main}"
BACKUP_DIR="$HOME/backups"

echo "==> Deploy da branch '$BRANCH'"

# ---------------------------------------------------------------- 1. Backup
# Antes de qualquer migration. O banco tem prontuário: migration com erro em cima
# de dado real, sem backup, não tem volta. É o passo mais importante do script.
mkdir -p "$BACKUP_DIR"

DB_NAME=$(grep -E '^DB_DATABASE=' .env | cut -d '=' -f2- | tr -d '"'"'"' ')
DB_USER=$(grep -E '^DB_USERNAME=' .env | cut -d '=' -f2- | tr -d '"'"'"' ')
DB_PASS=$(grep -E '^DB_PASSWORD=' .env | cut -d '=' -f2- | tr -d '"'"'"' ')
DB_HOST=$(grep -E '^DB_HOST=' .env | cut -d '=' -f2- | tr -d '"'"'"' ')

BACKUP_FILE="$BACKUP_DIR/${DB_NAME}-$(date +%Y%m%d-%H%M%S).sql.gz"

echo "==> Backup do banco em $BACKUP_FILE"
mysqldump --host="${DB_HOST:-localhost}" --user="$DB_USER" --password="$DB_PASS" \
    --single-transaction --quick "$DB_NAME" | gzip > "$BACKUP_FILE"

# Guarda os 10 últimos e descarta o resto, pra não encher a cota do plano.
ls -1t "$BACKUP_DIR"/*.sql.gz 2>/dev/null | tail -n +11 | xargs -r rm --

# ---------------------------------------------------------------- 2. Ponto de volta
# Guardado antes do pull: é o commit pra onde voltar se o deploy der errado.
COMMIT_ANTERIOR=$(git rev-parse HEAD)
echo "==> Commit atual (ponto de volta): $COMMIT_ANTERIOR"

# ---------------------------------------------------------------- 3. Manutenção
# --retry faz o navegador tentar de novo sozinho; --secret deixa você conferir o
# site pela URL https://SEU-DOMINIO/deploy-em-andamento antes de liberar.
php artisan down --retry=15 --secret="deploy-em-andamento" || true

# A partir daqui, qualquer falha devolve o site ao ar antes de sair.
trap 'echo "!! Deploy falhou. Voltar com: git reset --hard $COMMIT_ANTERIOR"; php artisan up || true' ERR

# ---------------------------------------------------------------- 4. Código
git pull origin "$BRANCH"

# --no-dev: pacotes de teste/debug não vão pra produção. --optimize-autoloader
# gera o mapa de classes, que é o que evita busca em disco a cada request.
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# ---------------------------------------------------------------- 5. Assets
# /public/build é gitignored, então o CSS/JS compilado NÃO vem pelo pull: ou se
# compila aqui, ou o site sobe com o visual da versão anterior.
if command -v npm >/dev/null 2>&1; then
    # `npm ci` completo, SEM --omit=dev: vite, tailwind e postcss são devDependencies e são
    # exatamente quem compila o CSS/JS. Com --omit=dev o `npm run build` falha com
    # "vite: not found" — o oposto do que a intuição de "produção" sugere.
    npm ci
    npm run build
else
    echo "!! npm não encontrado. Compile os assets no seu computador (npm run build)"
    echo "!! e envie a pasta public/build por SFTP, ou o layout ficará desatualizado."
fi

# ---------------------------------------------------------------- 6. Banco
# --force porque em produção o artisan pede confirmação interativa e aqui não há
# ninguém pra responder.
php artisan migrate --force

# ---------------------------------------------------------------- 7. Caches
# Limpa antes de refazer: cache velho de config/rota sobrevivendo a um deploy é
# fonte de bug fantasma (o código é o novo, o comportamento é o antigo).
php artisan optimize:clear
php artisan filament:optimize-clear

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize

# ---------------------------------------------------------------- 8. No ar
php artisan up

trap - ERR

echo "==> Deploy concluído."
echo "==> Se algo quebrar: git reset --hard $COMMIT_ANTERIOR && ./deploy.sh"
echo "==> Backup do banco: $BACKUP_FILE"
