<?php

namespace App\Services;

use App\Exceptions\ZipException;
use App\Models\UserFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;
use ZipStream\ZipStream;

/**
 * Crea archivos ZIP a partir de los archivos privados de los usuarios.
 *
 * - toFile(): ZIP en disco con ZipArchive (admite contraseña AES-256).
 * - stream(): ZIP generado al vuelo con ZipStream, sin escribirlo en disco.
 */
class ZipBuilder
{
    /** Comprueba que la extensión zip de PHP está activa. */
    public static function available(): bool
    {
        return extension_loaded('zip') && class_exists(ZipArchive::class);
    }

    public function ensureAvailable(): void
    {
        if (! self::available()) {
            throw new ZipException('La extensión zip de PHP no está activa: actívala en php.ini (extension=zip).');
        }
    }

    /**
     * Nombre seguro para una entrada del ZIP: sin carpetas, sin «..», sin caracteres
     * de control ni separadores. Evita el «zip slip» al descomprimir.
     */
    public static function safeEntryName(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);                                     // quita cualquier ruta
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name);       // caracteres de control
        $name = preg_replace('/[<>:"|?*]/', '_', $name);             // reservados en Windows
        $name = trim(str_replace('..', '_', $name), " .\t");

        // Si no queda nada útil («..», «___»), un nombre genérico.
        return preg_match('/^[_.\s]*$/', $name) ? 'archivo' : Str::limit($name, 150, '');
    }

    /** Nombre del ZIP: slug del texto del usuario + fecha (facturas-2026-12-15_103000.zip). */
    public static function zipName(?string $base): string
    {
        $slug = Str::slug((string) $base) ?: 'archivos';

        return Str::limit($slug, 60, '').'-'.now()->format('Y-m-d_His').'.zip';
    }

    /**
     * Valida la selección (número de archivos y tamaño total) y devuelve los archivos
     * con un nombre de entrada único y saneado.
     *
     * @param  Collection<int, UserFile>  $files
     * @return array<string, UserFile> nombre de la entrada => archivo
     */
    public function entries(Collection $files): array
    {
        if ($files->isEmpty()) {
            throw new ZipException('No hay archivos que comprimir.');
        }
        if ($files->count() > config('zip.max_archivos')) {
            throw new ZipException('Como máximo se pueden comprimir '.config('zip.max_archivos').' archivos.');
        }

        $total = $files->sum('size');
        $max = config('zip.max_total_mb') * 1024 * 1024;
        if ($total > $max) {
            throw new ZipException('Los archivos seleccionados ocupan más de '.config('zip.max_total_mb').' MB.');
        }

        $entries = [];
        foreach ($files as $file) {
            if (! Storage::disk('local')->exists($file->path)) {
                throw new ZipException("No se encuentra el archivo «{$file->original_name}».");
            }

            $name = self::safeEntryName($file->original_name);
            $base = pathinfo($name, PATHINFO_FILENAME);
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $i = 2;
            while (isset($entries[$name])) {                          // nombres repetidos: «foto (2).png»
                $name = $base." ({$i})".($ext !== '' ? '.'.$ext : '');
                $i++;
            }
            $entries[$name] = $file;
        }

        return $entries;
    }

    /**
     * Crea el ZIP en $relativePath (disco local) y devuelve su ruta absoluta.
     *
     * @param  Collection<int, UserFile>  $files
     */
    public function toFile(Collection $files, string $relativePath, ?string $password = null): string
    {
        $this->ensureAvailable();
        $entries = $this->entries($files);

        $disk = Storage::disk('local');
        $disk->makeDirectory(dirname($relativePath));
        $target = $disk->path($relativePath);

        $zip = new ZipArchive;
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new ZipException('No se pudo crear el archivo ZIP.');
        }
        if ($password !== null && $password !== '') {
            $zip->setPassword($password);
        }

        foreach ($entries as $name => $file) {
            $zip->addFile($disk->path($file->path), $name);
            if ($password !== null && $password !== '') {
                $zip->setEncryptionName($name, ZipArchive::EM_AES_256);
            }
        }

        if (! $zip->close()) {
            @unlink($target);
            throw new ZipException('No se pudo guardar el archivo ZIP.');
        }

        return $target;
    }

    /**
     * Escribe el ZIP directamente en la salida (streaming): no se guarda nada en disco
     * y el navegador empieza a recibir datos desde el primer archivo.
     *
     * @param  array<string, UserFile>  $entries  resultado de entries()
     */
    public function stream(array $entries): void
    {
        $zip = new ZipStream(sendHttpHeaders: false, defaultEnableZeroHeader: true);
        $disk = Storage::disk('local');

        foreach ($entries as $name => $file) {
            $stream = $disk->readStream($file->path);
            $zip->addFileFromStream(fileName: $name, stream: $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $zip->finish();
    }
}
