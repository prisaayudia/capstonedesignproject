<?php

namespace App\Http\Controllers;

use App\Models\BusinessParam;
use App\Models\Campaign;
use App\Models\Platform;

class GuideController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $businessParam = BusinessParam::whereNull('platform_id')->first() ?? BusinessParam::first();
        $campaignCount = Campaign::count();
        $platforms = Platform::all();

        return view('guide.index', compact('user', 'businessParam', 'campaignCount', 'platforms'));
    }
}
