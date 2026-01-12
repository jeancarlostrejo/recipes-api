
# Recipe API (Recipes & Ingredients)

API REST construida con Laravel para gestionar **recetas** y **ingredientes**, con autenticación vía **Laravel Sanctum** y búsqueda full‑text mediante **Laravel Scout + Typesense**.

## Requisitos

- PHP 8.2+
- Composer
- Base de datos (MySQL / MariaDB / PostgreSQL / SQLite)
- (Opcional, recomendado) Docker para Typesense

## Instalación y ejecución

1) Instalar dependencias PHP

```bash
composer install
```

2) Crear el archivo de entorno

```bash
copy .env.example .env
php artisan key:generate
```

3) Configurar base de datos en `.env`

Ejemplo MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=recipe_api
DB_USERNAME=root
DB_PASSWORD=
```

4) Migraciones + seeders

```bash
php artisan migrate --seed
```

Esto ejecuta `DatabaseSeeder`, que crea un usuario demo y luego inserta ingredientes y recetas.

5) Levantar servidor

```bash
php artisan serve
```

Base URL por defecto:

- `http://127.0.0.1:8000`


---

## Búsqueda Full‑Text con Laravel Scout + Typesense

Este proyecto utiliza [**Laravel Scout**](https://laravel.com/docs/12.x/scout) con el driver de [**Typesense**](https://typesense.org/) para indexar y buscar recetas. La búsqueda del endpoint `GET /api/recipes` se realiza con:

- `Recipe::search($request->query('q'))`

### Levantar Typesense (Docker)

Ejemplo rápido (ajusta rutas/puertos si lo necesitas):

```bash
docker run -p 8108:8108 \
	-v %cd%/typesense-data:/data \
	typesense/typesense:29.0 \
	--data-dir /data \
	--api-key=xyz \
	--enable-cors
```

### Configuración en `.env`

Scout ya está configurado en `config/scout.php` con schema y `query_by` para `App\Models\Recipe`.

Por defecto, el driver de Scout puede estar en `collection` (según `SCOUT_DRIVER`), lo que significa que **no** usa Typesense. Para habilitar Typesense, define `SCOUT_DRIVER=typesense`.

Variables recomendadas:

```env
SCOUT_DRIVER=typesense
SCOUT_QUEUE=false

TYPESENSE_HOST=localhost
TYPESENSE_PORT=8108
TYPESENSE_PROTOCOL=http
TYPESENSE_API_KEY=xyz
```

### Importar datos al índice

Después de tener datos en la DB (seeders) y Typesense levantado:

```bash
php artisan scout:import "App\\Models\\Recipe"
```

Si necesitas reindexar:

```bash
php artisan scout:flush "App\\Models\\Recipe"
php artisan scout:import "App\\Models\\Recipe"
```

### ¿Qué campos se indexan?

El modelo `Recipe` define `toSearchableArray()` y agrega datos útiles como:

- `author_name` (nombre del usuario)
- `ingredients_names` (nombres de ingredientes)
- Resto de campos del modelo definidos.

Y en `config/scout.php` se busca por:

- `title, description, instructions, cuisine, dietary_info, author_name, ingredients_names`

### Ventajas de Typesense para full‑text search

- **Búsquedas rápidas** y escalables (evita `LIKE %...%` costosos en SQL, sobre todo con muchos registros).
- **Relevancia**: ordena resultados por scoring de texto, no solo por coincidencia exacta.
- **Búsqueda multi‑campo**: un solo término puede match en título, descripción, instrucciones, cocina, autor e ingredientes.
- **Tolerancia a typos** (según configuración del motor), mejorando UX de búsqueda.
- **Separación de responsabilidades**: la DB queda para persistencia/relaciones; el motor de búsqueda para texto.

---

## Autenticación (Sanctum)

La API usa **Bearer Token**. Para rutas protegidas, enviar:

```http
Authorization: Bearer <access_token>
Accept: application/json
Content-Type: application/json
```

### POST `/api/auth/register`

Registra usuario y retorna token.

**Body**

```json
{
	"name": "Chef Demo",
	"email": "chef@example.com",
	"password": "password123",
	"password_confirmation": "password123"
}
```

**Response 201**

```json
{
	"user": { "id": 1, "name": "Chef Demo", "email": "chef@example.com" },
	"access_token": "<token>",
	"token_type": "Bearer"
}
```

### POST `/api/auth/login`

**Body**

```json
{
	"email": "chef@example.com",
	"password": "password123"
}
```

**Response 200**

```json
{
	"user": { "id": 1, "name": "Chef Demo", "email": "chef@example.com" },
	"access_token": "<token>",
	"token_type": "Bearer"
}
```

**Response 401 (credenciales inválidas)**

```json
{ "message": "Invalid login credentials" }
```

### POST `/api/auth/logout` (protegido)

Invalida (elimina) todos los tokens del usuario autenticado.

**Response 204** (sin contenido)

## Endpoint de usuario

### GET `/api/user` (protegido)

Retorna el usuario autenticado.

**Response 200**

```json
{
	"id": 1,
	"name": "Chef Demo",
	"email": "chef@example.com",
	"email_verified_at": null,
	"created_at": "2026-01-12T00:00:00.000000Z",
	"updated_at": "2026-01-12T00:00:00.000000Z"
}
```

> Nota: este endpoint retorna el modelo de usuario serializado por Laravel (no usa `UserResource`).

---

## Ingredients

Todas las rutas de ingredientes están protegidas por `auth:sanctum`.

### GET `/api/ingredients`

Lista paginada de ingredientes.

**Response 200 (paginado)**

```json
{
	"data": [
		{ "id": 1, "name": "Aceite de oliva" },
		{ "id": 2, "name": "Sal" }
	],
	"links": {
		"first": "http://127.0.0.1:8000/api/ingredients?page=1",
		"last": "http://127.0.0.1:8000/api/ingredients?page=10",
		"prev": null,
		"next": "http://127.0.0.1:8000/api/ingredients?page=2"
	},
	"meta": {
		"current_page": 1,
		"from": 1,
		"last_page": 10,
		"path": "http://127.0.0.1:8000/api/ingredients",
		"per_page": 15,
		"to": 15,
		"total": 150
	}
}
```

### POST `/api/ingredients`

Crea un ingrediente.

**Body**

```json
{ "name": "Aguacate" }
```

Validación:

- `name`: requerido, string, máx 100, único en `ingredients.name`

**Response 201**

```json
{
	"data": {
		"id": 151,
		"name": "Aguacate"
	}
}
```

### GET `/api/ingredients/{ingredient}`

Obtiene un ingrediente por ID.

**Response 200**

```json
{
	"data": {
		"id": 2,
		"name": "Sal"
	}
}
```

### PATCH `/api/ingredients/{ingredient}`

Actualiza un ingrediente.

**Body**

```json
{ "name": "Sal marina" }
```

**Response 200**

```json
{
	"data": {
		"id": 2,
		"name": "Sal marina"
	}
}
```

### DELETE `/api/ingredients/{ingredient}`

Elimina un ingrediente.

**Response 204** (sin contenido)

---

## Recipes

Todas las rutas de recetas están protegidas por `auth:sanctum`.

### GET `/api/recipes` (búsqueda + paginado)

Lista paginada de recetas. Soporta búsqueda por query string:

- `q`: término de búsqueda (se ejecuta con Laravel Scout, ver sección Typesense).

Ejemplos:

- `/api/recipes?q=pollo`
- `/api/recipes?q=mediterránea`

**Response 200 (paginado)**

```json
{
	"data": [
		{
			"id": 1,
			"title": "Tortilla de Patatas",
			"description": "Clásica tortilla española con papas y cebolla.",
			"instructions": "Pelar y cortar las papas...",
			"cuisine": "Española",
			"preparation_time": 15,
			"cooking_time": 20,
			"servings": 4,
			"dietary_info": ["vegetariano"],
			"ingredients": [
				{ "id": 15, "name": "Papa", "quantity": "4", "unit": "unidades" },
				{ "id": 2, "name": "Sal", "quantity": "al gusto", "unit": null }
			],
			"user": { "id": 1, "name": "Chef Demo", "email": "chef@example.com" },
			"created_at": "12-01-2026 10:00:00",
			"updated_at": "12-01-2026 10:00:00"
		}
	],
	"links": {
		"first": "http://127.0.0.1:8000/api/recipes?page=1",
		"last": "http://127.0.0.1:8000/api/recipes?page=5",
		"prev": null,
		"next": "http://127.0.0.1:8000/api/recipes?page=2"
	},
	"meta": {
		"current_page": 1,
		"from": 1,
		"last_page": 5,
		"path": "http://127.0.0.1:8000/api/recipes",
		"per_page": 15,
		"to": 15,
		"total": 65
	}
}
```

> Nota: los valores de `links`/`meta` dependen de tu paginación real.

### POST `/api/recipes`

Crea una receta asociada al usuario autenticado y adjunta ingredientes (relación many‑to‑many con pivot `quantity` y `unit`).

**Body**

```json
{
	"title": "Guacamole",
	"description": "Dip mexicano de aguacate, tomate y cebolla.",
	"instructions": "Machacar el aguacate y mezclar...",
	"cuisine": "Mexicana",
	"preparation_time": 10,
	"cooking_time": 0,
	"servings": 2,
	"dietary_info": ["vegetariano", "sin gluten"],
	"ingredients": [
		{ "id": 151, "quantity": "2", "unit": "unidades" },
		{ "id": 14, "quantity": "1", "unit": "diente" },
		{ "id": 2, "quantity": "al gusto", "unit": null }
	]
}
```

Validación (resumen):

- `title`: requerido, string, max 255
- `description`: requerido, string
- `instructions`: requerido, string
- `cuisine`: nullable, string, max 100
- `preparation_time`, `cooking_time`: requeridos, integer, min 0
- `servings`: requerido, integer, min 1
- `dietary_info`: nullable, array de strings
- `ingredients`: requerido, array min 1
- `ingredients.*.id`: requerido, integer, existe en `ingredients.id`
- `ingredients.*.quantity`: requerido, string
- `ingredients.*.unit`: nullable, string

**Response 201**

```json
{
	"data": {
		"id": 99,
		"title": "Guacamole",
		"description": "Dip mexicano de aguacate, tomate y cebolla.",
		"instructions": "Machacar el aguacate y mezclar...",
		"cuisine": "Mexicana",
		"preparation_time": 10,
		"cooking_time": 0,
		"servings": 2,
		"dietary_info": ["vegetariano", "sin gluten"],
		"ingredients": [
			{ "id": 151, "name": "Aguacate", "quantity": "2", "unit": "unidades" },
			{ "id": 14, "name": "Ajo", "quantity": "1", "unit": "diente" },
			{ "id": 2, "name": "Sal", "quantity": "al gusto", "unit": null }
		],
		"user": { "id": 1, "name": "Chef Demo", "email": "chef@example.com" },
		"created_at": "12-01-2026 10:05:00",
		"updated_at": "12-01-2026 10:05:00"
	}
}
```

### GET `/api/recipes/{recipe}`

Obtiene una receta por ID (incluye `ingredients` con `quantity/unit` y `user`).

**Response 200**

```json
{
	"data": {
		"id": 1,
		"title": "Tortilla de Patatas",
		"description": "Clásica tortilla española con papas y cebolla.",
		"instructions": "Pelar y cortar las papas...",
		"cuisine": "Española",
		"preparation_time": 15,
		"cooking_time": 20,
		"servings": 4,
		"dietary_info": ["vegetariano"],
		"ingredients": [
			{ "id": 15, "name": "Papa", "quantity": "4", "unit": "unidades" },
			{ "id": 2, "name": "Sal", "quantity": "al gusto", "unit": null }
		],
		"user": { "id": 1, "name": "Chef Demo", "email": "chef@example.com" },
		"created_at": "12-01-2026 10:00:00",
		"updated_at": "12-01-2026 10:00:00"
	}
}
```

### PATCH `/api/recipes/{recipe}`

Actualiza campos de la receta. Si envías `ingredients`, reemplaza la relación con `sync()`.

**Body (ejemplo parcial)**

```json
{
	"cuisine": "Mexicana",
	"servings": 4
}
```

**Body (actualizando ingredientes)**

```json
{
	"ingredients": [
		{ "id": 151, "quantity": "3", "unit": "unidades" },
		{ "id": 2, "quantity": "al gusto", "unit": null }
	]
}
```

**Response 200**

```json
{
	"data": {
		"id": 99,
		"title": "Guacamole",
		"description": "...",
		"instructions": "...",
		"cuisine": "Mexicana",
		"preparation_time": 10,
		"cooking_time": 0,
		"servings": 4,
		"dietary_info": ["vegetariano", "sin gluten"],
		"ingredients": [
			{ "id": 151, "name": "Aguacate", "quantity": "3", "unit": "unidades" },
			{ "id": 2, "name": "Sal", "quantity": "al gusto", "unit": null }
		],
		"user": { "id": 1, "name": "Chef Demo", "email": "chef@example.com" },
		"created_at": "12-01-2026 10:05:00",
		"updated_at": "12-01-2026 10:10:00"
	}
}
```

### DELETE `/api/recipes/{recipe}`

Elimina una receta.

**Response 204** (sin contenido)