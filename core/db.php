<?php
// Koneksi PDO SQLite + pembuatan skema & seed awal (otomatis bila DB kosong).
function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = dirname(__DIR__) . '/database/app.sqlite';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $schema = ['CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, name TEXT NOT NULL, role TEXT NOT NULL, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS login_attempts (username TEXT PRIMARY KEY, attempts INTEGER NOT NULL DEFAULT 0, locked_until TEXT)', 'CREATE TABLE IF NOT EXISTS dokter (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, spesialis TEXT, jadwal TEXT, telepon TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS pasien (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, tanggal_lahir TEXT, jenis_kelamin TEXT, gol_darah TEXT, telepon TEXT, alamat TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS antrean (id INTEGER PRIMARY KEY AUTOINCREMENT, tanggal TEXT, nomor TEXT, pasien_id INTEGER REFERENCES pasien(id), dokter_id INTEGER REFERENCES dokter(id), keluhan TEXT, status TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS kunjungan (id INTEGER PRIMARY KEY AUTOINCREMENT, pasien_id INTEGER REFERENCES pasien(id), dokter_id INTEGER REFERENCES dokter(id), antrean_id REAL, tanggal TEXT, diagnosa TEXT, tindakan TEXT, resep TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))'];
    foreach ($schema as $sql) $pdo->exec($sql);
    $ada = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($ada === 0) {
        $users = [['username' => 'admin', 'password' => 'admin123', 'name' => 'Admin Klinik', 'role' => 'admin'], ['username' => 'staff', 'password' => 'staff123', 'name' => 'Nia Petugas', 'role' => 'petugas']];
        $st = $pdo->prepare('INSERT INTO users (username, password_hash, name, role) VALUES (?, ?, ?, ?)');
        foreach ($users as $u) $st->execute([$u['username'], password_hash($u['password'], PASSWORD_DEFAULT), $u['name'], $u['role']]);
        $seed = ['dokter' => [['nama' => 'dr. Ratna Sari', 'spesialis' => 'Umum', 'jadwal' => 'Senin–Jumat 08.00–12.00', 'telepon' => '081311100001'], ['nama' => 'drg. Budi Hartono', 'spesialis' => 'Gigi', 'jadwal' => 'Selasa & Kamis 16.00–19.00', 'telepon' => '081311100002'], ['nama' => 'dr. Maya Kusuma', 'spesialis' => 'Anak', 'jadwal' => 'Senin–Sabtu 09.00–13.00', 'telepon' => '081311100003']], 'pasien' => [['nama' => 'Ahmad Fauzi', 'tanggal_lahir' => '1990-04-12', 'jenis_kelamin' => 'Laki-laki', 'gol_darah' => 'O', 'telepon' => '081322200001', 'alamat' => 'Jl. Anggrek No. 4'], ['nama' => 'Siti Nurhaliza', 'tanggal_lahir' => '1985-09-30', 'jenis_kelamin' => 'Perempuan', 'gol_darah' => 'A', 'telepon' => '081322200002', 'alamat' => 'Jl. Flamboyan No. 9'], ['nama' => 'Raka Pradana', 'tanggal_lahir' => '2018-02-14', 'jenis_kelamin' => 'Laki-laki', 'gol_darah' => '-', 'telepon' => '081322200003', 'alamat' => 'Jl. Kenanga No. 2'], ['nama' => 'Dewi Sartika', 'tanggal_lahir' => '1997-07-21', 'jenis_kelamin' => 'Perempuan', 'gol_darah' => 'B', 'telepon' => '081322200004', 'alamat' => 'Jl. Melati No. 17'], ['nama' => 'Hendra Gunawan', 'tanggal_lahir' => '1978-11-03', 'jenis_kelamin' => 'Laki-laki', 'gol_darah' => 'AB', 'telepon' => '081322200005', 'alamat' => 'Jl. Cendana No. 6']], 'antrean' => [['tanggal' => '2026-12-13', 'nomor' => 'A-001', 'pasien_id' => 1, 'dokter_id' => 1, 'keluhan' => 'Demam sejak kemarin', 'status' => 'Selesai'], ['tanggal' => '2026-12-13', 'nomor' => 'A-002', 'pasien_id' => 3, 'dokter_id' => 3, 'keluhan' => 'Batuk dan pilek', 'status' => 'Selesai'], ['tanggal' => '2026-12-13', 'nomor' => 'A-003', 'pasien_id' => 4, 'dokter_id' => 2, 'keluhan' => 'Sakit gigi geraham', 'status' => 'Menunggu']], 'kunjungan' => [['pasien_id' => 1, 'dokter_id' => 1, 'antrean_id' => 1, 'tanggal' => '2026-12-13', 'diagnosa' => 'ISPA ringan', 'tindakan' => 'Istirahat dan banyak minum', 'resep' => 'Paracetamol 3x1 selama 3 hari'], ['pasien_id' => 3, 'dokter_id' => 3, 'antrean_id' => 2, 'tanggal' => '2026-12-13', 'diagnosa' => 'Common cold', 'tindakan' => 'Observasi suhu', 'resep' => 'Sirup batuk anak 3x1 sendok teh']]];
        foreach ($seed as $tbl => $rows) {
            foreach ($rows as $row) {
                $cols = array_keys($row);
                $sql = 'INSERT INTO ' . $tbl . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($row));
            }
        }
    }
    return $pdo;
}
function q_count($table, $where = '', $params = []) {
    $sql = 'SELECT COUNT(*) FROM ' . $table . ($where ? ' WHERE ' . $where : '');
    $st = db()->prepare($sql); $st->execute($params); return (int)$st->fetchColumn();
}
function q_all($sql, $params = []) { $st = db()->prepare($sql); $st->execute($params); return $st->fetchAll(); }
function q_one($sql, $params = []) { $r = q_all($sql, $params); return $r[0] ?? null; }
