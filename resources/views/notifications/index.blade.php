@extends('layouts.app')
@section('title', 'Notifications')
@section('page-title', 'Notifications')

@section('content')
<div class="space-y-4">
    <div class="flex justify-between items-center">
        <p class="text-sm text-gray-500"><span id="notificationTotalCount">{{ $notifications->total() }}</span> notifications</p>
        <div class="flex items-center gap-3">
            @if($notifications->where('is_read', false)->count() > 0)
                <form method="POST" action="{{ route('notifications.readAll') }}">
                    @csrf
                    <button type="submit" class="text-sm text-emerald-600 hover:text-emerald-700 font-medium">
                        <i class="fas fa-check-double mr-1"></i> Mark all as read
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div id="notificationsList" class="space-y-4">
    @forelse($notifications as $notification)
        <div class="bg-white rounded-lg shadow p-4 flex items-start gap-4 {{ $notification->is_read ? 'opacity-60' : 'border-l-4 border-emerald-500' }}" data-notification-id="{{ $notification->id }}">
            <div class="flex-shrink-0 mt-1">
                @php
                    $iconMap = [
                        'message' => 'fas fa-comment text-blue-500',
                        'campaign' => 'fas fa-bullhorn text-purple-500',
                        'wallet' => 'fas fa-wallet text-emerald-500',
                        'warning' => 'fas fa-exclamation-triangle text-yellow-500',
                        'error' => 'fas fa-exclamation-circle text-red-500',
                        'success' => 'fas fa-check-circle text-green-500',
                        'info' => 'fas fa-info-circle text-blue-500',
                    ];
                @endphp
                <i class="{{ $iconMap[$notification->type] ?? 'fas fa-bell text-gray-400' }} text-lg"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900">{{ $notification->title }}</p>
                <p class="text-sm text-gray-500 mt-0.5">{{ $notification->message }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
            </div>
            @unless($notification->is_read)
                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                    @csrf
                    <button type="submit" class="text-xs text-gray-400 hover:text-gray-600" title="Mark as read">
                        <i class="fas fa-check"></i>
                    </button>
                </form>
            @endunless
        </div>
    @empty
        <div id="notificationsEmptyState" class="bg-white rounded-lg shadow p-12 text-center">
            <i class="fas fa-bell-slash text-4xl text-gray-300 mb-2"></i>
            <p class="text-gray-500">No notifications yet</p>
        </div>
    @endforelse
    </div>

    <div>{{ $notifications->links() }}</div>
</div>

@push('scripts')
<script>
(() => {
    const notificationsList = document.getElementById('notificationsList');
    const totalCountBox = document.getElementById('notificationTotalCount');
    const latestNotificationsUrl = @json(route('notifications.latest'));

    if (!notificationsList) {
        return;
    }

    const escapeHtml = (unsafe) => {
        return String(unsafe ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    };

    const iconClassByType = {
        message: 'fas fa-comment text-blue-500',
        campaign: 'fas fa-bullhorn text-purple-500',
        wallet: 'fas fa-wallet text-emerald-500',
        warning: 'fas fa-exclamation-triangle text-yellow-500',
        error: 'fas fa-exclamation-circle text-red-500',
        success: 'fas fa-check-circle text-green-500',
        info: 'fas fa-info-circle text-blue-500',
    };

    const removeEmptyState = () => {
        const emptyState = document.getElementById('notificationsEmptyState');
        if (emptyState) {
            emptyState.remove();
        }
    };

    const upsertNotificationCard = (notification) => {
        if (!notification || !notification.id) {
            return false;
        }

        const selector = `[data-notification-id="${notification.id}"]`;
        if (notificationsList.querySelector(selector)) {
            return false;
        }

        removeEmptyState();

        const createdAt = notification.created_at ? new Date(notification.created_at) : null;
        const timeLabel = createdAt && !Number.isNaN(createdAt.getTime())
            ? createdAt.toLocaleString()
            : 'Just now';

        const card = document.createElement('div');
        card.className = 'bg-white rounded-lg shadow p-4 flex items-start gap-4 border-l-4 border-emerald-500';
        card.setAttribute('data-notification-id', notification.id);

        const iconClass = iconClassByType[notification.type] || 'fas fa-bell text-gray-400';
        const readUrlTemplate = @json(route('notifications.read', ['notification' => '__NOTIFICATION_ID__']));
        const readUrl = readUrlTemplate.replace('__NOTIFICATION_ID__', notification.id);

        card.innerHTML = `
            <div class="flex-shrink-0 mt-1">
                <i class="${iconClass} text-lg"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900">${escapeHtml(notification.title || 'Notification')}</p>
                <p class="text-sm text-gray-500 mt-0.5">${escapeHtml(notification.message || '')}</p>
                <p class="text-xs text-gray-400 mt-1">${escapeHtml(timeLabel)}</p>
            </div>
            <form method="POST" action="${escapeHtml(readUrl)}">
                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                <button type="submit" class="text-xs text-gray-400 hover:text-gray-600" title="Mark as read">
                    <i class="fas fa-check"></i>
                </button>
            </form>
        `;

        notificationsList.prepend(card);
        return true;
    };

    const updateNotificationCount = (count) => {
        if (!totalCountBox || typeof count === 'undefined' || count === null) {
            return;
        }

        const unread = Number(count);
        if (!Number.isFinite(unread)) {
            return;
        }

        const currentTotal = Number(totalCountBox.textContent) || 0;
        const nextTotal = Math.max(currentTotal, unread);
        totalCountBox.textContent = String(nextTotal);
    };

    const getLatestNotificationId = () => {
        let latestId = 0;
        notificationsList.querySelectorAll('[data-notification-id]').forEach((el) => {
            const id = Number(el.getAttribute('data-notification-id'));
            if (Number.isFinite(id) && id > latestId) {
                latestId = id;
            }
        });

        return latestId;
    };

    const pollLatestNotifications = async () => {
        try {
            const afterId = getLatestNotificationId();
            const response = await fetch(`${latestNotificationsUrl}?after_id=${afterId}`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            const notifications = Array.isArray(payload.notifications) ? payload.notifications : [];

            let insertedCount = 0;
            notifications.forEach((notification) => {
                if (upsertNotificationCard(notification)) {
                    insertedCount += 1;
                }
            });

            if (insertedCount > 0 && totalCountBox) {
                const currentTotal = Number(totalCountBox.textContent) || 0;
                totalCountBox.textContent = String(currentTotal + insertedCount);
            }

            updateNotificationCount(payload.unread_count);
        } catch (_) {
            // Silent fallback to avoid noisy UI when network is transient.
        }
    };

    window.addEventListener('whatify:notification-updated', (event) => {
        const payload = event.detail || {};
        let inserted = false;
        if (payload.notification) {
            inserted = upsertNotificationCard(payload.notification);
        }

        if (inserted && totalCountBox) {
            const currentTotal = Number(totalCountBox.textContent) || 0;
            totalCountBox.textContent = String(currentTotal + 1);
        }

        updateNotificationCount(payload.unread_count);
    });

    // Fallback in case Pusher event delivery is delayed/missed on production.
    setInterval(pollLatestNotifications, 8000);
})();
</script>
@endpush
@endsection
