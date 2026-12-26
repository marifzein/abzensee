<?php

namespace App\Http\Controllers;

use App\Models\Gate;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use App\Http\Controllers\Api\GateScanController;
use Illuminate\Http\Request;

class GateComboController extends Controller
{
    public function show(Gate $gate): View
    {
        $gates = Gate::query()
            ->when(Schema::hasColumn('gates', 'is_active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $recentScans = collect();

        // Sesuaikan nama relasi/model log presensi dengan struktur project-mu
        if (method_exists($gate, 'attendances')) {
            $recentScans = $gate->attendances()
                ->with('student')
                ->whereDate('scanned_at', today())
                ->latest('scanned_at')
                ->limit(10)
                ->get();
        }

        return view('gate.combo', [
            'gate' => $gate,
            'gates' => $gates,
            'recentScans' => $recentScans,
        ]);
    }

    public function gates(): JsonResponse
    {
        $gates = Gate::query()
            ->when(Schema::hasColumn('gates', 'is_active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return response()->json([
            'data' => $gates,
        ]);
    }

    private function hasValidGateCode(Request $request, Gate $gate): bool
    {
        if (! $gate->is_active) {
            return false;
        }

        $expected = (string) config("gates.{$gate->id}", '');
        if ($expected === '') {
            return false;
        }

        return $request->session()->get("gate_ok_{$gate->id}") === sha1($expected);
    }

    //akses pake kode 
    public function combo(Request $request, Gate $gate)
    {
        abort_unless($gate->is_active, 404);

        $expected = (string) config("gates.{$gate->id}", '');
        $sessionKey = "gate_ok_{$gate->id}";

        if ($request->isMethod('post')) {
            $request->validate(['code' => 'required|string']);

            if ($expected !== '' && hash_equals($expected, trim($request->code))) {
                $request->session()->put($sessionKey, sha1($expected));
                $request->session()->regenerate();

                return redirect()->route('gates.combo.kiosk', $gate);
            }

            return back()->withErrors(['code' => 'Kode salah']);
        }

        if (! $this->hasValidGateCode($request, $gate)) {
            return response()->view('gates.code', compact('gate'), 401);
        }

        return $this->show($gate);
    }

    // saat scan barcode
    public function scan(Request $request, Gate $gate, GateScanController $scanController): JsonResponse
    {
        if (! $this->hasValidGateCode($request, $gate)) {
            return response()->json(['message' => 'Kode gerbang belum terverifikasi.'], 401);
        }

        $request->merge(['gate_id' => $gate->id]);

        return $scanController->scan($request);
    }

    // sync db lokal ke server
    public function scanSync(Request $request, Gate $gate, GateScanController $scanController): JsonResponse
    {
        if (! $this->hasValidGateCode($request, $gate)) {
            return response()->json(['message' => 'Kode gerbang belum terverifikasi.'], 401);
        }

        $items = collect($request->input('items', []))
            ->map(fn ($item) => is_array($item) ? [...$item, 'gate_id' => $gate->id] : $item)
            ->all();

        $request->merge(['items' => $items]);

        return $scanController->sync($request);
    }
}