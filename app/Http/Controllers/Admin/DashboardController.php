<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Dashboard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function dashboard(Request $request): View
    {
        $showAllFeedback = $request->query('section') === 'saran-kritik';

        return view('admin.dashboard.index', Dashboard::data($showAllFeedback));
    }

    public function saranKritik(): RedirectResponse
    {
        return redirect()->route('admin.dashboard', ['section' => 'saran-kritik']);
    }

    public function grafik(Request $request): JsonResponse
    {
        return response()->json(Dashboard::grafik((string) $request->query('periode', 'hari')));
    }
}
