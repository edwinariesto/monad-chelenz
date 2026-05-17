<?php
/**
 * ============================================================
 * FILE: config/a2-koneksi.php
 * Fungsi: Koneksi database MySQL untuk CHELENZ
 * ============================================================
 *
 * File ini digunakan untuk menghubungkan aplikasi dengan database MySQL.
 * Cukup include file ini di awal file PHP lain yang butuh akses database.
 *
 * Contoh penggunaan:
 *   <?php include 'config/a2-koneksi.php'; ?>
 *   // Setelah itu, variabel $pdo sudah bisa digunakan
 */

// ============================================================
// KONFIGURASI DATABASE
// Ubah sesuai dengan setting XAMPP kamu
// ============================================================

// Host database (localhost untuk XAMPP default)
$host = 'localhost';

// Nama database yang sudah dibuat
$dbname = 'chelenz_db';

// Username MySQL (default XAMPP adalah 'root')
$username = 'root';

// Password MySQL (default XAMPP adalah kosong)
$password = '';

// ============================================================
// KONEKSI KE DATABASE
// ============================================================

try {
    // Buat koneksi PDO (PHP Data Objects)
    // PDO adalah cara modern untuk akses database di PHP
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",  // DSN (Data Source Name)
        $username,                                            // Username
        $password                                            // Password
    );

    // Set atribut PDO untuk keamanan dan kemudahan
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // ERRMODE_EXCEPTION = Jika ada error, lempar exception (biar gampang debug)

    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // FETCH_ASSOC = Default fetch jadi array associative (key = nama kolom)

    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    // EMULATE_PREPARES = false = Gunakan prepared statements (lebih aman dari SQL injection)

} catch (PDOException $e) {
    // Jika koneksi gagal, tampilkan pesan error
    die("
    <div style='font-family: Arial, sans-serif; padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px;'>
        <h2 style='color: #721c24; margin: 0 0 10px 0;'>Koneksi Database Gagal!</h2>
        <p style='color: #721c24; margin: 0;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
        <p style='color: #721c24; margin: 10px 0 0 0;'>Pastikan:</p>
        <ul style='color: #721c24;'>
            <li>XAMPP sudah running (Apache & MySQL menyala)</li>
            <li>Database 'chelenz_db' sudah dibuat (jalankan a1-schema.sql)</li>
            <li>Username & password MySQL sesuai</li>
        </ul>
    </div>
    ");
}

// ============================================================
// HELPER FUNCTIONS
// Fungsi-fungsi pembantu untuk kemudahan
// ============================================================

/**
 * Fungsi: jsonResponse
 * Fungsi: Mengirim response dalam format JSON
 *
 * @param bool   $success  - Apakah request berhasil (true/false)
 * @param string $message  - Pesan yang ingin dikirim
 * @param mixed  $data     - Data tambahan (opsional)
 *
 * @return void - Fungsi ini langsung exit/berhenti
 *
 * Contoh penggunaan:
 *   jsonResponse(true, 'Data berhasil disimpan', ['id' => 1]);
 *   jsonResponse(false, 'Validasi gagal');
 */
function jsonResponse($success, $message, $data = null) {
    // Set header JSON
    header('Content-Type: application/json');

    // Buat array response
    $response = [
        'success' => $success,
        'message' => $message
    ];

    // Tambahkan data jika ada
    if ($data !== null) {
        $response['data'] = $data;
    }

    // Encode ke JSON dan kirim
    echo json_encode($response);

    // Hentikan eksekusi script
    exit;
}

/**
 * Fungsi: sanitizeInput
 * Fungsi: Membersihkan input dari karakter berbahaya
 *
 * @param string $input - Input yang akan dibersihkan
 * @return string - Input yang sudah dibersihkan
 *
 * Contoh penggunaan:
 *   $name = sanitizeInput($_POST['name']);
 */
function sanitizeInput($input) {
    // Hilangkan spasi di awal dan akhir
    $input = trim($input);

    // Konversi karakter khusus HTML jadi entity (mencegah XSS)
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');

    return $input;
}

/**
 * Fungsi: getUserByWallet
 * Fungsi: Ambil data user berdasarkan wallet address
 *
 * @param string $wallet - Wallet address yang dicari
 * @return array|false   - Data user atau false jika tidak ditemukan
 */
function getUserByWallet($wallet) {
    global $pdo;

    $stmt = $pdo->prepare("SELECT * FROM users WHERE wallet_address = ?");
    $stmt->execute([$wallet]);

    return $stmt->fetch();
}

/**
 * Fungsi: createUserIfNotExists
 * Fungsi: Buat user baru jika wallet belum ada di database
 *
 * @param string $wallet - Wallet address baru
 * @return array         - Data user (baru atau existing)
 */
function createUserIfNotExists($wallet) {
    global $pdo;

    // Cek apakah user sudah ada
    $user = getUserByWallet($wallet);

    // Jika belum ada, buat user baru
    if (!$user) {
        $stmt = $pdo->prepare("INSERT INTO users (wallet_address) VALUES (?)");
        $stmt->execute([$wallet]);

        // Ambil data user yang baru dibuat
        $user = getUserByWallet($wallet);
    }

    return $user;
}

/**
 * Fungsi: generateRandomString
 * Fungsi: Generate string random untuk nonce/token
 *
 * @param int $length - Panjang string yang diinginkan
 * @return string     - String random
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

// ============================================================
// DEBUG MODE (opsional, untuk development)
// ============================================================

// Uncomment baris di bawah untuk melihat query yang dijalankan
// $pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, array('PDOStatement', array($pdo)));
