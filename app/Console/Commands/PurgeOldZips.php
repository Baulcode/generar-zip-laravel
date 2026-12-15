<?php

namespace App\Console\Commands;

use App\Models\Export;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Borra los ZIP generados hace más de N horas (y los temporales que se hayan quedado huérfanos). */
class PurgeOldZips extends Command
{
    protected $signature = 'zips:limpiar {--horas= : Antigüedad mínima en horas (por defecto config zip.horas_retencion)}';

    protected $description = 'Elimina los ZIP generados con más de 24 h y sus registros';

    public function handle(): int
    {
        $horas = (int) ($this->option('horas') ?: config('zip.horas_retencion'));
        $limite = now()->subHours($horas);

        $borradas = 0;
        Export::where('created_at', '<', $limite)->each(function (Export $export) use (&$borradas) {
            $export->delete();                           // el modelo borra también el archivo
            $borradas++;
        });

        // Temporales de la descarga directa que no llegaron a enviarse (p. ej. conexión cortada).
        $disk = Storage::disk('local');
        $temporales = 0;
        foreach ($disk->files('tmp') as $file) {
            if ($disk->lastModified($file) < $limite->getTimestamp()) {
                $disk->delete($file);
                $temporales++;
            }
        }

        $this->info("Exportaciones eliminadas: {$borradas}. Temporales eliminados: {$temporales}.");

        return self::SUCCESS;
    }
}
