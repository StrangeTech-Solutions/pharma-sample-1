<?php

namespace App\Policies;

use App\Models\User;

class EntryPolicy
{
    public function manage(User $user): bool
    {
        return $user->getKey() === 1;
    }
}
