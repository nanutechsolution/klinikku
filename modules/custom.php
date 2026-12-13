<?php
// Loket antrean (nomor otomatis), pemanggilan, dan penyelesaian kunjungan.
function klinik_loket() {
    $pasien = q_all('SELECT * FROM pasien ORDER BY nama');
    $dokter = q_all('SELECT * FROM dokter ORDER BY nama');
    layout_header('Loket Antrean', 'custom:loket');
    page_head('Loket Pendaftaran', 'Daftarkan pasien untuk mendapat nomor antrean hari ini secara otomatis.', '<a class="btn btn-hantu" href="?r=custom&c=antrean">Kelola Antrean</a>');
    echo '<form class="kartu form" method="post" action="?r=custom&c=loket_simpan">' . csrf_field();
    echo '<label class="field"><span>Pasien <b class="req">*</b></span><select name="pasien_id" required><option value="">— Pilih pasien —</option>';
    foreach ($pasien as $p) echo '<option value="' . (int)$p['id'] . '">' . e($p['nama']) . '</option>';
    echo '</select></label>';
    echo '<label class="field"><span>Dokter Tujuan</span><select name="dokter_id"><option value="">— Bebaskan / umum —</option>';
    foreach ($dokter as $d) echo '<option value="' . (int)$d['id'] . '">' . e($d['nama']) . ' (' . e($d['spesialis']) . ')</option>';
    echo '</select></label>';
    echo '<label class="field"><span>Keluhan Utama <b class="req">*</b></span><input type="text" name="keluhan" required placeholder="mis. Demam sejak kemarin"></label>';
    echo '<div class="form-aksi"><button class="btn btn-utama">Ambil Nomor Antrean</button></div></form>';
    layout_footer();
}
function klinik_loket_simpan() {
    verify_csrf();
    $pid = (int)($_POST['pasien_id'] ?? 0);
    $did = (int)($_POST['dokter_id'] ?? 0) ?: null;
    $kel = trim($_POST['keluhan'] ?? '');
    if (!$pid || $kel === '') { flash_set('error', 'Pasien dan keluhan wajib diisi.'); redirect('?r=custom&c=loket'); }
    $today = date('Y-m-d');
    $n = (int)(q_one('SELECT COUNT(*) c FROM antrean WHERE tanggal = ?', [$today])['c'] ?? 0) + 1;
    $nomor = 'A-' . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
    db()->prepare("INSERT INTO antrean (tanggal, nomor, pasien_id, dokter_id, keluhan, status) VALUES (?,?,?,?,?,'Menunggu')")
        ->execute([$today, $nomor, $pid, $did, $kel]);
    flash_set('ok', 'Nomor antrean ' . $nomor . ' diterbitkan. Silakan menunggu panggilan.');
    redirect('?r=custom&c=antrean');
}
function klinik_antrean() {
    $today = date('Y-m-d');
    $rows = q_all('SELECT a.*, p.nama pnama, d.nama dn FROM antrean a JOIN pasien p ON p.id = a.pasien_id LEFT JOIN dokter d ON d.id = a.dokter_id WHERE a.tanggal = ? ORDER BY a.nomor', [$today]);
    layout_header('Kelola Antrean', 'custom:antrean');
    page_head('Antrean ' . tgl($today), 'Panggil pasien yang menunggu, lalu selesaikan kunjungannya untuk mencatat rekam medis.', '<a class="btn btn-utama" href="?r=custom&c=loket">+ Ambil Antrean</a>');
    if (!$rows) echo '<div class="kosong"><h3>Belum ada antrean hari ini</h3><p>Daftarkan pasien lewat loket pendaftaran.</p></div>';
    else {
        echo '<div class="tabel-wrap"><table class="tabel"><thead><tr><th>Nomor</th><th>Pasien</th><th>Dokter</th><th>Keluhan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            echo '<tr><td><b>' . e($r['nomor']) . '</b></td><td>' . e($r['pnama']) . '</td><td>' . e($r['dn'] ?? '-') . '</td><td>' . e($r['keluhan']) . '</td><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td><td>';
            if ($r['status'] === 'Menunggu') {
                echo '<form method="post" class="inline" action="?r=custom&c=panggil&id=' . (int)$r['id'] . '">' . csrf_field() . '<button class="btn btn-kecil btn-utama">Panggil</button></form>';
            } elseif ($r['status'] === 'Dilayani') {
                echo '<a class="btn btn-kecil btn-utama" href="?r=custom&c=kunjungan&id=' . (int)$r['id'] . '">Selesai & Catat Kunjungan</a>';
            } else echo '—';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    layout_footer();
}
function klinik_panggil() {
    verify_csrf();
    $id = (int)($_GET['id'] ?? 0);
    db()->prepare("UPDATE antrean SET status = 'Dilayani' WHERE id = ? AND status = 'Menunggu'")->execute([$id]);
    flash_set('ok', 'Pasien dipanggil ke ruang periksa.');
    redirect('?r=custom&c=antrean');
}
function klinik_kunjungan_form() {
    $id = (int)($_GET['id'] ?? 0);
    $a = q_one('SELECT a.*, p.nama pnama FROM antrean a JOIN pasien p ON p.id = a.pasien_id WHERE a.id = ?', [$id]);
    if (!$a) { flash_set('error', 'Antrean tidak ditemukan.'); redirect('?r=custom&c=antrean'); }
    layout_header('Catat Kunjungan', 'custom:antrean');
    page_head('Kunjungan ' . e($a['pnama']), 'Nomor ' . e($a['nomor']) . ' — ' . e($a['keluhan']) . '. Isi hasil pemeriksaan lalu simpan untuk menyelesaikan antrean.', '');
    echo '<form class="kartu form" method="post" action="?r=custom&c=kunjungan_simpan&id=' . $id . '">' . csrf_field();
    echo '<label class="field"><span>Diagnosa <b class="req">*</b></span><input type="text" name="diagnosa" required placeholder="mis. ISPA ringan"></label>';
    echo '<label class="field"><span>Tindakan</span><input type="text" name="tindakan" placeholder="mis. Istirahat, banyak minum"></label>';
    echo '<label class="field"><span>Resep / Obat</span><textarea name="resep" rows="2" placeholder="mis. Paracetamol 3x1"></textarea></label>';
    echo '<div class="form-aksi"><button class="btn btn-utama">Simpan & Selesaikan</button><a class="btn btn-hantu" href="?r=custom&c=antrean">Batal</a></div></form>';
    layout_footer();
}
function klinik_kunjungan_simpan() {
    verify_csrf();
    $id = (int)($_GET['id'] ?? 0);
    $a = q_one('SELECT * FROM antrean WHERE id = ?', [$id]);
    $diag = trim($_POST['diagnosa'] ?? '');
    if (!$a || $diag === '') { flash_set('error', 'Diagnosa wajib diisi.'); redirect('?r=custom&c=antrean'); }
    db()->beginTransaction();
    try {
        db()->prepare("INSERT INTO kunjungan (pasien_id, dokter_id, antrean_id, tanggal, diagnosa, tindakan, resep) VALUES (?,?,?,?,date('now','localtime'),?,?)")
            ->execute([$a['pasien_id'], $a['dokter_id'], $id, date('Y-m-d'), $diag, trim($_POST['tindakan'] ?? ''), trim($_POST['resep'] ?? '')]);
        db()->prepare("UPDATE antrean SET status = 'Selesai' WHERE id = ?")->execute([$id]);
        db()->commit();
        flash_set('ok', 'Kunjungan tersimpan dan antrean ' . $a['nomor'] . ' selesai.');
    } catch (Exception $ex) { db()->rollBack(); flash_set('error', 'Gagal menyimpan kunjungan.'); }
    redirect('?r=custom&c=antrean');
}
function custom_laporan() {
    $today = date('Y-m-d');
    layout_header('Laporan Kunjungan', 'laporan');
    page_head('Laporan Layanan Klinik', 'Kunjungan 7 hari terakhir. Cetak dengan Ctrl+P.', '<button class="btn btn-hantu" onclick="window.print()">Cetak</button>');
    echo '<div class="kartu"><h3>Kunjungan 7 hari terakhir</h3><table class="tabel"><thead><tr><th>Tanggal</th><th>Selesai</th><th>Antrean masuk</th></tr></thead><tbody>';
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $s = q_count('kunjungan', 'tanggal = ?', [$d]);
        $a = q_count('antrean', 'tanggal = ?', [$d]);
        echo '<tr><td>' . tgl($d) . '</td><td>' . num($s) . '</td><td>' . num($a) . '</td></tr>';
    }
    echo '</tbody></table></div>';
    echo '<div class="kartu"><h3>Keluhan terbanyak dari antrean</h3><table class="tabel"><tbody>';
    $rows = q_all('SELECT keluhan, COUNT(*) n FROM antrean GROUP BY keluhan ORDER BY n DESC LIMIT 8');
    if (!$rows) echo '<tr><td class="muted">Belum ada data antrean.</td></tr>';
    foreach ($rows as $r) echo '<tr><td>' . e($r['keluhan']) . '</td><td>' . num($r['n']) . ' kali</td></tr>';
    echo '</tbody></table></div>';
    layout_footer();
}
function custom_dispatch($c) {
    if ($c === 'loket') klinik_loket();
    elseif ($c === 'loket_simpan') klinik_loket_simpan();
    elseif ($c === 'antrean') klinik_antrean();
    elseif ($c === 'panggil') klinik_panggil();
    elseif ($c === 'kunjungan') klinik_kunjungan_form();
    elseif ($c === 'kunjungan_simpan') klinik_kunjungan_simpan();
    else { flash_set('error', 'Modul tidak ditemukan.'); redirect('?r=dashboard'); }
}
