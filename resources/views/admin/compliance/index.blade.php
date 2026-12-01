@extends('layouts.app')
@section('title', 'Compliance Logs')
@section('page-title', 'Shopify Compliance Logs')

@section('content')
<div class="space-y-6">
    <form method="GET" class="bg-white rounded-lg shadow p-4 flex flex-wrap gap-3">
        <select name="topic" onchange="this.form.submit()" class="rounded-md border-gray-300 text-sm px-3 py-2 border">
            <option value="">All Topics</option>
            <option value="customers/data_request" {{ request('topic') === 'customers/data_request' ? 'selected' : '' }}>customers/data_request</option>
            <option value="customers/redact" {{ request('topic') === 'customers/redact' ? 'selected' : '' }}>customers/redact</option>
            <option value="shop/redact" {{ request('topic') === 'shop/redact' ? 'selected' : '' }}>shop/redact</option>
        </select>

        <select name="status" onchange="this.form.submit()" class="rounded-md border-gray-300 text-sm px-3 py-2 border">
            <option value="">All Status</option>
            <option value="received" {{ request('status') === 'received' ? 'selected' : '' }}>Received</option>
            <option value="processed" {{ request('status') === 'processed' ? 'selected' : '' }}>Processed</option>
            <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
        </select>
    </form>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Topic</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Shop</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Processed</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">View</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($logs as $log)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 text-sm font-medium">{{ $log->topic }}</td>
                        <td class="px-6 py-3 text-sm text-gray-500">{{ $log->shop_domain }}</td>
                        <td class="px-6 py-3 text-sm text-gray-500">{{ $log->shopify_customer_id ?? '-' }}</td>
                        <td class="px-6 py-3">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                                {{ $log->status === 'processed' ? 'bg-green-100 text-green-700' :
                                   ($log->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700') }}">
                                {{ ucfirst($log->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-xs text-gray-500">{{ $log->processed_at?->diffForHumans() ?? '-' }}</td>
                        <td class="px-6 py-3 text-right">
                            <a href="{{ route('admin.compliance.show', $log) }}" class="text-emerald-600 hover:underline text-xs">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">No compliance logs found</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $logs->links() }}</div>
</div>
@endsection