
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
                <button @click="show = false" class="text-{{ $announcement->type_color }}-400 hover:text-{{ $announcement->type_color }}-600 text-lg"><x-icon name="x" class="h-5 w-5" /></button>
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
                <span class="text-lg"><x-icon :name="$expired ? 'ban' : 'clock'" class="h-5 w-5" /></span>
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
                <span class="text-lg"><x-icon name="facebook" class="h-5 w-5" /></span>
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
            {{ auth()->user()->name }}! 
        </h2>
        <p class="text-gray-500 text-sm mt-1">
            <x-icon name="calendar" class="h-4 w-4 inline" /> {{ now()->format('l, d M Y') }}
        </p>
    </div>

    {{-- Your modules: the app menu, one clean tile per module --}}
    @php
        $tones = [
            'sales' => 'bg-indigo-50 text-indigo-600',
            'messaging' => 'bg-emerald-50 text-emerald-600',
            'work' => 'bg-amber-50 text-amber-600',
            'capture' => 'bg-rose-50 text-rose-600',
            'hr' => 'bg-violet-50 text-violet-600',
        ];
        $toneDefault = 'bg-sky-50 text-sky-600';
    @endphp
    <section class="mb-6" x-data="{ edit: false }">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-gray-800">All modules</h2>
                <p class="mt-0.5 text-sm text-gray-500">
                    @if ($isAdmin)
                        Open any module. You can also switch modules on or off for your team.
                    @else
                        Open any module, and choose the ones you want to see here.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($isAdmin && $recommended)
                    <form method="POST" action="{{ route('dashboard.industry') }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <label for="industry" class="text-xs font-medium text-gray-500">Industry</label>
                        <select id="industry" name="industry" class="input-field w-auto py-1.5 text-sm">
                            @foreach ($industries as $key => $label)
                                <option value="{{ $key }}" {{ $industry === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-secondary btn-sm">Apply recommended</button>
                    </form>
                @endif
                <button type="button" @click="edit = !edit" class="btn-secondary btn-sm inline-flex items-center gap-1.5" :class="edit ? 'bg-blue-600 !text-white border-blue-600' : ''">
                    <x-icon name="sliders" class="h-4 w-4" />
                    <span x-text="edit ? 'Done' : '{{ $isAdmin ? 'Manage modules' : 'Choose modules' }}'"></span>
                </button>
            </div>
        </div>

        @php
            $groupedTiles = [];
            foreach ($moduleTiles as $m) {
                $groupedTiles[$m['group'] ?: 'more'][] = $m;
            }
            $groupTitles = ['sales' => 'Sales', 'messaging' => 'WhatsApp & Campaigns', 'work' => 'Work', 'capture' => 'Capture & Tools', 'hr' => 'Team & HR', 'more' => 'More'];
        @endphp
        <div x-show="!edit" class="space-y-5">
            @foreach ($groupedTiles as $groupKey => $tiles)
                <section>
                    <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-400">{{ $groupTitles[$groupKey] ?? 'More' }}</h3>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                        @foreach ($tiles as $m)
                            @php $tone = $tones[$m['group'] ?? ''] ?? $toneDefault; @endphp
                            <a href="{{ $m['enabled'] ? $m['url'] : '#' }}"
                               class="group relative flex flex-col items-center rounded-2xl border px-3 pb-4 pt-5 text-center transition
                                      {{ $m['enabled'] ? 'border-gray-200 bg-white hover:border-blue-200 hover:shadow-sm' : 'pointer-events-none border-dashed border-gray-200 bg-gray-50 opacity-60' }}">
                                @if (!empty($m['default']))
                                    <span class="absolute right-2.5 top-2.5 h-1.5 w-1.5 rounded-full bg-blue-500" title="Opens first"></span>
                                @endif
                                <span class="flex h-14 w-14 items-center justify-center rounded-full {{ $m['enabled'] ? $tone : 'bg-gray-100 text-gray-400' }}">
                                    <x-icon :name="$m['icon']" class="h-7 w-7" />
                                </span>
                                <span class="mt-3 text-sm font-semibold leading-tight text-gray-800">{{ $m['label'] }}</span>
                                <span class="mt-1 text-xs text-gray-500">{{ $m['stat'] ?? ($m['enabled'] ? 'Open' : 'Switched off') }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        {{-- Manage mode: the same modules as a plain list with their switches --}}
        <div x-show="edit" style="display:none" class="card divide-y divide-gray-100">
            @foreach ($moduleTiles as $m)
                <div class="flex flex-wrap items-center gap-3 px-4 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $m['enabled'] ? ($tones[$m['group'] ?? ''] ?? $toneDefault) : 'bg-gray-100 text-gray-400' }}">
                        <x-icon :name="$m['icon']" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-gray-800">{{ $m['label'] }}</p>
                        <p class="text-xs text-gray-500">{{ $m['enabled'] ? ($m['stat'] ?? 'Open') : 'Switched off' }}</p>
                    </div>
                    @if ($isAdmin)
                        <form method="POST" action="{{ route('dashboard.modules.toggle', $m['key']) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $m['enabled'] ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                {{ $m['enabled'] ? 'On' : 'Off' }}
                            </button>
                        </form>
                    @endif
                    @if ($m['enabled'])
                        <label class="flex items-center gap-1.5 text-xs text-gray-600">
                            <input type="checkbox" name="modules[]" value="{{ $m['key'] }}" form="dashboard-modules-form" {{ $m['pinned'] ? 'checked' : '' }} class="h-3.5 w-3.5 rounded border-gray-300 text-blue-600">
                            On my dashboard
                        </label>
                        <label class="flex items-center gap-1.5 text-xs text-gray-600">
                            <input type="radio" name="default_module" value="{{ $m['key'] }}" form="dashboard-modules-form" {{ !empty($m['default']) ? 'checked' : '' }} class="h-3.5 w-3.5 border-gray-300 text-blue-600">
                            Opens first
                        </label>
                    @endif
                </div>
            @endforeach
            <div class="flex flex-wrap items-center gap-3 px-4 py-3">
                <button type="submit" form="dashboard-modules-form" class="btn-primary btn-sm">Save my dashboard</button>
                <span class="text-xs text-gray-500">Tick the modules to keep here and pick the one that opens first.</span>
                @if ($isAdmin)
                    <a href="{{ route('settings.access') }}" class="ml-auto text-xs font-medium text-blue-600 hover:underline">Decide who can access each module</a>
                @endif
            </div>
        </div>

        <form id="dashboard-modules-form" method="POST" action="{{ route('dashboard.modules.pin') }}" class="hidden">@csrf</form>
    </section>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="card p-5">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center"><x-icon name="download" class="h-6 w-6" /></div>
                @if($stats['today_leads'] > 0)
                    <span class="badge badge-green text-xs">+{{ $stats['today_leads'] }}</span>
                @endif
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $stats['today_leads'] }}</p>
            <p class="text-sm text-gray-500">Today's Leads</p>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><x-icon name="chart" class="h-6 w-6" /></div>
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $stats['week_leads'] }}</p>
            <p class="text-sm text-gray-500">This Week</p>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center"><x-icon name="users" class="h-6 w-6" /></div>
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $stats['total_active'] }}</p>
            <p class="text-sm text-gray-500">Total Active</p>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between mb-2">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><x-icon name="target" class="h-6 w-6" /></div>
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $stats['conversion_rate'] }}%</p>
            <p class="text-sm text-gray-500">Conversion Rate</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Pipeline Summary -->
        <div class="card p-5 lg:col-span-2">
            <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="chart" class="h-4 w-4 inline" /> Pipeline Summary</h3>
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
            <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="target" class="h-4 w-4 inline" /> Lead Sources</h3>
            @if(count($stats['source_breakdown']) > 0)
                <div class="space-y-3">
                    @php
                        $sourceLabels = [
                            'meta_ad' => ['label' => 'Meta Ads', 'icon' => 'facebook', 'color' => 'blue'],
                            'google_ad' => ['label' => 'Google Ads', 'icon' => 'search', 'color' => 'red'],
                            'magicbricks' => ['label' => 'MagicBricks', 'icon' => 'building', 'color' => 'orange'],
                            'justdial' => ['label' => 'JustDial', 'icon' => 'book-open', 'color' => 'blue'],
                            'facebook_ad' => ['label' => 'Facebook', 'icon' => 'facebook', 'color' => 'blue'],
                            'instagram_ad' => ['label' => 'Instagram', 'icon' => 'camera', 'color' => 'purple'],
                            'entry_popup' => ['label' => 'Entry Popup', 'icon' => 'image', 'color' => 'green'],
                            'exit_popup' => ['label' => 'Exit Popup', 'icon' => 'arrow-right', 'color' => 'orange'],
                            'lead_form' => ['label' => 'Lead Forms', 'icon' => 'file-text', 'color' => 'teal'],
                            'manual' => ['label' => 'Manual', 'icon' => 'edit', 'color' => 'gray'],
                            'import' => ['label' => 'Imported', 'icon' => 'download', 'color' => 'gray'],
                        ];
                    @endphp
                    @foreach($stats['source_breakdown'] as $source => $count)
                        @php $info = $sourceLabels[$source] ?? ['label' => ucfirst($source), 'icon' => 'circle', 'color' => 'gray']; @endphp
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span><x-icon :name="$info['icon']" class="h-4 w-4 inline" /></span>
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
                <h3 class="font-semibold text-gray-800"><x-icon name="calendar" class="h-4 w-4 inline" /> Today's Follow-ups</h3>
                <a href="{{ route('follow-ups.index') }}" class="text-sm text-blue-600 hover:underline">View All</a>
            </div>
            @if($todayFollowUps->isNotEmpty())
                <div class="space-y-3">
                    @foreach($todayFollowUps as $followUp)
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div class="flex items-center gap-3">
                                <span class="text-lg">
                                    <x-icon :name="match($followUp->type) { 'call' => 'phone', 'whatsapp' => 'message-circle', 'email' => 'mail', 'meeting' => 'user-check', default => 'file-text' }" class="h-5 w-5" />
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
                <p class="text-gray-400 text-sm text-center py-6">No follow-ups for today <x-icon name="sparkles" class="h-4 w-4" /></p>
            @endif
        </div>

        <!-- Overdue Follow-ups -->
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-red-600"><x-icon name="alert-triangle" class="h-4 w-4 inline" /> Overdue Follow-ups</h3>
            </div>
            @if($overdueFollowUps->isNotEmpty())
                <div class="space-y-3">
                    @foreach($overdueFollowUps as $followUp)
                        <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg border border-red-100">
                            <div class="flex items-center gap-3">
                                <span class="text-lg"><x-icon name="clock" class="h-5 w-5" /></span>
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
                <p class="text-gray-400 text-sm text-center py-6">All caught up! <x-icon name="check-circle" class="h-4 w-4" /></p>
            @endif
        </div>
    </div>
    @endif

    @if (in_array('leads', $modules, true))
    <!-- Recent Leads -->
    <div class="card p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-gray-800"><x-icon name="bolt" class="h-4 w-4 inline" /> Recent Leads</h3>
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
                <div class="text-5xl mb-4"><x-icon name="rocket" class="h-10 w-10" /></div>
                <h3 class="text-lg font-semibold text-gray-800 mb-2">Start Capturing Leads!</h3>
                <p class="text-gray-500 text-sm mb-6 max-w-md mx-auto">
                    Add your first lead, create a form, or set up a popup widget.
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('leads.create') }}" class="btn-primary btn-sm">+ Add First Lead</a>
                    @if(in_array(auth()->user()?->role, ['admin', 'manager'], true))
                        <a href="{{ route('leads.import') }}" class="btn-secondary btn-sm"><x-icon name="download" class="h-4 w-4 inline" /> Import from Excel</a>
                    @endif
                </div>
            </div>
        @endif
    </div>

    @endif

</x-app-layout>