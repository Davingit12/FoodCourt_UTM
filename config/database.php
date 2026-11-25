<?php
/**
 * Database Configuration & Connection Handler
 * Sistem Informasi Terpadu Pengelolaan Food Court UTM
 * Mendukung MySQL (Default) & SQLite (Fallback jika MySQL offline)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Deteksi otomatis apakah berjalan di localhost (Laragon) atau di Hosting (InfinityFree)
$currentHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = (
    PHP_SAPI === 'cli' ||
    strpos($currentHost, 'localhost') !== false ||
    strpos($currentHost, '127.0.0.1') !== false ||
    substr($currentHost, -5) === '.test' ||
    substr($currentHost, -6) === '.local'
);

if ($isLocal) {
    // Konfigurasi Database MySQL Lokal (Laragon)
    define('DB_HOST', '127.0.0.1');
    define('DB_PORT', '3306');
    define('DB_NAME', 'foodcourt_utm');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // Konfigurasi Database MySQL Hosting (InfinityFree)
    // Password dibaca dari config/database.secret.php (yang diabaikan .gitignore)
    $secretFile = __DIR__ . '/database.secret.php';
    $hostingPass = file_exists($secretFile) ? trim((string)(include $secretFile)) : 'ISI_PASSWORD_HOSTING_ANDA';

    define('DB_HOST', 'sql205.infinityfree.com');
    define('DB_PORT', '3306');
    define('DB_NAME', 'if0_43530136_FoodCourt_UTM');
    define('DB_USER', 'if0_43530136');
    define('DB_PASS', $hostingPass);
}

define('IS_LOCAL_ENV', $isLocal);

// Path SQLite Fallback
define('SQLITE_FILE', __DIR__ . '/../database/foodcourt_utm.sqlite');

function getDBConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $useSqlite = false;

    // Coba koneksi ke MySQL terlebih dahulu
    try {
        if (IS_LOCAL_ENV) {
            // Di lokal, cek server MySQL dan buat database jika belum ada
            $dsnCheck = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
            $testPdo = new PDO($dsnCheck, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 2
            ]);
            $testPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        }

        // Hubungkan ke database
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))"
        ]);
    } catch (Exception $e) {
        if (!IS_LOCAL_ENV) {
            die('Koneksi database hosting gagal: ' . htmlspecialchars($e->getMessage()));
        }
        // Jika MySQL lokal tidak menyala, gunakan SQLite agar langsung bisa dijalankan
        $useSqlite = true;
    }

    if ($useSqlite) {
        $dbDir = dirname(SQLITE_FILE);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0777, true);
        }
        $pdo = new PDO("sqlite:" . SQLITE_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec("PRAGMA foreign_keys = ON;");
    }

    // Pastikan tabel dan data awal tersedia
    initDatabaseSchema($pdo);

    return $pdo;
}

function initDatabaseSchema(PDO $pdo) {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    // Cek apakah tabel users sudah ada
    try {
        $check = $pdo->query("SELECT 1 FROM users LIMIT 1");
        if ($check !== false) {
            return; // Database sudah terinisialisasi
        }
    } catch (Exception $e) {
        // Lanjutkan inisialisasi tabel
    }

    if ($driver === 'sqlite') {
        $schema = <<<SQL
        CREATE TABLE IF NOT EXISTS users (
            id_user INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            role TEXT NOT NULL CHECK(role IN ('admin', 'tenant')),
            status TEXT DEFAULT 'aktif' CHECK(status IN ('aktif', 'nonaktif')),
            email TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS tenant (
            id_tenant INTEGER PRIMARY KEY AUTOINCREMENT,
            id_user INTEGER NOT NULL,
            nama_tenant TEXT NOT NULL,
            nama_pemilik TEXT NOT NULL,
            no_hp TEXT NOT NULL,
            lokasi_stand TEXT NOT NULL,
            status TEXT DEFAULT 'Aktif' CHECK(status IN ('Aktif', 'Menunggu', 'Nonaktif')),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS kategori (
            id_kategori INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_kategori TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS produk (
            id_produk INTEGER PRIMARY KEY AUTOINCREMENT,
            id_tenant INTEGER NOT NULL,
            id_kategori INTEGER NOT NULL,
            nama_produk TEXT NOT NULL,
            harga REAL NOT NULL,
            stok INTEGER DEFAULT 100,
            foto TEXT,
            status_menu TEXT DEFAULT 'Tersedia' CHECK(status_menu IN ('Tersedia', 'Habis')),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_tenant) REFERENCES tenant(id_tenant) ON DELETE CASCADE,
            FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS konsumen (
            id_konsumen INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT DEFAULT 'Umum',
            no_hp TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS transaksi (
            id_transaksi INTEGER PRIMARY KEY AUTOINCREMENT,
            id_tenant INTEGER NOT NULL,
            id_konsumen INTEGER,
            no_order TEXT NOT NULL UNIQUE,
            tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
            total_bayar REAL NOT NULL,
            metode_bayar TEXT NOT NULL CHECK(metode_bayar IN ('Cash', 'QRIS')),
            status_bayar TEXT DEFAULT 'Selesai' CHECK(status_bayar IN ('Selesai', 'Pending', 'Batal')),
            nominal_tunai REAL DEFAULT 0,
            kembalian REAL DEFAULT 0,
            ref_qris TEXT,
            catatan TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_tenant) REFERENCES tenant(id_tenant) ON DELETE CASCADE,
            FOREIGN KEY (id_konsumen) REFERENCES konsumen(id_konsumen) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS detail_transaksi (
            id_detail INTEGER PRIMARY KEY AUTOINCREMENT,
            id_transaksi INTEGER NOT NULL,
            id_produk INTEGER NOT NULL,
            jumlah INTEGER NOT NULL,
            harga_satuan REAL NOT NULL,
            subtotal REAL NOT NULL,
            FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE,
            FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS struk (
            id_struk INTEGER PRIMARY KEY AUTOINCREMENT,
            id_transaksi INTEGER NOT NULL,
            no_struk TEXT NOT NULL UNIQUE,
            tgl_cetak DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS tagihan_sewa (
            id_tagihan INTEGER PRIMARY KEY AUTOINCREMENT,
            id_tenant INTEGER NOT NULL,
            id_admin INTEGER,
            periode TEXT NOT NULL,
            jumlah_tagihan REAL NOT NULL,
            jatuh_tempo DATE NOT NULL,
            status TEXT DEFAULT 'Belum Dibayar' CHECK(status IN ('Belum Dibayar', 'Menunggu Verifikasi', 'Lunas', 'Ditolak')),
            keterangan TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_tenant) REFERENCES tenant(id_tenant) ON DELETE CASCADE,
            FOREIGN KEY (id_admin) REFERENCES users(id_user) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS pembayaran_sewa (
            id_pembayaran INTEGER PRIMARY KEY AUTOINCREMENT,
            id_tagihan INTEGER NOT NULL,
            id_verifikator INTEGER,
            tgl_bayar DATETIME DEFAULT CURRENT_TIMESTAMP,
            jumlah_bayar REAL NOT NULL,
            metode_bayar TEXT DEFAULT 'Transfer',
            bukti_bayar TEXT,
            status_verifikasi TEXT DEFAULT 'Menunggu Verifikasi' CHECK(status_verifikasi IN ('Menunggu Verifikasi', 'Disetujui', 'Ditolak')),
            tgl_verifikasi DATETIME,
            catatan TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_tagihan) REFERENCES tagihan_sewa(id_tagihan) ON DELETE CASCADE,
            FOREIGN KEY (id_verifikator) REFERENCES users(id_user) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS laporan (
            id_laporan INTEGER PRIMARY KEY AUTOINCREMENT,
            id_user INTEGER NOT NULL,
            id_tenant INTEGER,
            jenis_laporan TEXT NOT NULL,
            periode_awal DATE NOT NULL,
            periode_akhir DATE NOT NULL,
            tgl_cetak DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
            FOREIGN KEY (id_tenant) REFERENCES tenant(id_tenant) ON DELETE SET NULL
        );
SQL;
        $pdo->exec($schema);
    } else {
        // Skema MySQL
        $schema = <<<SQL
        CREATE TABLE IF NOT EXISTS users (
            id_user INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin', 'tenant') NOT NULL,
            status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
            email VARCHAR(100) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS tenant (
            id_tenant INT AUTO_INCREMENT PRIMARY KEY,
            id_user INT NOT NULL,
            nama_tenant VARCHAR(100) NOT NULL,
            nama_pemilik VARCHAR(100) NOT NULL,
            no_hp VARCHAR(20) NOT NULL,
            lokasi_stand VARCHAR(50) NOT NULL,
            status ENUM('Aktif', 'Menunggu', 'Nonaktif') DEFAULT 'Aktif',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS kategori (
            id_kategori INT AUTO_INCREMENT PRIMARY KEY,
            nama_kategori VARCHAR(50) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS produk (
            id_produk INT AUTO_INCREMENT PRIMARY KEY,
            id_tenant INT NOT NULL,
            id_kategori INT NOT NULL,
            nama_produk VARCHAR(100) NOT NULL,
            harga DECIMAL(12, 2) NOT NULL,
            stok INT DEFAULT 100,
            foto VARCHAR(255) NULL,
            status_menu ENUM('Tersedia', 'Habis') DEFAULT 'Tersedia',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_tenant) REFERENCES tenant(id_tenant) ON DELETE CASCADE,
            FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS konsumen (
            id_konsumen INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) DEFAULT 'Umum',
            no_hp VARCHAR(20) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS transaksi (
            id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
            id_tenant INT NOT NULL,
            id_konsumen INT NULL,
            no_order VARCHAR(50) NOT NULL UNIQUE,
            tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
            total_bayar DECIMAL(12, 2) NOT NULL,
            metode_bayar ENUM('Cash', 'QRIS') NOT NULL,
            status_bayar ENUM('Selesai', 'Pending', 'Batal') DEFAULT 'Selesai',
            nominal_tunai DECIMAL(12, 2) DEFAULT 0,
            kembalian DECIMAL(12, 2) DEFAULT 0,
            ref_qris VARCHAR(100) NULL,
            catatan TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_tenant) REFERENCES tenant(id_tenant) ON DELETE CASCADE,
            FOREIGN KEY (id_konsumen) REFERENCES konsumen(id_konsumen) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS detail_transaksi (
            id_detail INT AUTO_INCREMENT PRIMARY KEY,
            id_transaksi INT NOT NULL,
            id_produk INT NOT NULL,
            jumlah INT NOT NULL,
            harga_satuan DECIMAL(12, 2) NOT NULL,
            subtotal DECIMAL(12, 2) NOT NULL,
            FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE,
            FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS struk (
            id_struk INT AUTO_INCREMENT PRIMARY KEY,
            id_transaksi INT NOT NULL,
            no_struk VARCHAR(50) NOT NULL UNIQUE,
            tgl_cetak DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS tagihan_sewa (
            id_tagihan INT AUTO_INCREMENT PRIMARY KEY,
            id_tenant INT NOT NULL,
            id_admin INT NULL,
            periode VARCHAR(50) NOT NULL,
            jumlah_tagihan DECIMAL(12, 2) NOT NULL,
            jatuh_tempo DATE NOT NULL,
            status ENUM('Belum Dibayar', 'Menunggu Verifikasi', 'Lunas', 'Ditolak') DEFAULT 'Belum Dibayar',
            keterangan TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_tenant) REFERENCES tenant(id_tenant) ON DELETE CASCADE,
            FOREIGN KEY (id_admin) REFERENCES users(id_user) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS pembayaran_sewa (
            id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
            id_tagihan INT NOT NULL,
            id_verifikator INT NULL,
            tgl_bayar DATETIME DEFAULT CURRENT_TIMESTAMP,
            jumlah_bayar DECIMAL(12, 2) NOT NULL,
            metode_bayar VARCHAR(50) DEFAULT 'Transfer',
            bukti_bayar VARCHAR(255) NULL,
            status_verifikasi ENUM('Menunggu Verifikasi', 'Disetujui', 'Ditolak') DEFAULT 'Menunggu Verifikasi',
            tgl_verifikasi DATETIME NULL,
            catatan TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_tagihan) REFERENCES tagihan_sewa(id_tagihan) ON DELETE CASCADE,
            FOREIGN KEY (id_verifikator) REFERENCES users(id_user) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS laporan (
            id_laporan INT AUTO_INCREMENT PRIMARY KEY,
            id_user INT NOT NULL,
            id_tenant INT NULL,
            jenis_laporan VARCHAR(50) NOT NULL,
            periode_awal DATE NOT NULL,
            periode_akhir DATE NOT NULL,
            tgl_cetak DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
            FOREIGN KEY (id_tenant) REFERENCES tenant(id_tenant) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;
        $pdo->exec($schema);
    }

    // Masukkan data awal (seed)
    seedInitialData($pdo);
}

function seedInitialData(PDO $pdo) {
    // Password hash default admin
    $passAdmin = password_hash('admin123', PASSWORD_BCRYPT);

    // 1. Akun Admin Utama
    $stmt = $pdo->prepare("INSERT INTO users (id_user, nama, username, password, role, status, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
    try {
        $stmt->execute([1, 'Admin Food Court UTM', 'admin', $passAdmin, 'admin', 'aktif', 'admin@utm.ac.id']);
    } catch (Exception $e) {}

    // 2. Master Kategori Produk
    $stmt = $pdo->prepare("INSERT INTO kategori (id_kategori, nama_kategori) VALUES (?, ?)");
    $kategori = [
        [1, 'Makanan'],
        [2, 'Minuman'],
        [3, 'Camilan']
    ];
    foreach ($kategori as $k) {
        try {
            $stmt->execute($k);
        } catch (Exception $e) {}
    }
}
