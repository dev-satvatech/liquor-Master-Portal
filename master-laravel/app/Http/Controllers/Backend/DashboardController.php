<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\Dashboard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Dashboard $dashboard): View
    {
        return view('backend.dashboard', [
            'numbers' => $dashboard->numbers($request->user()),
            'attention' => $dashboard->attention($request->user()),
            'requests' => $dashboard->recentRequests($request->user()),
        ]);
    }
}
