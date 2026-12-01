<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MessageTemplate;
use Illuminate\Http\Request;

class TemplateApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        $templates = MessageTemplate::where('user_id', $owner->id)
            ->where('status', 'approved')
            ->when($request->account_id, fn($q, $id) => $q->where('whatsapp_account_id', $id))
            ->when($request->category, fn($q, $c) => $q->where('category', $c))
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->select('id', 'whatsapp_account_id', 'name', 'category', 'language', 'header', 'body', 'footer', 'buttons', 'variables')
            ->orderBy('name')
            ->paginate($request->per_page ?? 50);

        return response()->json($templates);
    }

    public function show(Request $request, MessageTemplate $template)
    {
        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if ($template->user_id !== $owner->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json($template);
    }
}
