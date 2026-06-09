# BibliotecaBack

API REST en PHP 8 con Flight PHP para el Sistema de Gestión de Biblioteca Universitaria.

## Requisitos

- PHP 8.x con `pdo_pgsql`
- Composer
- Flight PHP (`flightphp/core`)
- PostgreSQL 16 o superior
- Base de datos creada con el nombre `biblioteca`

## Configuración

```bash
composer install
cp .env.example .env
```

Edita `.env` si tu usuario o contraseña de PostgreSQL no son los valores por defecto:

```env
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=biblioteca
DB_USER=postgres
DB_PASSWORD=
```

## Crear tablas

Ejecuta el archivo `database/schema.sql` en la base `biblioteca`.

Con `psql`:

```bash
psql -U postgres -d biblioteca -f database/schema.sql
psql -U postgres -d biblioteca -f database/seed.sql
```

También puedes abrir esos archivos en pgAdmin y ejecutarlos.

Como alternativa, después de configurar `.env`, puedes ejecutar todo desde PHP:

```bash
php scripts/migrate.php --seed
```

## Ejecutar API

```bash
php -S 127.0.0.1:8000 -t public
```

La API queda disponible en:

```text
http://127.0.0.1:8000/api
```

## Endpoints principales

- `GET /api/health`
- `GET|POST /api/libros`
- `GET|POST /api/autores`
- `GET|POST /api/categorias`
- `GET|POST /api/estudiantes`
- `GET|POST /api/usuarios`
- `GET|POST /api/prestamos`
- `POST /api/prestamos/{id}/devolver`
- `GET|POST /api/devoluciones`
- `GET /api/historial`
- `GET /api/libros-disponibles`
- `GET /api/reportes/resumen`
- `GET /api/reportes/prestamos`

## Ejemplos

Registrar un libro:

```bash
curl -X POST http://127.0.0.1:8000/api/libros \
  -H "Content-Type: application/json" \
  -d '{"titulo":"PostgreSQL avanzado","isbn":"PG-001","total_ejemplares":3,"disponibles":3}'
```

Registrar un préstamo:

```bash
curl -X POST http://127.0.0.1:8000/api/prestamos \
  -H "Content-Type: application/json" \
  -d '{"libro_id":1,"estudiante_id":1,"fecha_limite":"2026-06-20"}'
```

Registrar devolución:

```bash
curl -X POST http://127.0.0.1:8000/api/prestamos/1/devolver \
  -H "Content-Type: application/json" \
  -d '{"estado_ejemplar":"bueno","observaciones":"Sin daños"}'
```
