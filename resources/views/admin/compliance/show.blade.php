@extends('layouts.app')
@section('title', 'Compliance Log')
@section('page-title')
    <a href="{{ route('admin.compliance.index') }}" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left mr-2"></i></a>
    Compliance Log
@endsection

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-lg shadow p-6">
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div><strong>Topic:</strong> {{ $log->topic }}</div>
            <div><strong>Status:</strong> {{ ucfirst($log->status) }}</div>
            <div><strong>Shop Domain:</strong> {{ $log->shop_domain }}</div>
            <div><strong>Shopify Customer ID:</strong> {{ $log->shopify_customer_id ?? '-' }}</div>
            <div><strong>Processed At:</strong> {{ $log->processed_at ?? '-' }}</div>
            <div><strong>Created At:</strong> {{ $log->created_at }}</div>
        </div>
        @if($log->notes)
            <div class="mt-4 p-3 bg-gray-50 rounded text-sm text-gray-700">
                <strong>Notes:</strong> {{ $log->notes }}
            </div>
        @endif
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="font-semibold mb-3">Payload</h3>
        <pre class="bg-gray-900 text-green-300 rounded-lg p-4 text-xs overflow-x-auto">{{ json_encode($log->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>

    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="font-semibold mb-3">Response Data</h3>
        <pre class="bg-gray-900 text-blue-300 rounded-lg p-4 text-xs overflow-x-auto">{{ json_encode($log->response_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>
</div>
@endsection