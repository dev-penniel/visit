<?php

namespace App\Policies;

use App\Models\Subscription;
use App\Models\User;

class SubscriptionPolicy
{
    public function view(User $user, Subscription $subscription): bool
    {
        return $user->isPlatformAdmin()
            || ($user->isBusinessAdmin() && $user->businesses()->whereKey($subscription->business_id)->exists());
    }

    public function update(User $user, Subscription $subscription): bool
    {
        return $user->isBusinessAdmin()
            && $user->businesses()->whereKey($subscription->business_id)->exists();
    }

    public function manage(User $user): bool
    {
        return $user->isPlatformAdmin();
    }
}
