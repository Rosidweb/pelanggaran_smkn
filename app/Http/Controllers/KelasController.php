<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\WaliKelas; // Make sure you have this model
use Illuminate\Http\Request;

class KelasController extends Controller
{
    public function index()
    {
        // $kelas = Kelas::with([ 'tahunAjaran','siswas', 'waliKelas'])->withCount('siswas')->get();
        $kelas = Kelas::with(['tahunAjaran', 'siswas', 'waliKelas'])->withCount('siswas')->get();
        $tahunAjaran = TahunAjaran::all(); // Mengambil semua data tahun ajaran

        return view('kelas.index', [
            'kelas' => $kelas,
            'tahunAjaran' => $tahunAjaran, // Pastikan nama variabel sesuai
            'subtitle' => 'Data Kelas',
            'title' => 'SMKN 1 KOTAANYAR'
        ]);
    }

    public function show($id_kelas)
    {
        $kelas = Kelas::findOrFail($id_kelas);
        $siswa = $kelas->siswas; // Mengambil siswa dari kelas yang dipilih
        $tahunajar = TahunAjaran::where('status', 'aktif')->get()->first();
        $kelasList = Kelas::where('id_tahunajaran', $tahunajar->id_tahunajaran)->get();
        // $kelasList = Kelas::all(); // Ambil semua kelas
        return view('kelas.siswa', [
            'subtitle' => 'Data Siswa',
            'title' => 'SMKN 1 KOTAANYAR',
            'siswa' => $siswa,
            'kelasList' => $kelasList
        ]);
    }

    public function create()
    {
        $walikelas = WaliKelas::all();
        return view('kelas.create', [
            'subtitle' => 'Create Kelas',
            'title' => 'SMKN 1 KOTAANYAR',
            'walikelas' => $walikelas,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_kelas' => 'required|string|max:50',
            'id_tahunajaran' => 'required|exists:tb_tahunajaran,id_tahunajaran'
        ]);

        Kelas::create([
            'nama_kelas' => $request->nama_kelas,
            'id_tahunajaran' => $request->id_tahunajaran,
        ]);

        return redirect()->route('kelas.index')->with('sukses', 'Selamat, data kelas berhasil ditambahkan');
    }



    public function edit($id)
    {
        $kelas = Kelas::findOrFail($id);
        $walikelas = WaliKelas::all(); // Fetch all wali kelas for the edit view
        return view('kelas.edit', [
            'kelas' => $kelas, // Pass wali kelas to view
            'walikelas' => $walikelas,
            'subtitle' => 'Edit Kelas',
            'title' => 'SMK Insan Terpadu'
        ]);
    }


    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_kelas' => 'required|string|max:50',
            'id_tahunajaran' => 'required|exists:tb_tahunajaran,id_tahunajaran'
        ]);

        $kelas = Kelas::findOrFail($id);
        $kelas->update($request->all());
        return redirect()->route('kelas.index')->with('sukses', 'Selamat, data kelas berhasil diperbarui');
    }

    public function destroy($id)
    {
        $kelas = Kelas::findOrFail($id);
        $kelas->delete();
        return redirect()->route('kelas.index')->with('sukses', 'Selamat, data kelas berhasil dihapus');
    }

    public function naikKelas(Request $request)
    {

        $request->validate([
            'kelas_baru' => 'required|exists:tb_kelas,id_kelas',
            'siswa_ids' => 'required|array',
            'siswa_ids.*' => 'exists:tb_siswa,id_siswa',
        ]);

        $kelasBaruId = $request->input('kelas_baru');
        $siswaIds = $request->input('siswa_ids');

        foreach ($siswaIds as $siswaId) {
            $siswa = Siswa::findOrFail($siswaId);
            $siswa->id_kelas = $kelasBaruId;
            $siswa->save();
        }

        return redirect()->route('kelas.show', $kelasBaruId)
            ->with('sukses', 'Siswa berhasil dipindahkan ke kelas yang baru.');
    }
}
