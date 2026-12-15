# Bingo musical

## Ejecutar el proyecto

Pasos para Windows con PowerShell. Necesitas Docker Desktop y Node.js con npm.

### Primera vez

1. Abre PowerShell en la carpeta del proyecto y crea la configuración local:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Edita `.env` y cambia `DB_PASSWORD` y `DB_ROOT_PASSWORD` por contraseñas locales. No subas `.env` a Git.

2. Construye y arranca PHP/Apache y MariaDB:

```powershell
docker compose up -d --build
```

3. Crea las tablas de MariaDB una vez:

```powershell
Get-Content .\sql\mariadb\01-esquema.sql | docker compose exec -T mariadb sh -c 'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" bingo'
```

4. En otra terminal, instala las dependencias e inicia React:

```powershell
cd frontend
npm install
npm run dev -- --port 5174
```

Deja Docker y Vite en marcha mientras usas la aplicación. Abre una de estas direcciones:

- PHP/HTML: <http://localhost:8093/php/carton.php>
- React: <http://localhost:5174/>
- Portada PHP: <http://localhost:8093/>

### Arranques siguientes

Desde la raíz del proyecto, arranca Docker:

```powershell
docker compose up -d
```

En otra terminal, inicia React. No hace falta repetir `npm install` salvo que cambien las dependencias:

```powershell
cd frontend
npm run dev -- --port 5174
```

Para detener React, pulsa `Ctrl+C` en su terminal. Para parar Docker sin borrar los datos de MariaDB:

```powershell
docker compose down
```

## Catálogo Supabase

Sin configurar Supabase, el catálogo local de prueba permite iniciar la aplicación. Para conectar un proyecto Supabase, ejecuta `sql/supabase/01-catalogo.sql` y `sql/supabase/02-semilla-catalogo.sql` en SQL Editor. Después añade `SUPABASE_URL` y `SUPABASE_PUBLISHABLE_KEY` a `.env` y recrea PHP:

```powershell
docker compose up -d --force-recreate web
```

Usa solo la publishable key. No pongas claves de Supabase en React ni publiques `.env`.

## Audios

Los archivos MP3 no se incluyen en este repositorio. Para probar la reproducción, añade al directorio `backend/public/audio` audio propio o con licencia y usa los nombres definidos en el catálogo.

## Arquitectura

- PHP aplica las reglas, sirve la interfaz HTML y expone la API JSON.
- React presenta la segunda interfaz y se comunica con PHP por HTTP.
- MariaDB guarda las cuentas y las partidas.
- Supabase ofrece el catálogo de canciones activas.
- Docker Compose ejecuta PHP/Apache y MariaDB en local.
