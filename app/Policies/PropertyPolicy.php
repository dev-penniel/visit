<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isBusinessAdmin();
    }

    public function view(User $user, Property $property): bool
    {
        return $user->isPlatformAdmin() || $this->isMember($user, $property->business);
    }

    public function create(User $user): bool
    {
        $business = $user->currentBusiness();

        return $user->isBusinessAdmin()
            && $business !== null
            && $business->isApproved()
            && $business->activeSubscription() !== null
            && ! $business->hasReachedLimit('properties');
    }

    public function update(User $user, Property $property): bool
    {
        return $this->isMember($user, $property->business)
            && $property->business->activeSubscription() !== null;
    }

    public function delete(User $user, Property $property): bool
    {
        return $this->update($user, $property);
    }

    private function isMember(User $user, Business $business): bool
    {
        return $user->isBusinessAdmin()
            && $user->businesses()->whereKey($business->getKey())->exists();
    }
}
