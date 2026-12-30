@extends('layouts.app')

@section('title', 'Pengaturan Jenjang & Jurusan — Presensi')

@section('content')
    <div class="page-header">
        <div>
            <p class="page-kicker">Konfigurasi Sekolah</p>
            <h1 class="page-title">Pengaturan Jenjang &amp; Jurusan</h1>
            <p class="page-subtitle">Menentukan rentang tingkat kelas (MI/SD, MTs/SMP, MA/SMA/SMK) dan opsi jurusan/peminatan.</p>
        </div>
    </div>

    <section class="panel" style="max-width:560px;">
        <div class="panel-header">
            <h2 class="panel-title">Identitas &amp; Jenjang Pendidikan</h2>
        </div>

        <form method="POST" action="{{ route('settings.level.update') }}" style="display:flex;flex-direction:column;gap:1rem;">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="school_name">Nama Sekolah / Madrasah</label>
                <input id="school_name" type="text" name="school_name" value="{{ old('school_name', $setting->school_name) }}" required maxlength="150">
            </div>

            <div class="field">
                <label for="level">Jenjang Pendidikan</label>
                <select id="level" name="level" required>
                    @foreach($levels as $lv)
                        <option value="{{ $lv->value }}" @selected($setting->level === $lv)>
                            {{ $lv->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;">
                <input type="checkbox" name="use_track" value="1" @checked($setting->use_track)>
                Aktifkan kolom Jurusan / Peminatan pada Kelas (misal: MIPA, IPS, Bahasa)
            </label>

            {{-- setting jammasuk --}}
            <div class="field" style="width:fit-content;">
                <label for="check_in_cutoff">Batas Jam Masuk (WIB)</label>
                <input
                    id="check_in_cutoff"
                    name="check_in_cutoff"
                    type="time"
                    value="{{ old('check_in_cutoff', \Illuminate\Support\Str::substr((string) ($setting->check_in_cutoff ?? '06:45:00'), 0, 5)) }}"
                    required
                >
            </div>

            <div class="field" style="width:fit-content;">
                <label for="late_grace_minutes">Toleransi Keterlambatan (Menit)</label>
                <input
                    id="late_grace_minutes"
                    name="late_grace_minutes"
                    type="number"
                    min="0"
                    max="180"
                    value="{{ old('late_grace_minutes', $setting->late_grace_minutes ?? 0) }}"
                >
            </div>

            <div>
                <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
            </div>
        </form>
    </section>
@endsection
