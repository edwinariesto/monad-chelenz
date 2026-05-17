<?php
/**
 * FILE: _function/f1-hash-ids.php
 * Generate dan validasi HASH ID yang aman
 */

if (!defined('SECURITY_KEY')) {
    define('SECURITY_KEY', 'CHELENZ_2024_S3CR3T_K3Y_X9Z');
}

/**
 * Generate HASH ID unik
 */
function generate_hash_id($prefix = '') {
    $time = microtime(true);
    $random = bin2hex(random_bytes(4));
    $hash = hash('sha256', $time . $random . SECURITY_KEY);
    $result = substr($hash, 0, 12);

    if (!empty($prefix)) {
        $result = $prefix . $result;
    }

    return $result;
}

/**
 * Generate HASH ID unik dengan cek duplikasi
 */
function generate_unique_hash_id($conn, $table, $column = 'id', $prefix = '') {
    do {
        $hash = generate_hash_id($prefix);
        $hash_esc = mysqli_real_escape_string($conn, $hash);
        $q = mysqli_query($conn, "SELECT COUNT(*) as total FROM $table WHERE $column = '$hash_esc'");
        $d = mysqli_fetch_array($q);
    } while ($d['total'] > 0);

    return $hash;
}

/**
 * Validasi format HASH ID
 */
function validate_hash_id($hash) {
    if (empty($hash)) return false;
    $hash = preg_replace('/^[a-z]+_/', '', $hash);
    if (strlen($hash) !== 12) return false;
    if (!ctype_alnum($hash)) return false;
    return true;
}

/**
 * Ambil prefix dari HASH ID
 */
function extract_prefix($hash) {
    if (preg_match('/^([a-z]+)_(.+)$/', $hash, $matches)) {
        return array('prefix' => $matches[1], 'hash' => $matches[2]);
    }
    return array('prefix' => '', 'hash' => $hash);
}

/**
 * Cek request valid
 */
function is_valid_request($input) {
    if (empty($input)) return true;

    $suspicious = array(
        '/union\s+select/i',
        '/union\s+all/i',
        '/select\s+from/i',
        '/insert\s+into/i',
        '/delete\s+from/i',
        '/drop\s+table/i',
        '/<\?php/i',
        '/<\?=/i',
        '/<script/i',
        '/onerror=/i'
    );

    foreach ($suspicious as $pattern) {
        if (preg_match($pattern, $input)) {
            return false;
        }
    }

    return true;
}

/**
 * Sanitasi HASH input
 */
function sanitize_hash_input($hash, $default = '') {
    if (empty($hash)) return $default;
    $hash = trim($hash);
    if (!validate_hash_id($hash)) return $default;
    return $hash;
}

/**
 * Generate secure token
 */
function create_secure_token($length = 32) {
    return bin2hex(random_bytes($length / 2));
}
