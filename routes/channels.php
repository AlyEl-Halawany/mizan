<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
| Channels are scoped to a merchant. A user may only listen to their own
| merchant's shipments and remittances; platform admins may listen to any.
*/

Broadcast::channel('merchants.{merchantId}.shipments', function (User $user, int $merchantId) {
    return $user->isPlatformAdmin() || (int) $user->merchant_id === $merchantId;
});

Broadcast::channel('merchants.{merchantId}.reconciliation', function (User $user, int $merchantId) {
    return $user->isPlatformAdmin() || (int) $user->merchant_id === $merchantId;
});
