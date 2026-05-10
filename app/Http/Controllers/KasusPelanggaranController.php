<?php
// app/Http/Controllers/KasusPelanggaranController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\KasusPelanggaran;
use App\Models\DetailPelanggaran;
use App\Models\Siswa;
use App\Models\Wali;
use App\Models\JenisPelanggaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;

class KasusPelanggaranController extends Controller
{
    public function index()
    {
        // $userId = Auth::id();
        $role = Auth::user()->role_user;
        if ($role === 'admin') {
            // Jika admin, tampilkan semua kasus pelanggaran
            // $kasusPelanggaran = KasusPelanggaran::all();
            $kasusPelanggaran = KasusPelanggaran::orderBy('created_at', 'desc')->get();
        } else {
            // Jika bukan admin, tampilkan hanya kasus pelanggaran untuk pengguna ini
            $kasusPelanggaran = KasusPelanggaran::where('id', Auth::id())->orderBy('created_at', 'desc')->get();
            // $kasusPelanggaran = KasusPelanggaran::where('user_id', $userId)
            //     ->orderBy('tanggal', 'desc')
            //     ->get();
        }


        // \Log::info('Files in uploads folder: ' . implode(', ', $files));

        return view('kasus_pelanggaran.index', [
            'kasusPelanggaran' => $kasusPelanggaran,
            'title' => 'SMKN 1 KOTAANYAR',
            'subtitle' => 'Buat Kasus Pelanggaran Baru'
        ]);
    }

    public function create()
    {
        $siswa = Siswa::all();
        $jenisPelanggaran = JenisPelanggaran::all();
        return view('kasus_pelanggaran.create', [
            'siswa' => $siswa,
            'jenisPelanggaran' => $jenisPelanggaran,
            'title' => 'SMKN 1 KOTAANYAR',
            'subtitle' => 'Buat Kasus Pelanggaran Baru'
        ]);
    }


