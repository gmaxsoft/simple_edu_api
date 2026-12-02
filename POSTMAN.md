# Testowanie API w Postmanie

Ten przewodnik pokazuje, jak ręcznie przetestować wszystkie 5 endpointów Products API w programie **Postman**.

## 1. Uruchom API lokalnie

W katalogu `api_example`:

```bash
cp .env.example .env
docker compose up -d
composer install
composer start
```

Serwer powinien działać pod adresem:

```text
http://localhost:8080
```

Klucz API (domyślnie z `.env.example`):

```text
dev-secret-key-change-me
```

Jeśli zmieniłeś `API_KEY` w `.env`, używaj tej wartości w Postmanie.

---

## 2. Przygotowanie Postmana (jednorazowo)

### 2.1. Nowa kolekcja

1. Otwórz Postman.
2. **Collections → New Collection**.
3. Nazwa np. `Products API (PHP Academy)`.

### 2.2. Zmienne kolekcji (zalecane)

Wejdź w kolekcję → zakładka **Variables** i dodaj:

| Variable   | Initial value                         | Current value                         |
|------------|----------------------------------------|----------------------------------------|
| `baseUrl`  | `http://localhost:8080`                | `http://localhost:8080`                |
| `apiKey`   | `dev-secret-key-change-me`             | `dev-secret-key-change-me`             |
| `productId`| *(puste)*                              | *(uzupełnisz po POST)*                 |

W requestach używaj:

- URL: `{{baseUrl}}/api/v1/products`
- Header: `X-API-Key` = `{{apiKey}}`

### 2.3. (Opcja) Environment zamiast zmiennych kolekcji

**Environments → Create** np. `Local` z tymi samymi zmiennymi. Potem wybierz environment w prawym górnym rogu Postmana.

---

## 3. Kolejność testów (happy path)

Najwygodniej testować w tej kolejności:

1. Lista (pusta / seed)
2. Utworzenie produktu (POST) → zapisz `id`
3. Szczegóły (GET by id)
4. Aktualizacja (PUT)
5. Lista z filtrem
6. Usunięcie (DELETE)
7. Ponowny GET → oczekuj `404`

---

## 4. Requesty — krok po kroku

### 4.1. GET – lista produktów

| Pole | Wartość |
|------|---------|
| Method | `GET` |
| URL | `{{baseUrl}}/api/v1/products` |
| Auth / Headers | brak `X-API-Key` |

Opcjonalne query params (zakładka **Params**):

| Key | Example | Opis |
|-----|---------|------|
| `page` | `1` | numer strony |
| `per_page` | `20` | rozmiar strony |
| `q` | `Telefon` | wyszukiwanie |
| `sort` | `price` lub `-price` | allowlista sortowania |

**Oczekiwany status:** `200`  
**Przykład body:**

```json
{
  "data": [],
  "meta": {
    "page": 1,
    "per_page": 20,
    "total": 0
  }
}
```

(Jeśli załadowałeś `seed.sql`, `data` nie będzie puste.)

---

### 4.2. POST – utwórz produkt

| Pole | Wartość |
|------|---------|
| Method | `POST` |
| URL | `{{baseUrl}}/api/v1/products` |

**Headers**

| Key | Value |
|-----|-------|
| `Content-Type` | `application/json` |
| `X-API-Key` | `{{apiKey}}` |

**Body → raw → JSON**

```json
{
  "name": "Telefon",
  "description": "Smartfon demo",
  "price": 1999
}
```

**Oczekiwany status:** `201`  
**Przykład odpowiedzi:**

```json
{
  "id": 1,
  "name": "Telefon",
  "description": "Smartfon demo",
  "price": 1999,
  "created_at": "...",
  "updated_at": "..."
}
```

#### Zapisz `id` do zmiennej (opcjonalnie)

W requestcie POST → zakładka **Tests**:

```javascript
const json = pm.response.json();
if (json.id) {
  pm.collectionVariables.set('productId', json.id);
}
```

