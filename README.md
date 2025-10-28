# API de Gestión de Puntos de Georreferencia - Prueba Técnica Backend

**Repositorio:** [https://github.com/melecarlos/pruebatecnicamop](https://github.com/melecarlos/pruebatecnicamop)

API RESTful desarrollada con Laravel 12 para la gestión de puntos de georreferencia en una aplicación de tráfico. Implementa autenticación JWT con Laravel Sanctum, operaciones CRUD protegidas, y búsquedas geoespaciales avanzadas usando PostgreSQL con PostGIS.

## 📋 Tabla de Contenidos

- [Características](#características)
- [Tecnologías Utilizadas](#tecnologías-utilizadas)
- [Requisitos Previos](#requisitos-previos)
- [Instalación](#instalación)
- [Configuración](#configuración)
- [Ejecución](#ejecución)
- [Documentación de la API](#documentación-de-la-api)
- [Ejemplos de Uso](#ejemplos-de-uso)
- [Estructura de la Base de Datos](#estructura-de-la-base-de-datos)

---

## ✨ Características

- ✅ **Registro y autenticación de usuarios** con Laravel Sanctum (JWT)
- ✅ **CRUD completo** de puntos de georreferencia
- ✅ **Búsqueda por proximidad** usando PostGIS (radio en kilómetros)
- ✅ **Filtrado por tipo** de evento (accidente, congestión, obstrucción, otro)
- ✅ **Control de permisos**: solo el creador puede actualizar/eliminar sus puntos
- ✅ **Validaciones robustas** de coordenadas y datos de entrada
- ✅ **Respuestas JSON estandarizadas** con códigos HTTP apropiados
- ✅ **Manejo de errores** completo

---

## 🛠️ Tecnologías Utilizadas

- **Backend**: Laravel 12 (PHP 8.2+)
- **Base de Datos**: PostgreSQL 16 + PostGIS 3.5
- **Autenticación**: Laravel Sanctum
- **Servidor Local**: WampServer (Apache + PHP)
- **Testing**: Postman

---

## 📦 Requisitos Previos

Antes de comenzar, asegúrate de tener instalado:

### 1. WampServer (Windows)

**Descargar e Instalar:**
1. Visita: [https://www.wampserver.com/en/](https://www.wampserver.com/en/)
2. Descarga la versión de 64 bits
3. Ejecuta el instalador y sigue las instrucciones
4. Inicia WampServer (el ícono debe estar en verde)

**Verificar PHP:**
```bash
php -v
# Debe mostrar PHP 8.2 o superior
```

**Verificar Composer:**
```bash
composer --version
# Si no está instalado, descárgalo de: https://getcomposer.org/
```

### 2. PostgreSQL + PostGIS

**Descargar e Instalar PostgreSQL:**
1. Visita: [https://www.postgresql.org/download/windows/](https://www.postgresql.org/download/windows/)
2. Descarga PostgreSQL 16
3. Durante la instalación:
   - Puerto: `5432` (por defecto)
   - Password: Anota el password que configures (ej: `Admin123.`)
   - Marca la opción de instalar **Stack Builder**

**Instalar PostGIS:**
1. Abre **Stack Builder** (incluido con PostgreSQL)
2. Selecciona tu instalación de PostgreSQL
3. En **Spatial Extensions**, marca **PostGIS Bundle**
4. Completa la instalación

**Verificar Instalación:**
- Abre **pgAdmin 4** (instalado con PostgreSQL)
- Conéctate al servidor local
- Verifica que puedas crear bases de datos

### 3. Postman

**Descargar e Instalar:**
1. Visita: [https://www.postman.com/downloads/](https://www.postman.com/downloads/)
2. Descarga e instala Postman
3. Crea una cuenta gratuita (opcional pero recomendado)

---

## 🚀 Instalación

### Paso 1: Clonar el Repositorio
```bash
cd C:\wamp64\www
git clone https://github.com/melecarlos/pruebatecnicamop.git
cd pruebatecnicamop
```

### Paso 2: Instalar Dependencias
```bash
composer install
```

### Paso 3: Configurar Variables de Entorno

Copia el archivo `.env.example` a `.env`:
```bash
copy .env.example .env
```

Edita el archivo `.env` con tus datos:
```env
APP_NAME="API Georeferencia MOP"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pruebatecnicamop
DB_USERNAME=postgres
DB_PASSWORD=Admin123.
```

### Paso 4: Generar Key de la Aplicación
```bash
php artisan key:generate
```

---

## ⚙️ Configuración

### 1. Crear Base de Datos en PostgreSQL

Abre **pgAdmin 4** o usa la terminal:

#### Opción A: Desde pgAdmin 4
1. Click derecho en **Databases** → **Create** → **Database**
2. Nombre: `pruebatecnicamop`
3. Owner: `postgres`
4. Click en **Save**

#### Opción B: Desde Terminal
```bash
# Abrir terminal de PostgreSQL
psql -U postgres

# Dentro de psql:
CREATE DATABASE pruebatecnicamop;
\c pruebatecnicamop
CREATE EXTENSION IF NOT EXISTS postgis;
SELECT PostGIS_Version();
\q
```

### 2. Ejecutar Migraciones
```bash
php artisan migrate
```

Deberías ver:
```
Migration table created successfully.
Migrating: 2025_10_28_030625_create_usuarios_table
Migrated:  2025_10_28_030625_create_usuarios_table (4.74ms)
Migrating: 2025_10_28_031331_create_puntos_georeferencia_table
Migrated:  2025_10_28_031331_create_puntos_georeferencia_table (15.32ms)
```

### 3. Verificar Instalación
```bash
php artisan route:list
```

Deberías ver todas las rutas disponibles.

---

## ▶️ Ejecución

### Iniciar el Servidor
```bash
php artisan serve
```

El servidor estará disponible en: `http://127.0.0.1:8000`

---

## 📖 Documentación de la API

### Base URL
```
http://127.0.0.1:8000
```

### Endpoints Disponibles

| Método | Endpoint | Autenticación | Descripción |
|--------|----------|---------------|-------------|
| POST | `/register` | ❌ No | Registrar nuevo usuario |
| POST | `/login` | ❌ No | Autenticar usuario y obtener token |
| POST | `/logout` | ✅ Sí | Cerrar sesión (revocar token) |
| GET | `/points` | ✅ Sí | Listar todos los puntos (con filtros) |
| GET | `/points/{id}` | ✅ Sí | Obtener un punto específico |
| POST | `/points` | ✅ Sí | Crear nuevo punto |
| PUT | `/points/{id}` | ✅ Sí | Actualizar punto (solo creador) |
| DELETE | `/points/{id}` | ✅ Sí | Eliminar punto (solo creador) |

---

## 📝 Ejemplos de Uso

### 1. Registro de Usuario

**Endpoint:** `POST /register`

**Request:**
```json
{
    "username": "admin_mop",
    "password": "Admin123.",
    "email": "admin@mop.gob.sv"
}
```

**Response (201 Created):**
```json
{
    "message": "Usuario creado exitosamente",
    "usuario": {
        "id": 1,
        "username": "admin_mop",
        "email": "admin@mop.gob.sv",
        "created_at": "2025-10-28T10:30:00.000000Z"
    }
}
```

**Postman:**
- Method: `POST`
- URL: `http://127.0.0.1:8000/register`
- Headers:
  - `Content-Type: application/json`
  - `Accept: application/json`
- Body (raw JSON): Pega el JSON del request arriba

---

### 2. Login

**Endpoint:** `POST /login`

**Request:**
```json
{
    "username": "admin_mop",
    "password": "Admin123."
}
```

**Response (200 OK):**
```json
{
    "message": "Login exitoso",
    "access_token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
    "token_type": "Bearer",
    "usuario": {
        "id": 1,
        "username": "admin_mop",
        "email": "admin@mop.gob.sv"
    }
}
```

**⚠️ IMPORTANTE:** Copia el `access_token` para usarlo en los siguientes endpoints protegidos.

**Postman:**
- Method: `POST`
- URL: `http://127.0.0.1:8000/login`
- Headers: Igual que en registro
- Body (raw JSON): Pega el JSON del request arriba

---

### 3. Crear Punto de Georreferencia

**Endpoint:** `POST /points`

**Headers Requeridos:**
```
Authorization: Bearer {tu_access_token_aquí}
Content-Type: application/json
Accept: application/json
```

**Request:**
```json
{
    "latitud": 13.6929,
    "longitud": -89.2182,
    "tipo": "accidente",
    "descripcion": "Accidente en Boulevard Constitución"
}
```

**Response (201 Created):**
```json
{
    "message": "Punto creado exitosamente",
    "punto": {
        "id": 1,
        "latitud": 13.6929,
        "longitud": -89.2182,
        "tipo": "accidente",
        "descripcion": "Accidente en Boulevard Constitución",
        "created_at": "2025-10-28T10:35:00.000000Z",
        "usuario_creador": {
            "id": 1,
            "username": "admin_mop"
        }
    }
}
```

**Postman:**
- Method: `POST`
- URL: `http://127.0.0.1:8000/points`
- Authorization:
  - Type: `Bearer Token`
  - Token: Pega tu access_token
- Headers:
  - `Content-Type: application/json`
  - `Accept: application/json`
- Body (raw JSON): Pega el JSON del request arriba

**Tipos válidos:**
- `accidente`
- `congestion`
- `obstruccion`
- `otro`

---

### 4. Listar Todos los Puntos

**Endpoint:** `GET /points`

**Headers Requeridos:**
```
Authorization: Bearer {tu_access_token_aquí}
Accept: application/json
```

**Response (200 OK):**
```json
{
    "total": 4,
    "puntos": [
        {
            "id": 1,
            "latitud": 13.6929,
            "longitud": -89.2182,
            "tipo": "accidente",
            "descripcion": "Accidente en Boulevard Constitución",
            "created_at": "2025-10-28T10:35:00.000000Z",
            "usuario_creador": {
                "id": 1,
                "username": "admin_mop"
            }
        },
        {
            "id": 2,
            "latitud": 13.7000,
            "longitud": -89.2200,
            "tipo": "congestion",
            "descripcion": "Tráfico lento en Autopista Sur",
            "created_at": "2025-10-28T10:40:00.000000Z",
            "usuario_creador": {
                "id": 1,
                "username": "admin_mop"
            }
        }
    ]
}
```

**Postman:**
- Method: `GET`
- URL: `http://127.0.0.1:8000/points`
- Authorization: Bearer Token (tu access_token)
- Headers: `Accept: application/json`

---

### 5. Filtrar por Tipo

**Endpoint:** `GET /points?type=accidente`

**Response (200 OK):**
```json
{
    "total": 2,
    "puntos": [
        {
            "id": 1,
            "latitud": 13.6929,
            "longitud": -89.2182,
            "tipo": "accidente",
            "descripcion": "Accidente en Boulevard Constitución",
            "created_at": "2025-10-28T10:35:00.000000Z",
            "usuario_creador": {
                "id": 1,
                "username": "admin_mop"
            }
        }
    ]
}
```

**Postman:**
- Method: `GET`
- URL: `http://127.0.0.1:8000/points?type=accidente`
- Authorization: Bearer Token
- Headers: `Accept: application/json`

---

### 6. Búsqueda por Proximidad (⭐ Característica Principal)

**Endpoint:** `GET /points?lat=13.6929&long=-89.2182&radius=5`

Busca puntos dentro de un radio de **5 kilómetros** desde las coordenadas especificadas.

**Parámetros:**
- `lat`: Latitud del punto central (-90 a 90)
- `long`: Longitud del punto central (-180 a 180)
- `radius`: Radio en kilómetros

**Response (200 OK):**
```json
{
    "total": 3,
    "puntos": [
        {
            "id": 1,
            "latitud": 13.6929,
            "longitud": -89.2182,
            "tipo": "accidente",
            "descripcion": "Accidente en Boulevard Constitución",
            "created_at": "2025-10-28T10:35:00.000000Z",
            "usuario_creador": {
                "id": 1,
                "username": "admin_mop"
            },
            "distancia_km": 0.0
        },
        {
            "id": 3,
            "latitud": 13.6850,
            "longitud": -89.2100,
            "tipo": "obstruccion",
            "descripcion": "Obras en la calle",
            "created_at": "2025-10-28T10:45:00.000000Z",
            "usuario_creador": {
                "id": 1,
                "username": "admin_mop"
            },
            "distancia_km": 1.25
        }
    ]
}
```

**Postman:**
- Method: `GET`
- URL: `http://127.0.0.1:8000/points?lat=13.6929&long=-89.2182&radius=5`
- Authorization: Bearer Token
- Headers: `Accept: application/json`

---

### 7. Filtros Combinados

**Endpoint:** `GET /points?type=accidente&lat=13.6929&long=-89.2182&radius=10`

Busca solo **accidentes** dentro de **10 km**.

**Postman:**
- Method: `GET`
- URL: `http://127.0.0.1:8000/points?type=accidente&lat=13.6929&long=-89.2182&radius=10`
- Authorization: Bearer Token

---

### 8. Obtener Punto Específico

**Endpoint:** `GET /points/{id}`

**Response (200 OK):**
```json
{
    "punto": {
        "id": 1,
        "latitud": 13.6929,
        "longitud": -89.2182,
        "tipo": "accidente",
        "descripcion": "Accidente en Boulevard Constitución",
        "created_at": "2025-10-28T10:35:00.000000Z",
        "updated_at": "2025-10-28T10:35:00.000000Z",
        "usuario_creador": {
            "id": 1,
            "username": "admin_mop",
            "email": "admin@mop.gob.sv"
        }
    }
}
```

**Postman:**
- Method: `GET`
- URL: `http://127.0.0.1:8000/points/1`
- Authorization: Bearer Token

---

### 9. Actualizar Punto

**Endpoint:** `PUT /points/{id}`

**⚠️ Solo el creador del punto puede actualizarlo.**

**Request:**
```json
{
    "descripcion": "Accidente resuelto - tránsito normal",
    "tipo": "otro"
}
```

**Response (200 OK):**
```json
{
    "message": "Punto actualizado exitosamente",
    "punto": {
        "id": 1,
        "latitud": 13.6929,
        "longitud": -89.2182,
        "tipo": "otro",
        "descripcion": "Accidente resuelto - tránsito normal",
        "updated_at": "2025-10-28T11:00:00.000000Z",
        "usuario_creador": {
            "id": 1,
            "username": "admin_mop"
        }
    }
}
```

**Postman:**
- Method: `PUT`
- URL: `http://127.0.0.1:8000/points/1`
- Authorization: Bearer Token
- Body (raw JSON): Pega el JSON del request arriba

**Nota:** Puedes actualizar solo los campos que necesites (latitud, longitud, tipo, descripción).

---

### 10. Eliminar Punto

**Endpoint:** `DELETE /points/{id}`

**⚠️ Solo el creador del punto puede eliminarlo.**

**Response (200 OK):**
```json
{
    "message": "Punto eliminado exitosamente"
}
```

**Postman:**
- Method: `DELETE`
- URL: `http://127.0.0.1:8000/points/1`
- Authorization: Bearer Token

---

### 11. Logout

**Endpoint:** `POST /logout`

**Response (200 OK):**
```json
{
    "message": "Sesión cerrada exitosamente"
}
```

**Postman:**
- Method: `POST`
- URL: `http://127.0.0.1:8000/logout`
- Authorization: Bearer Token

---

## 🗄️ Estructura de la Base de Datos

### Tabla: `usuarios`

| Campo | Tipo | Descripción |
|-------|------|-------------|
| id | SERIAL | ID único del usuario (auto-incrementable) |
| username | VARCHAR(50) | Nombre de usuario (único) |
| password | VARCHAR(255) | Contraseña hasheada con bcrypt |
| email | VARCHAR(100) | Email del usuario (opcional) |
| created_at | TIMESTAMP | Fecha de creación |
| updated_at | TIMESTAMP | Fecha de última actualización |

### Tabla: `puntos_georeferencia`

| Campo | Tipo | Descripción |
|-------|------|-------------|
| id | SERIAL | ID único del punto (auto-incrementable) |
| latitud | DECIMAL(10,8) | Latitud (-90 a 90) |
| longitud | DECIMAL(11,8) | Longitud (-180 a 180) |
| ubicacion | GEOGRAPHY(Point) | Geometría PostGIS (auto-generada) |
| tipo | ENUM | Tipo: accidente, congestion, obstruccion, otro |
| descripcion | TEXT | Descripción del punto (opcional) |
| usuario_creador | INTEGER | Foreign Key → usuarios(id) |
| created_at | TIMESTAMP | Fecha de creación |
| updated_at | TIMESTAMP | Fecha de última actualización |

**Índices:**
- `idx_puntos_ubicacion` (GIST) - Para búsquedas espaciales eficientes
- `idx_puntos_tipo` - Para filtrar por tipo
- `idx_usuario_creador` - Para búsquedas por creador

**Trigger:**
- `trigger_actualizar_ubicacion` - Auto-genera el campo `ubicacion` desde latitud/longitud

---

## 🧪 Casos de Prueba

### Validaciones Exitosas

✅ **Coordenadas válidas:**
- Latitud: -90 a 90
- Longitud: -180 a 180

✅ **Tipos válidos:**
- `accidente`, `congestion`, `obstruccion`, `otro`

### Errores Comunes

❌ **401 Unauthorized:**
```json
{
    "message": "Unauthenticated."
}
```
**Solución:** Verifica que estés enviando el token en el header Authorization.

❌ **403 Forbidden:**
```json
{
    "message": "No tienes permiso para actualizar este punto. Solo el creador puede modificarlo."
}
```
**Solución:** Solo el usuario que creó el punto puede actualizarlo o eliminarlo.

❌ **404 Not Found:**
```json
{
    "message": "Punto no encontrado"
}
```
**Solución:** Verifica que el ID del punto existe en la base de datos.

❌ **400 Bad Request (Validación):**
```json
{
    "message": "Error de validación",
    "errors": {
        "latitud": ["La latitud debe estar entre -90 y 90"],
        "tipo": ["Tipo inválido. Debe ser: accidente, congestion, obstruccion u otro"]
    }
}
```
**Solución:** Revisa que los datos enviados cumplan con las validaciones.

---

## 🔧 Troubleshooting

### Error: "SQLSTATE[08006] Could not connect to server"

**Solución:**
1. Verifica que PostgreSQL esté corriendo
2. Confirma las credenciales en el archivo `.env`
3. Asegúrate que el puerto sea el correcto (5432)

### Error: "PostGIS not found"

**Solución:**
```sql
-- Ejecutar en pgAdmin o psql:
\c pruebatecnicamop
CREATE EXTENSION IF NOT EXISTS postgis;
SELECT PostGIS_Version();
```

### Error: "Route not found"

**Solución:**
```bash
php artisan route:clear
php artisan config:clear
php artisan cache:clear
php artisan route:list
```

---

## 📌 Notas Importantes

1. **Tokens:** Los tokens de acceso no expiran por defecto en esta implementación. En producción, considera configurar expiración de tokens.

2. **CORS:** Si necesitas consumir la API desde un frontend en diferente dominio, configura CORS en `config/cors.php`.

3. **Rate Limiting:** Laravel incluye rate limiting por defecto (60 requests/minuto). Puedes ajustarlo en `app/Providers/AppServiceProvider.php`.

4. **Testing:** Para pruebas automatizadas, considera usar PHPUnit o Pest.

---

## 👨‍💻 Autor

**Prueba Técnica Backend - API Georeferencia**  
Ministerio de Obras Públicas (MOP) - El Salvador

---
