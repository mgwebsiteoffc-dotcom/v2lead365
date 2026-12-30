@extends('layouts.app')
@section('title', 'Inbox')
@section('page-title', 'Shared Inbox')

@section('content')
<div class="flex flex-col md:flex-row h-[calc(100vh-10rem)] bg-white rounded-lg shadow overflow-hidden"
     x-data="inboxManager()"
     x-init="init()">

    <audio id="notifSound" preload="auto">
        <source src="data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdH2JkZmXi3xwZ2d1hJCZm5OGe3BqbnqGj5aXkYR4cGxxfIiRlpSNgnhxbnF8iI+UlI+De3RycnyHjpKTjoJ5dHN0fYiOkZGMf3l1dXZ+iI2QkIt+eXZ3eX+HjI+Oi3x4d3h6f4eMjouIfHh4eXt/hYqMiYV8eXl6fICEiIqHgnx6ent9gYSHiIaCfXt7fH6Bg4aHhIF9fHx9f4GDhYWDf3x8fX5/gYOEg4F+fX1+f4CBg4OBf31+fn+AgYKCgX9+fn5/gICBgYB/fn5+f4CAgICAf35+fn+AgICAgH9+fn9/gICAgIB/fn5/f4CAgICAfn5+f3+AgICAgH5+fn9/gICAgIB+fn5/f4CAgICAf35+f3+AgICAgH9+fn9/gICAgIB/fn5/f4CAgICAf35/f3+AgICAgH9+f39/gICAgIB/fn9/f4CAgICA" type="audio/wav">
    </audio>

    <audio id="callRemoteAudio" autoplay></audio>

    <div x-show="callState !== 'idle'" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="bg-white rounded-xl shadow-xl w-80 p-6 text-center">
            <div class="h-16 w-16 rounded-full bg-emerald-100 flex items-center justify-center text-2xl font-bold text-emerald-700 mx-auto mb-3">
                <i class="fas fa-phone-volume" :class="callState === 'connected' ? 'animate-pulse' : ''"></i>
            </div>
            <p class="text-sm font-semibold text-gray-900" x-text="callContactName || 'Calling...'"></p>
            <p class="text-xs text-gray-500 mt-1" x-show="callState === 'requesting-mic'">Requesting microphone access...</p>
            <p class="text-xs text-gray-500 mt-1" x-show="callState === 'calling'">Calling on WhatsApp...</p>
            <p class="text-xs text-gray-500 mt-1" x-show="callState === 'ringing'">Ringing...</p>
            <p class="text-sm text-emerald-600 font-medium mt-1" x-show="callState === 'connected'" x-text="formatCallDuration()"></p>
            <p class="text-xs text-gray-500 mt-1" x-show="callState === 'ended' && !callError">Call ended</p>
            <p class="text-xs text-red-500 mt-1" x-show="callError" x-cloak x-text="callError"></p>

            <div x-show="callState === 'connected'" class="mt-2 flex items-center justify-center gap-1.5 text-xs font-medium text-red-600">
                <i class="fas fa-circle text-[6px] animate-pulse"></i>
                <span>This call is being recorded — please inform the customer</span>
            </div>

            <div class="flex items-center justify-center gap-3 mt-5" x-show="callState !== 'ended'">
                <button type="button" @click="toggleMute()" x-show="callState === 'connected'"
                        class="h-11 w-11 rounded-full flex items-center justify-center border"
                        :class="callMuted ? 'bg-gray-200 text-gray-700' : 'bg-gray-100 text-gray-500'">
                    <i class="fas" :class="callMuted ? 'fa-microphone-slash' : 'fa-microphone'"></i>
                </button>
                <button type="button" @click="hangupCall()"
                        class="h-11 w-11 rounded-full bg-red-500 hover:bg-red-600 text-white flex items-center justify-center">
                    <i class="fas fa-phone-slash"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="w-full md:w-80 h-full border-r flex-col flex-shrink-0 {{ $selectedConversation ? 'hidden md:flex' : 'flex' }}">
        <div class="p-3 border-b space-y-2">
            @if($accounts->count() > 1)
                <select onchange="window.location.href=this.value"
                        class="w-full rounded-md border-gray-300 text-xs px-2 py-1.5 border font-medium text-gray-700">
                    <option value="{{ route('inbox.index', array_merge(request()->except(['whatsapp_account_id', 'conversation_id']))) }}"
                            {{ !request('whatsapp_account_id') ? 'selected' : '' }}>
                        All Numbers
                    </option>
                    @foreach($accounts as $account)
                        <option value="{{ route('inbox.index', array_merge(request()->except(['whatsapp_account_id', 'conversation_id']), ['whatsapp_account_id' => $account->id])) }}"
                                {{ (string) request('whatsapp_account_id') === (string) $account->id ? 'selected' : '' }}>
                            {{ $account->display_name ?? $account->phone_number }} ({{ $account->phone_number }})
                        </option>
                    @endforeach
                </select>
            @endif
            <form method="GET" class="flex gap-1">
                @if(request('whatsapp_account_id'))
                    <input type="hidden" name="whatsapp_account_id" value="{{ request('whatsapp_account_id') }}">
                @endif
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search..."
                       class="flex-1 rounded-md border-gray-300 text-xs px-2 py-1.5 border">
                <button class="px-2 py-1.5 bg-gray-100 rounded-md text-xs"><i class="fas fa-search"></i></button>
            </form>
            <div class="flex gap-1 text-xs">
                @foreach(['all' => 'All', 'open' => 'Open', 'pending' => 'Pending', 'resolved' => 'Resolved'] as $key => $label)
                    <a href="{{ route('inbox.index', array_merge(request()->query(), ['status' => $key])) }}"
                       class="px-2 py-1 rounded-full {{ request('status', 'all') === $key ? 'bg-emerald-100 text-emerald-700 font-medium' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                        {{ $label }}
                        <span class="ml-0.5 text-[10px]">({{ $statusCounts[$key] ?? 0 }})</span>
                    </a>
                @endforeach
            </div>
            <div class="flex gap-1 text-xs">
                <a href="{{ route('inbox.index', array_merge(request()->query(), ['assigned' => null])) }}"
                   class="px-2 py-1 rounded-full {{ !in_array(request('assigned'), ['me', 'unassigned']) ? 'bg-blue-100 text-blue-700 font-medium' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    {{ $canManageAll ? 'All' : 'Mine + Unassigned' }}
                </a>
                <a href="{{ route('inbox.index', array_merge(request()->query(), ['assigned' => 'me'])) }}"
                   class="px-2 py-1 rounded-full {{ request('assigned') === 'me' ? 'bg-blue-100 text-blue-700 font-medium' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Mine <span class="ml-0.5 text-[10px]">({{ $assignedCounts['mine'] ?? 0 }})</span>
                </a>
                <a href="{{ route('inbox.index', array_merge(request()->query(), ['assigned' => 'unassigned'])) }}"
                   class="px-2 py-1 rounded-full {{ request('assigned') === 'unassigned' ? 'bg-blue-100 text-blue-700 font-medium' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Unassigned <span class="ml-0.5 text-[10px]">({{ $assignedCounts['unassigned'] ?? 0 }})</span>
                </a>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto" id="conversationList" @scroll="onConversationListScroll">
            @forelse($conversations as $conv)
                @include('inbox.partials.conversation-item', ['conv' => $conv, 'selectedConversationId' => $selectedConversation?->id])
            @empty
                <div class="p-8 text-center text-gray-500 text-sm">
                    <i class="fas fa-inbox text-3xl mb-2"></i>
                    <p>No conversations</p>
                </div>
            @endforelse
            <div x-show="loadingMore" class="p-3 text-center text-gray-400 text-xs">
                <i class="fas fa-spinner fa-spin mr-1"></i> Loading more...
            </div>
        </div>
    </div>

    @if($selectedConversation)
        <div class="w-full md:flex-1 flex flex-col">
            <div class="p-4 border-b flex items-center justify-between bg-gray-50">
                <div class="flex items-center gap-3">
                    <a href="{{ route('inbox.index', request()->except(['conversation_id'])) }}"
                       class="md:hidden text-gray-500 hover:text-gray-700 -ml-1 p-1">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div class="h-10 w-10 rounded-full bg-emerald-100 flex items-center justify-center text-sm font-bold text-emerald-700">
                        {{ strtoupper(substr($selectedConversation->contact?->name ?? '?', 0, 1)) }}
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">{{ $selectedConversation->contact?->name ?? 'Unknown' }}</h3>
                        <p class="text-xs text-gray-500">+{{ $selectedConversation->contact?->country_code }}{{ $selectedConversation->contact?->phone }}</p>
                        @if($leadMatch)
                            <p class="mt-0.5 text-xs">@include('partials.lead-link', ['lead' => $leadMatch, 'class' => 'text-xs'])</p>
                        @endif
                    </div>
                    @php
                        $handlerMeta = [
                            'human' => ['label' => 'Human handling', 'class' => 'bg-gray-100 text-gray-600', 'icon' => 'fa-user-headset'],
                            'bot' => ['label' => 'Bot handling', 'class' => 'bg-blue-100 text-blue-700', 'icon' => 'fa-robot'],
                            'ai_agent' => ['label' => 'AI Agent handling', 'class' => 'bg-purple-100 text-purple-700', 'icon' => 'fa-wand-magic-sparkles'],
                        ][$selectedConversation->current_handler] ?? null;
                    @endphp
                    @if($handlerMeta)
                        <span class="ml-1 px-2 py-1 rounded-full text-[11px] font-medium {{ $handlerMeta['class'] }}">
                            <i class="fas {{ $handlerMeta['icon'] }} mr-1"></i>{{ $handlerMeta['label'] }}
                        </span>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @if($canManageAll)
                        <form method="POST" action="{{ route('inbox.assign', $selectedConversation) }}" class="flex gap-1">
                            @csrf
                            <select name="agent_id" onchange="this.form.submit()" class="rounded-md border-gray-300 text-xs px-2 py-1 border">
                                <option value="">Unassigned</option>
                                @foreach($agents as $agent)
                                    <option value="{{ $agent->id }}" {{ $selectedConversation->assigned_agent_id == $agent->id ? 'selected' : '' }}>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @else
                        <form method="POST" action="{{ route('inbox.assign', $selectedConversation) }}">
                            @csrf
                            @if($selectedConversation->assigned_agent_id == auth()->id())
                                <input type="hidden" name="agent_id" value="">
                                <button type="submit" class="px-2 py-1 rounded text-xs border bg-blue-100 text-blue-700">
                                    <i class="fas fa-user-check mr-1"></i>Assigned to you &middot; Release
                                </button>
                            @else
                                <input type="hidden" name="agent_id" value="{{ auth()->id() }}">
                                <button type="submit" class="px-2 py-1 rounded text-xs border bg-gray-100 text-gray-600 hover:bg-gray-200">
                                    <i class="fas fa-hand mr-1"></i>Claim this chat
                                </button>
                            @endif
                        </form>
                    @endif
                    <form method="POST" action="{{ route('inbox.updateStatus', $selectedConversation) }}">
                        @csrf
                        <select name="status" onchange="this.form.submit()" class="rounded-md border-gray-300 text-xs px-2 py-1 border">
                            @foreach(['open', 'pending', 'resolved', 'closed'] as $s)
                                <option value="{{ $s }}" {{ $selectedConversation->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </form>
                    <form method="POST" action="{{ route('inbox.toggleBot', $selectedConversation) }}">
                        @csrf
                        <button type="submit" title="Automations {{ $selectedConversation->is_bot_active ? 'ON' : 'OFF' }}" class="px-2 py-1 rounded text-xs border {{ $selectedConversation->is_bot_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                            <i class="fas fa-robot mr-1"></i>{{ $selectedConversation->is_bot_active ? 'ON' : 'OFF' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('inbox.toggleAiAgent', $selectedConversation) }}">
                        @csrf
                        <button type="submit" title="{{ $selectedConversation->ai_agent_enabled ? 'AI Agent Active - Click to disable for this chat' : 'AI Agent Disabled - Click to enable for this chat' }}" class="px-2 py-1 rounded text-xs border {{ $selectedConversation->ai_agent_enabled ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                            <i class="fas fa-wand-magic-sparkles mr-1"></i>AI {{ $selectedConversation->ai_agent_enabled ? 'ON' : 'OFF' }}
                        </button>
                    </form>
                    @if($canCall)
                        @if($callPermission)
                            <button type="button" @click="startCall({{ $selectedConversation->id }}, @js($selectedConversation->contact->name ?? $selectedConversation->contact->phone ?? 'Unknown'))"
                                    :disabled="callState !== 'idle'"
                                    class="px-2 py-1 rounded text-xs border bg-emerald-100 text-emerald-700 hover:bg-emerald-200 disabled:opacity-50">
                                <i class="fas fa-phone mr-1"></i>Call
                            </button>
                        @else
                            <form method="POST" action="{{ route('inbox.call.requestPermission', $selectedConversation) }}">
                                @csrf
                                <button type="submit" title="Ask the customer for permission to call them on WhatsApp" class="px-2 py-1 rounded text-xs border bg-gray-100 text-gray-600 hover:bg-gray-200">
                                    <i class="fas fa-phone-volume mr-1"></i>Request Call Permission
                                </button>
                            </form>
                        @endif
                    @endif
                    @if($selectedConversation->contact)
                        <a href="{{ route('contacts.show', $selectedConversation->contact) }}" class="px-2 py-1 rounded text-xs border hover:bg-gray-100">
                            <i class="fas fa-user"></i>
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-[#ECE5DD]" id="messagesArea">
                @foreach($timeline as $item)
                    @if($item->kind === 'call')
                        @php $call = $item->call; @endphp
                        <div class="flex justify-center" id="call-{{ $call->id }}">
                            <div class="bg-white/90 rounded-full px-3 py-1.5 shadow-sm flex items-center gap-2 text-xs text-gray-600">
                                <i class="fas fa-phone {{ in_array($call->status, ['missed', 'rejected', 'failed']) ? 'text-red-500' : 'text-emerald-600' }}"></i>
                                <span class="call-bubble-label">
                                    @if(in_array($call->status, ['ringing', 'connected']))
                                        Calling…
                                    @elseif($call->status === 'ended')
                                        Outgoing call · {{ gmdate('i:s', $call->duration_seconds ?? 0) }}
                                    @elseif($call->status === 'missed')
                                        Outgoing call · No answer
                                    @elseif($call->status === 'rejected')
                                        Outgoing call · Declined
                                    @else
                                        Outgoing call · Failed
                                    @endif
                                </span>
                                <span class="text-gray-400">{{ ($call->started_at ?? $call->created_at)->format('h:i A') }}</span>
                            </div>
                        </div>
                    @else
                        @php $msg = $item->message; @endphp
                        <div class="flex {{ $msg->direction === 'outbound' ? 'justify-end' : 'justify-start' }}" id="msg-{{ $msg->id }}">
                        <div class="max-w-[70%] rounded-lg p-3 shadow-sm {{ $msg->direction === 'outbound' ? 'bg-[#DCF8C6]' : 'bg-white' }}">
                            @if($msg->direction === 'outbound' && $msg->sent_by)
                                <p class="text-[10px] font-medium {{ $msg->is_bot_response ? 'text-blue-600' : 'text-emerald-700' }} mb-1">
                                    {{ $msg->is_bot_response ? 'Bot' : $msg->sent_by }}
                                </p>
                            @endif

                            @if($msg->type === 'image' && $msg->media)
                                @php
                                    $mediaUrl = $msg->media['url']
                                        ?? (isset($msg->media['local_path']) ? asset('storage/' . $msg->media['local_path']) : null);
                                    $filename = $msg->media['filename'] ?? 'image';
                                @endphp
                                <div class="relative group mb-1">
                                    @if($mediaUrl)
                                        <a href="{{ $mediaUrl }}" target="_blank">
                                            <img src="{{ $mediaUrl }}" class="rounded max-w-full max-h-48 cursor-pointer w-full object-cover" alt="Image"
                                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                            <div style="display:none" class="bg-gray-100 rounded p-3 text-xs text-gray-500 items-center gap-2">
                                                <i class="fas fa-image text-lg"></i>
                                                <span>Image — <span class="underline text-blue-500">click to open</span></span>
                                            </div>
                                        </a>
                                        <a href="{{ $mediaUrl }}" download="{{ $filename }}"
                                           class="absolute bottom-2 right-2 bg-black/60 hover:bg-black/80 text-white rounded-full h-7 w-7 flex items-center justify-center transition-all opacity-0 group-hover:opacity-100"
                                           title="Download">
                                            <i class="fas fa-download text-[10px]"></i>
                                        </a>
                                    @else
                                        <div class="bg-gray-100 rounded p-3 text-xs text-gray-500 flex items-center gap-2">
                                            <i class="fas fa-image text-lg"></i> Image unavailable
                                        </div>
                                    @endif
                                </div>
                            @elseif(in_array($msg->type, ['video', 'audio', 'document']) && $msg->media)
                                @php
                                    $mediaUrl = $msg->media['url']
                                        ?? (isset($msg->media['local_path']) ? asset('storage/' . $msg->media['local_path']) : null);
                                    $filename = $msg->media['filename'] ?? ucfirst($msg->type);
                                    $icon = $msg->type === 'video' ? 'play-circle' : ($msg->type === 'audio' ? 'headphones' : 'file-alt');
                                @endphp
                                <div class="rounded-lg border border-gray-200 bg-white p-2.5 mb-1 flex items-center gap-3 min-w-[220px] max-w-[280px]">
                                    <div class="h-10 w-10 rounded-lg bg-emerald-50 flex items-center justify-center flex-shrink-0">
                                        <i class="fas fa-{{ $icon }} text-emerald-600"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-medium text-gray-800 truncate leading-tight" title="{{ $filename }}">{{ $filename }}</p>
                                        <p class="text-[10px] text-gray-400 mt-0.5">{{ strtoupper($msg->type) }}</p>
                                    </div>
                                    @if($mediaUrl)
                                        <a href="{{ $mediaUrl }}" download="{{ $filename }}" target="_blank"
                                           class="flex-shrink-0 h-9 w-9 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white flex items-center justify-center transition-colors shadow-sm"
                                           title="Download {{ $filename }}">
                                            <i class="fas fa-download text-xs"></i>
                                        </a>
                                    @else
                                        <div class="flex-shrink-0 h-9 w-9 rounded-full bg-gray-200 text-gray-400 flex items-center justify-center" title="File unavailable">
                                            <i class="fas fa-exclamation text-xs"></i>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if($msg->type === 'interactive' && ($msg->interactive_data['type'] ?? null) === 'flow')
                                <div class="bg-fuchsia-50 border border-fuchsia-200 rounded p-2 mb-1">
                                    <p class="text-xs font-semibold text-fuchsia-700">
                                        <i class="fas fa-wpforms mr-1"></i> WhatsApp Flow
                                    </p>
                                    <p class="text-sm text-gray-700 mt-1">{{ $msg->interactive_data['flow_cta'] ?? 'Open Form' }}</p>
                                </div>
                            @elseif($msg->content)
                                <p class="text-sm whitespace-pre-line break-words">{{ $msg->content }}</p>
                            @endif

                            <div class="flex items-center justify-end gap-1 mt-1">
                                <span class="text-[10px] text-gray-400">{{ $msg->created_at->isToday() ? $msg->created_at->format('h:i A') : $msg->created_at->format('M j, h:i A') }}</span>
                                @if($msg->direction === 'outbound')
                                    <span class="text-[10px]">
                                        @if($msg->status === 'read')
                                            <span class="text-blue-500"><x-icon name="check" class="h-4 w-4 inline" /><x-icon name="check" class="h-4 w-4" /></span>
                                        @elseif($msg->status === 'delivered')
                                            <x-icon name="check" class="h-4 w-4 inline" /><x-icon name="check" class="h-4 w-4 inline" />
                                        @elseif($msg->status === 'sent')
                                            <x-icon name="check" class="h-4 w-4 inline" />
                                        @elseif($msg->status === 'failed')
                                            <span class="text-red-500"><x-icon name="x" class="h-4 w-4" /></span>
                                        @else
                                            <span class="text-gray-300"><x-icon name="clock" class="h-4 w-4" /></span>
                                        @endif
                                    </span>
                                @endif
                            </div>

                            @if($msg->status === 'failed' && $msg->error_message)
                                <p class="text-[10px] text-red-500 mt-1">{{ $msg->error_message }}</p>
                            @endif
                        </div>
                        </div>
                    @endif
                @endforeach
            </div>

            @if($selectedConversation->current_handler !== 'human')
                <div class="border-t bg-white p-4">
                    <div class="rounded-lg border {{ $selectedConversation->current_handler === 'bot' ? 'bg-blue-50 border-blue-200' : 'bg-purple-50 border-purple-200' }} p-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-sm {{ $selectedConversation->current_handler === 'bot' ? 'text-blue-700' : 'text-purple-700' }}">
                            <i class="fas {{ $selectedConversation->current_handler === 'bot' ? 'fa-robot' : 'fa-wand-magic-sparkles' }}"></i>
                            <span class="font-medium">
                                {{ $selectedConversation->current_handler === 'bot' ? 'Automation Bot is handling this chat' : 'AI Agent is handling this chat' }}
                            </span>
                        </div>
                        <form method="POST" action="{{ route('inbox.takeOver', $selectedConversation) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 bg-gray-900 text-white text-xs font-medium rounded-full hover:bg-gray-700">
                                <i class="fas fa-hand mr-1"></i>Take Over Chat
                            </button>
                        </form>
                    </div>
                </div>
            @else
            <div class="border-t bg-white p-3 flex flex-col max-h-[70vh]">
                <div class="flex gap-2 mb-2 flex-shrink-0">
                    <button @click="togglePanel('templates')"
                            :class="activePanel === 'templates' ? 'text-emerald-700 bg-emerald-50' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'"
                            class="text-xs px-2 py-1 rounded">
                        <i class="fas fa-file-alt mr-1"></i>Template
                    </button>
                    <button @click="togglePanel('media')"
                            :class="activePanel === 'media' ? 'text-emerald-700 bg-emerald-50' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'"
                            class="text-xs px-2 py-1 rounded">
                        <i class="fas fa-paperclip mr-1"></i>Media
                    </button>
                    <button @click="togglePanel('notes')"
                            :class="activePanel === 'notes' ? 'text-emerald-700 bg-emerald-50' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'"
                            class="text-xs px-2 py-1 rounded">
                        <i class="fas fa-sticky-note mr-1"></i>Note
                    </button>
                    <button @click="togglePanel('flows')"
                            :class="activePanel === 'flows' ? 'text-emerald-700 bg-emerald-50' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100'"
                            class="text-xs px-2 py-1 rounded">
                        <i class="fas fa-wpforms mr-1"></i>Flow
                    </button>
                </div>

                <div class="overflow-y-auto flex-shrink min-h-0">
                <div x-show="activePanel === 'templates'" x-cloak class="mb-2 p-2 bg-gray-50 rounded"
                     x-data="templateSender({{ json_encode($templates->map(fn($t) => ['id' => $t->id, 'name' => $t->name, 'category' => $t->category, 'body' => $t->body, 'header' => $t->header])->values()) }})">
                    <form method="POST" action="{{ route('inbox.sendTemplate', $selectedConversation) }}"
                          enctype="multipart/form-data" @submit="injectParams">
                        @csrf

                        {{-- Template selector --}}
                        <select name="template_id" x-model="selectedId" @change="onSelect"
                                class="w-full rounded-md border-gray-300 text-xs px-2 py-1.5 border mb-2">
                            <option value="">— Select a template —</option>
                            <template x-for="tpl in templates" :key="tpl.id">
                                <option :value="tpl.id" x-text="tpl.name + ' (' + tpl.category + ')'"></option>
                            </template>
                        </select>

                        {{-- Attachment (shown only when template header is image/video/document) --}}
                        <template x-if="headerType">
                            <div class="mb-2">
                                <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wide mb-1">
                                    Attachment (<span x-text="headerType"></span>) <span x-show="!hasDefaultMedia" class="text-red-500">*</span>
                                </p>
                                <input type="file" name="header_media" x-ref="headerMediaInput"
                                       :accept="headerType === 'image' ? 'image/*' : (headerType === 'video' ? 'video/*' : '.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx')"
                                       @change="headerFileName = $event.target.files[0]?.name || ''"
                                       class="w-full text-xs">
                                <p class="text-[10px] text-gray-400 mt-0.5" x-show="hasDefaultMedia && !headerFileName">
                                    No file chosen — the template's default sample attachment will be sent.
                                </p>
                            </div>
                        </template>

                        {{-- Variable inputs (shown only when template has variables) --}}
                        <template x-if="variableCount > 0">
                            <div class="space-y-1 mb-2">
                                <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wide">Fill in variables</p>
                                <template x-for="i in variableCount" :key="i">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-mono text-emerald-700 w-8 flex-shrink-0"
                                              x-text="'{' + '{' + i + '}' + '}'"></span>
                                        <input type="text"
                                               :placeholder="'Value for {' + '{' + i + '}' + '}'"
                                               x-model="params[i-1]"
                                               class="flex-1 rounded border-gray-300 text-xs px-2 py-1 border">
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Body preview --}}
                        <template x-if="selectedId">
                            <div class="mb-2 p-2 bg-white border border-gray-200 rounded text-xs text-gray-700 leading-relaxed whitespace-pre-wrap"
                                 x-text="previewBody"></div>
                        </template>

                        {{-- Hidden body_params inputs injected on submit --}}
                        <div id="tpl-params-container"></div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    :disabled="!canSend"
                                    :class="!canSend ? 'opacity-40 cursor-not-allowed' : 'hover:bg-emerald-700'"
                                    class="px-3 py-1.5 bg-emerald-600 text-white rounded text-xs">
                                Send Template
                            </button>
                        </div>
                    </form>
                </div>

                <div x-show="activePanel === 'media'" x-cloak class="mb-2 p-2 bg-gray-50 rounded">
                    <form method="POST" action="{{ route('inbox.sendMedia', $selectedConversation) }}" enctype="multipart/form-data" class="flex gap-2 items-end">
                        @csrf
                        <input type="file" name="media_file" required class="flex-1 text-xs">
                        <input type="text" name="caption" placeholder="Caption..." class="rounded-md border-gray-300 text-xs px-2 py-1.5 border w-32">
                        <button type="submit" class="px-3 py-1.5 bg-emerald-600 text-white rounded text-xs">Send</button>
                    </form>
                </div>

                <div x-show="activePanel === 'notes'" x-cloak class="mb-2 p-2 bg-yellow-50 rounded">
                    <form method="POST" action="{{ route('inbox.addNote', $selectedConversation) }}" class="flex gap-2">
                        @csrf
                        <input type="text" name="note" placeholder="Internal note..." required class="flex-1 rounded-md border-yellow-300 text-xs px-2 py-1.5 border bg-white">
                        <button type="submit" class="px-3 py-1.5 bg-yellow-600 text-white rounded text-xs">Add</button>
                    </form>
                    @if($notes->isNotEmpty())
                        <div class="mt-2 space-y-1 max-h-20 overflow-y-auto">
                            @foreach($notes as $note)
                                <div class="text-xs bg-yellow-100 rounded p-1.5">
                                    <span class="font-medium">{{ $note->user->name }}:</span>
                                    {{ $note->note }}
                                    <span class="text-yellow-600 text-[10px]">{{ $note->created_at->diffForHumans() }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div x-show="activePanel === 'flows'" x-cloak class="mb-2 p-2 bg-fuchsia-50 rounded">
                    <form method="POST" action="{{ route('inbox.sendFlow', $selectedConversation) }}" class="flex flex-col sm:flex-row gap-2">
                        @csrf
                        <select name="flow_id" required class="flex-1 rounded-md border-gray-300 text-xs px-2 py-1.5 border">
                            <option value="">Select a published flow</option>
                            @foreach($flows as $flow)
                                <option value="{{ $flow->id }}">{{ $flow->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="cta" value="Open Form" placeholder="CTA text" class="rounded-md border-gray-300 text-xs px-2 py-1.5 border w-32">
                        <button type="submit" class="px-3 py-1.5 bg-fuchsia-600 text-white rounded text-xs hover:bg-fuchsia-700">
                            Send Flow
                        </button>
                    </form>
                    <p class="text-[10px] text-fuchsia-700 mt-1">Only published flows are shown here.</p>
                </div>
                </div>

                <form method="POST" action="{{ route('inbox.reply', $selectedConversation) }}" class="flex gap-2 flex-shrink-0 pt-2" id="replyForm">
                    @csrf
                    <input type="text" name="message" id="replyInput" placeholder="Type a message..." required autocomplete="off"
                           class="flex-1 rounded-full border-gray-300 text-sm px-4 py-2 border focus:border-emerald-500 focus:ring-emerald-500">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-full hover:bg-emerald-700">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
            @endif
        </div>
    @else
        <div class="hidden md:flex flex-1 items-center justify-center bg-gray-50">
            <div class="text-center text-gray-400">
                <i class="fas fa-comments text-6xl mb-4"></i>
                <h3 class="text-base font-semibold mb-2 text-gray-800">Select a conversation</h3>
                <p class="text-sm">Choose a conversation from the left panel</p>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
function templateSender(templates) {
    return {
        templates,
        selectedId: '',
        params: [],
        headerFileName: '',

        get selectedTemplate() {
            return this.templates.find(t => String(t.id) === String(this.selectedId)) || null;
        },

        get headerType() {
            const type = this.selectedTemplate?.header?.type || '';
            return ['image', 'video', 'document'].includes(type) ? type : '';
        },

        get hasDefaultMedia() {
            return !!this.selectedTemplate?.header?.media_url;
        },

        get variableCount() {
            const body = this.selectedTemplate?.body || '';
            const matches = body.match(/\{\{(\d+)\}\}/g);
            if (!matches) return 0;
            const nums = matches.map(m => parseInt(m.replace(/[{}]/g, ''), 10));
            return Math.max(...nums);
        },

        get previewBody() {
            const body = this.selectedTemplate?.body || '';
            return body.replace(/\{\{(\d+)\}\}/g, (_, n) => {
                const val = this.params[parseInt(n) - 1];
                return val && val.trim() ? val.trim() : '{' + '{' + n + '}' + '}';
            });
        },

        get canSend() {
            if (!this.selectedId) return false;
            if (this.variableCount > 0 && this.params.some(p => !p || !p.trim())) return false;
            if (this.headerType && !this.hasDefaultMedia && !this.headerFileName) return false;
            return true;
        },

        onSelect() {
            this.params = Array(this.variableCount).fill('');
            this.headerFileName = '';
            if (this.$refs.headerMediaInput) this.$refs.headerMediaInput.value = '';
        },

        injectParams(event) {
            if (!this.selectedId) { event.preventDefault(); return; }

            // Remove any previously injected inputs
            const container = document.getElementById('tpl-params-container');
            container.innerHTML = '';

            // Inject body_params hidden inputs
            this.params.forEach((val, idx) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `body_params[${idx}]`;
                input.value = val;
                container.appendChild(input);
            });
        },
    };
}

function inboxManager() {
    return {
        activePanel: null,
        togglePanel(panel) {
            this.activePanel = this.activePanel === panel ? null : panel;
        },
        lastMessageId: {{ $messages->last()?->id ?? 0 }},
        soundEnabled: true,
        canManageAll: @json($canManageAll),
        currentUserId: {{ auth()->id() }},
        selectedConversationId: {{ $selectedConversation?->id ?? 'null' }},
        nextPageUrl: @json($conversations->nextPageUrl()),
        loadingMore: false,

        // ── WhatsApp calling ──
        callState: 'idle', // idle | requesting-mic | calling | ringing | connected
        callId: null,
        callContactName: '',
        callError: null,
        callMuted: false,
        callSeconds: 0,
        callTimerHandle: null,
        callInitiateUrlTemplate: @json(route('inbox.call.initiate', ['conversation' => '__ID__'])),
        callTerminateUrlTemplate: @json(route('calls.terminate', ['call' => '__ID__'])),
        callRecordingUrlTemplate: @json(route('calls.recording.upload', ['call' => '__ID__'])),
        pc: null,
        localStream: null,
        remoteStream: null,
        audioContext: null,
        recordingDestination: null,
        mediaRecorder: null,
        recordedChunks: [],

        init() {
            this.scrollToBottom();

            // window listeners are global and never torn down, but init() can run
            // more than once per page (Livewire/Alpine re-render on conversation
            // switch) — bind each listener at most once and always dispatch to the
            // CURRENT instance, otherwise a single event fires handlers multiple
            // times (e.g. a duplicate setRemoteDescription call that throws and
            // auto-hangs-up an in-progress call).
            window.__whatifyInboxInstance = this;

            if (!window.__whatifyInboxListenersBound) {
                window.__whatifyInboxListenersBound = true;

                window.addEventListener('whatify:conversation-message', (event) => {
                    window.__whatifyInboxInstance?.handleRealtimeUpdate(event.detail || {});
                });
                window.addEventListener('whatify:call-signal', (event) => {
                    window.__whatifyInboxInstance?.handleCallSignal(event.detail || {});
                });
                window.addEventListener('whatify:call-timeline-updated', (event) => {
                    window.__whatifyInboxInstance?.handleCallTimelineUpdate(event.detail || {});
                });
            }
        },

        onConversationListScroll(event) {
            const el = event.target;
            const nearBottom = el.scrollTop + el.clientHeight >= el.scrollHeight - 150;
            if (nearBottom) {
                this.loadMoreConversations();
            }
        },

        loadMoreConversations() {
            if (this.loadingMore || !this.nextPageUrl) return;
            this.loadingMore = true;

            fetch(this.nextPageUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((res) => res.json())
                .then((data) => {
                    const list = document.getElementById('conversationList');
                    const loader = list.querySelector('[x-show]');
                    const wrapper = document.createElement('div');
                    wrapper.innerHTML = data.html;
                    Array.from(wrapper.children).forEach((child) => list.insertBefore(child, loader));
                    this.nextPageUrl = data.next_page_url;
                })
                .finally(() => {
                    this.loadingMore = false;
                });
        },

        scrollToBottom() {
            const area = document.getElementById('messagesArea');
            if (area) {
                setTimeout(() => {
                    area.scrollTop = area.scrollHeight;
                }, 100);
            }
        },

        playSound() {
            if (!this.soundEnabled) return;

            try {
                const audio = document.getElementById('notifSound');
                if (audio) {
                    audio.currentTime = 0;
                    audio.play().catch(() => {});
                }
            } catch (e) {}
        },

        handleRealtimeUpdate(payload) {
            const conversation = payload.conversation || {};
            const message = payload.message || {};

            // The realtime channel is shared by the whole business — an agent who
            // is restricted to their own + unassigned chats must never render
            // another agent's conversation preview, message, or notification sound.
            if (!this.canManageAll && conversation.assigned_agent_id
                && Number(conversation.assigned_agent_id) !== Number(this.currentUserId)) {
                return;
            }

            if (typeof payload.inbox_unread_count !== 'undefined') {
                window.WhatifyRealtime?.updateInboxBadge(payload.inbox_unread_count);
            }

            if (conversation.id) {
                const preview = document.getElementById(`lastMsg-${conversation.id}`);
                if (preview) {
                    preview.textContent = conversation.last_message || 'No messages';
                }

                const unread = document.getElementById(`unread-${conversation.id}`);
                if (unread) {
                    unread.classList.toggle('hidden', (conversation.unread_count || 0) < 1);
                }

                const assignedAgent = document.getElementById(`assignedAgent-${conversation.id}`);
                if (assignedAgent && conversation.assigned_agent_name) {
                    assignedAgent.innerHTML = `<i class="fas fa-user mr-0.5"></i>${conversation.assigned_agent_name}`;
                }
            }

            if (!message.id) {
                return;
            }

            if (this.selectedConversationId && Number(message.conversation_id) === Number(this.selectedConversationId)) {
                const existing = document.getElementById(`msg-${message.id}`);

                if (existing) {
                    this.replaceMessage(existing, message);
                } else {
                    this.appendMessage(message);
                    if (message.direction === 'inbound') {
                        this.playSound();
                    }
                }

                this.lastMessageId = Math.max(this.lastMessageId, Number(message.id) || 0);
                this.scrollToBottom();
                return;
            }

            if (message.direction === 'inbound') {
                this.playSound();
            }
        },

        handleCallTimelineUpdate(payload) {
            const call = payload.call || {};
            if (!call.id || !call.conversation_id) return;
            if (!this.selectedConversationId || Number(call.conversation_id) !== Number(this.selectedConversationId)) return;

            const durationSeconds = call.duration_seconds || 0;
            const mins = String(Math.floor(durationSeconds / 60)).padStart(2, '0');
            const secs = String(durationSeconds % 60).padStart(2, '0');

            const labels = {
                ringing: 'Calling…',
                connected: 'Calling…',
                ended: `Outgoing call · ${mins}:${secs}`,
                missed: 'Outgoing call · No answer',
                rejected: 'Outgoing call · Declined',
                failed: 'Outgoing call · Failed',
            };
            const label = labels[call.status] || 'Outgoing call';
            const time = call.started_at ? new Date(call.started_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';
            const iconClass = ['missed', 'rejected', 'failed'].includes(call.status) ? 'text-red-500' : 'text-emerald-600';

            const existing = document.getElementById(`call-${call.id}`);
            if (existing) {
                const labelEl = existing.querySelector('.call-bubble-label');
                if (labelEl) labelEl.textContent = label;
                const iconEl = existing.querySelector('i.fa-phone');
                if (iconEl) iconEl.className = `fas fa-phone ${iconClass}`;
                return;
            }

            const area = document.getElementById('messagesArea');
            if (!area) return;

            const div = document.createElement('div');
            div.className = 'flex justify-center';
            div.id = `call-${call.id}`;
            div.innerHTML = `<div class="bg-white/90 rounded-full px-3 py-1.5 shadow-sm flex items-center gap-2 text-xs text-gray-600">
                <i class="fas fa-phone ${iconClass}"></i>
                <span class="call-bubble-label">${label}</span>
                <span class="text-gray-400">${time}</span>
            </div>`;
            area.appendChild(div);
            this.scrollToBottom();
        },

        renderMediaHtml(msg) {
            const media = msg.media || {};
            const url = media.url || (media.local_path ? '/storage/' + media.local_path : '');
            const filename = media.filename || msg.type;
            const esc = url ? url.replace(/"/g, '&quot;') : '';
            const fnEsc = filename.replace(/"/g, '&quot;');

            if (msg.type === 'image') {
                if (!url) return `<div class="bg-gray-100 rounded p-3 text-xs text-gray-500 flex items-center gap-2 mb-1"><i class="fas fa-image text-lg"></i> Image unavailable</div>`;
                return `<div class="relative group mb-1">
                    <a href="${esc}" target="_blank">
                        <img src="${esc}" class="rounded max-w-full max-h-48 cursor-pointer w-full object-cover"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div style="display:none" class="bg-gray-100 rounded p-3 text-xs text-gray-500 items-center gap-2">
                            <i class="fas fa-image text-lg"></i>
                            <span>Image — <span class="underline text-blue-500">click to open</span></span>
                        </div>
                    </a>
                    <a href="${esc}" download="${fnEsc}"
                       class="absolute bottom-2 right-2 bg-black/60 hover:bg-black/80 text-white rounded-full h-7 w-7 flex items-center justify-center transition-all opacity-0 group-hover:opacity-100"
                       title="Download">
                        <i class="fas fa-download text-[10px]"></i>
                    </a>
                </div>`;
            }

            if (['video', 'audio', 'document'].includes(msg.type)) {
                const icon = msg.type === 'video' ? 'play-circle' : (msg.type === 'audio' ? 'headphones' : 'file-alt');
                const typeLabel = msg.type.toUpperCase();
                const dlBtn = url
                    ? `<a href="${esc}" download="${fnEsc}" target="_blank" class="flex-shrink-0 h-9 w-9 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white flex items-center justify-center transition-colors shadow-sm" title="Download ${fnEsc}"><i class="fas fa-download text-xs"></i></a>`
                    : `<div class="flex-shrink-0 h-9 w-9 rounded-full bg-gray-200 text-gray-400 flex items-center justify-center" title="File unavailable"><i class="fas fa-exclamation text-xs"></i></div>`;
                return `<div class="rounded-lg border border-gray-200 bg-white p-2.5 mb-1 flex items-center gap-3 min-w-[220px] max-w-[280px]">
                    <div class="h-10 w-10 rounded-lg bg-emerald-50 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-${icon} text-emerald-600"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-medium text-gray-800 truncate leading-tight" title="${filename}">${filename}</p>
                        <p class="text-[10px] text-gray-400 mt-0.5">${typeLabel}</p>
                    </div>
                    ${dlBtn}
                </div>`;
            }

            if (msg.type === 'interactive' && msg.interactive_data?.type === 'flow') {
                const cta = msg.interactive_data.flow_cta || 'Open Form';
                return `<div class="bg-fuchsia-50 border border-fuchsia-200 rounded p-2 mb-1"><p class="text-xs font-semibold text-fuchsia-700"><i class="fas fa-wpforms mr-1"></i> WhatsApp Flow</p><p class="text-sm text-gray-700 mt-1">${cta}</p></div>`;
            }

            return '';
        },

        appendMessage(msg) {
            const area = document.getElementById('messagesArea');
            if (!area) return;

            const isOutbound = msg.direction === 'outbound';
            const div = document.createElement('div');
            div.className = `flex ${isOutbound ? 'justify-end' : 'justify-start'}`;
            div.id = `msg-${msg.id}`;

            const msgDate = new Date(msg.created_at);
            const isToday = msgDate.toDateString() === new Date().toDateString();
            const time = isToday
                ? msgDate.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })
                : msgDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
                    + ', ' + msgDate.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });

            let senderLabel = '';
            if (isOutbound && msg.sent_by) {
                const color = msg.is_bot_response ? 'text-blue-600' : 'text-emerald-700';
                const label = msg.is_bot_response ? 'Bot' : msg.sent_by;
                senderLabel = `<p class="text-[10px] font-medium ${color} mb-1">${label}</p>`;
            }

            const mediaHtml = this.renderMediaHtml(msg);
            const contentHtml = msg.content
                ? `<p class="text-sm whitespace-pre-line break-words">${msg.content}</p>`
                : (mediaHtml ? '' : '<p class="text-sm text-gray-400">[Media]</p>');

            div.innerHTML = `
                <div class="max-w-[70%] rounded-lg p-3 shadow-sm ${isOutbound ? 'bg-[#DCF8C6]' : 'bg-white'}">
                    ${senderLabel}
                    ${mediaHtml}
                    ${contentHtml}
                    <div class="flex items-center justify-end gap-1 mt-1">
                        <span class="text-[10px] text-gray-400">${time}</span>
                        <span class="text-[10px]">${isOutbound ? this.renderStatusTick(msg.status) : ''}</span>
                    </div>
                    ${msg.status === 'failed' && msg.error_message ? `<p class="text-[10px] text-red-500 mt-1">${msg.error_message}</p>` : ''}
                </div>
            `;

            area.appendChild(div);
        },

        replaceMessage(existing, msg) {
            const statusHolder = existing.querySelector('.flex.items-center.justify-end.gap-1.mt-1 span:last-child');
            if (statusHolder) {
                statusHolder.innerHTML = this.renderStatusTick(msg.status);
            }

            const card = existing.firstElementChild;
            if (!card) {
                return;
            }

            const currentError = card.querySelector('.text-red-500.mt-1');
            if (msg.status === 'failed' && msg.error_message) {
                if (currentError) {
                    currentError.textContent = msg.error_message;
                } else {
                    const error = document.createElement('p');
                    error.className = 'text-[10px] text-red-500 mt-1';
                    error.textContent = msg.error_message;
                    card.appendChild(error);
                }
            } else if (currentError) {
                currentError.remove();
            }
        },

        renderStatusTick(status) {
            if (status === 'read') return '<span class="text-blue-500"></span>';
            if (status === 'delivered') return '';
            if (status === 'sent') return '';
            if (status === 'failed') return '<span class="text-red-500"></span>';
            return '<span class="text-gray-300"></span>';
        },

        // ── WhatsApp calling ──
        async startCall(conversationId, contactName) {
            if (this.callState !== 'idle') return;

            this.callError = null;
            this.callContactName = contactName;
            this.callState = 'requesting-mic';

            try {
                this.localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
            } catch (e) {
                this.callError = 'Microphone access is required to place a call.';
                this.callState = 'idle';
                return;
            }

            this.pc = new RTCPeerConnection({
                iceServers: [
                    { urls: 'stun:stun.l.google.com:19302' },
                    { urls: 'stun:stun1.l.google.com:19302' },
                ],
            });
            this.localStream.getTracks().forEach((track) => this.pc.addTrack(track, this.localStream));

            this.pc.ontrack = (event) => {
                this.remoteStream = event.streams[0];
                const audioEl = document.getElementById('callRemoteAudio');
                if (audioEl) audioEl.srcObject = event.streams[0];
            };

            this.pc.onconnectionstatechange = () => {
                console.log('[call] connectionState =', this.pc?.connectionState);
                if (this.pc && this.pc.connectionState === 'failed') {
                    this.callError = 'Connection lost.';
                    this.hangupCall();
                }
            };

            this.pc.oniceconnectionstatechange = () => {
                console.log('[call] iceConnectionState =', this.pc?.iceConnectionState);
            };

            this.pc.onicegatheringstatechange = () => {
                console.log('[call] iceGatheringState =', this.pc?.iceGatheringState);
            };

            this.pc.onicecandidate = (event) => {
                console.log('[call] local ICE candidate:', event.candidate ? event.candidate.candidate : '(end of candidates)');
            };

            this.callState = 'calling';

            try {
                const offer = await this.pc.createOffer();
                await this.pc.setLocalDescription(offer);
                await this.waitForIceGatheringComplete(this.pc);

                const url = this.callInitiateUrlTemplate.replace('__ID__', conversationId);
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ sdp: this.pc.localDescription.sdp }),
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    this.callError = data.error || 'Failed to start the call.';
                    this.teardownCall();
                    return;
                }

                this.callId = data.call_id;
                this.callState = 'ringing';
            } catch (e) {
                this.callError = 'Failed to start the call.';
                this.teardownCall();
            }
        },

        waitForIceGatheringComplete(pc, timeoutMs = 4000) {
            if (pc.iceGatheringState === 'complete') return Promise.resolve();

            return new Promise((resolve) => {
                const timer = setTimeout(resolve, timeoutMs);
                pc.addEventListener('icegatheringstatechange', function check() {
                    if (pc.iceGatheringState === 'complete') {
                        clearTimeout(timer);
                        pc.removeEventListener('icegatheringstatechange', check);
                        resolve();
                    }
                });
            });
        },

        async handleCallSignal(payload) {
            console.log('[call] handleCallSignal invoked', { payload, currentCallId: this.callId, pcExists: !!this.pc });

            if (!this.callId || Number(payload.call_id) !== Number(this.callId)) {
                console.log('[call] signal ignored - call_id mismatch', { expected: this.callId, got: payload.call_id });
                return;
            }

            if (payload.type === 'answer' && payload.payload?.sdp && this.pc) {
                // This SDP answer only means negotiation is ready — it can arrive
                // before the customer's phone has even rung. It does NOT mean the
                // customer answered, so don't flip the UI or start the timer here;
                // wait for the 'status':'connected' signal (real ACCEPTED) below.
                if (this.pc.signalingState === 'stable') {
                    console.log('[call] ignoring duplicate answer - already stable');
                    return;
                }
                try {
                    await this.pc.setRemoteDescription({ type: 'answer', sdp: payload.payload.sdp });
                    console.log('[call] setRemoteDescription succeeded');
                } catch (e) {
                    console.error('[call] setRemoteDescription FAILED', e);
                    this.callError = 'Failed to connect the call.';
                    this.hangupCall();
                }
                return;
            }

            if (payload.type === 'answer') {
                console.warn('[call] got answer signal but could not apply it', { hasSdp: !!payload.payload?.sdp, hasPc: !!this.pc });
            }

            if (payload.type === 'status' && payload.payload?.status === 'ringing') {
                this.callState = 'ringing';
                return;
            }

            if (payload.type === 'status' && payload.payload?.status === 'connected') {
                this.callState = 'connected';
                this.startCallTimer();
                this.startRecording();
                return;
            }

            if (payload.type === 'terminated') {
                this.callError = payload.payload?.reason && payload.payload.reason !== 'ended_by_agent'
                    ? 'Call ended: ' + payload.payload.reason
                    : null;
                this.teardownCall();
            }
        },

        startRecording() {
            if (this.mediaRecorder || !this.localStream) return;

            try {
                this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
                this.recordingDestination = this.audioContext.createMediaStreamDestination();

                this.audioContext.createMediaStreamSource(this.localStream).connect(this.recordingDestination);
                if (this.remoteStream) {
                    this.audioContext.createMediaStreamSource(this.remoteStream).connect(this.recordingDestination);
                }

                this.recordedChunks = [];
                this.mediaRecorder = new MediaRecorder(this.recordingDestination.stream);
                this.mediaRecorder.ondataavailable = (event) => {
                    if (event.data && event.data.size > 0) this.recordedChunks.push(event.data);
                };
                this.mediaRecorder.start();
            } catch (e) {
                console.warn('[call] recording could not be started:', e);
                this.cleanupRecording();
            }
        },

        stopAndUploadRecording(callIdForUpload) {
            if (!this.mediaRecorder || this.mediaRecorder.state === 'inactive') {
                this.cleanupRecording();
                return;
            }

            const recorder = this.mediaRecorder;
            const chunks = this.recordedChunks;

            recorder.onstop = async () => {
                this.cleanupRecording();

                if (!callIdForUpload || chunks.length === 0) return;

                const formData = new FormData();
                formData.append('recording', new Blob(chunks, { type: 'audio/webm' }), `call-${callIdForUpload}.webm`);

                try {
                    await fetch(this.callRecordingUrlTemplate.replace('__ID__', callIdForUpload), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                } catch (e) {
                    console.warn('[call] recording upload failed:', e);
                }
            };

            recorder.stop();
        },

        cleanupRecording() {
            if (this.audioContext) {
                this.audioContext.close().catch(() => {});
            }
            this.audioContext = null;
            this.recordingDestination = null;
            this.mediaRecorder = null;
            this.recordedChunks = [];
            this.remoteStream = null;
        },

        startCallTimer() {
            if (this.callTimerHandle) return;
            this.callSeconds = 0;
            this.callTimerHandle = setInterval(() => { this.callSeconds++; }, 1000);
        },

        formatCallDuration() {
            const m = String(Math.floor(this.callSeconds / 60)).padStart(2, '0');
            const s = String(this.callSeconds % 60).padStart(2, '0');
            return `${m}:${s}`;
        },

        toggleMute() {
            if (!this.localStream) return;
            this.callMuted = !this.callMuted;
            this.localStream.getAudioTracks().forEach((track) => { track.enabled = !this.callMuted; });
        },

        async hangupCall() {
            if (this.callId) {
                const url = this.callTerminateUrlTemplate.replace('__ID__', this.callId);
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json',
                    },
                }).catch(() => {});
            }

            this.teardownCall();
        },

        teardownCall() {
            if (this.callTimerHandle) clearInterval(this.callTimerHandle);
            this.callTimerHandle = null;

            this.stopAndUploadRecording(this.callId);

            if (this.pc) {
                this.pc.close();
                this.pc = null;
            }

            if (this.localStream) {
                this.localStream.getTracks().forEach((track) => track.stop());
                this.localStream = null;
            }

            this.callId = null;
            this.callMuted = false;
            this.callSeconds = 0;

            if (this.callError) {
                // Briefly show why the call ended instead of vanishing instantly.
                this.callState = 'ended';
                setTimeout(() => {
                    this.callState = 'idle';
                    this.callError = null;
                }, 2500);
            } else {
                this.callState = 'idle';
            }
        },
    }
}
</script>
@endpush
@endsection
