<?php

namespace App\Jobs;

use App\Exceptions\ZipException;
use App\Models\Export;
use App\Models\UserFile;
use App\Services\ZipBuilder;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Genera en segundo plano el ZIP de una exportación.
 * ShouldBeEncrypted: la contraseña del ZIP no se guarda en claro en la tabla jobs.
 */
class GenerateZipExport implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(
        public Export $export,
        #[\SensitiveParameter] public ?string $password = null,
    ) {}

    public function handle(ZipBuilder $zip): void
    {
        $export = $this->export->fresh();
        if (! $export || $export->status === Export::LISTO) {
            return;                                    // se borró mientras esperaba, o ya se hizo
        }

        $ownerId = $export->source_user_id ?? $export->user_id;
        $files = UserFile::whereIn('id', $export->file_ids)->where('user_id', $ownerId)->get();

        // Ruta privada propia de cada usuario, con un prefijo aleatorio para que no se pueda adivinar.
        $path = 'exports/'.$export->user_id.'/'.Str::random(8).'-'.$export->name;
        try {
            $absolute = $zip->toFile($files, $path, $this->password);
        } catch (ZipException $e) {
            $this->fail($e);                          // error de datos: no tiene sentido reintentar

            return;
        }

        $export->update([
            'status' => Export::LISTO,
            'path' => $path,
            'size' => filesize($absolute),
            'files_count' => $files->count(),
            'error' => null,
            'completed_at' => now(),
        ]);
    }

    public function failed(?Throwable $e): void
    {
        $this->export->update([
            'status' => Export::ERROR,
            'error' => $e?->getMessage() ?: 'Error desconocido al generar el ZIP.',
        ]);
    }
}
