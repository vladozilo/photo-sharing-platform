# Notatki

## Zadanie 1 — Jakość kodu w SymfonyApp

### Wprowadzone zmiany

1. **SQL Injection w AuthController** — surowe zapytania SQL z interpolacją zmiennych zastąpiono zapytaniami Doctrine ORM. Naprawiono też walidację tokenu (wcześniej dowolny ważny token uwierzytelniał dowolnego użytkownika).
2. **Brakujące repozytoria** — utworzono `UserRepository` i `AuthTokenRepository`, zmapowano w encjach.
3. **Stateful LikeRepository** — repozytorium przechowywało `User` jako mutowalny stan (`setUser()`). Przeniesiono `User` jako jawny parametr metod.
4. **Ręczne tworzenie instancji → DI** — kontrolery używały `new LikeRepository(...)` zamiast wstrzykiwania zależności. Przejście na constructor injection.
5. **Like endpoint: GET → POST + CSRF** — akcja zmieniająca stan przez GET naruszała semantykę HTTP i była podatna na CSRF.
6. **Atomowe operacje like** — `createLike()` i `updatePhotoCounter()` owinięte w `wrapInTransaction()`.
7. **Poprawki typów** — nullable mismatch w `Photo::setUser()`, brakujący `Like::getId()`, `User::removePhoto()` próbujący ustawić null na non-nullable FK, martwa konfiguracja w `services_test.yaml`.
8. **N+1 zapytań** — dodano `findLikedPhotoIds()` pobierające wszystkie polubienia jednym zapytaniem.
9. **Symfony Security** — zastąpiono ręczne sprawdzanie sesji pełną implementacją: `User` implementuje `UserInterface`, custom `TokenAuthenticator` z `SelfValidatingPassport`, `$this->getUser()` i `#[IsGranted]` w kontrolerach.
10. **PHPStan level 8** — statyczna analiza z rozszerzeniami dla Symfony i Doctrine.
11. **Walidacja encji** — Symfony Validator constraints na `User`, `Photo` i `AuthToken`.
12. **Unique constraint na likes** — `UNIQUE(user_id, photo_id)` na poziomie bazy danych.
13. **Upgrade PHP 8.1 → 8.4** — PHP 8.1 osiągnął End of Life w styczniu 2026 (brak łatek bezpieczeństwa). PHP 8.4 ma aktywne wsparcie do stycznia 2027.
14. **UserRole enum** — wyekstrahowano magic string `'ROLE_USER'` do enuma.
15. **Jawne attribute mapping Doctrine** — usunięto `doctrine/annotations` (deprecated).
16. **Wygasanie tokenów** — kolumna `expires_at` w `AuthToken` z konfigurowalnym TTL (`auth_token_ttl` w `services.yaml`).
17. **DoctrineFixturesBundle** — zastąpiono custom `app:seed` standardowymi fixtures z obsługą zależności.
18. **Generowanie tokenu w encji** — `AuthToken` generuje token automatycznie w konstruktorze (64 znaki hex).
19. **entrypoint.sh** — `composer update` → `composer install` (respektuje lock file).
20. **Symfony Form types** — `PhoenixTokenType` i `ImportPhotosType` z DTO (`PhoenixTokenDto`) zamiast ręcznego odczytywania POST i walidacji CSRF. Automatyczna walidacja i ochrona CSRF przez framework.
21. **LikeService toggle** — przeniesiono logikę like/unlike z kontrolera do serwisu (`toggle()` zwraca bool). Kontroler odpowiada tylko za HTTP, serwis za logikę biznesową.
22. **Usunięto LikeRepositoryInterface** — niepotrzebna abstrakcja bez alternatywnej implementacji.
23. **Sanityzacja danych w entity** — `User::setPhoenixApiToken()` automatycznie trimuje i zamienia pusty string na null.
24. **Struktura kodu** — przeniesiono `Likes/` do standardowej struktury warstwowej Symfony (`Entity/`, `Repository/`, `Service/`).

## Zadanie 2 — Import zdjęć z PhoenixApi

- **PhoenixApiClient** (`src/Service/`) — implementacja `PhotoProviderInterface`, scoped HTTP client skonfigurowany w `framework.yaml` z `base_uri` z env. Deserializacja przez Symfony Serializer do typowanych DTO. Interfejs generyczny umożliwia podmianę na innego dostawcę zdjęć.
- **PhoenixApiException** (`src/Exception/`) — dedykowane wyjątki ze statycznymi fabrykami (`invalidToken()`, `unexpectedResponse()`, `connectionFailed()`).
- **DTO** (`src/Dto/`) — `PhoenixPhotoDto` i `PhoenixPhotosResponseDto` jako readonly klasy. `#[SerializedName]` mapuje `photo_url` → `photoUrl`.
- **PhotoImportService** (`src/Service/`) — orkiestruje pobranie zdjęć z API i zapisanie ich jako zdjęcia użytkownika.
- **ProfileController** — oddzielne akcje dla wyświetlania profilu, zapisu tokenu i importu zdjęć. Formularz Symfony z automatyczną walidacją i CSRF.
- **User** — nowa kolumna `phoenix_api_token` z sanityzacją w setterze.

