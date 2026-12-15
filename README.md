# Generar ZIP en Laravel y descargarlo

Proyecto de ejemplo en Laravel para subir archivos a almacenamiento privado, seleccionarlos y
**generar un ZIP** con `ZipArchive` que se descarga al momento con
`response()->download(...)->deleteFileAfterSend()`. Incluye una variante por **streaming** (el ZIP
se genera mientras se descarga, sin archivo temporal), ZIP con **contraseña AES-256**, nombre
personalizado con fecha y **exportaciones grandes en segundo plano** con un Job en cola, cuyo estado
consulta la interfaz por polling.

![Generar ZIP en Laravel: proyecto gratis](docs/img/portada-generar-zip-laravel.png)

## Características

- Login con 3 usuarios de prueba (uno administrador).
- Subida de archivos por usuario a `storage/app/private`, con listado y borrado. Validación de tipo (extensión y contenido real) y tamaño (5 MB por archivo).
- Selección de archivos y botón **Generar ZIP**: se crea con `ZipArchive` en una carpeta temporal y se borra tras enviarlo (`deleteFileAfterSend()`).
- Variante por **streaming** con [maennchen/zipstream-php](https://github.com/maennchen/ZipStream-PHP): no escribe el ZIP en disco.
- ZIP con **contraseña** opcional (cifrado AES-256) y nombre personalizado con fecha: `facturas-del-mes-2026-12-15_103000.zip`.
- **Exportaciones en segundo plano**: Job `ShouldQueue` (cifrado con `ShouldBeEncrypted` para no guardar la contraseña en claro), tabla `exports` con estado *pendiente*, *listo* o *error* y la ruta del ZIP. Las selecciones de más de 20 MB pasan a la cola automáticamente.
- **Mis descargas**: historial de ZIP con descarga y borrado; la página consulta el estado con `fetch` cada 2 segundos y muestra el botón de descarga cuando el ZIP está listo.
- Comando programado `zips:limpiar` (cada hora) que borra los ZIP con más de 24 h y los temporales huérfanos.
- **Panel del admin**: exportaciones de todos los usuarios y ZIP con los archivos de un usuario concreto.
- Seguridad: `ExportPolicy` (cada usuario solo descarga sus ZIP, el admin incluido), ids de archivos de otro usuario rechazados (403), nombres de entrada saneados contra *zip slip*, comprobación de que la ruta servida está dentro de la carpeta del usuario, límite de tamaño total (50 MB) y de número de archivos, y aviso si la extensión `zip` de PHP no está activa.
- Seeder con 3 usuarios y 15 archivos de ejemplo (txt, csv, pdf e imágenes PNG generados por código).
- Interfaz en español con Blade y Bootstrap 5 por CDN (sin compilar nada).
- 24 tests de Feature: subida, generación del ZIP y lectura de su contenido con `ZipArchive`, contraseña, streaming, descarga autorizada y prohibida (403), Job en cola con `Queue::fake()`, borrado del temporal y limpieza programada.

## Requisitos

- PHP 8.3 o superior (lo exige Laravel 13) con las extensiones `zip` y SQLite (`pdo_sqlite`); GD solo para las imágenes del seeder
- Composer
- Extensión SQLite

## Instalación

1. Clona el repositorio:
   ```bash
   git clone https://github.com/Baulcode/generar-zip-laravel.git
   ```
2. Entra en la carpeta:
   ```bash
   cd generar-zip-laravel
   ```
3. Instala las dependencias:
   ```bash
   composer install
   ```
4. Crea el archivo de entorno:
   ```bash
   cp .env.example .env
   ```
5. Genera la clave de la aplicación:
   ```bash
   php artisan key:generate
   ```
6. Crea la base de datos SQLite (si no existe):
   ```bash
   touch database/database.sqlite
   ```
7. Ejecuta las migraciones y carga los usuarios y archivos de ejemplo:
   ```bash
   php artisan migrate --seed
   ```
8. Arranca el servidor:
   ```bash
   php artisan serve
   ```
9. En otra terminal, arranca el worker de la cola (para las exportaciones en segundo plano):
   ```bash
   php artisan queue:work
   ```
10. Abre http://127.0.0.1:8000 en el navegador.

Usuarios de prueba (contraseña `password` en los tres):

| Email | Rol |
|---|---|
| `admin@example.com` | Administrador |
| `laura@example.com` | Usuario (facturas, CSV y notas) |
| `carlos@example.com` | Usuario (imágenes, informe y CSV) |

Para ejecutar los tests: `php artisan test`

En producción, añade al cron `* * * * * php artisan schedule:run` para que se ejecute la limpieza de ZIP antiguos.

## Uso

- **Mis archivos** (`/archivos`): sube archivos, marca los que quieras, escribe un nombre para el ZIP y,
  si quieres, una contraseña. Después elige **Generar ZIP** (descarga inmediata), **Streaming** (sin archivo
  temporal; no admite contraseña) o **En segundo plano** (para selecciones grandes).

  ![Listado de archivos con cuatro seleccionados, nombre del ZIP, contraseña y el botón Generar ZIP](docs/img/listado-archivos-generar-zip-laravel.png)

- **El ZIP descargado** contiene los archivos con su nombre original (saneado) y comprimidos con Deflate:

  ![Contenido del ZIP descargado: siete archivos PNG, PDF, CSV y TXT con su tamaño original y comprimido](docs/img/contenido-zip-descargado.png)

- **Mis descargas** (`/mis-descargas`): historial de ZIP generados en segundo plano con su estado
  (*pendiente*, *listo* o *error*). Se actualiza sola y muestra el botón **Descargar** cuando el ZIP está listo.

  ![Historial Mis descargas con exportaciones en estado pendiente, error y listo, y botones de descarga](docs/img/mis-descargas-estados-exportaciones.png)

- **Panel admin** (`/admin`, solo `admin@example.com`): usuarios con su número de archivos, botón
  **ZIP de sus archivos** y listado de las exportaciones de todos los usuarios.

Los archivos subidos se guardan en `storage/app/private/users/{id}` con un nombre aleatorio, y los ZIP
en `storage/app/private/exports/{id}`. Los límites se cambian en `.env` (`ZIP_MAX_TOTAL_MB`,
`ZIP_UMBRAL_COLA_MB`, `ZIP_HORAS_RETENCION`…) o en `config/zip.php`.

## Artículos relacionados

| Artículos relacionados | |
|---|---|
| [Proteger archivos privados y descargas en Laravel paso a paso](https://www.baulphp.com/blog/proteger-archivos-privados-descargas-laravel/) | [Cómo subir archivos en Laravel correctamente](https://www.baulphp.com/blog/como-subir-archivos-laravel-correctamente/) |
| [Backups automáticos de bases de datos en Laravel paso a paso](https://www.baulphp.com/blog/backups-automaticos-base-de-datos-laravel/) | [Eliminar archivos o carpetas dentro del directorio storage_path()](https://www.baulphp.com/blog/eliminar-archivos-o-carpetas-dentro-del-directorio-storage_path/) |
| [Comprimir archivos ZIP con PHP: Ejemplo completo](https://www.baulphp.com/blog/comprimir-archivos-zip-con-php-ejemplo-completo/) | [Cómo descomprimir y leer archivos ZIP con PHP](https://www.baulphp.com/blog/como-descomprimir-y-leer-archivos-zip-con-php/) |
| [Generar ZIP de una carpeta con PHP](https://www.baulphp.com/download/generar-zip-de-una-carpeta-con-php/) | [Sistema subir, descargar y eliminar ficheros usando PHP](https://www.baulphp.com/download/sistema-subir-descargar-y-eliminar-ficheros-usando-php/) |

## Licencia

Este proyecto se distribuye bajo la licencia [MIT](https://opensource.org/licenses/MIT).
