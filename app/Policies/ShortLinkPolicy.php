<?php

namespace App\Policies;

use App\Models\ShortLink;
use App\Models\User;

class ShortLinkPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ShortLink $shortLink): bool
    {
        return $shortLink->user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ShortLink $shortLink): bool
    {
        return $shortLink->user_id === $user->getKey();
    }

    public function disable(User $user, ShortLink $shortLink): bool
    {
        return $shortLink->user_id === $user->getKey();
    }
}
