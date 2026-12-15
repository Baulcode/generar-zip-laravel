<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class UserFile extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'original_name', 'path', 'mime', 'size'];

    protected static function booted(): void
    {
        // Al borrar el registro se borra también el archivo del almacenamiento privado.
        static::deleted(fn (UserFile $file) => Storage::disk('local')->delete($file->path));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));
    }

    public function icon(): string
    {
        return match ($this->extension()) {
            'pdf' => 'bi-file-earmark-pdf text-danger',
            'csv', 'xlsx' => 'bi-file-earmark-spreadsheet text-success',
            'jpg', 'jpeg', 'png', 'gif', 'webp' => 'bi-file-earmark-image text-primary',
            'docx' => 'bi-file-earmark-word text-primary',
            default => 'bi-file-earmark-text text-secondary',
        };
    }
}
