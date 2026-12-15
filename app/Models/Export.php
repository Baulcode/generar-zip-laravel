<?php

namespace App\Models;

use App\Jobs\GenerateZipExport;
use App\Services\ZipBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Export extends Model
{
    use HasFactory;

    public const PENDIENTE = 'pendiente';
    public const LISTO = 'listo';
    public const ERROR = 'error';

    protected $fillable = [
        'user_id', 'source_user_id', 'name', 'status', 'path', 'file_ids',
        'files_count', 'size', 'has_password', 'error', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'file_ids' => 'array',
            'has_password' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (Export $export) {
            if ($export->path) {
                Storage::disk('local')->delete($export->path);
            }
        });
    }

    /**
     * Crea la exportación en estado «pendiente» y encola el Job que genera el ZIP.
     * $source: de quién son los archivos, si no son del dueño del ZIP (panel admin).
     */
    public static function dispatchFor(User $owner, Collection $files, ?string $nombre = null, ?string $password = null, ?User $source = null): self
    {
        $export = $owner->exports()->create([
            'source_user_id' => $source && ! $source->is($owner) ? $source->id : null,
            'name' => ZipBuilder::zipName($nombre),
            'status' => self::PENDIENTE,
            'file_ids' => $files->pluck('id')->all(),
            'files_count' => $files->count(),
            'has_password' => filled($password),
        ]);

        GenerateZipExport::dispatch($export, $password);

        return $export;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourceUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'source_user_id');
    }

    public function isReady(): bool
    {
        return $this->status === self::LISTO && $this->path && Storage::disk('local')->exists($this->path);
    }

    public function badgeClass(): string
    {
        return match ($this->status) {
            self::LISTO => 'text-bg-success',
            self::ERROR => 'text-bg-danger',
            default => 'text-bg-warning',
        };
    }

    /** Datos que consulta la interfaz por polling. */
    public function toStatusArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'size' => $this->size ? \App\Support\Bytes::human($this->size) : null,
            'error' => $this->error,
            'download_url' => $this->isReady() ? route('exports.download', $this) : null,
        ];
    }
}
