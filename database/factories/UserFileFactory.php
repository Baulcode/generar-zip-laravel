<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** @extends Factory<\App\Models\UserFile> */
class UserFileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'original_name' => fake()->unique()->word().'.txt',
            'path' => 'users/0/'.Str::uuid().'.txt',
            'mime' => 'text/plain',
            'size' => 0,
        ];
    }

    /** Crea también el archivo en el disco local con el contenido indicado. */
    public function withContent(string $content, ?string $name = null): static
    {
        return $this->state(fn (array $attrs) => [
            'original_name' => $name ?? $attrs['original_name'],
        ])->afterMaking(function ($file) use ($content) {
            $file->path = 'users/'.$file->user_id.'/'.Str::uuid().'.'.(pathinfo($file->original_name, PATHINFO_EXTENSION) ?: 'txt');
            $file->size = strlen($content);
            Storage::disk('local')->put($file->path, $content);
        });
    }
}
