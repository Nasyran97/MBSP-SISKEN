<!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="utf-8">
<title>Arahan Kerja {{ $j->NO_ARAHAN_KERJA }}</title>
<style>
    @page { margin: 36px 50px; }
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #000; line-height: 1.45; }
    .c { text-align: center; }
    .b { font-weight: bold; }
    table { border-collapse: collapse; width: 100%; }
    td { vertical-align: top; padding: 2px 0; }
    .hr { border-bottom: 1px solid #d9d9d9; margin: 8px 0 12px; }
    .sec { font-weight: bold; text-decoration: underline; margin: 14px 0 12px; }
</style>
</head>
<body>
    <div class="c">
        @if($logo)<img src="{{ $logo }}" style="width:64px;height:67px;" alt="">@endif
        <div class="b" style="margin-top:6px;">MAJLIS BANDARAYA SEBERANG PERAI</div>
        <div class="b">Menara Bandaraya, Jalan Perda Utama, Bandar Perda,</div>
        <div>14000 Bukit Mertajam,</div>
        <div>Laman Web : www.mbsp.gov.my</div>
        <div>Tel : 04-5497555</div>
        <div class="b" style="margin-top:14px;">ARAHAN KERJA</div>
    </div>

    <p style="margin:14px 0 0;">Arahan kerja ini perlu dikepilkan bersama invois untuk tujuan pembayaran</p>
    <div class="hr"></div>

    <table>
        <tr><td style="width:52%">No Pendaftaran : {{ $j->NO_PLAT }}</td><td>Model Kenderaan : {{ $model }}</td></tr>
        <tr><td>Jenis Kenderaan : {{ $j->JENIS_KENDERAAN }}</td><td>Penempatan : {{ $j->LOKASI_PENEMPATAN }}</td></tr>
        <tr><td>Nama Pemandu : {{ $j->DRIVER_NAMA }}</td><td>No Tel Pemandu: {{ $j->DRIVER_PHONE_NUM }}</td></tr>
        <tr><td>No Kerja : {{ $j->NO_ARAHAN_KERJA }}</td><td>Nama PIC : {{ $j->PIC_NAMA }}</td></tr>
        <tr><td>Kepada : {{ $j->BENGKEL_NAMA }}</td><td>JK/JG: {{ $j->JKJG_NAMA }}</td></tr>
    </table>
    <div style="margin-top:4px;">Alamat : {!! nl2br(e($j->BENGKEL_ALAMAT)) !!}</div>
    <div>No Tel : {{ $j->BENGKEL_NO_TEL }}</div>

    <div class="sec">KERJA-KERJA PEMBAIKAN YANG DIPERLUKAN</div>

    <div>KATEGORI: {{ $kategori }}</div>
    @foreach($kerjaLines as $line)
        <div>{{ $line }}</div>
    @endforeach
    <div>ODOMETER TERKINI: {{ $j->ODOMETER }}</div>
    <div>TEMPOH PEMBAIKAN: {{ $tempoh }}</div>

    <table style="margin-top:12px;">
        <tr>
            <td style="width:52%"></td>
            <td>
                <div class="b">{{ $j->PELULUS_NAMA }}</div>
                <div>Penolong Pengarah Kanan</div>
                <div>Jabatan Kejuruteraan</div>
                <div>Majlis Bandaraya Seberang Perai</div>
                <div style="margin-top:14px;">Tarikh Lulus: {{ $tarikhLulus }}</div>
            </td>
        </tr>
    </table>

    <div style="margin-top:26px;">NOTA:</div>
    <div style="text-align:justify;">1) Setiap pembaikan/penyelenggaraan yang telah siap MESTILAH dimaklumkan kepada Penolong Jurutera di talian 04-3105602 atau fax ke 04-3105604.</div>
    <div style="text-align:justify;margin-top:4px;">2) Kenderaan perlu dihantar SEGERA ke Panel yang telah ditetapkan; Kelewatan penghantaran kenderaan adalah di bawah tanggungjawab pemandu.</div>
</body>
</html>
