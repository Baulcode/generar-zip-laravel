<?php

namespace App\Policies;

use App\Models\Export;
use App\Models\User;

/** Cada usuario solo ve, descarga y borra sus propios ZIP (el admin incluido). */
class ExportPolicy
{
    public function view(User $user, Export $export): bool
    {
        return $export->user_id === $user->id;
    }

    public function download(User $user, Export $export): bool
    {
        return $export->user_id === $user->id;
    }

    public function delete(User $user, Export $export): bool
    {
        return $export->user_id === $user->id;
    }
}
