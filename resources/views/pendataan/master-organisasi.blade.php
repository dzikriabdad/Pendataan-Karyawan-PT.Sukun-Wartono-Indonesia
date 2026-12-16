<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Departemen & Unit Kerja - HRD PT Sukun</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak]{display:none!important}
        body{background:#eef2f8}
        .in{width:100%;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;padding:.55rem .85rem;font-size:.875rem;color:#0f172a}
        .in:focus{outline:none;border-color:#1d4ed8;box-shadow:0 0 0 3px rgba(29,78,216,.15)}
        .cd{border:1px solid #e2e8f0;background:#fff;border-radius:.75rem;padding:1.25rem;box-shadow:0 1px 3px rgba(10,42,94,.06)}
    </style>
</head>
<body class="text-slate-800 antialiased py-8 px-4"
      x-data="{
          tab: 'unit',
          cariUnit: '',
          filterDept: '',
          editDeptModal: false,
          editDeptId: '',
          editDeptNama: '',
          editUnitModal: false,
          editUnitId: '',
          editUnitDeptId: '',
          editUnitNama: '',
          bukaEditDept(id, nama) {
              this.editDeptId = id;
              this.editDeptNama = nama;
              this.editDeptModal = true;
          },
          bukaEditUnit(id, deptId, nama) {
              this.editUnitId = id;
              this.editUnitDeptId = String(deptId);
              this.editUnitNama = nama;
              this.editUnitModal = true;
          }
      }">

<div class="max-w-6xl mx-auto space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Master Departemen & Unit Kerja</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola daftar bagian/unit yang tampil pada form pendataan karyawan baru dan edit data.</p>
        </div>
        <a href="{{ url('/dashboard') }}" class="inline-flex items-center justify-center rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-700 transition">
            &larr; Kembali ke Dashboard
        </a>
    </div>

    {{-- FLASH MESSAGE --}}
    @if(session('sukses'))
        <div class="rounded-lg bg-emerald-50 p-4 text-emerald-800 text-sm font-semibold border border-emerald-200">
            {{ session('sukses') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-4 text-red-800 text-sm font-semibold border border-red-200">
            <ul class="list-disc list-inside text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- INFO GUARDRAIL --}}
    <div class="rounded-lg bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900 space-y-1">
        <p class="font-bold">Catatan Penting Pengelolaan Data:</p>
        <ul class="list-disc list-inside space-y-0.5">
            <li>Penulisan otomatis diubah menjadi <strong>HURUF KAPITAL</strong> dan dirapikan spasinya untuk mencegah data ganda.</li>
            <li>Unit yang sudah memiliki karyawan <strong>tidak dapat dihapus permanen</strong> agar riwayat karyawan aman — gunakan tombol <strong>Nonaktifkan</strong> untuk menyembunyikannya dari form pendaftaran baru.</li>
            <li>Departemen <strong>DISTRIBUSI</strong> dan unit yang mengandung kata <strong>SATPAM / SECURITY</strong> dikunci penamaannya karena terhubung dengan logika form khusus.</li>
        </ul>
    </div>

    {{-- TAB NAVIGASI --}}
    <div class="flex gap-2 border-b border-slate-300 pb-2">
        <button type="button" @click="tab = 'unit'"
                :class="tab === 'unit' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-100'"
                class="rounded-lg px-4 py-2 text-xs font-bold transition">
            1. Daftar Unit Kerja ({{ $units->count() }})
        </button>
        <button type="button" @click="tab = 'dept'"
                :class="tab === 'dept' ? 'bg-blue-600 text-white shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-100'"
                class="rounded-lg px-4 py-2 text-xs font-bold transition">
            2. Daftar Departemen ({{ $departemen->count() }})
        </button>
    </div>

    {{-- ==================== TAB 1: UNIT KERJA ==================== --}}
    <div x-show="tab === 'unit'" class="space-y-5">
        {{-- FORM TAMBAH UNIT --}}
        <div class="cd">
            <h2 class="text-sm font-bold text-slate-900 mb-3">+ Tambah Unit Kerja Baru</h2>
            <form action="{{ route('hrd.organisasi.unit.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-4">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Departemen <span class="text-red-600">*</span></label>
                    <select name="departemen_id" class="in" required>
                        <option value="">-- Pilih Departemen --</option>
                        @foreach($departemen->where('is_active', 1) as $d)
                            <option value="{{ $d->id }}" @selected((string) old('departemen_id') === (string) $d->id)>
                                {{ $d->nama_departemen }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-5">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Unit Kerja <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_unit" value="{{ old('nama_unit') }}" class="in uppercase" placeholder="Contoh: PROSES MANUAL / BORONG CENGKEH" required>
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-blue-700 transition">
                        Simpan Unit Baru
                    </button>
                </div>
            </form>
        </div>

        {{-- FILTER & TABEL UNIT --}}
        <div class="cd space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <input type="text" x-model="cariUnit" class="in" placeholder="Cari nama unit kerja...">
                </div>
                <div>
                    <select x-model="filterDept" class="in">
                        <option value="">-- Semua Departemen --</option>
                        @foreach($departemen as $d)
                            <option value="{{ strtoupper($d->nama_departemen) }}">{{ $d->nama_departemen }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b bg-slate-50 text-slate-600 uppercase">
                            <th class="py-2.5 px-3">Departemen</th>
                            <th class="py-2.5 px-3">Nama Unit Kerja</th>
                            <th class="py-2.5 px-3 text-center">Jml Karyawan</th>
                            <th class="py-2.5 px-3 text-center">Status</th>
                            <th class="py-2.5 px-3">Diubah Oleh</th>
                            <th class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($units as $u)
                            @php
                                $deptUp = strtoupper($u->nama_departemen);
                                $unitUp = strtoupper($u->nama_unit);
                            @endphp
                            <tr class="hover:bg-slate-50"
                                x-show="(filterDept === '' || filterDept === @js($deptUp)) && (cariUnit === '' || @js($unitUp).includes(cariUnit.toUpperCase()) || @js($deptUp).includes(cariUnit.toUpperCase()))">
                                <td class="py-2.5 px-3 font-semibold text-slate-700">
                                    {{ $u->nama_departemen }}
                                    @if(!$u->dept_is_active)
                                        <span class="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-[10px] text-red-700">Dept Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 font-bold text-slate-900">{{ $u->nama_unit }}</td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono font-semibold text-slate-700">
                                        {{ $u->total_karyawan }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    @if($u->is_active)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-semibold text-emerald-700">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-slate-200 px-2.5 py-0.5 font-semibold text-slate-600">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-slate-500">{{ $u->updated_by ?? '-' }}</td>
                                <td class="py-2.5 px-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button"
                                                @click="bukaEditUnit({{ $u->id }}, {{ $u->departemen_id }}, @js($u->nama_unit))"
                                                class="rounded bg-amber-100 px-2.5 py-1 font-semibold text-amber-800 hover:bg-amber-200">
                                            Edit
                                        </button>

                                        <form action="{{ route('hrd.organisasi.unit.toggle', $u->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="rounded px-2.5 py-1 font-semibold {{ $u->is_active ? 'bg-slate-200 text-slate-700 hover:bg-slate-300' : 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' }}">
                                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        @if((int) $u->total_karyawan === 0)
                                            <form action="{{ route('hrd.organisasi.unit.destroy', $u->id) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Hapus permanen unit {{ $u->nama_unit }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded bg-red-100 px-2.5 py-1 font-semibold text-red-700 hover:bg-red-200">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ==================== TAB 2: DEPARTEMEN ==================== --}}
    <div x-show="tab === 'dept'" x-cloak class="space-y-5">
        <div class="cd">
            <h2 class="text-sm font-bold text-slate-900 mb-3">+ Tambah Departemen Baru</h2>
            <form action="{{ route('hrd.organisasi.dept.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-9">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Departemen <span class="text-red-600">*</span></label>
                    <input type="text" name="nama_departemen" class="in uppercase" placeholder="Contoh: RUMAH BARAT / LOGISTIK" required>
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-blue-700 transition">
                        Simpan Departemen
                    </button>
                </div>
            </form>
        </div>

        <div class="cd overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b bg-slate-50 text-slate-600 uppercase">
                        <th class="py-2.5 px-3">Nama Departemen</th>
                        <th class="py-2.5 px-3 text-center">Jumlah Unit</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3">Diubah Oleh</th>
                        <th class="py-2.5 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($departemen as $d)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $d->nama_departemen }}</td>
                            <td class="py-2.5 px-3 text-center font-mono">{{ $d->total_unit }}</td>
                            <td class="py-2.5 px-3 text-center">
                                @if($d->is_active)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-semibold text-emerald-700">Aktif</span>
                                @else
                                    <span class="rounded-full bg-slate-200 px-2.5 py-0.5 font-semibold text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-slate-500">{{ $d->updated_by ?? '-' }}</td>
                            <td class="py-2.5 px-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if(strtoupper(trim($d->nama_departemen)) !== 'DISTRIBUSI')
                                        <button type="button"
                                                @click="bukaEditDept({{ $d->id }}, @js($d->nama_departemen))"
                                                class="rounded bg-amber-100 px-2.5 py-1 font-semibold text-amber-800 hover:bg-amber-200">
                                            Edit
                                        </button>

                                        <form action="{{ route('hrd.organisasi.dept.toggle', $d->id) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="rounded px-2.5 py-1 font-semibold {{ $d->is_active ? 'bg-slate-200 text-slate-700 hover:bg-slate-300' : 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' }}">
                                                {{ $d->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        @if((int) $d->total_unit === 0)
                                            <form action="{{ route('hrd.organisasi.dept.destroy', $d->id) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Hapus permanen departemen {{ $d->nama_departemen }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded bg-red-100 px-2.5 py-1 font-semibold text-red-700 hover:bg-red-200">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-[11px] italic text-slate-400">Terkunci sistem</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL EDIT DEPARTEMEN --}}
<div x-show="editDeptModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
    <div @click.outside="editDeptModal = false" class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl space-y-4">
        <h3 class="text-base font-bold text-slate-900">Edit Nama Departemen</h3>
        <form :action="'{{ url('/hrd/master-organisasi/departemen') }}/' + editDeptId" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Departemen</label>
                <input type="text" name="nama_departemen" x-model="editDeptNama" class="in uppercase" required>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="editDeptModal = false" class="rounded-lg bg-slate-200 px-4 py-2 text-xs font-semibold text-slate-700">Batal</button>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT UNIT --}}
<div x-show="editUnitModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
    <div @click.outside="editUnitModal = false" class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl space-y-4">
        <h3 class="text-base font-bold text-slate-900">Edit Unit Kerja</h3>
        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded p-2">
            Perubahan nama unit akan otomatis memperbarui tampilan unit pada seluruh karyawan yang terdaftar di unit ini.
        </p>
        <form :action="'{{ url('/hrd/master-organisasi/unit') }}/' + editUnitId" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Departemen</label>
                <select name="departemen_id" x-model="editUnitDeptId" class="in" required>
                    @foreach($departemen as $d)
                        <option value="{{ $d->id }}">{{ $d->nama_departemen }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Unit Kerja</label>
                <input type="text" name="nama_unit" x-model="editUnitNama" class="in uppercase" required>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="editUnitModal = false" class="rounded-lg bg-slate-200 px-4 py-2 text-xs font-semibold text-slate-700">Batal</button>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
