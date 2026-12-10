@extends('layouts.app')
@section('title', 'WhatsApp Flows')
@section('page-title', 'WhatsApp Flows')

@section('content')
<div class="space-y-6">
   <div class="flex flex-col sm:flex-row justify-between gap-4">
    <div class="flex items-center gap-2 flex-wrap">
        <p class="text-sm text-gray-500 whitespace-nowrap">Create interactive WhatsApp forms using Meta Flows.</p>
        @if($accounts->count() > 1)
            <form method="GET" class="flex gap-2">
                <select name="account_id" onchange="this.form.submit()" class="rounded-md border-gray-300 text-sm px-3 py-1.5">
                    <option value="">All Accounts</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" {{ (string) request('account_id') === (string) $account->id ? 'selected' : '' }}>
                            {{ $account->display_name ?? $account->phone_number }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>
    <div class="flex gap-2">
        <form method="POST" action="{{ route('whatsapp.flows.syncAll') }}">
            @csrf
            <button type="submit" class="px-4 py-2 border border-blue-300 text-blue-600 rounded-md hover:bg-blue-50 text-sm font-medium">
                <i class="fas fa-sync mr-2"></i>Sync Flows
            </button>
        </form>
        <a href="{{ route('whatsapp.flows.create') }}" class="px-4 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 text-sm font-medium">
            <i class="fas fa-plus mr-2"></i>Create Flow
        </a>
    </div>
</div>

    @if($flows->isEmpty())
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="fas fa-wpforms text-5xl text-gray-300 mb-4"></i>
            <h3 class="text-base font-semibold text-gray-900 mb-2">No Flows Created Yet</h3>
            <p class="text-gray-500 mb-6">Create interactive forms for lead capture, appointment booking, and surveys.</p>
            <a href="{{ route('whatsapp.flows.create') }}" class="px-6 py-3 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 font-medium">
                Create Your First Flow
            </a>
        </div>
    @else
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Flow</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Responses</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($flows as $flow)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <a href="{{ route('whatsapp.flows.show', $flow) }}" class="text-sm font-medium text-gray-900 hover:text-emerald-600">
                                    {{ $flow->name }}
                                </a>
                                <p class="text-xs text-gray-500 mt-1">Meta Flow ID: {{ $flow->flow_id_meta ?? 'N/A' }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                {{ $flow->whatsappAccount?->display_name ?? $flow->whatsappAccount?->phone_number ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-center text-sm font-medium">{{ $flow->responses_count }}</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                                    {{ $flow->status === 'published' ? 'bg-green-100 text-green-700' :
                                       ($flow->status === 'draft' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-700') }}">
                                    {{ ucfirst($flow->status) }}
                                </span>
                            </td>
                          <td class="px-6 py-4 text-right">
    <div class="flex justify-end gap-3">
        <a href="{{ route('whatsapp.flows.show', $flow) }}" class="text-gray-400 hover:text-gray-600" title="View">
            <i class="fas fa-eye"></i>
        </a>
        <a href="{{ route('whatsapp.flows.edit', $flow) }}" class="text-blue-500 hover:text-blue-700" title="Edit">
            <i class="fas fa-edit"></i>
        </a>
    </div>
</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div>{{ $flows->links() }}</div>
    @endif
</div>
@endsection