Potem w kolejnych URL używaj `{{productId}}`.

---

### 4.3. GET – szczegóły produktu

| Pole | Wartość |
|------|---------|
| Method | `GET` |
| URL | `{{baseUrl}}/api/v1/products/{{productId}}` |
| Auth | nie wymagane |

**Oczekiwany status:** `200`

---

### 4.4. PUT – pełna aktualizacja

| Pole | Wartość |
|------|---------|
| Method | `PUT` |
| URL | `{{baseUrl}}/api/v1/products/{{productId}}` |

**Headers**

| Key | Value |
|-----|-------|
| `Content-Type` | `application/json` |
| `X-API-Key` | `{{apiKey}}` |

**Body → raw → JSON**

```json
{
  "name": "Telefon X",
  "description": null,
  "price": 1899.5
}
```

> PUT w tym API oznacza **pełną zamianę** pól zapisu (`name`, `description`, `price`).  
> Pomiń lub wyślij `null` dla `description`, jeśli ma być puste.

**Oczekiwany status:** `200`

---

### 4.5. DELETE – usuń produkt

| Pole | Wartość |
|------|---------|
| Method | `DELETE` |
| URL | `{{baseUrl}}/api/v1/products/{{productId}}` |

**Headers**

| Key | Value |
|-----|-------|
| `X-API-Key` | `{{apiKey}}` |

**Body:** brak

**Oczekiwany status:** `204` (bez body)

Potem `GET {{baseUrl}}/api/v1/products/{{productId}}` → **`404`**.

---

## 5. Testy negatywne (warto kliknąć)

### 5.1. Brak API Key przy POST/PUT/DELETE

Wyślij POST **bez** headera `X-API-Key`.

**Oczekiwane:** `401` + `application/problem+json`

```json
{
  "type": "about:blank",
  "title": "Unauthorized",
  "status": 401,
  "detail": "Missing or invalid API key"
}
```

### 5.2. Zły klucz

`X-API-Key: totally-wrong` → też `401`.

### 5.3. Walidacja (422)

POST z body:

```json
{
  "name": "",
  "price": -1
}
```

**Oczekiwane:** `422` oraz pole `errors` (name / price).

### 5.4. Zły JSON (400)

Body np. `{ name:` (niepoprawny JSON) + `Content-Type: application/json`  
→ `400 Bad Request`.

### 5.5. Nieistniejący zasób (404)

`GET /api/v1/products/999999` → `404`.

### 5.6. Nieistniejący endpoint

`GET /api/v1/orders` → `404`.

---

## 6. Typowe problemy Postmana

| Problem | Rozwiązanie |
|---------|-------------|
| `Could not get any response` | Sprawdź `composer start` i URL `http://localhost:8080` |
| Zawsze `401` | Porównaj `X-API-Key` z `API_KEY` w `.env` |
| `500` przy starcie / requestach | MySQL nie działa / złe dane w `.env` — `docker compose ps` |
| POST „nie przyjmuje JSON” | Body = **raw** + typ **JSON**, nie form-data |
| Zmienne `{{...}}` nie podstawiają się | Wybierz właściwą Collection / Environment |

---

## 7. Szybka checklista

- [ ] Serwer działa na porcie 8080
- [ ] Kolekcja ma `baseUrl` i `apiKey`
- [ ] GET lista → 200
- [ ] POST z kluczem → 201 i zapisane `productId`
- [ ] GET by id → 200
- [ ] PUT z kluczem → 200
- [ ] DELETE z kluczem → 204
- [ ] POST bez klucza → 401
- [ ] POST z pustą nazwą → 422

---

## 8. Eksport kolekcji

Po złożeniu requestów: kolekcja → **⋯ → Export** → zapisz JSON u siebie (opcjonalnie do repo / materiałów zajęć).

Nie commituj pliku eksportu z prawdziwymi sekretami produkcyjnymi — lokalny klucz demo jest OK.
