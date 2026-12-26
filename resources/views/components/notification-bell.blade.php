@props(['theme' => 'light'])

@php
    $user = auth()->user();
    $unreadCount = $user ? $user->unreadNotifications()->count() : 0;
    $notifications = $user ? $user->notifications()->latest()->limit(10)->get() : collect();
    $isDark = $theme === 'dark';
@endphp

<div x-data="{ notifOpen: false }" class="relative">
    <button
        type="button"
        @click="notifOpen = !notifOpen"
        class="relative p-2 rounded-lg transition focus:outline-none {{ $isDark ? 'text-blue-100 hover:text-white hover:bg-white/10' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100' }}"
        title="Notifikasi"
    >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>

        @if($unreadCount > 0)
            <span class="absolute -top-0.5 -right-0.5 inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 text-[10px] font-extrabold leading-none text-white bg-red-600 rounded-full ring-2 {{ $isDark ? 'ring-blue-600' : 'ring-white' }}">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    <!-- Dropdown Panel -->
    <div
        x-show="notifOpen"
        @click.away="notifOpen = false"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        style="display: none;"
        class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-xl border border-gray-200 text-gray-800 z-50 overflow-hidden"
    >
        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-sm font-bold text-gray-900">Notifikasi</span>
                @if($unreadCount > 0)
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-red-100 text-red-700">
                        {{ $unreadCount }} Baru
                    </span>
                @endif
            </div>

            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-blue-600 hover:text-blue-800 hover:underline">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="max-h-96 overflow-y-auto divide-y divide-gray-100">
            @forelse($notifications as $notification)
                @php
                    $data = $notification->data;
                    $level = $data['level'] ?? 'info';
                    $dotColor = match ($level) {
                        'success' => 'bg-emerald-500',
                        'warning' => 'bg-amber-500',
                        'danger' => 'bg-red-500',
                        default => 'bg-blue-500',
                    };
                    $isUnread = is_null($notification->read_at);
                @endphp
                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-3 hover:bg-gray-50 transition flex items-start gap-3 {{ $isUnread ? 'bg-blue-50/50' : 'bg-white' }}">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 {{ $dotColor }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-gray-900 truncate">
                                    {{ $data['title'] ?? 'Notifikasi' }}
                                </p>
                                @if($isUnread)
                                    <span class="text-[10px] font-bold text-blue-600 shrink-0">Baru</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-600 mt-0.5 leading-relaxed whitespace-normal">
                                {{ $data['message'] ?? '' }}
                            </p>
                            <p class="text-[10px] text-gray-400 mt-1">
                                {{ $notification->created_at->diffForHumans() }}
                            </p>
                        </div>
                    </button>
                </form>
            @empty
                <div class="px-4 py-8 text-center text-xs text-gray-500">
                    Belum ada notifikasi saat ini.
                </div>
            @endforelse
        </div>
    </div>
</div>
