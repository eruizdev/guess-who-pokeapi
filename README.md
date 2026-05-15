# ¿Quién es ese Pokémon? — Taller #8

## Archivos del proyecto

```
/
├── index.html     ← El juego y los reportes (todo en un solo archivo)
├── api.php        ← Backend PHP que habla con PostgreSQL
├── bd.sql         ← Script para crear las tablas en la base de datos
└── logs/
    └── app.log    ← Se crea automáticamente cuando se juega
```

---

## Pasos para instalar

### 1. Crear la base de datos en PostgreSQL

Abre pgAdmin o la terminal de PostgreSQL y ejecuta:

```sql
CREATE DATABASE guess_pokemon;
```

Luego conéctate a esa base de datos y ejecuta el archivo `bd.sql`.
Eso crea las 3 tablas y los 5 usuarios de ejemplo.

### 2. Configurar la conexión en api.php

Abre `api.php` y cambia estas 4 líneas con tus datos reales:

```php
$host   = "localhost";
$dbname = "guess_pokemon";
$user   = "postgres";
$pass   = "tu_password";   // <-- cambia esto
```

### 3. Subir los archivos a un servidor con PHP

Puedes usar XAMPP, WAMP, Laragon o un hosting con PHP.
Solo pon los archivos dentro de `htdocs` (XAMPP) o `www` (WAMP).

### 4. Abrir el juego

Abre el navegador en: `http://localhost/nombre-de-tu-carpeta/index.html`

---

## Qué hace cada archivo

### index.html
- Muestra el juego "¿Quién es ese Pokémon?"
- Consume la PokeAPI para traer pokémon al azar
- Tiene 3 secciones: Jugar, Reporte Global, Historial por Jugador
- Al terminar la partida te permite guardar el puntaje

### api.php
Recibe peticiones del HTML y hace las siguientes operaciones:

| Acción         | Tipo | Qué hace                              |
|----------------|------|---------------------------------------|
| `usuarios`     | GET  | Devuelve la lista de usuarios         |
| `guardar_puntaje` | POST | Inserta puntaje en la BD            |
| `reporte`      | GET  | Consulta puntajes agrupados (semana/mes/todo) |
| `por_usuario`  | GET  | Consulta historial de una persona     |

### bd.sql
Crea 3 tablas:
- `usuarios` — los jugadores registrados
- `puntajes` — cada partida guardada (usuario, puntaje, fecha)
- `logs`     — registro de eventos

---

## Tecnologías usadas
- HTML5 + CSS3 + JavaScript (vanilla)
- PHP con pg_connect (PostgreSQL nativo)
- PokeAPI (https://pokeapi.co) — API pública gratuita
- PostgreSQL como base de datos
