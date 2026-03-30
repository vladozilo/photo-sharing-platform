# Symfony App

Aplikacja webowa do udostępniania zdjęć — Symfony 6.4, PHP 8.4, PostgreSQL.

## Konfiguracja

- `.env` — domyślne zmienne środowiskowe (commitowane)
- `.env.test` — nadpisanie dla środowiska testowego
- `.env.local` — lokalne nadpisania (w .gitignore)
- `config/services.yaml` — parametr `auth_token_ttl` (czas ważności tokenu)
- `config/packages/framework.yaml` — scoped HTTP client dla Phoenix API (`PHOENIX_BASE_URL`)

## Narzędzia

- **PHPStan** level 8 — `vendor/bin/phpstan analyse --memory-limit=512M`
- **PHPUnit** — `vendor/bin/phpunit`
- **DoctrineFixturesBundle** — `php bin/console doctrine:fixtures:load`
