<?php
function dashboard_render() {
    $today = date('Y-m-d');
    layout_header('Dashboard', 'dashboard');
    page_head('Dashboard KlinikKu', 'Ringkasan layanan klinik hari ini.', '<a class="btn btn-utama" href="?r=custom&c=loket">Ambil Antrean</a> <a class="btn btn-hantu" href="?r=laporan">Laporan</a>');
    echo '<div class="stat-grid">';
    echo stat_card('Kunjungan hari ini', num(q_count('kunjungan', 'tanggal = ?', [$today])), 'rekam medis tercatat');
    echo stat_card('Menunggu dilayani', num(q_count('antrean', 'tanggal = ? AND status = ?', [$today, 'Menunggu'])), 'di ruang tunggu');
    echo stat_card('Total pasien', num(q_count('pasien')), 'terdaftar');
    echo stat_card('Dokter praktik', num(q_count('dokter')), 'jadwal reguler');
    echo '</div>';
    echo '<div class="grid-2"><div class="kartu"><h3>Antrean hari ini</h3>';
    $rows = q_all('SELECT a.*, p.nama pnama, d.nama dn FROM antrean a JOIN pasien p ON p.id = a.pasien_id LEFT JOIN dokter d ON d.id = a.dokter_id WHERE a.tanggal = ? ORDER BY a.nomor LIMIT 10', [$today]);
    if (!$rows) echo '<p class="muted">Belum ada antrean hari ini. Gunakan loket untuk mengambil nomor.</p>'; else {
        echo '<table class="tabel"><tbody>';
        foreach ($rows as $r) echo '<tr><td><b>' . e($r['nomor']) . '</b></td><td>' . e($r['pnama']) . '</td><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td></tr>';
        echo '</tbody></table>';
    }
    echo '</div><div class="kartu"><h3>Kunjungan terakhir</h3>';
    $rows = q_all('SELECT k.*, p.nama pnama FROM kunjungan k JOIN pasien p ON p.id = k.pasien_id ORDER BY k.id DESC LIMIT 8');
    if (!$rows) echo '<p class="muted">Belum ada kunjungan selesai.</p>'; else {
        echo '<table class="tabel"><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . tgl($r['tanggal']) . '</td><td>' . e($r['pnama']) . '</td><td>' . e($r['diagnosa']) . '</td></tr>';
        echo '</tbody></table>';
    }
    echo '</div></div>';
    layout_footer();
}