## Zadanie 3 — Filtrowanie zdjęć

- **PhotoFilterDto** — readonly DTO z `#[MapQueryString]` — Symfony automatycznie mapuje query parametry na DTO, bez ręcznego parsowania.
- **PhotoRepository** — dynamiczne budowanie zapytania. Full LIKE dla location, camera, description; prefix LIKE dla username; zakres dat dla `taken_at`.
- Pole `taken_at` z zadania zaimplementowane jako `taken_from`/`taken_to` (zakres dat) — filtrowanie po dokładnej dacie+godzinie byłoby niepraktyczne.

## Zadanie 4 — Rate-limiting w PhoenixApi

### Architektura

Rate limiter zbudowany z wykorzystaniem OTP (Open Telecom Platform):

- **GenServer** (`PhoenixApi.RateLimiter`) — proces OTP w drzewie nadzoru. Pełni rolę właściciela tabeli ETS i odpowiada za cykliczne czyszczenie wygasłych wpisów. **Nie jest w ścieżce krytycznej** — sprawdzenie limitów odbywa się bezpośrednio przez ETS bez serializacji przez GenServer. To kluczowa decyzja: naiwne podejście z `GenServer.call` tworzy serial bottleneck.
- **Publiczna tabela ETS** z opcjami `read_concurrency: true`, `write_concurrency: true`. Procesy HTTP odczytują i zapisują bezpośrednio.
- **Plug** (`PhoenixApiWeb.Plugs.RateLimit`) — middleware sprawdzający oba limity przed obsługą żądania. Zwraca `429 Too Many Requests` z nagłówkiem `Retry-After`.
- **Supervision tree** — RateLimiter uruchamiany przed Endpoint ze strategią `:one_for_one`.

### Konfiguracja

Limity konfigurowalne w `config.exs`:

```elixir
config :phoenix_api, PhoenixApiWeb.Plugs.RateLimit,
  per_user: %{max: 5, window_ms: :timer.minutes(10)},
  global: %{max: 1000, window_ms: :timer.hours(1)}
```

### Znane ograniczenia

- Brak atomowości read+write na publicznej ETS — pod bardzo wysokim obciążeniem możliwe przekroczenie limitu o kilka żądań. Akceptowalne dla rate limitera.
- Stan w pamięci — restart procesu resetuje limity (fail-open).
- Dla systemu rozproszonego potrzebny byłby backend Redis.

## Testy

### SymfonyApp (49 testów, 87 asercji)

- **Unit** (17)
  - `TokenAuthenticatorTest` — supports, invalid/expired token, wrong username, success/failure responses
  - `PhoenixApiClientTest` — mock HTTP: success, 401, 500, connection error, empty
  - `PhotoImportServiceTest` — mock interfejsu: tworzenie zdjęć, poprawność danych, brak tokenu, propagacja wyjątku
- **Integration** (12)
  - `PhotoRepositoryTest` — filtrowanie: lokalizacja, kamera, opis, użytkownik, zakres dat, filtry łączone, brak wyników
  - `LikeServiceTest` — toggle like/unlike, inkrementacja licznika przez wielu użytkowników
- **Functional** (20)
  - `AuthControllerTest` — logowanie z poprawnym/błędnym tokenem, wylogowanie
  - `HomeControllerTest` — strona główna, filtry, zachowanie wartości, filtrowanie po dacie
  - `PhotoControllerTest` — like z CSRF, bez autoryzacji, invalid CSRF, inkrementacja licznika
  - `ProfileControllerTest` — profil, zapis/usunięcie tokenu, invalid CSRF nie zapisuje, ukrycie przycisku importu

Użyte techniki: `MockHttpClient` (Symfony), `createMock` (PHPUnit), `KernelTestCase` z rzeczywistą bazą danych, `WebTestCase` z crawlerem i formularzami.

### PhoenixApi (13 testów)

- **Unit** (6) — `RateLimiterTest` — limity, niezależność kluczy, wygasanie okna, współbieżny dostęp
- **Integration** (7) — `PhotoControllerTest` — autoryzacja, izolacja danych, odpowiedź 429 z `Retry-After`

## Stopień wykorzystania AI

Projekt realizowany z pomocą Claude Code (Anthropic) jako narzędzia wspomagającego. Decyzje architektoniczne, wybór wzorców, kolejność zmian i źródła dokumentacji — po mojej stronie. AI służyło do generowania kodu na podstawie moich wskazówek i do weryfikacji rozwiązań (PHPStan, testy).
