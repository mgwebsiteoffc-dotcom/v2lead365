<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopifyComplianceLog;
use Illuminate\Http\Request;

class AdminComplianceController extends Controller
{
    public function index(Request $request)
    {
        $logs = ShopifyComplianceLog::query()
            ->when($request->topic, fn($q, $v) => $q->where('topic', $v))
            ->when($request->status, fn($q, $v) => $q->where('status', $v))
            ->orderBy('created_at', 'desc')
            ->paginate(30)
            ->withQueryString();

        return view('admin.compliance.index', compact('logs'));
    }

    public function show(ShopifyComplianceLog $log)
    {
        return view('admin.compliance.show', compact('log'));
    }
}