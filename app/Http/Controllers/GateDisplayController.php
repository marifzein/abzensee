<?php

namespace App\Http\Controllers;

use App\Models\Gate;
use App\Models\SchoolSetting;
use Illuminate\View\View;

class GateDisplayController extends Controller
{
    public function show(Gate $gate): View
    {
        $setting = SchoolSetting::current();

        return view('display.show', [
            'gate' => $gate,
            'cutoffTime' => substr((string) config('attendance.cutoff_time', '06:45:00'), 0, 5),
            'resetMs' => config('attendance.display_reset_ms', 0),
            'showPhoto' => (bool) ($setting->display_show_photo ?? true),
        ]);
    }
}