    public function store(Request $request)
    {
        // Validasi input
        $request->validate([
            'id_siswa' => 'required|exists:tb_siswa,id_siswa',
            'bukti.*' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
            'tanggal.*' => 'required|date',
            'tahun_ajaran' => 'required|string',
            'details.*.jenis_pelanggaran_id' => 'required|exists:tb_jenispelanggaran,id_jenispelanggaran',
        ]);
        //dd($request->all());

        // Cek apakah kasus pelanggaran sudah ada
        $existingKasus = KasusPelanggaran::where('id_siswa', $request->id_siswa)
            ->where('tahun_ajaran', $request->tahun_ajaran)
            ->first();

        if ($existingKasus) {
            $kasusPelanggaran = $existingKasus;
        } else {
            // Simpan kasus pelanggaran tanpa kolom tanggal
            // dd($request->total_poin);
            $kasusPelanggaran = KasusPelanggaran::create([
                'id_siswa' => $request->id_siswa,
                'tahun_ajaran' => $request->tahun_ajaran,
                'id' => auth()->id(),
                'total_poin' => 0,
            ]);
        }

       $totalPoin = $kasusPelanggaran->total_poin ?? 0;

        // Cek file yang ada di folder
        // $files = Storage::files('public/uploads');
        foreach ($request->details as $index => $detail) {
            $file = $request->file('bukti')[$index] ?? null;

            if ($file) {
                $buktiFileName = time() . '_' . $file->getClientOriginalName();
                $file->storeAs('public/uploads', $buktiFileName);
            } else {
                $buktiFileName = 'kosong.png'; // Nama file jika tidak ada file
            }

            $jenisPelanggaran = JenisPelanggaran::find(
                    $detail['jenis_pelanggaran_id']
                );

                $poin = $jenisPelanggaran->poin;

            // Simpan detail pelanggaran
            DetailPelanggaran::create([
                'id_kasus' => $kasusPelanggaran->id_kasus,
                'id_jenispelanggaran' => $detail['jenis_pelanggaran_id'],
                'tanggal' => $request->tanggal[$index],
                'bukti' => $buktiFileName,
                'poin' => $poin,
            ]);

           $totalPoin += $poin;
}

// Update total poin di database
$kasusPelanggaran->update([
    'total_poin' => $totalPoin
]);

// Retrieve student and guardian info
$siswa = Siswa::find($request->id_siswa);

$wali = Wali::where(
    'id_siswa',
    $request->id_siswa
)->first();

$phone = $wali ? $wali->no_wa : 'unknown';

// Cek jika nomor WA kosong
if (!$wali || empty($wali->no_wa)) {

    return redirect()
        ->back()
        ->with(
            'error',
            'Nomor WhatsApp wali tidak ditemukan.'
        );
}

if (substr($phone, 0, 1) === '0') {
    $phone = '62' . substr($phone, 1);
}


      $message = "
🏫 *SMK NEGERI 1 KOTAANYAR*
📍 Kotaanyar, Probolinggo

━━━━━━━━━━━━━━━━━━
📢 *PEMBERITAHUAN PELANGGARAN SISWA*
━━━━━━━━━━━━━━━━━━

Assalamu'alaikum Wr. Wb.

Dengan hormat, kami menyampaikan informasi terkait pelanggaran tata tertib yang dilakukan oleh siswa berikut:

👤 *Nama Siswa*
{$siswa->nama_siswa}

📚 *Tahun Ajaran*
{$kasusPelanggaran->tahun_ajaran}

━━━━━━━━━━━━━━━━━━
📋 *DETAIL PELANGGARAN*
━━━━━━━━━━━━━━━━━━
";

foreach ($request->details as $index => $detail) {

    $jenisPelanggaran = JenisPelanggaran::find(
        $detail['jenis_pelanggaran_id']
    );

    $message .= "
🔖 *Nama Pelanggaran*
{$jenisPelanggaran->nama_pelanggaran}

📂 *Kategori*
{$jenisPelanggaran->kategori}

🏆 *Poin*
{$jenisPelanggaran->poin}

📅 *Tanggal*
{$request->tanggal[$index]}

━━━━━━━━━━━━━━━━━━
";
}

if ($totalPoin >= 10 && $totalPoin <= 35) {

    $status = '🟢 Peringatan Ke-1';
    $penanganan = 'Petugas Ketertiban';

} elseif ($totalPoin >= 36 && $totalPoin <= 55) {

    $status = '🟡 Peringatan Ke-2';
    $penanganan = 'Koordinator Ketertiban';

} elseif ($totalPoin >= 56 && $totalPoin <= 75) {

    $status = '🟠 Panggilan Orang Tua Ke-1';
    $penanganan = 'Wali Kelas';

} elseif ($totalPoin >= 76 && $totalPoin <= 95) {

    $status = '🟠 Panggilan Orang Tua Ke-2';
    $penanganan = 'Guru BK';

} elseif ($totalPoin >= 96 && $totalPoin <= 150) {

    $status = '🔴 Panggilan Orang Tua Ke-3';
    $penanganan = 'Koordinator BK';

} elseif ($totalPoin >= 151 && $totalPoin <= 249) {

    $status = '⛔ Skorsing';
    $penanganan = 'Wakasek Kesiswaan';

} else {

    $status = '❌ Dikembalikan Kepada Orang Tua';
    $penanganan = 'Kepala Sekolah';
}

$message .= "
📌 *STATUS PELANGGARAN*
━━━━━━━━━━━━━━━━━━

{$status}

🏆 *Total Poin Saat Ini*
{$totalPoin}

👨‍🏫 *Penanganan Oleh*
{$penanganan}

━━━━━━━━━━━━━━━━━━

Mohon perhatian dan kerja sama Orang Tua/Wali siswa demi meningkatkan kedisiplinan peserta didik.

Terima kasih.

Wassalamu'alaikum Wr. Wb.

━━━━━━━━━━━━━━━━━━
~ SMKN 1 KOTAANYAR ~
Sistem Tata Tertib Sekolah
━━━━━━━━━━━━━━━━━━
";

       // Send WhatsApp message using Fonnte
$token = env('FONNTE_TOKEN');

$response = Http::withHeaders([
    'Authorization' => $token
])->post('https://api.fonnte.com/send', [
    'target' => $phone,
    'message' => $message,
]);



        return redirect()->route('kasus_pelanggaran.index')->with('sukses', 'Kasus pelanggaran berhasil disimpan.');
    }


