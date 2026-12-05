<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total' => Equipment::withTrashed()->count(),
            'pending' => Equipment::where('status', Equipment::STATUS_PENDING)->count(),
            'available' => Equipment::where('status', Equipment::STATUS_AVAILABLE)->count(),
            'suspended' => Equipment::where('status', Equipment::STATUS_SUSPENDED)->count(),
            'rejected' => Equipment::where('status', Equipment::STATUS_DRAFT)
                ->whereNotNull('moderation_note')
                ->count(),
        ];

        $pendingEquipments = Equipment::with('owner')
            ->where('status', Equipment::STATUS_PENDING)
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'pendingEquipments'));
    }
}
