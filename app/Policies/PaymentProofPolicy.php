<?php

namespace App\Policies;

use App\Models\PaymentProof;
use App\Models\User;

class PaymentProofPolicy
{
    public function view(User $user, PaymentProof $proof): bool
    {
        return $user->isPlatformAdmin()
            || $proof->booking->customer_id === $user->id
            || $this->isBusinessMember($user, $proof);
    }

    public function verify(User $user, PaymentProof $proof): bool
    {
        return $user->isPlatformAdmin() || $this->isBusinessMember($user, $proof);
    }

    private function isBusinessMember(User $user, PaymentProof $proof): bool
    {
        return $user->isBusinessAdmin()
            && $user->businesses()->whereKey($proof->business_id)->exists();
    }
}
