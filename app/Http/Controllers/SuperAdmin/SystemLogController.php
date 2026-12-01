<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SystemLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = SystemLog::with('admin')->latest();

        if ($request->action) {
            $query->where('action', $request->action);
        }
        if ($request->search) {
            $query->where('description', 'like', "%{$request->search}%");
        }

        $logs = $query->paginate(50)->withQueryString();

        $actionTypes = SystemLog::distinct()->pluck('action')->sort()->values();

        return view('super-admin.logs.index', compact('logs', 'actionTypes'));
    }
}