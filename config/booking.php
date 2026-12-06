<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Booking holds
    |--------------------------------------------------------------------------
    |
    | How long a pending-payment booking keeps a room's inventory reserved
    | before it is automatically released.
    |
    */
    'hold_minutes' => env('BOOKING_HOLD_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Proof-of-payment review window
    |--------------------------------------------------------------------------
    |
    | Once a guest uploads proof of payment the hold is extended for this many
    | hours while the property verifies the transaction.
    |
    */
    'proof_review_hours' => env('BOOKING_PROOF_REVIEW_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Booking window
    |--------------------------------------------------------------------------
    */
    'max_advance_days' => env('BOOKING_MAX_ADVANCE_DAYS', 365),
    'min_nights' => 1,
    'max_nights' => 30,

];
