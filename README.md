# Products REST API (api_example)

Proste REST API CRUD produktów — maks. **5 endpointów**, bez Laravel/Symfony.

## Stack

- PHP **8.4+**, `declare(strict_types=1)`
- Composer + PSR-4 (`App\`)
- PDO (MySQL 8.4 produkcyjnie / SQLite w testach)
- Architektura MVC + warstwa Service/Repository
- **PHP_CodeSniffer** – PSR-12
- **PHPUnit 11** – testy jednostkowe i integracyjne

## Endpointy

| Metoda | Ścieżka | Auth | Opis |
|--------|---------|------|------|
| `GET` | `/api/v1/products` | nie | Lista (page, per_page, q, sort) |
| `GET` | `/api/v1/products/{id}` | nie | Szczegóły |
| `POST` | `/api/v1/products` | `X-API-Key` | Utwórz |
| `PUT` | `/api/v1/products/{id}` | `X-API-Key` | Pełna aktualizacja |
| `DELETE` | `/api/v1/products/{id}` | `X-API-Key` | Usuń |

Query listy:

- `page`, `per_page`
- `q` – filtr LIKE po name/description
- `sort` – allowlista: `id`, `name`, `price`, `-id`, `-name`, `-price`

## Szybki start (MySQL + Docker)

```bash
cd api_example
cp .env.example .env
docker compose up -d
composer install
composer start
```

MySQL w Dockerze jest wystawiony na hoście jako **`localhost:3307`** (żeby nie kolidować z lokalnym MySQL na 3306). W `.env` ustaw `DB_PORT=3307`.

Serwer: [http://localhost:8080](http://localhost:8080)

Testowanie w Postmanie: [POSTMAN.md](./POSTMAN.md)

### Przykłady cURL

```bash
curl -s http://localhost:8080/api/v1/products

curl -s -X POST http://localhost:8080/api/v1/products \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dev-secret-key-change-me" \
  -d '{"name":"Telefon","description":"Demo","price":1999}'

curl -s http://localhost:8080/api/v1/products/1

curl -s -X PUT http://localhost:8080/api/v1/products/1 \
  -H "Content-Type: application/json" \
  -H "X-API-Key: dev-secret-key-change-me" \
  -d '{"name":"Telefon X","description":null,"price":1899.5}'

curl -s -o /dev/null -w "%{http_code}" -X DELETE http://localhost:8080/api/v1/products/1 \
  -H "X-API-Key: dev-secret-key-change-me"
```

Bez Dockera: utwórz bazę z `database/schema.sql` + `database/seed.sql` i uzupełnij `.env`.

## Testy i styl

```bash
composer test              # unit + integration (SQLite in-memory)
composer test:unit
composer test:integration
composer cs                # phpcs PSR-12
composer cs-fix           # phpcbf
composer qa
```

Testy integracyjne **nie** wymagają MySQL — używają SQLite `:memory:`.

---

## PHPStan – instalacja i uruchomienie

PHPStan **nie jest** jeszcze w projekcie domyślnie. Dodajesz go jako zależność developerską Composerem.

### 1. Instalacja

W katalogu `api_example`:

```bash
composer require --dev phpstan/phpstan
```

### 2. Plik konfiguracyjny `phpstan.neon`

Utwórz w katalogu głównym projektu (`api_example/phpstan.neon`):

```neon
parameters:
  level: 6
  paths:
    - src
```

- `level` – ostrość analizy (`0`–`10`). Na start wystarczy `5` lub `6`.
- `paths` – co analizować (zwykle `src`; testy możesz dodać później).

### 3. Uruchomienie

```bash
vendor/bin/phpstan analyse
```

Albo krócej, jeśli dodasz skrypt w `composer.json`:

```json
"scripts": {
  "stan": "phpstan analyse"
}
```

Wtedy:

```bash
composer stan
```

### 4. Przydatne opcje

```bash
# konkretny poziom jednorazowo
vendor/bin/phpstan analyse -l 8

# czytelniejszy raport
vendor/bin/phpstan analyse --error-format=table

# zamrożenie istniejących błędów (baseline) w legacy
vendor/bin/phpstan analyse --generate-baseline
```

Po wygenerowaniu baseline dołącz go w `phpstan.neon`:

```neon
includes:
  - phpstan-baseline.neon

parameters:
  level: 6
  paths:
    - src
```

### 5. Co robi PHPStan (a czego nie)

| Robi | Nie robi |
|------|----------|
| Łapie błędy typów / oczywiste bugi **bez** uruchamiania API | Nie formatuje kodu (do tego `composer cs` / PHPCS) |
| Sprawdza zgodność z deklaracjami typów | Nie zastępuje PHPUnit |

Razem w QA: `composer cs` → `composer stan` → `composer test`.

---

## Jak dodać nowy endpoint

Przykład: nowy endpoint tylko do odczytu  
`GET /api/v1/products/{id}/price` → zwraca samą cenę produktu.

Projekt ma warstwy: **Router → Controller → Service → Repository → PDO**.  
Im prościej, tym lepiej — nie omijaj Service/Repository „na skróty” w kontrolerze.

### Krok 1 – (opcjonalnie) metoda w Repository / Service

Jeśli potrzebujesz nowego zapytania SQL albo reguły biznesowej:

1. Dodaj metodę w `ProductRepositoryInterface` + `PdoProductRepository`.
2. Wywołaj ją z `ProductService`.

Dla prostego odczytu ceny możesz użyć istniejącego `ProductService::get()`:

```php
// w ProductService – przykład metody pomocniczej
public function getPrice(int $id): array
{
    $product = $this->get($id); // już rzuca NotFoundException

    return [
        'id' => $product['id'],
        'price' => $product['price'],
    ];
}
```

### Krok 2 – metoda w Controllerze

W `src/Controller/ProductController.php`:

```php
public function price(Request $request): Response
{
    $id = $this->requireId($request);

    return Response::json($this->service->getPrice($id));
}
```

Zasady:

- kontroler czyta `Request`, waliduje wejście, woła Service, zwraca `Response`;
- bez SQL w kontrolerze;
- błędy (`404`, `422`) rzucaj przez wyjątki (`NotFoundException`, `ValidationException`) — obsłuży je `App`.

### Krok 3 – zarejestruj trasę w `App`

W `src/App.php` w konstruktorze, przy tworzeniu routera:

```php
// odczyt – bez API Key
$this->router->get('/api/v1/products/{id}/price', [$controller, 'price']);

// zapis / mutacja – z API Key
$this->router->post('/api/v1/products/{id}/publish', function (Request $request) use ($controller): Response {
    $this->apiKey->assert($request);
    return $controller->publish($request);
});
```

Dostępne metody routera: `get`, `post`, `put`, `delete` (oraz ogólne `add`).

Parametry ścieżki: `{id}` trafia do `$request->routeParam('id')`.

### Krok 4 – migracja bazy (jeśli zmienia się schemat)

1. Zmień `database/schema.sql`.
2. Dla istniejącej bazy MySQL wykonaj osobny `ALTER` / nowy plik SQL.
3. Zaktualizuj mapowanie w Repository i ewentualnie Model/DTO/Validator.

### Krok 5 – testy

- **Unit:** Service / Validator z mockiem repozytorium (`tests/Unit/`).
- **Integration:** request przez `TestApp` jak w `tests/Integration/ProductApiTest.php`.

```bash
composer test
```

### Krok 6 – styl i (po instalacji) PHPStan

```bash
composer cs
composer stan    # gdy masz już PHPStan
```

### Krok 7 – sprawdź w Postmanie / cURL

```bash
curl -s http://localhost:8080/api/v1/products/1/price
```

Dla mutacji dodaj header:

```text
X-API-Key: dev-secret-key-change-me
```

Szczegóły Postmana: [POSTMAN.md](./POSTMAN.md).

### Checklist nowego endpointu

- [ ] Metoda w Service (i Repository, jeśli trzeba)
- [ ] Metoda w Controllerze zwracająca `Response`
- [ ] Trasa w `App` (`get`/`post`/`put`/`delete`)
- [ ] API Key na operacjach zmieniających dane
- [ ] Walidacja wejścia (query/body/path)
- [ ] Test unit + integration
- [ ] `composer cs` (i `composer stan`)
- [ ] Wpis w tabeli endpointów w tym README + Postman

> Uwaga kursowa: w tym przykładzie trzymamy **maks. 5 endpointów biznesowych**. Nowy endpoint dodawaj świadomie (ćwiczenie / fork), albo zastąp istniejący zamiast rozbudowywać w nieskończoność.

---

## Struktura

```text
api_example/
├── public/index.php          # Front Controller
├── src/
│   ├── Controller/           # View = JSON Response
│   ├── Model/                # Encja Product
│   ├── Repository/           # PDO
│   ├── Service/              # logika aplikacji
│   ├── Http/                 # Request, Response, Router
│   ├── Validator/Dto/
│   ├── Middleware/           # API Key
│   └── Exception/
├── database/schema.sql
├── tests/Unit|Integration
├── phpcs.xml                 # PSR-12
├── phpstan.neon              # po instalacji PHPStan (utwórz sam)
└── phpunit.xml
```

## Uwagi seniorskie

- Mutujące operacje chronione API Key (`hash_equals`)
- Błędy w stylu Problem Details (RFC 9457)
- Prepared statements + allowlista sortowania
- `PUT` = pełna zamiana pól zapisu (name, description, price)
- Brak Laravel/Symfony — świadomie lekki MVC
