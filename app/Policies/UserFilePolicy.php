<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserFile;

class UserFilePolicy
{
    public function delete(User $user, UserFile $file): bool
    {
        return $file->user_id === $user->id;
    }
}