    public function edit($id)
    {
        $kasus = KasusPelanggaran::findOrFail($id);
        $siswa = Siswa::all();
        $jenisPelanggaran = JenisPelanggaran::all();
        return view('kasus_pelanggaran.edit', compact('kasus', 'siswa', 'jenisPelanggaran'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'id_siswa' => 'required|exists:tb_siswa,id_siswa',
            'bukti' => 'required|string',
            'tanggal' => 'required|date',
            'tahun_ajaran' => 'required|string',
            'total_poin' => 'required|integer',
            'jenis_pelanggaran' => 'required|array',
        ]);

        $kasus = KasusPelanggaran::findOrFail($id);
        $kasus->update([
            'id_siswa' => $request->id_siswa,
            'bukti' => $request->bukti,
            'tanggal' => $request->tanggal,
            'tahun_ajaran' => $request->tahun_ajaran,
            'total_poin' => $request->total_poin,
        ]);

        // Hapus detail pelanggaran yang lama
        DetailPelanggaran::where('id_kasus', $id)->delete();

        foreach ($request->jenis_pelanggaran as $jenis) {
            DetailPelanggaran::create([
                'id_kasus' => $id,
                'id_jenispelanggaran' => $jenis
            ]);
        }

        return redirect()->route('kasus_pelanggaran.index')->with('sukses', 'Kasus pelanggaran berhasil diperbarui.');
    }

    public function destroy($id)
    {
        // Temukan kasus pelanggaran berdasarkan ID
        $kasusPelanggaran = KasusPelanggaran::findOrFail($id);

        // Temukan semua detail pelanggaran terkait dengan kasus ini
        $details = DetailPelanggaran::where('id_kasus', $id)->get();

        // Hapus file gambar yang terkait dengan detail pelanggaran
        foreach ($details as $detail) {
            if ($detail->bukti && $detail->bukti !== 'kosong.png') {
                $filePath = storage_path('app/public/uploads/' . $detail->bukti);
                if (file_exists($filePath)) {
                    unlink($filePath); // Hapus file
                }
            }
        }

        // Hapus entri di tb_detailpelanggaran berdasarkan id_kasus
        DetailPelanggaran::where('id_kasus', $id)->delete();

        // Hapus entri di tb_kasuspelanggaran
        $kasusPelanggaran->delete();

        // Redirect ke halaman yang sesuai dengan pesan sukses
        return redirect()->route('kasus_pelanggaran.index')->with('sukses', 'Kasus pelanggaran berhasil dihapus.');
    }

    public function show($id)
    {
        // Log::info('Mencoba mengambil data kasus pelanggaran dengan ID: ' . $id);

        $kasusPelanggaran = KasusPelanggaran::with('details.jenis_pelanggaran')->find($id);

        if (!$kasusPelanggaran) {
            Log::error('Data kasus pelanggaran tidak ditemukan dengan ID: ' . $id);
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        // Log detail pelanggaran
        foreach ($kasusPelanggaran->details as $detail) {
            Log::info('Detail Pelanggaran ID: ' . $detail->id_detail);
            if ($detail->jenis_pelanggaran) {
                Log::info('Nama Pelanggaran: ' . $detail->jenis_pelanggaran->nama_pelanggaran);
                Log::info('Kategori: ' . $detail->jenis_pelanggaran->kategori);
                Log::info('Poin: ' . $detail->jenis_pelanggaran->poin);
                Log::info('Sanksi: ' . $detail->jenis_pelanggaran->sanksi);
            } else {
                Log::info('Jenis Pelanggaran: Tidak Ada');
            }
        }

        return response()->json([
            'details' => $kasusPelanggaran->details->map(function ($detail) {
                return [
                    'jenis_pelanggaran' => [
                        'nama_pelanggaran' => $detail->jenis_pelanggaran->nama_pelanggaran ?? 'Tidak Ada',
                        'kategori' => $detail->jenis_pelanggaran->kategori ?? 'Tidak Ada',
                        'poin' => $detail->jenis_pelanggaran->poin ?? 'Tidak Ada',
                        'sanksi' => $detail->jenis_pelanggaran->sanksi ?? 'Tidak Ada',
                        'tanggal' => $detail->tanggal ?? 'Tidak Ada',
                        'bukti' => $detail->bukti ?? 'Tidak Ada',
                    ]
                ];
            })
        ]);
    }
    
}
