<?php

namespace App\Http\Controllers;

use App\Enums\SchoolLevel;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolSettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage-master-data');

        return view('settings.level', [
            'setting' => SchoolSetting::current(),
            'levels' => SchoolLevel::cases(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $levelValues = array_column(SchoolLevel::cases(), 'value');

        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:150'],
            'level' => ['required', 'string', Rule::in($levelValues)],
            'use_track' => ['nullable', 'boolean'],
            'check_in_cutoff' => ['required', 'date_format:H:i'],
            'late_grace_minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
        ]);

        $cutoffFormatted = Carbon::createFromFormat('H:i', $validated['check_in_cutoff'])->format('H:i:s');

        $setting = SchoolSetting::query()->first() ?? new SchoolSetting();
        $setting->fill([
            'school_name' => trim($validated['school_name']),
            'level' => SchoolLevel::from($validated['level']),
            'use_track' => $request->boolean('use_track'),
            'check_in_cutoff' => $cutoffFormatted,
            'late_grace_minutes' => (int) ($validated['late_grace_minutes'] ?? 0),
        ]);
        $setting->save();

        return redirect()
            ->route('settings.level.edit')
            ->with('status', 'Pengaturan jenjang, jurusan, dan jam masuk berhasil disimpan.');
    }
}