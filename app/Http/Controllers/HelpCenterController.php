<?php

namespace App\Http\Controllers;

use App\Support\HelpCenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HelpCenterController extends Controller
{
    /** Searchable list of every guide this user can read. */
    public function index(Request $request): View
    {
        return view('help-center.index', [
            'groups' => HelpCenter::groupsFor($request->user()),
            'comingSoon' => HelpCenter::comingSoon($request->user()),
        ]);
    }

    /** One guide, with the list of other guides beside it. */
    public function show(Request $request, string $slug): View
    {
        $user = $request->user();
        $article = HelpCenter::find($slug, $user);
        abort_if($article === null, 404);

        return view('help-center.show', [
            'article' => $article,
            'groups' => HelpCenter::groupsFor($user),
        ]);
    }
}
