<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Gate;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GateKioskController extends Controller
{
    public function index(Request $request): View
    {
        $gates = Gate::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $selectedGateCode = $request->string('gate')->toString();
        $selectedGate = $gates->firstWhere('code', $selectedGateCode) ?? $gates->first();

        $today = now()->toDateString();

        $recentScans = Attendance::query()
            ->with(['student.classroom', 'gate'])
            ->whereDate('attendance_date', $today)
            ->when($selectedGate, fn ($query) => $query->where('gate_id', $selectedGate->id))
            ->latest('scanned_at')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('kiosk.index', [
            'gates' => $gates,
            'selectedGate' => $selectedGate,
            'recentScans' => $recentScans,
            'cutoffTime' => config('attendance.cutoff_time', '06:45:00'),
            'debounceSeconds' => config('attendance.debounce_seconds', 5),
        ]);
    }

    
}
