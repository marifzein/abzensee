<?php

namespace App\Http\Controllers;

use App\Models\Gate as GateModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GateManagementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-master-data');

        $gates = GateModel::query()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('gates.index', [
            'gates' => $gates,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('gates', 'code')],
            'is_active' => ['nullable', 'boolean'],
        ]);

        GateModel::create([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('gates.index')
            ->with('status', 'Gerbang baru berhasil ditambahkan.');
    }

    public function update(Request $request, GateModel $gate): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:64', 'alpha_dash', Rule::unique('gates', 'code')->ignore($gate->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $gate->update([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('gates.index')
            ->with('status', 'Data gerbang '.$gate->name.' berhasil diperbarui.');
    }

    public function toggle(GateModel $gate): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        $gate->update([
            'is_active' => ! $gate->is_active,
        ]);

        $stateLabel = $gate->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('gates.index')
            ->with('status', 'Gerbang '.$gate->name.' berhasil '.$stateLabel.'.');
    }
}
