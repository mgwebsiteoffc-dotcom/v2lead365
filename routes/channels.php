<?php

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;

Broadcast::channel('user.{userId}', function ($user, int $userId) {
    $result = $user->id === $userId;
    Log::info('[broadcast-auth] user channel check', ['authUserId' => $user?->id, 'requestedUserId' => $userId, 'result' => $result]);
    return $result;
});

Broadcast::channel('business.{ownerId}', function ($user, int $ownerId) {
    $owner = $user->getBusinessOwner() ?? $user;
    $result = $owner && $owner->id === $ownerId;
    Log::info('[broadcast-auth] business channel check', ['authUserId' => $user?->id, 'ownerId' => $owner?->id, 'requestedOwnerId' => $ownerId, 'result' => $result]);
    return $result;
});
