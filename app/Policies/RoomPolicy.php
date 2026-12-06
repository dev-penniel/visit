<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isBusinessAdmin();
    }

    public function view(User $user, Room $room): bool
    {
        return $user->isPlatformAdmin() || $this->isMember($user, $room->business);
    }

    public function create(User $user): bool
    {
        $business = $user->currentBusiness();

        return $user->isBusinessAdmin()
            && $business !== null
            && $business->isApproved()
            && $business->activeSubscription() !== null
            && ! $business->hasReachedLimit('rooms');
    }

    public function update(User $user, Room $room): bool
    {
        return $this->isMember($user, $room->business)
            && $room->business->activeSubscription() !== null;
    }

    public function delete(User $user, Room $room): bool
    {
        return $this->update($user, $room);
    }

    private function isMember(User $user, Business $business): bool
    {
        return $user->isBusinessAdmin()
            && $user->businesses()->whereKey($business->getKey())->exists();
    }
}
