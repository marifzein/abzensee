<?php

namespace App\Http\Controllers;

use App\Models\Gate;
use Illuminate\View\View;

class GateDisplayController extends Controller
{
    public function show(Gate $gate): View
    {
        return view('display.show', [
            'gate' => $gate,
            'cutoffTime' => substr((string) config('attendance.cutoff_time', '06:45:00'), 0, 5),
            'resetMs' => config('attendance.display_reset_ms', 0),
            // 'resetMs' => config('attendance.display_reset_ms', 3500),
        ]);
    }
}
