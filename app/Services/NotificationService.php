<?php

namespace App\Services;

use App\Events\UserNotificationUpdated;
use App\Models\DeviceToken;
use App\Models\PlatformNotification;
use App\Models\User;

class NotificationService
{
    public function __construct(protected FcmService $fcmService) {}

    public function send(
        User $user,
        string $title,
        string $message,
        string $type = 'info',
        ?string $actionUrl = null,
        ?array $data = null
    ): ?PlatformNotification {
        try {
            $notification = PlatformNotification::create([
                'user_id' => $user->id,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'action_url' => $actionUrl,
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            // Notifications are best-effort: never let them fail message or automation handling.
            \Log::warning('Platform notification not stored: ' . $e->getMessage());

            return null;
        }

        // Send push notification to mobile devices
        $this->sendPushNotification($user, $title, $message, $data);

        try {
            event(new UserNotificationUpdated($user->id, $this->getUnreadCount($user), $notification));
        } catch (\Exception $e) {
            \Log::warning('Pusher broadcast failed: ' . $e->getMessage());
        }

        return $notification;
    }

    public function sendToMultiple(array $userIds, string $title, string $message, string $type = 'info'): void
    {
        foreach ($userIds as $userId) {
            PlatformNotification::create([
                'user_id' => $userId,
                'title' => $title,
                'message' => $message,
                'type' => $type,
            ]);
        }
    }

    public function markAllRead(User $user): void
    {
        PlatformNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        try {
            event(new UserNotificationUpdated($user->id, 0));
        } catch (\Exception $e) {
            \Log::warning('Pusher broadcast failed: ' . $e->getMessage());
        }
    }

    public function getUnreadCount(User $user): int
    {
        return PlatformNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();
    }

    protected function sendPushNotification(User $user, string $title, string $body, ?array $data = null): void
    {
        $tokens = DeviceToken::where('user_id', $user->id)
            ->where('is_active', true)
            ->pluck('token')
            ->toArray();

        if (empty($tokens)) return;

        try {
            $invalidTokens = $this->fcmService->sendToTokens($tokens, $title, $body, $data);

            if (!empty($invalidTokens)) {
                DeviceToken::where('user_id', $user->id)
                    ->whereIn('token', $invalidTokens)
                    ->update(['is_active' => false]);
            }
        } catch (\Exception $e) {
            \Log::error('Push notification failed: ' . $e->getMessage());
        }
    }
}
