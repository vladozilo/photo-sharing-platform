# Photo Sharing Platform

Monorepo z dwiema aplikacjami — Symfony (frontend webowy) i Phoenix (REST API mikroserwis) — z oddzielnymi bazami danych PostgreSQL, orkiestrowane przez Docker Compose.

## Architektura

```
symfony-app/    Symfony 6.4, PHP 8.4    port 8000    symfony-db (PostgreSQL, port 5432)
phoenix-api/    Phoenix 1.7, Elixir 1.15   port 4000    phoenix-db (PostgreSQL, port 5433)
```

Symfony App komunikuje się z Phoenix API przez HTTP (`PHOENIX_BASE_URL`). Phoenix API wystawia endpoint `/api/photos` z autoryzacją przez nagłówek `access-token`.

## Wymagania

- Docker i Docker Compose v2

## Szybki start

```bash
docker compose up -d

# Symfony — migracje i dane testowe
docker compose exec symfony php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec symfony php bin/console doctrine:fixtures:load --no-interaction

# Phoenix — migracje i dane testowe
docker compose exec phoenix mix ecto.migrate
docker compose exec phoenix mix run priv/repo/seeds.exs
```

Aplikacje:
- Symfony App: http://localhost:8000
- Phoenix API: http://localhost:4000

## Uruchamianie testów

```bash
# Symfony
docker compose exec symfony vendor/bin/phpunit

# Phoenix
docker compose exec phoenix bash -c 'MIX_ENV=test DB_HOST=phoenix-db mix test'

# Analiza statyczna (PHPStan level 8)
docker compose exec symfony vendor/bin/phpstan analyse --memory-limit=512M
```

## Przydatne komendy

### Symfony

```bash
# Cache
docker compose exec symfony php bin/console cache:clear

# Nowa migracja
docker compose exec symfony php bin/console doctrine:migrations:diff

# Reset bazy danych
docker compose exec symfony php bin/console doctrine:schema:drop --force --full-database
docker compose exec symfony php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec symfony php bin/console doctrine:fixtures:load --no-interaction

# Restart kontenera
docker compose restart symfony
```

### Phoenix

```bash
# Reset bazy danych
docker compose exec phoenix mix ecto.reset
docker compose exec phoenix mix run priv/repo/seeds.exs

# Restart kontenera
docker compose restart phoenix
```

## Logowanie (Symfony App)

Aplikacja używa autoryzacji tokenowej przez URL. Po załadowaniu fixtures, wyświetl adresy logowania:

```bash
docker compose exec symfony php bin/console app:login-urls
```

Tokeny wygasają po 24 godzinach (konfigurowalne w `services.yaml`).
