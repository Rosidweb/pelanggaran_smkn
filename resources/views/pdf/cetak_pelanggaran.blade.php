<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Surat Pelanggaran</title>

    <style>
        body {
            font-family: "Times New Roman", serif;
            font-size: 14px;
            margin: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid black;
            padding: 8px;
        }

        .header {
            text-align: center;
        }

        .judul {
            text-align: center;
            font-weight: bold;
            margin-top: 30px;
            margin-bottom: 30px;
            font-size: 18px;
        }

        .ttd {
            margin-top: 60px;
            width: 100%;
        }

        .ttd-kanan {
            width: 300px;
            float: right;
            text-align: left;
        }
    </style>
</head>

<body>

    <div class="header">
        <img src="{{ public_path('templates/dist/img/probolinggo.png') }}"
            width="80"
            style="float:left;">

        <img src="{{ public_path('templates/dist/img/remove.png') }}"
            width="80"
            style="float:right;">

        <h3>PEMERINTAH KABUPATEN PROBOLINGGO</h3>
        <h2>DINAS PENDIDIKAN DAN KEBUDAYAAN</h2>
        <h2>SMKN 1 KOTAANYAR</h2>

        <p>
            Jl. Raya 344 KOTAANYAR Telp (0335) 840145
        </p>
    </div>

    <hr style="border:2px solid black;">

    <div class="judul">
        SURAT PANGGILAN ORANG TUA
    </div>

    <table border="0" style="margin-bottom:20px;">
        <tr>
            <td width="150">NISN</td>
            <td>: {{ $kasus->siswa->nisn }}</td>
        </tr>

        <tr>
            <td>Nama Siswa</td>
            <td>: {{ $kasus->siswa->nama_siswa }}</td>
        </tr>

        <tr>
            <td>Kelas</td>
            <td>: {{ $namaKelas }}</td>
        </tr>

        <tr>
            <td>Tahun</td>
            <td>: {{ $kasus->tahun_ajaran }}</td>
        </tr>
    </table>

    <h4>Detail Pelanggaran</h4>

    <table>
        <thead>
            <tr>
                <th>Jenis Pelanggaran</th>
                <th>Kategori</th>
                <th>Poin</th>
                <th>Tanggal</th>
                <th>Oleh</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($kasus->details as $detail)
                <tr>
                    <td>{{ $detail->jenis_pelanggaran->nama_pelanggaran }}</td>

                    <td>{{ $detail->jenis_pelanggaran->kategori }}</td>

                    <td>{{ $detail->jenis_pelanggaran->poin }}</td>

                    <td>
                        {{ \Carbon\Carbon::parse($kasus->tanggal)->format('d-m-Y') }}
                    </td>

                    <td>{{ $kasus->user->username }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <br>

    <table border="0">
        <tr>
            <td width="200">Total Kasus</td>
            <td>: {{ $kasus->details->count() }} Pelanggaran</td>
        </tr>

        <tr>
            <td>Total Poin</td>
            <td>: {{ $totalPoin }} Poin</td>
        </tr>
    </table>

    <br><br>

    <p>
        Demikian surat ini kami sampaikan. Kami berharap orang tua dapat
        bekerja sama dengan pihak sekolah untuk memberikan pembinaan kepada
        siswa agar pelanggaran tidak terulang kembali.
    </p>

    <div class="ttd">
        <div class="ttd-kanan">
            <p>
                KOTAANYAR,
                {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}
            </p>

            <p>Kepala Sekolah</p>

            <br><br><br>

            <p>
                <b><u>Sugito, S.Pd</u></b>
            </p>
        </div>
    </div>

</body>

</html>