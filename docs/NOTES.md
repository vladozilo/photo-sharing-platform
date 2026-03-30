# Notatki

## Zadanie 1 — Jakość kodu w SymfonyApp

### Wprowadzone zmiany

1. **SQL Injection w AuthController** — surowe zapytania SQL z interpolacją zmiennych zastąpiono zapytaniami Doctrine ORM. Naprawiono też walidację tokenu (wcześniej dowolny ważny token uwierzytelniał dowolnego użytkownika).
2. **Brakujące repozytoria** — utworzono `UserRepository` i `AuthTokenRepository`, zmapowano w encjach.
3. **Stateful LikeRepository** — repozytorium przechowywało `User` jako mutowalny stan (`setUser()`). Przeniesiono `User` jako jawny parametr metod — bezpieczniejsze dla singletonów.
4. **Ręczne tworzenie instancji → DI** — kontrolery używały `new LikeRepository(...)` zamiast wstrzykiwania zależności. Przejście na constructor injection + binding interfejsu w `services.yaml`.
5. **Like endpoint: GET → POST + CSRF** — akcja zmieniająca stan przez GET naruszała semantykę HTTP i była podatna na CSRF.
6. **Atomowe operacje like** — `createLike()` i `updatePhotoCounter()` owinięte w `wrapInTransaction()` (wcześniej osobne `flush()` mogły zostawić niespójny stan).
7. **Poprawki typów** — nullable mismatch w `Photo::setUser()`, brakujący `Like::getId()`, `User::removePhoto()` próbujący ustawić null na non-nullable FK, martwa konfiguracja w `services_test.yaml`.
8. **N+1 zapytań** — dodano `findLikedPhotoIds()` pobierające wszystkie polubienia jednym zapytaniem zamiast osobnego dla każdego zdjęcia.
9. **Symfony Security** — zastąpiono ręczne sprawdzanie sesji (`$session->get('user_id')`) pełną implementacją Symfony Security: `User` implementuje `UserInterface`, custom `TokenAuthenticator` z `SelfValidatingPassport`, `$this->getUser()` i `#[IsGranted]` w kontrolerach.
10. **PHPStan level 8** — dodano statyczną analizę kodu z rozszerzeniami dla Symfony i Doctrine. Wszystkie błędy naprawione.
11. **Walidacja encji** — dodano Symfony Validator constraints (`NotBlank`, `Email`, `Url`, `Length`, `Positive`) do `User`, `Photo` i `AuthToken`.
12. **Unique constraint na likes** — dodano `UNIQUE(user_id, photo_id)` zapobiegający duplikatom polubień na poziomie bazy danych.
13. **Upgrade PHP 8.1 → 8.3** — umożliwia użycie `#[\Override]`, enum typów i nowszych funkcji języka.
14. **UserRole enum** — wyekstrahowano magic string `'ROLE_USER'` do enuma `UserRole`.
15. **Jawne attribute mapping Doctrine** — usunięto `doctrine/annotations` (deprecated), ustawiono `type: attribute` w konfiguracji.
16. **Wygasanie tokenów** — dodano kolumnę `expires_at` do `AuthToken` z konfigurowalnym TTL (`auth_token_ttl` w `services.yaml`). Authenticator sprawdza wygaśnięcie tokenu.
17. **DoctrineFixturesBundle** — zastąpiono custom `app:seed` command standardowymi fixtures (`UserFixtures`, `PhotoFixtures`) z obsługą zależności między nimi.
18. **Generowanie tokenu w encji** — `AuthToken` generuje token automatycznie w konstruktorze, kolumna ograniczona do 64 znaków (32 losowe bajty = 64 hex).
19. **entrypoint.sh** — zmieniono `composer update` na `composer install` (respektuje lock file).

## Zadanie 2 — Import zdjęć z PhoenixApi

### Implementacja

- **PhoenixApiClient** (`src/Service/`) — scoped HTTP client skonfigurowany w `framework.yaml` z `base_uri` z env. Zwraca typowane DTO zamiast surowych tablic, deserializacja przez Symfony Serializer.
- **PhoenixApiException** (`src/Exception/`) — dedykowane wyjątki ze statycznymi fabrykami (`invalidToken()`, `unexpectedResponse()`, `connectionFailed()`).
- **DTO** (`src/Dto/`) — `PhoenixPhotoDto` i `PhoenixPhotosResponseDto` jako readonly klasy. `#[SerializedName]` mapuje `photo_url` → `photoUrl`.
- **PhotoImportService** (`src/Service/`) — orkiestruje pobranie zdjęć z API i zapisanie ich jako zdjęcia użytkownika w bazie.
- **ProfileController** — rozszerzony o akcje zapisu tokenu i importu zdjęć (POST + CSRF).
- **Profil** — formularz do wpisania tokenu Phoenix API + przycisk importu (widoczny po zapisaniu tokenu).
- **User** — nowa kolumna `phoenix_api_token`.

## Zadanie 3 — Filtrowanie zdjęć

- **PhotoFilterDto** — readonly DTO z `#[MapQueryString]` w kontrolerze — Symfony automatycznie mapuje query parametry na DTO, bez ręcznego parsowania.
- **PhotoRepository** — dynamiczne budowanie zapytania na podstawie filtra. Prefix LIKE dla location, camera, username; full LIKE dla description; zakres dat dla `taken_at`.
- Pole `taken_at` z zadania zaimplementowane jako `taken_from`/`taken_to` (zakres dat) — filtrowanie po dokładnej dacie+godzinie byłoby niepraktyczne dla użytkownika.

## Testy

25 testów (45 asercji) w trzech kategoriach:

- **Unit** (9) — `PhoenixApiClientTest` (mock HTTP: success, 401, 500, connection error, empty), `PhotoImportServiceTest` (mock API client: tworzenie zdjęć, poprawność danych, brak tokenu, propagacja wyjątku)
- **Integration** (9) — `PhotoRepositoryTest` — filtrowanie po lokalizacji, kamerze, opisie, użytkowniku, zakresie dat, filtrach łączonych, brak wyników, null filter
- **Functional** (6) — `HomeControllerTest` — strona główna, filtry w query params, zachowanie wartości formularza, filtrowanie po dacie

Użyte techniki: `MockHttpClient` (Symfony), `createMock` (PHPUnit), `KernelTestCase` z rzeczywistą bazą danych, `WebTestCase` z crawlerem.
