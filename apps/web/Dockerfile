# syntax=docker/dockerfile:1
#
# Diretório de Contatos v3 — Laravel 13 (PHP 8.6) + nginx + php-fpm
#
# Por que Docker: o Render não oferece runtime PHP nativo (só JS/TS, Python,
# Ruby, Go, Rust e Elixir). No free tier não existe pre-deploy command, então
# as migrations rodam no entrypoint, antes do php-fpm subir.
#
# Build — o contexto é a RAIZ do repositório, não `apps/web`:
#   docker build -t diretorio-contatos-v3 .
#
# O contexto é a raiz porque a migration baseline executa `db/schema.sql`, a
# fonte única do DDL (o mesmo arquivo que o CI aplica com `psql -1`). Com
# contexto `apps/web` o diretório `db/` ficaria fora da imagem e o primeiro
# `migrate --force` morreria com "Baseline não encontrado". A cópia vai para
# `/db`, que é onde `dirname(base_path(), 2).'/db/schema.sql'` resolve com o
# app em `/app` (`dirname('/app', 2)` é `/`).
#
# Local:
#   docker run --rm -p 10000:10000 --env-file apps/web/.env diretorio-contatos-v3

# ---------------------------------------------------------------- dependências
FROM composer:2 AS vendor
WORKDIR /app
COPY apps/web/composer.json apps/web/composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist \
      --no-progress --optimize-autoloader --ignore-platform-reqs

# --------------------------------------------------------------------- assets
# O CSS e o JS saem do Vite (`@vite` nas views). Sem esta etapa o manifesto não
# existe na imagem e toda tela morre em "Vite manifest not found" — o /up do
# healthcheck continuaria respondendo, então o build não acusaria nada.
FROM node:22-alpine AS assets
WORKDIR /app
COPY apps/web/package.json apps/web/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY apps/web/vite.config.js ./
COPY apps/web/resources ./resources
COPY apps/web/app ./app
# O tema do painel (resources/css/filament/admin/theme.css) importa o CSS do
# Filament em ../../../../vendor/filament/... — a etapa de assets não roda
# composer, então só esse diretório do vendor (CSS dos nove pacotes) entra
# aqui; resolver o @source de app/Filament exige o app/ junto.
COPY --from=vendor /app/vendor/filament ./vendor/filament
RUN mkdir -p public && npm run build

# --------------------------------------------------------------------- runtime
FROM php:8.6-fpm-alpine AS runtime

# gettext  -> envsubst (porta do Render no nginx)
# icu-dev  -> intl
# libzip-dev -> zip
# postgresql-dev -> pdo_pgsql (Neon)
# oniguruma-dev -> mbstring
#
# Duas diferenças do 8.4 para o 8.6 que o build cobra:
#
# 1. opcache **não** entra na lista: no PHP 8.6 ele é sempre construído
#    estático (`PHP_NEW_EXTENSION([opcache], ..., [no], ...)` no php-src), então
#    o `make install` não gera `modules/opcache.so` e o build morre em
#    `cp: can't stat 'modules/*'`. Ele já vem no binário.
# 2. mbstring **saiu** dos padrões da imagem: no 8.4 o Dockerfile do upstream
#    trazia `--enable-mbstring` (e o `oniguruma-dev`, que servia a ele — a 8.6
#    não traz nenhum dos dois). Sem a extensão, `artisan db:seed` morre em
#    `mb_strimwidth()` no Termwind, e a busca da app — que usa `mb_strpos` —
#    quebraria em produção.
#
# O `php -m` no fim falha apontando qual extensão sumiu, em vez de deixar isso
# para a primeira execução dentro do container.
RUN apk add --no-cache nginx gettext icu-dev libzip-dev postgresql-dev oniguruma-dev \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql zip pcntl mbstring \
    && for e in 'Zend OPcache' mbstring intl pdo_pgsql zip pcntl; do \
         php -m | grep -qixF "$e" || { echo "extensão ausente na imagem: $e" >&2; exit 1; }; \
       done \
    && rm -rf /var/cache/apk/*

COPY apps/web/docker/producao/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY apps/web/docker/producao/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY apps/web/docker/producao/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /app
COPY --from=vendor /app/vendor ./vendor
COPY apps/web ./
# Depois do app: um `public/build` local (ignorado pelo git) não deve vencer
# o build feito dentro da imagem.
COPY --from=assets /app/public/build ./public/build
# O DDL fica fora de /app: a baseline lê `../db/schema.sql` a partir da raiz do app.
# Só o schema entra: os scripts de teste do `db/` não têm o que fazer na imagem.
COPY db/schema.sql /db/schema.sql

RUN mkdir -p storage/framework/cache/data storage/framework/sessions \
             storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi \
    && php artisan filament:assets --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    PORT=10000

EXPOSE 10000
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
