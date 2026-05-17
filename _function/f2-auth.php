<?php
/**
 * ============================================================
 * FILE: _function/f2-auth.php
 * Wallet Authentication System
 * ============================================================
 *
 * Menggunakan EIP-191 signature verification
 * User harus sign pesan untuk proof of wallet ownership
 */

// Nonce untuk prevent replay attack
function generate_auth_nonce() {
    return bin2hex(random_bytes(16));
}

/**
 * Generate challenge message untuk di-sign
 */
function generate_challenge_message($wallet, $nonce) {
    $domain = $_SERVER['HTTP_HOST'] ?? 'chelenz.app';
    $timestamp = time();

    return "Sign this message to verify you own this wallet.\n\n" .
           "Domain: $domain\n" .
           "Wallet: $wallet\n" .
           "Nonce: $nonce\n\n" .
           "Timestamp: $timestamp\n\n" .
           "This request will not trigger a blockchain transaction.";
}

/**
 * Verify signature (simplified - dalam production gunakan library seperti ethers.js)
 * Untuk sekarang kita gunakan session-based authentication
 */
function verify_wallet_session($wallet) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['verified_wallet'])) {
        return false;
    }

    if ($_SESSION['verified_wallet'] !== $wallet) {
        return false;
    }

    // Cek timeout (15 menit)
    if (isset($_SESSION['wallet_verified_at'])) {
        $elapsed = time() - $_SESSION['wallet_verified_at'];
        if ($elapsed > 900) { // 15 * 60 seconds
            // Session expired
            unset($_SESSION['verified_wallet']);
            unset($_SESSION['wallet_verified_at']);
            return false;
        }
    }

    return true;
}

/**
 * Set verified wallet session
 */
function set_verified_wallet($wallet) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['verified_wallet'] = strtolower($wallet);
    $_SESSION['wallet_verified_at'] = time();
    $_SESSION['wallet_nonce'] = generate_auth_nonce();
}

/**
 * Get verified wallet from session (returns null if not verified)
 */
function get_verified_wallet() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['verified_wallet'])) {
        return null;
    }

    // Auto-refresh timeout
    if (verify_wallet_session($_SESSION['verified_wallet'])) {
        return $_SESSION['verified_wallet'];
    }

    return null;
}

/**
 * Clear wallet session
 */
function clear_wallet_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    unset($_SESSION['verified_wallet']);
    unset($_SESSION['wallet_verified_at']);
    unset($_SESSION['wallet_nonce']);
}

/**
 * Generate CSRF token untuk form
 */
function generate_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['csrf_token']) || !isset($token)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}