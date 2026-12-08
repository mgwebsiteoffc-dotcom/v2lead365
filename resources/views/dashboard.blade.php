
<x-app-layout>
    <x-slot:title>Dashboard</x-slot:title>
    
        <!-- Active Announcements -->
    @php $announcements = \App\Models\Announcement::getActive($currentOrganization?->plan ?? 'free'); @endphp
    @foreach($announcements as $announcement)
        <div class="mb-4 p-4 bg-{{ $announcement->type_color }}-50 border border-{{ $announcement->type_color }}-200 rounded-lg flex items-start justify-between"
             x-data="{ show: true }" x-show="show">
            <div>
                <p class="font-semibold text-{{ $announcement->type_color }}-800 text-sm">{{ $announcement->title }}</p>
                <p class="text-{{ $announcement->type_color }}-600 text-sm mt-0.5">{{ $announcement->content }}</p>
            </div>
            @if($announcement->is_dismissible)
                <button @click="show = false" class="text-{{ $announcement->type_color }}-400 hover:text-{{ $announcement->type_color }}-600 text-lg">✕</button>
            @endif
        </div>
    @endforeach

    {{-- Plan expiry (admins only) --}}
    @php
        $planOrg = auth()->user()->isAdmin() ? ($currentOrganization ?? auth()->user()->organization) : null;
        $planExpiry = ($planOrg && $planOrg->plan && $planOrg->plan !== 'free') ? $planOrg->plan_expires_at : null;
    @endphp
    @php
        // Only nag about renewal in the last 4 days (and once expired)
        $showPlanExpiry = $planExpiry && ($planExpiry->isPast() || floor(now()->diffInDays($planExpiry, false)) <= 4);
    @endphp
    @if($showPlanExpiry)
        @php
            $daysLeft = (int) floor(now()->diffInDays($planExpiry, false));
            $expired = $planExpiry->isPast();
            [$boxCls, $titleCls, $textCls] = match (true) {
                $expired => ['bg-red-50 border-red-200', 'text-red-800', 'text-red-700'],
                default => ['bg-amber-50 border-amber-200', 'text-amber-800', 'text-amber-700'],
            };
            $planName = ucfirst($planOrg->planModel()?->name ?? $planOrg->plan);
        @endphp
        <div class="mb-4 p-4 {{ $boxCls }} border rounded-lg flex flex-row items-center justify-between gap-3">
            <p class="flex items-center gap-2 min-w-0 text-sm {{ $titleCls }}">
                <span class="text-lg">{{ $expired ? '⛔' : '⏳' }}</span>
                <span>
                    <span class="font-semibold">{{ $planName }} plan {{ $expired ? 'expired on ' . $planExpiry->format('d M Y') : ($daysLeft <= 0 ? 'expires today' : 'expires on ' . $planExpiry->format('d M Y')) }}</span>
                    <span class="{{ $textCls }}">
                        — @if($expired) renew now to restore access. @elseif($daysLeft <= 0) renew today to avoid interruption. @else {{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }} left. @endif
                    </span>
                </span>
            </p>
            <a href="{{ route('billing.index') }}" class="btn-primary !w-auto shrink-0 ml-auto whitespace-nowrap text-sm !py-2 !px-4">{{ $expired ? 'Renew Plan' : 'Renew / Upgrade' }}</a>
        </div>
    @endif

    @if($showMetaConnect ?? false)
        <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg flex flex-row items-center justify-between gap-3">
            <p class="flex items-center gap-2 min-w-0 text-sm text-blue-800">
                <span class="text-lg">📘</span>
                <span>
                    <span class="font-semibold">Connect your Facebook Pages</span>
                    <span class="text-blue-700">— auto-sync leads from your Facebook &amp; Instagram lead ads.</span>
                </span>
            </p>
            <a href="{{ route('meta.index') }}" class="btn-primary !w-auto shrink-0 ml-auto whitespace-nowrap text-sm !py-2 !px-4">Connect Pages</a>
        </div>
    @endif

    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-800">
            Good {{ now()->hour < 12 ? 'Morning' : (now()->hour < 17 ? 'Afternoon' : 'Evening') }},
            {{ auth()->user()->name }}! 👋
        </h2>
        <p class="text-gray-500 text-sm mt-1">
            📅 {{ now()->format('l, d M Y') }}
        </p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card p-5">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center text-xl">📥</div>
                @if($stats['today_leads'] > 0)
                    <span class="badge badge-green text-xs">+{{ $stats['today_leads'] }}</span>
                @endif
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $stats['today_leads'] }}</p>
            <p class="text-sm text-gray-500">Today's Leads</p>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center text-xl">📊</div>
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $stats['week_leads'] }}</p>
            <p class="text-sm text-gray-500">This Week</p>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center text-xl">👥</div>
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $stats['total_active'] }}</p>
            <p class="text-sm text-gray-500">Total Active</p>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 bg-orange-50 rounded-lg flex items-center justify-center text-xl">🎯</div>
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $stats['conversion_rate'] }}%</p>
            <p class="text-sm text-gray-500">Conversion Rate</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Pipeline Summary -->
        <div class="card p-5 lg:col-span-2">
            <h3 class="font-semibold text-gray-800 mb-4">📊 Pipeline Summary</h3>
            @if(count($stats['stage_breakdown']) > 0)
                <div class="space-y-3">
                    @foreach($stats['stage_breakdown'] as $stage)
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-full" style="background-color: {{ $stage['color'] }}"></div>
                                    <span class="text-sm text-gray-700">{{ $stage['name'] }}</span>
                                </div>
                                <span class="text-sm font-semibold text-gray-800">{{ $stage['count'] }}</span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2">
                                @php
                                    $max = max(array_column($stats['stage_breakdown'], 'count'));
                                    $width = $max > 0 ? ($stage['count'] / $max) * 100 : 0;
                                @endphp
                                <div class="h-2 rounded-full transition-all duration-500"
                                     style="width: {{ $width }}%; background-color: {{ $stage['color'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-400 text-sm text-center py-8">No leads yet</p>
            @endif
        </div>

        <!-- Source Breakdown -->
        <div class="card p-5">
            <h3 class="font-semibold text-gray-800 mb-4">📡 Lead Sources</h3>
            @if(count($stats['source_breakdown']) > 0)
                <div class="space-y-3">
                    @php
                        $sourceLabels = [
                            'meta_ad' => ['label' => 'Meta Ads', 'icon' => '📘', 'color' => 'blue'],
                            'google_ad' => ['label' => 'Google Ads', 'icon' => '🔍', 'color' => 'red'],
                            'magicbricks' => ['label' => 'MagicBricks', 'icon' => '🏢', 'color' => 'orange'],
                            'justdial' => ['label' => 'JustDial', 'icon' => '📒', 'color' => 'blue'],
                            'facebook_ad' => ['label' => 'Facebook', 'icon' => '📘', 'color' => 'blue'],
                            'instagram_ad' => ['label' => 'Instagram', 'icon' => '📸', 'color' => 'purple'],
                            'entry_popup' => ['label' => 'Entry Popup', 'icon' => '🖼️', 'color' => 'green'],
                            'exit_popup' => ['label' => 'Exit Popup', 'icon' => '🚪', 'color' => 'orange'],
                            'lead_form' => ['label' => 'Lead Forms', 'icon' => '📋', 'color' => 'teal'],
                            'manual' => ['label' => 'Manual', 'icon' => '✏️', 'color' => 'gray'],
                            'import' => ['label' => 'Imported', 'icon' => '📥', 'color' => 'gray'],
                        ];
                    @endphp
                    @foreach($stats['source_breakdown'] as $source => $count)
                        @php $info = $sourceLabels[$source] ?? ['label' => ucfirst($source), 'icon' => '🔵', 'color' => 'gray']; @endphp
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span>{{ $info['icon'] }}</span>
                                <span class="text-sm text-gray-700">{{ $info['label'] }}</span>
                            </div>
                            <span class="text-sm font-semibold text-gray-800">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-400 text-sm text-center py-8">No data yet</p>
            @endif
        </div>
    </div>

    @php
        $modules = auth()->user()->accessibleModules();
    @endphp
    @if (in_array('follow-ups', $modules, true))
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Today's Follow-ups -->
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-800">📅 Today's Follow-ups</h3>
                <a href="{{ route('follow-ups.index') }}" class="text-sm text-blue-600 hover:underline">View All</a>
            </div>
            @if($todayFollowUps->isNotEmpty())
                <div class="space-y-3">
                    @foreach($todayFollowUps as $followUp)
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div class="flex items-center gap-3">
                                <span class="text-lg">
                                    {{ match($followUp->type) { 'call' => '📞', 'whatsapp' => '💬', 'email' => '📧', 'meeting' => '🤝', default => '📋' } }}
                                </span>
                                <div>
                                    <p class="text-sm font-medium text-gray-800">{{ $followUp->lead?->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $followUp->scheduled_at->format('h:i A') }}</p>
                                </div>
                            </div>
                            <a href="{{ route('leads.show', $followUp->lead_id) }}"
                               class="text-xs text-blue-600 hover:underline">View</a>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-400 text-sm text-center py-6">No follow-ups for today 🎉</p>
            @endif
        </div>

        <!-- Overdue Follow-ups -->
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-red-600">⚠️ Overdue Follow-ups</h3>
            </div>
            @if($overdueFollowUps->isNotEmpty())
                <div class="space-y-3">
                    @foreach($overdueFollowUps as $followUp)
                        <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg border border-red-100">
                            <div class="flex items-center gap-3">
                                <span class="text-lg">⏰</span>
                                <div>
                                    <p class="text-sm font-medium text-gray-800">{{ $followUp->lead?->name }}</p>
                                    <p class="text-xs text-red-500">Due: {{ $followUp->scheduled_at->diffForHumans() }}</p>
                                </div>
                            </div>
                            <a href="{{ route('leads.show', $followUp->lead_id) }}"
                               class="text-xs text-blue-600 hover:underline">View</a>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-400 text-sm text-center py-6">All caught up! ✅</p>
            @endif
        </div>
    </div>
    @endif

    @if (in_array('leads', $modules, true))
    <!-- Recent Leads -->
    <div class="card p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-gray-800">🔥 Recent Leads</h3>
            <a href="{{ route('leads.index') }}" class="text-sm text-blue-600 hover:underline">View All</a>
        </div>
        @if($stats['recent_leads']->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left py-2 text-gray-500 font-medium">Name</th>
                            <th class="text-left py-2 text-gray-500 font-medium hidden md:table-cell">Phone</th>
                            <th class="text-left py-2 text-gray-500 font-medium hidden lg:table-cell">Source</th>
                            <th class="text-left py-2 text-gray-500 font-medium">Stage</th>
                            <th class="text-left py-2 text-gray-500 font-medium hidden md:table-cell">Time</th>
                            <th class="text-right py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['recent_leads'] as $lead)
                            <tr class="border-b border-gray-50 hover:bg-gray-50">
                                <td class="py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold text-white"
                                             style="background-color: {{ $lead->stage?->color ?? '#6B7280' }}">
                                            {{ strtoupper(substr($lead->name, 0, 1)) }}
                                        </div>
                                        <span class="font-medium text-gray-800">{{ $lead->name }}</span>
                                    </div>
                                </td>
                                <td class="py-3 text-gray-600 hidden md:table-cell">{{ $lead->phone }}</td>
                                <td class="py-3 hidden lg:table-cell">
                                    <span class="badge badge-gray">{{ $lead->source_icon }} {{ $lead->source_label }}</span>
                                </td>
                                <td class="py-3">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium"
                                          style="background-color: {{ $lead->stage?->color ?? '#6B7280' }}20; color: {{ $lead->stage?->color ?? '#6B7280' }}">
                                        {{ $lead->stage?->name ?? 'Unknown' }}
                                    </span>
                                </td>
                                <td class="py-3 text-gray-400 text-xs hidden md:table-cell">{{ $lead->created_at->diffForHumans() }}</td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('leads.show', $lead) }}" class="text-blue-600 hover:underline text-xs">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-12">
                <div class="text-5xl mb-4">🚀</div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Start Capturing Leads!</h3>
                <p class="text-gray-500 text-sm mb-6 max-w-md mx-auto">
                    Add your first lead, create a form, or set up a popup widget.
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('leads.create') }}" class="btn-primary btn-sm">+ Add First Lead</a>
                    @if(in_array(auth()->user()?->role, ['admin', 'manager'], true))
                        <a href="{{ route('leads.import') }}" class="btn-secondary btn-sm">📥 Import from Excel</a>
                    @endif
                </div>
            </div>
        @endif
    </div>

    @endif

    <!-- Quick Actions (only the modules this member can use) -->
    <div class="card p-6 mt-6">
        <h3 class="font-semibold text-gray-800 mb-4">⚡ Quick Actions</h3>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @if (in_array('leads', $modules, true))
            <a href="{{ route('leads.create') }}"
               class="flex flex-col items-center gap-2 p-4 bg-blue-50 rounded-xl hover:bg-blue-100 transition-colors">
                <span class="text-2xl">➕</span>
                <span class="text-sm font-medium text-blue-700">Add Lead</span>
            </a>
            @endif
            @if(in_array('leads', $modules, true) && auth()->user()->isManager())
                <a href="{{ route('leads.import') }}"
                   class="flex flex-col items-center gap-2 p-4 bg-green-50 rounded-xl hover:bg-green-100 transition-colors">
                    <span class="text-2xl">📥</span>
                    <span class="text-sm font-medium text-green-700">Import Leads</span>
                </a>
            @endif
            @if (in_array('forms', $modules, true) && auth()->user()->isManager())
            <a href="{{ route('forms.create') }}"
               class="flex flex-col items-center gap-2 p-4 bg-purple-50 rounded-xl hover:bg-purple-100 transition-colors">
                <span class="text-2xl">📋</span>
                <span class="text-sm font-medium text-purple-700">Create Form</span>
            </a>
            @endif
            @if (in_array('widgets', $modules, true) && auth()->user()->isManager())
            <a href="{{ route('widgets.create') }}"
               class="flex flex-col items-center gap-2 p-4 bg-orange-50 rounded-xl hover:bg-orange-100 transition-colors">
                <span class="text-2xl">🖼️</span>
                <span class="text-sm font-medium text-orange-700">Create Popup</span>
            </a>
            @endif
        </div>
    </div>
</x-app-layout>