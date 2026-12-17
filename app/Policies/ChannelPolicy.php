<?php

namespace App\Policies;

use App\Models\Channel;
use App\Models\User;

class ChannelPolicy
{
    public function view(User $user, Channel $channel): bool
    {
        return ! $channel->is_private
            || $channel->members()->where('user_id', $user->id)->exists();
    }

    public function update(User $user, Channel $channel): bool
    {
        return $user->id === $channel->owner_id;
    }

    public function delete(User $user, Channel $channel): bool
    {
        return $user->id === $channel->owner_id;
    }

    public function manageMembers(User $user, Channel $channel): bool
    {
        return $channel->is_private && $user->id === $channel->owner_id;
    }
}
