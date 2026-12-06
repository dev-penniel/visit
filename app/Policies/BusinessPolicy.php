<?php

namespace App\Policies;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isBusinessAdmin() || $user->isPlatformAdmin();
    }

    public function view(User $user, Business $business): bool
    {
        return $user->isPlatformAdmin() || $this->isMember($user, $business);
    }

    public function create(User $user): bool
    {
        return $user->isBusinessAdmin() || $user->isCustomer();
    }

    public function update(User $user, Business $business): bool
    {
        return $this->isMember($user, $business)
            && $business->status !== BusinessStatus::Suspended;
    }

    public function manageStaff(User $user, Business $business): bool
    {
        return $this->update($user, $business);
    }

    public function approve(User $user, Business $business): bool
    {
        return $user->isPlatformAdmin()
            && in_array($business->status, [BusinessStatus::Pending, BusinessStatus::Rejected], true);
    }

    public function reject(User $user, Business $business): bool
    {
        return $user->isPlatformAdmin() && in_array($business->status, [BusinessStatus::Pending, BusinessStatus::Approved], true);
    }

    public function suspend(User $user, Business $business): bool
    {
        return $user->isPlatformAdmin() && $business->status === BusinessStatus::Approved;
    }

    public function reactivate(User $user, Business $business): bool
    {
        return $user->isPlatformAdmin() && $business->status === BusinessStatus::Suspended;
    }

    private function isMember(User $user, Business $business): bool
    {
        return $user->isBusinessAdmin()
            && $user->businesses()->whereKey($business->getKey())->exists();
    }
}
