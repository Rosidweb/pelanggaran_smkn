<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\KasusPelanggaran;
use App\Models\Siswa;
use Carbon\Carbon;

class LaporanKasusPelanggaranController extends Controller
{
    public function index(Request $request)
    {
        // Query untuk kasus pelanggaran
        $query = KasusPelanggaran::query();

        $siswa = Siswa::all();
        // Pencarian berdasarkan nama siswa
        if ($request->has('nama')) {
            $query->whereHas('siswa', function ($q) use ($request) {
                $q->where('id_siswa', 'like', '%' . $request->nama . '%');
            });
        }

        // Pencarian berdasarkan tahun ajaran
        if ($request->has('tahun_ajaran')) {
            $query->where('tahun_ajaran', $request->input('tahun_ajaran'));
        }

        // Pencarian berdasarkan rentang tanggal
        if ($request->has('tanggal_mulai') && $request->has('tanggal_sampai')) {
            $tanggalMulai = Carbon::parse($request->input('tanggal_mulai'))->startOfDay();
            $tanggalSampai = Carbon::parse($request->input('tanggal_sampai'))->endOfDay();
            $query->whereBetween('tanggal', [$tanggalMulai, $tanggalSampai]);
        }

        // Mendapatkan hasil pencarian
        // $kasusPelanggaran = $query->get();
        $kasusPelanggaran = $query->orderBy('created_at', 'desc')->get();

        // Mengembalikan tampilan dengan data
        return view('laporan.kasus_pelanggaran', [
            'kasusPelanggaran' => $kasusPelanggaran,
            'title' => 'SMKN 1 KOTAANYAR',
            'subtitle' => 'Kelas List',
            'siswa' => $siswa,
        ]);
    }
    public function word($id)
{
    $data = KasusPelanggaran::with('siswa', 'details.jenis_pelanggaran')
        ->findOrFail($id);

    $phpWord = new PhpWord();

    $section = $phpWord->addSection();

    $section->addText(
        'DATA PELANGGARAN SISWA',
        ['bold' => true, 'size' => 16]
    );

    $section->addTextBreak(1);

    $section->addText('Nama Siswa : ' . $data->siswa->nama_siswa);
    $section->addText('Total Poin : ' . $data->total_poin);
    $section->addText('Tahun Ajaran : ' . $data->tahun_ajaran);

    $section->addTextBreak(1);

    $section->addText(
        'Detail Pelanggaran',
        ['bold' => true]
    );

    foreach ($data->details as $detail) {

        $section->addText(
            '- ' .
            $detail->jenis_pelanggaran->nama_pelanggaran .
            ' | Poin : ' .
            $detail->poin .
            ' | Tanggal : ' .
            $detail->tanggal
        );
    }

    $filename = 'Pelanggaran_' . $data->siswa->nama_siswa . '.docx';

    header("Content-Description: File Transfer");
    header(
        'Content-Disposition: attachment; filename="' .
        $filename . '"'
    );

    header(
        'Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    );

    $writer = IOFactory::createWriter($phpWord, 'Word2007');

    $writer->save("php://output");

    exit;
}

}
