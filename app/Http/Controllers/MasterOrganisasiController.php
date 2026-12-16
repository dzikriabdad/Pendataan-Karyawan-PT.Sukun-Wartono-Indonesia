<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MasterOrganisasiController extends Controller
{
    private function authorizeHrd(): void
    {
        $rawRole = session('pengguna_role') ?? session('role') ?? session('user_role') ?? '';
        $role = strtoupper(preg_replace('/[\s\-_]+/', '', (string) $rawRole));

        if (!in_array($role, ['HRDPUSAT', 'ADMINHR'], true)) {
            abort(403, 'Akses ditolak. Halaman ini khusus HRD Pusat dan Admin HR.');
        }
    }

    private function actor(): string
    {
        return (string) (session('pengguna_nama') ?? session('nama_lengkap') ?? session('username') ?? 'ADMIN HR');
    }

    private function normalizeText(string $text): string
    {
        return Str::upper(preg_replace('/\s+/', ' ', trim($text)));
    }

    public function index()
    {
        $this->authorizeHrd();

        $departemen = DB::table('departemen as d')
            ->leftJoin('unit_organisasi as u', 'u.departemen_id', '=', 'd.id')
            ->select(
                'd.id',
                'd.nama_departemen',
                'd.is_active',
                'd.updated_by',
                DB::raw('COUNT(u.id) as total_unit')
            )
            ->groupBy('d.id', 'd.nama_departemen', 'd.is_active', 'd.updated_by')
            ->orderBy('d.nama_departemen')
            ->get();

        $units = DB::table('unit_organisasi as u')
            ->join('departemen as d', 'd.id', '=', 'u.departemen_id')
            ->leftJoin('karyawan as k', 'k.unit_organisasi_id', '=', 'u.id')
            ->select(
                'u.id',
                'u.departemen_id',
                'd.nama_departemen',
                'd.is_active as dept_is_active',
                'u.nama_unit',
                'u.is_active',
                'u.updated_by',
                DB::raw('COUNT(k.id) as total_karyawan')
            )
            ->groupBy(
                'u.id',
                'u.departemen_id',
                'd.nama_departemen',
                'd.is_active',
                'u.nama_unit',
                'u.is_active',
                'u.updated_by'
            )
            ->orderBy('d.nama_departemen')
            ->orderBy('u.nama_unit')
            ->get();

        return view('pendataan.master-organisasi', compact('departemen', 'units'));
    }

    // ==================== DEPARTEMEN ====================

    public function storeDepartemen(Request $request)
    {
        $this->authorizeHrd();

        $request->validate([
            'nama_departemen' => 'required|string|max:120',
        ]);

        $nama = $this->normalizeText($request->nama_departemen);

        $exists = DB::table('departemen')
            ->whereRaw('UPPER(TRIM(nama_departemen)) = ?', [$nama])
            ->exists();

        if ($exists) {
            return back()->withErrors(['nama_departemen' => "Departemen '{$nama}' sudah terdaftar."])->withInput();
        }

        DB::table('departemen')->insert([
            'nama_departemen' => $nama,
            'is_active'       => true,
            'updated_by'      => $this->actor(),
        ]);

        return back()->with('sukses', "Departemen '{$nama}' berhasil ditambahkan.");
    }

    public function updateDepartemen(Request $request, int $id)
    {
        $this->authorizeHrd();

        $request->validate([
            'nama_departemen' => 'required|string|max:120',
        ]);

        $dept = DB::table('departemen')->where('id', $id)->first();
        if (!$dept) {
            return back()->withErrors(['msg' => 'Departemen tidak ditemukan.']);
        }

        if (strtoupper(trim($dept->nama_departemen)) === 'DISTRIBUSI') {
            return back()->withErrors(['msg' => 'Nama departemen DISTRIBUSI dikunci oleh sistem karena memiliki alur jabatan cabang khusus.']);
        }

        $namaBaru = $this->normalizeText($request->nama_departemen);

        $exists = DB::table('departemen')
            ->where('id', '!=', $id)
            ->whereRaw('UPPER(TRIM(nama_departemen)) = ?', [$namaBaru])
            ->exists();

        if ($exists) {
            return back()->withErrors(['msg' => "Departemen '{$namaBaru}' sudah ada."]);
        }

        DB::table('departemen')->where('id', $id)->update([
            'nama_departemen' => $namaBaru,
            'updated_by'      => $this->actor(),
        ]);

        return back()->with('sukses', "Nama departemen berhasil diubah menjadi '{$namaBaru}'.");
    }

    public function toggleDepartemen(int $id)
    {
        $this->authorizeHrd();

        $dept = DB::table('departemen')->where('id', $id)->first();
        if (!$dept) {
            return back()->withErrors(['msg' => 'Departemen tidak ditemukan.']);
        }

        if (strtoupper(trim($dept->nama_departemen)) === 'DISTRIBUSI' && $dept->is_active) {
            return back()->withErrors(['msg' => 'Departemen DISTRIBUSI tidak boleh dinonaktifkan.']);
        }

        $statusBaru = !$dept->is_active;

        DB::table('departemen')->where('id', $id)->update([
            'is_active'  => $statusBaru,
            'updated_by' => $this->actor(),
        ]);

        $label = $statusBaru ? 'diaktifkan kembali' : 'dinonaktifkan dari dropdown form';
        return back()->with('sukses', "Departemen '{$dept->nama_departemen}' berhasil {$label}.");
    }

    public function destroyDepartemen(int $id)
    {
        $this->authorizeHrd();

        $dept = DB::table('departemen')->where('id', $id)->first();
        if (!$dept) {
            return back()->withErrors(['msg' => 'Departemen tidak ditemukan.']);
        }

        if (strtoupper(trim($dept->nama_departemen)) === 'DISTRIBUSI') {
            return back()->withErrors(['msg' => 'Departemen DISTRIBUSI tidak boleh dihapus.']);
        }

        $punyaUnit = DB::table('unit_organisasi')->where('departemen_id', $id)->exists();
        if ($punyaUnit) {
            return back()->withErrors(['msg' => "Departemen '{$dept->nama_departemen}' tidak bisa dihapus karena masih memiliki unit kerja di dalamnya. Hapus unitnya dulu atau gunakan tombol Nonaktifkan."]);
        }

        DB::table('departemen')->where('id', $id)->delete();

        return back()->with('sukses', "Departemen '{$dept->nama_departemen}' berhasil dihapus permanen.");
    }

    // ==================== UNIT ORGANISASI ====================

    public function storeUnit(Request $request)
    {
        $this->authorizeHrd();

        $request->validate([
            'departemen_id' => 'required|integer|exists:departemen,id',
            'nama_unit'     => 'required|string|max:150',
        ]);

        $namaUnit = $this->normalizeText($request->nama_unit);

        $exists = DB::table('unit_organisasi')
            ->where('departemen_id', $request->departemen_id)
            ->whereRaw('UPPER(TRIM(nama_unit)) = ?', [$namaUnit])
            ->exists();

        if ($exists) {
            return back()->withErrors(['nama_unit' => "Unit '{$namaUnit}' sudah ada di departemen tersebut."])->withInput();
        }

        DB::table('unit_organisasi')->insert([
            'departemen_id' => $request->departemen_id,
            'nama_unit'     => $namaUnit,
            'is_active'     => true,
            'updated_by'    => $this->actor(),
        ]);

        return back()->with('sukses', "Unit '{$namaUnit}' berhasil ditambahkan dan langsung tampil di form pendataan.");
    }

    public function updateUnit(Request $request, int $id)
    {
        $this->authorizeHrd();

        $request->validate([
            'departemen_id' => 'required|integer|exists:departemen,id',
            'nama_unit'     => 'required|string|max:150',
        ]);

        $unit = DB::table('unit_organisasi')->where('id', $id)->first();
        if (!$unit) {
            return back()->withErrors(['msg' => 'Unit kerja tidak ditemukan.']);
        }

        $unitLamaUp = strtoupper(trim($unit->nama_unit));
        $namaBaru = $this->normalizeText($request->nama_unit);

        if ((str_contains($unitLamaUp, 'SATPAM') || str_contains($unitLamaUp, 'SECURITY'))
            && !str_contains($namaBaru, 'SATPAM') && !str_contains($namaBaru, 'SECURITY')) {
            return back()->withErrors(['msg' => 'Unit Satpam/Security wajib tetap mengandung kata SATPAM atau SECURITY agar pilihan pangkat di form tetap berfungsi.']);
        }

        $exists = DB::table('unit_organisasi')
            ->where('id', '!=', $id)
            ->where('departemen_id', $request->departemen_id)
            ->whereRaw('UPPER(TRIM(nama_unit)) = ?', [$namaBaru])
            ->exists();

        if ($exists) {
            return back()->withErrors(['msg' => "Unit '{$namaBaru}' sudah terdaftar pada departemen tujuan."]);
        }

        DB::table('unit_organisasi')->where('id', $id)->update([
            'departemen_id' => $request->departemen_id,
            'nama_unit'     => $namaBaru,
            'updated_by'    => $this->actor(),
        ]);

        return back()->with('sukses', "Unit berhasil diperbarui menjadi '{$namaBaru}'.");
    }

    public function toggleUnit(int $id)
    {
        $this->authorizeHrd();

        $unit = DB::table('unit_organisasi')->where('id', $id)->first();
        if (!$unit) {
            return back()->withErrors(['msg' => 'Unit kerja tidak ditemukan.']);
        }

        $statusBaru = !$unit->is_active;

        DB::table('unit_organisasi')->where('id', $id)->update([
            'is_active'  => $statusBaru,
            'updated_by' => $this->actor(),
        ]);

        $label = $statusBaru ? 'diaktifkan kembali' : 'dinonaktifkan dari pilihan form baru';
        return back()->with('sukses', "Unit '{$unit->nama_unit}' berhasil {$label}.");
    }

    public function destroyUnit(int $id)
    {
        $this->authorizeHrd();

        $unit = DB::table('unit_organisasi')->where('id', $id)->first();
        if (!$unit) {
            return back()->withErrors(['msg' => 'Unit kerja tidak ditemukan.']);
        }

        $dipakaiKaryawan = DB::table('karyawan')->where('unit_organisasi_id', $id)->exists();
        $dipakaiAtasan = Schema::hasTable('atasan_unit')
            ? DB::table('atasan_unit')->where('unit_organisasi_id', $id)->exists()
            : false;

        if ($dipakaiKaryawan || $dipakaiAtasan) {
            return back()->withErrors([
                'msg' => "Unit '{$unit->nama_unit}' tidak bisa dihapus permanen karena sudah terhubung dengan data karyawan/atasan. Gunakan tombol 'Nonaktifkan' saja."
            ]);
        }

        DB::table('unit_organisasi')->where('id', $id)->delete();

        return back()->with('sukses', "Unit '{$unit->nama_unit}' berhasil dihapus permanen.");
    }
}
