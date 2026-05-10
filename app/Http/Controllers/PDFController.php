<?php

namespace App\Http\Controllers;

use App\Models\KasusPelanggaran;

class PDFController extends Controller
{
    public function cetak($id)
    {
        $kasus = KasusPelanggaran::with(
            'details.jenis_pelanggaran',
            'siswa.kelas',
            'user'
        )->findOrFail($id);

        $totalPoin = $kasus->details->sum(function ($detail) {
            return $detail->jenis_pelanggaran->poin;
        });

        $namaKelas = $kasus->siswa->kelas->nama_kelas;

        $html = view(
            'pdf.cetak_pelanggaran',
            compact('kasus', 'totalPoin', 'namaKelas')
        )->render();

        $mpdf = new \Mpdf\Mpdf();

        $mpdf->WriteHTML($html);

        return $mpdf->Output(
            'KasusPelanggaran.pdf',
            'I'
        );
    }
}