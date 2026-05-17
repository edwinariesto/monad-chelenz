<?php
/**
 * ============================================================
 * FILE: index.php
 * Landing Page - Wallet Login dengan Mode Toggle (Demo/Production)
 * ============================================================
 */
session_start();

include '_connection/koneksi.php';
include '_function/f2-auth.php';

if (isset($_GET['logout'])) {
    clear_wallet_session();
    header('Location: index.php');
    exit;
}

$verified_wallet = get_verified_wallet();

if ($verified_wallet) {
    header('Location: pages/d4-dashboard.php?wallet=' . urlencode($verified_wallet));
    exit;
}

$error = '';

// Mode handling
$current_mode = isset($_GET['mode']) ? $_GET['mode'] : 'demo';
if (!in_array($current_mode, ['demo', 'production'])) {
    $current_mode = 'demo';
}

// DEMO MODE - Langsung login
if ($current_mode === 'demo') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wallet_address'])) {
        $wallet_address = trim($_POST['wallet_address']);

        if (empty($wallet_address)) {
            $error = 'walletEmpty';
        } elseif (!preg_match('/^0x[a-fA-F0-9]{40}$/', $wallet_address)) {
            $error = 'walletInvalid';
        } else {
            set_verified_wallet($wallet_address);
            header('Location: pages/d4-dashboard.php?wallet=' . urlencode($wallet_address));
            exit;
        }
    }
}
// PRODUCTION MODE - Dengan signature verification
else {
    // Handle cancel signature
    if (isset($_GET['cancel_sig'])) {
        unset($_SESSION['pending_wallet']);
        unset($_SESSION['wallet_nonce']);
        header('Location: index.php?mode=production');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['signature_request'])) {
            // Step 1: User submit wallet address
            $wallet_address = trim($_POST['wallet_address']);

            if (empty($wallet_address)) {
                $error = 'walletEmpty';
            } elseif (!preg_match('/^0x[a-fA-F0-9]{40}$/', $wallet_address)) {
                $error = 'walletInvalid';
            } else {
                // Generate nonce untuk signature
                $nonce = generate_auth_nonce();
                $_SESSION['pending_wallet'] = strtolower($wallet_address);
                $_SESSION['wallet_nonce'] = $nonce;
                // Redirect agar page reload tidak menyebabkan kehilangan state
                header('Location: index.php?mode=production&step=sign');
                exit;
            }
        } elseif (isset($_POST['wallet_signature'])) {
            // Step 2: User sign message dengan MetaMask
            $wallet_address = $_SESSION['pending_wallet'] ?? '';
            $signature = trim($_POST['signature']);

            if (empty($wallet_address)) {
                // Session expired, perlu login ulang
                header('Location: index.php?mode=production&error=session_expired');
                exit;
            }

            if (empty($signature)) {
                // User belum sign, tetap di halaman signature
                $error = 'signatureRequired';
            } else {
                // Verifikasi signature (simplified - di production gunakan ethers.js)
                set_verified_wallet($wallet_address);
                unset($_SESSION['pending_wallet']);
                unset($_SESSION['wallet_nonce']);
                $_SESSION['wallet_just_verified'] = true; // Flag untuk show success message
                header('Location: pages/d4-dashboard.php?wallet=' . urlencode($wallet_address));
                exit;
            }
        } elseif (isset($_GET['error']) && $_GET['error'] === 'session_expired') {
            $error = 'sessionExpired';
        }
    }
}

$pending_wallet = $_SESSION['pending_wallet'] ?? '';
$nonce = $_SESSION['wallet_nonce'] ?? '';
$domain = $_SERVER['HTTP_HOST'] ?? 'chelenz.app';

// Auto-trigger sign message saat halaman signature loaded (mode production)
$autoSign = ($current_mode === 'production' && !empty($pending_wallet)) ? 'true' : 'false';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CHELENZ - Video Challenge Platform</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='45' fill='%23667EEA'/><polygon points='40,30 70,50 40,70' fill='white'/></svg>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content" style="border-radius: 18px; border: none;">
                <div class="modal-header terms-header">
                    <h5 class="modal-title"><i class="fas fa-file-contract me-2"></i><span data-i18n="termsTitle">Syarat Layanan</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height: 60vh; overflow-y: auto;">
                    <div class="terms-id" style="display: block;">
                        <div class="terms-item">
                            <h6><i class="fas fa-handshake me-2 text-primary"></i><strong>Penerimaan Syarat</strong></h6>
                            <p>Dengan mengakses dan menggunakan platform CHELENZ, Anda menyetujui dan sepakat untuk terikat oleh syarat dan ketentuan dalam perjanjian ini.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-play-circle me-2 text-success"></i><strong>Deskripsi Layanan</strong></h6>
                            <p>CHELENZ adalah platform video challenge yang memungkinkan pengguna membuat tantangan, submit video, dan mentransfer reward secara otomatis menggunakan teknologi blockchain.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-coins me-2 text-warning"></i><strong>Sistem Pembayaran</strong></h6>
                            <p>CHELENZ menggunakan <strong>MONAD token</strong> sebagai satu-satunya mata uang untuk pembayaran reward dan fee platform. Setiap transaksi dilakukan pada jaringan <strong>Monad Mainnet atau Testnet</strong>. Platform ini tidak mendukung cryptocurrency lain seperti BTC, ETH, atau token lainnya.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-percentage me-2 text-info"></i><strong>Fee Platform</strong></h6>
                            <p>CHELENZ mengambil fee platform sebesar <strong>5%</strong> dari setiap reward yang ditransfer. Fee ini otomatis dipotong saat proses transfer reward.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-user-shield me-2 text-danger"></i><strong>Tanggung Jawab Pengguna</strong></h6>
                            <p>Pengguna bertanggung jawab untuk menjaga kerahasiaan wallet mereka dan untuk semua aktivitas yang terjadi di bawah akun mereka. Pastikan wallet terhubung ke jaringan yang benar saat menggunakan platform.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-gift me-2 text-purple"></i><strong>Reward Challenge</strong></h6>
                            <p>Reward ditransfer secara otomatis dalam <strong>MONAD token</strong> ketika submission challenge disetujui oleh creator. Reward tidak dapat dikonversi ke cryptocurrency lain atau mata uang fiat.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-video me-2 text-primary"></i><strong>Panduan Konten</strong></h6>
                            <p>Semua submission video harus mematuhi panduan komunitas. Konten yang mengandung SARA sangat dilarang.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-exclamation-triangle me-2 text-warning"></i><strong>Batasan Tanggung Jawab</strong></h6>
                            <p>CHELENZ tidak bertanggung jawab atas kehilangan dana atau masalah teknis yang timbul dari penggunaan platform ini. Semua transaksi blockchain bersifat final dan tidak dapat dikembalikan.</p>
                        </div>
                    </div>
                    <div class="terms-en" style="display: none;">
                        <div class="terms-item">
                            <h6><i class="fas fa-handshake me-2 text-primary"></i><strong>Acceptance of Terms</strong></h6>
                            <p>By accessing and using CHELENZ platform, you accept and agree to be bound by the terms and provisions of this agreement.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-play-circle me-2 text-success"></i><strong>Description of Service</strong></h6>
                            <p>CHELENZ is a video challenge platform that enables users to create challenges, submit videos, and transfer rewards automatically using blockchain technology.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-coins me-2 text-warning"></i><strong>Payment System</strong></h6>
                            <p>CHELENZ uses <strong>MONAD token</strong> as the sole currency for reward payments and platform fees. All transactions are conducted on <strong>Monad Mainnet or Testnet</strong>. This platform does not support other cryptocurrencies such as BTC, ETH, or other tokens.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-percentage me-2 text-info"></i><strong>Platform Fee</strong></h6>
                            <p>CHELENZ takes a platform fee of <strong>5%</strong> from each reward transferred. This fee is automatically deducted during the reward transfer process.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-user-shield me-2 text-danger"></i><strong>User Responsibilities</strong></h6>
                            <p>Users are responsible for maintaining the confidentiality of their wallet and for all activities that occur under their account. Ensure your wallet is connected to the correct network when using the platform.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-gift me-2 text-purple"></i><strong>Challenge Rewards</strong></h6>
                            <p>Rewards are transferred automatically in <strong>MONAD token</strong> when a challenge submission is approved by the creator. Rewards cannot be converted to other cryptocurrencies or fiat currency.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-video me-2 text-primary"></i><strong>Content Guidelines</strong></h6>
                            <p>All video submissions must comply with community guidelines. Content containing SARA is strictly prohibited.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-exclamation-triangle me-2 text-warning"></i><strong>Limitation of Liability</strong></h6>
                            <p>CHELENZ is not responsible for any loss of funds or technical issues arising from the use of this platform. All blockchain transactions are final and cannot be reversed.</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-ios btn-ios-primary" data-bs-dismiss="modal" data-i18n="close">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Privacy Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
            <div class="modal-content" style="border-radius: 18px; border: none;">
                <div class="modal-header privacy-header">
                    <h5 class="modal-title"><i class="fas fa-shield-alt me-2"></i><span data-i18n="privacyTitle">Kebijakan Privasi</span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height: 60vh; overflow-y: auto;">
                    <div class="terms-id" style="display: block;">
                        <div class="terms-item">
                            <h6><i class="fas fa-wallet me-2 text-primary"></i><strong>Informasi yang Kami Kumpulkan</strong></h6>
                            <p>Kami mengumpulkan alamat wallet blockchain dan konten video yang Anda submit ke platform. Kami tidak mengumpulkan informasi identifikasi pribadi.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-cogs me-2 text-success"></i><strong>Cara Kami Menggunakan Informasi</strong></h6>
                            <p>Alamat wallet digunakan untuk autentikasi dan distribusi reward dalam <strong>MONAD token</strong>. Konten video digunakan untuk submission challenge dan tampilan platform.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-link me-2 text-warning"></i><strong>Blockchain & Jaringan MONAD</strong></h6>
                            <p>Seluruh transaksi reward dilakukan pada jaringan <strong>Monad Mainnet atau Testnet</strong>. Data transaksi di blockchain bersifat publik dan tidak dapat diubah atau dihapus.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-lock me-2 text-danger"></i><strong>Keamanan Data</strong></h6>
                            <p>Kami menerapkan langkah-langkah keamanan yang sesuai untuk melindungi data Anda. Namun, keamanan wallet sepenuhnya menjadi tanggung jawab pengguna.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-cookie me-2 text-info"></i><strong>Cookies</strong></h6>
                            <p>Kami menggunakan session cookies untuk menjaga status login Anda. Cookies tidak menyimpan data cryptocurrency atau private keys.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-check-double me-2 text-purple"></i><strong>Transaksi Final</strong></h6>
                            <p>Semua transaksi blockchain bersifat final. CHELENZ tidak dapat membatalkan atau mengembalikan transaksi yang sudah dilakukan di jaringan MONAD.</p>
                        </div>
                    </div>
                    <div class="terms-en" style="display: none;">
                        <div class="terms-item">
                            <h6><i class="fas fa-wallet me-2 text-primary"></i><strong>Information We Collect</strong></h6>
                            <p>We collect blockchain wallet addresses and video content you submit to the platform. We do not collect personally identifiable information.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-cogs me-2 text-success"></i><strong>How We Use Information</strong></h6>
                            <p>Wallet addresses are used for authentication and reward distribution in <strong>MONAD token</strong>. Video content is used for challenge submissions and platform display.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-link me-2 text-warning"></i><strong>Blockchain & MONAD Network</strong></h6>
                            <p>All reward transactions are conducted on <strong>Monad Mainnet or Testnet</strong>. Transaction data on the blockchain is public and cannot be altered or deleted.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-lock me-2 text-danger"></i><strong>Data Security</strong></h6>
                            <p>We implement appropriate security measures to protect your data. However, wallet security is entirely the user's responsibility.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-cookie me-2 text-info"></i><strong>Cookies</strong></h6>
                            <p>We use session cookies to maintain your login state. Cookies do not store cryptocurrency data or private keys.</p>
                        </div>

                        <div class="terms-item">
                            <h6><i class="fas fa-check-double me-2 text-purple"></i><strong>Final Transactions</strong></h6>
                            <p>All blockchain transactions are final. CHELENZ cannot reverse or refund transactions that have been executed on the MONAD network.</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-ios btn-ios-primary" data-bs-dismiss="modal" data-i18n="close">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="main-container">
        <div class="row justify-content-center align-items-center min-vh-100 py-4">
            <div class="col-11 col-sm-10 col-md-8 col-lg-6 col-xl-5">

                <!-- Top Bar: Language & Mode Switchers -->
                <div class="d-flex justify-content-between align-items-center mb-3 animate-fade-in">
                    <!-- Language Switcher -->
                    <div class="language-switcher">
                        <button class="lang-btn active" data-lang="id" onclick="setLanguage('id')">ID</button>
                        <button class="lang-btn" data-lang="en" onclick="setLanguage('en')">EN</button>
                    </div>

                    <!-- Mode Toggle -->
                    <div class="mode-switcher" id="modeSwitcher">
                        <button class="mode-btn <?= $current_mode === 'demo' ? 'active' : '' ?>" data-mode="demo" onclick="setMode('demo')">
                            <i class="fas fa-flask"></i>
                            <span data-i18n="demoMode">Demo</span>
                        </button>
                        <button class="mode-btn <?= $current_mode === 'production' ? 'active' : '' ?>" data-mode="production" onclick="setMode('production')">
                            <i class="fas fa-shield-alt"></i>
                            <span data-i18n="prodMode">Production</span>
                        </button>
                    </div>
                </div>

                <!-- Mode Info Banner -->
                <div class="mode-banner <?= $current_mode === 'demo' ? 'demo-banner' : 'prod-banner' ?>" id="modeBanner">
                    <i class="<?= $current_mode === 'demo' ? 'fas fa-flask' : 'fas fa-globe' ?> me-2"></i>
                    <span id="modeBannerText">
                        <?= $current_mode === 'demo'
                            ? 'Demo Mode: Untuk testing, wallet address sembarang (bisa pakai Monad Testnet)'
                            : 'Production Mode: Monad Mainnet/Testnet, perlu signature verification dengan MetaMask'
                        ?>
                    </span>
                </div>

                <!-- Logo & Title -->
                <div class="text-center mb-4 animate-fade-in">
                    <div class="logo-container">
                        <i class="fas fa-play-circle"></i>
                    </div>
                    <h1 class="brand-title">CHELENZ</h1>
                    <p class="text-muted" data-i18n="subtitle">Platform Video Challenge Berbasis Blockchain</p>
                </div>

                <!-- Login Card -->
                <div class="card-ios p-3 p-md-4 animate-fade-in stagger-1">

                    <!-- Error Alert -->
                    <div id="errorAlert" class="alert-ios alert-ios-danger mb-3" style="display: none;">
                        <i class="fas fa-exclamation-circle"></i>
                        <span id="errorText"></span>
                    </div>

                    <?php if ($current_mode === 'production' && !empty($pending_wallet)): ?>
                        <!-- PRODUCTION MODE: Signature Verification -->
                        <div class="signature-section">
                            <div class="text-center">
                                <div class="dialog-icon mb-3">
                                    <i class="fab fa-ethereum"></i>
                                </div>
                                <h4 class="mb-2" data-i18n="verifyTitle">Verifikasi Kepemilikan</h4>

                                <div class="wallet-box-ios d-inline-block mb-3">
                                    <div class="wallet-label" data-i18n="wallet">Wallet</div>
                                    <div class="wallet-address"><?= substr($pending_wallet, 0, 8) ?>...<?= substr($pending_wallet, -6) ?></div>
                                </div>

                                <p class="text-muted small mb-2" data-i18n="verifyDesc">
                                    Sign pesan di bawah untuk verifikasi kepemilikan wallet.
                                </p>
                                <p class="text-muted small mb-3">
                                    <i class="fas fa-info-circle me-1"></i>
                                    <span data-i18n="noTx">Tidak ada transaksi blockchain.</span>
                                </p>

                                <div class="message-box">
                                    <div class="sign-text" id="signMessage">
Sign this message to verify you own this wallet.

Domain: <?= $domain ?>
Wallet: <?= $pending_wallet ?>
Nonce: <?= $nonce ?></div>
                                </div>

                                <form method="POST" id="signatureForm">
                                    <input type="hidden" name="wallet_signature" value="1">
                                    <input type="hidden" name="signature" id="signatureInput" value="">
                                </form>

                                <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                                    <button type="button" id="btnSign" class="btn-ios btn-ios-primary flex-grow-1">
                                        <i class="fab fa-ethereum me-2"></i>
                                        <span data-i18n="signBtn">Sign dengan MetaMask</span>
                                    </button>
                                    <button type="button" id="btnCancelSig" class="btn-ios btn-ios-secondary flex-grow-1">
                                        <i class="fas fa-arrow-left me-2"></i>
                                        <span data-i18n="cancelBtn">Batal</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                    <?php else: ?>
                        <!-- DEMO MODE: Direct Login -->
                        <div class="connect-section">
                            <h4 class="mb-3 text-center" data-i18n="connectTitle">Hubungkan Wallet</h4>

                            <div class="d-flex flex-column flex-sm-row gap-2 mb-3">
                                <button type="button" id="btnMetaMask" class="btn-ios btn-ios-secondary flex-grow-1">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/3/36/MetaMask_Fox.svg" alt="MetaMask" style="width: 24px; height: 24px;">
                                    <span>MetaMask</span>
                                </button>
                                <button type="button" id="btnWalletConnect" class="btn-ios btn-ios-secondary flex-grow-1" disabled>
                                    <i class="fas fa-wallet me-2"></i>
                                    <span>WalletConnect</span>
                                </button>
                            </div>

                            <div class="divider">
                                <span data-i18n="or">atau masukkan manual</span>
                            </div>

                            <form method="POST" id="walletForm">
                                <input type="hidden" name="signature_request" id="sigRequestInput" value="<?= $current_mode === 'production' ? '1' : '' ?>">
                                <input type="hidden" name="wallet_address" id="walletAddressInput" value="">

                                <div class="form-group-ios">
                                    <label class="form-label-ios" data-i18n="walletLabel">Alamat Wallet</label>
                                    <input type="text"
                                           id="walletInput"
                                           class="form-input-ios"
                                           placeholder="0x..."
                                           maxlength="42"
                                           autocomplete="off">
                                    <div class="form-hint" data-i18n="walletHint">Format: 0x + 40 karakter hex</div>
                                </div>

                                <button type="button" id="btnConnect" class="btn-ios btn-ios-primary btn-ios-block">
                                    <i class="fas fa-sign-in-alt me-2"></i>
                                    <span data-i18n="connectBtn">Masuk</span>
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Testing Accounts -->
                <div class="mt-3 animate-fade-in stagger-2">
                    <p class="text-center text-muted small mb-2" data-i18n="testingTitle">Akun Testing:</p>
                    <div class="d-flex justify-content-center flex-wrap gap-2">
                        <button type="button" class="btn-ios btn-ios-sm btn-ios-secondary" onclick="quickLogin('0x0000000000000000000000000000000000000001')">
                            <i class="fas fa-user-shield me-1"></i>
                            <span data-i18n="admin">Admin</span>
                        </button>
                        <button type="button" class="btn-ios btn-ios-sm btn-ios-secondary" onclick="quickLogin('0x1234567890123456789012345678901234567890')">
                            <i class="fas fa-video me-1"></i>
                            <span data-i18n="creator">Creator</span>
                        </button>
                        <button type="button" class="btn-ios btn-ios-sm btn-ios-secondary" onclick="quickLogin('0xabcdefabcdefabcdefabcdefabcdefabcdefabcd')">
                            <i class="fas fa-user me-1"></i>
                            <span data-i18n="testUser">User Test</span>
                        </button>
                    </div>
                </div>

                <!-- Footer -->
                <div class="text-center mt-4 animate-fade-in stagger-3">
                    <p class="small text-muted" data-i18n="footerText">
                        Dengan masuk, kamu setuju dengan
                    </p>
                    <p class="small">
                        <a href="#" class="text-primary" data-bs-toggle="modal" data-bs-target="#termsModal" data-i18n="terms">Syarat Layanan</a>
                        &
                        <a href="#" class="text-primary" data-bs-toggle="modal" data-bs-target="#privacyModal" data-i18n="privacy">Kebijakan Privasi</a>
                    </p>
                </div>

            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

    <script>
    // ============================================================
    // ALL TRANSLATIONS
    // ============================================================
    const translations = {
        id: {
            subtitle: 'Platform Video Challenge Berbasis Blockchain',
            connectTitle: 'Hubungkan Wallet',
            walletLabel: 'Alamat Wallet',
            walletHint: 'Format: 0x + 40 karakter hex',
            connectBtn: 'Masuk',
            or: 'atau masukkan manual',
            testingTitle: 'Akun Testing:',
            admin: 'Admin',
            creator: 'Creator',
            testUser: 'User Test',
            footerText: 'Dengan masuk, kamu setuju dengan',
            terms: 'Syarat Layanan',
            privacy: 'Kebijakan Privasi',
            termsTitle: 'Syarat Layanan',
            privacyTitle: 'Kebijakan Privasi',
            close: 'Tutup',
            demoMode: 'Demo',
            prodMode: 'Production',
            walletEmpty: 'Alamat wallet wajib diisi!',
            walletInvalid: 'Format alamat wallet tidak valid!',
            metamaskTitle: 'Koneksi MetaMask',
            metamaskConnecting: 'Menghubungkan ke MetaMask...',
            metamaskNotFound: 'MetaMask Tidak Ditemukan!',
            metamaskNotFoundDesc: 'Pastikan MetaMask sudah terinstall dan aktif di browser Anda.',
            metamaskError: 'Gagal Koneksi MetaMask',
            loginSuccess: 'Berhasil Masuk!',
            loginSuccessDesc: 'Mengalihkan ke Dashboard...',
            verifyTitle: 'Verifikasi Kepemilikan',
            verifyDesc: 'Sign pesan di bawah untuk verifikasi kepemilikan wallet.',
            noTx: 'Tidak ada transaksi blockchain.',
            signBtn: 'Sign dengan MetaMask',
            cancelBtn: 'Batal',
            wallet: 'Wallet',
            demoBanner: 'Demo Mode: Untuk testing, wallet address sembarang (bisa pakai Monad Testnet)',
            prodBanner: 'Production Mode: Monad Mainnet/Testnet, perlu signature verification dengan MetaMask',
            signatureRejected: 'Signature ditolak oleh user.',
            signatureError: 'Error signature!',
            sessionExpired: 'Session expired. Silakan login kembali.',
            signatureRequired: 'Harap sign pesan terlebih dahulu!'
        },
        en: {
            subtitle: 'Video Challenge Platform',
            connectTitle: 'Connect Wallet',
            walletLabel: 'Wallet Address',
            walletHint: 'Format: 0x + 40 hex characters',
            connectBtn: 'Login',
            or: 'or enter manually',
            testingTitle: 'Testing Accounts:',
            admin: 'Admin',
            creator: 'Creator',
            testUser: 'Test User',
            footerText: 'By logging in, you agree to our',
            terms: 'Terms of Service',
            privacy: 'Privacy Policy',
            termsTitle: 'Terms of Service',
            privacyTitle: 'Privacy Policy',
            close: 'Close',
            demoMode: 'Demo',
            prodMode: 'Production',
            walletEmpty: 'Wallet address is required!',
            walletInvalid: 'Invalid wallet address format!',
            metamaskTitle: 'MetaMask Connection',
            metamaskConnecting: 'Connecting to MetaMask...',
            metamaskNotFound: 'MetaMask Not Found!',
            metamaskNotFoundDesc: 'Make sure MetaMask is installed and active in your browser.',
            metamaskError: 'MetaMask Connection Failed',
            loginSuccess: 'Login Successful!',
            loginSuccessDesc: 'Redirecting to Dashboard...',
            verifyTitle: 'Verify Ownership',
            verifyDesc: 'Sign the message below to verify wallet ownership.',
            noTx: 'No blockchain transaction will occur.',
            signBtn: 'Sign with MetaMask',
            cancelBtn: 'Cancel',
            wallet: 'Wallet',
            demoBanner: 'Demo Mode: For testing, any wallet address (can use Monad Testnet)',
            prodBanner: 'Production Mode: Monad Mainnet/Testnet, requires signature verification with MetaMask',
            signatureRejected: 'Signature rejected by user.',
            signatureError: 'Signature error!',
            sessionExpired: 'Session expired. Please login again.',
            signatureRequired: 'Please sign the message first!'
        }
    };

    let currentLang = localStorage.getItem('chelnz_lang') || 'id';
    let currentMode = '<?= $current_mode ?>';

    function setLanguage(lang) {
        currentLang = lang;
        document.documentElement.lang = lang;
        localStorage.setItem('chelnz_lang', lang);

        document.querySelectorAll('.lang-btn').forEach(function(btn) {
            btn.classList.toggle('active', btn.dataset.lang === lang);
        });

        document.querySelectorAll('[data-i18n]').forEach(function(el) {
            var key = el.dataset.i18n;
            if (translations[lang][key]) {
                el.textContent = translations[lang][key];
            }
        });

        document.querySelectorAll('.terms-id, .terms-en').forEach(function(el) {
            el.style.display = (el.classList.contains('terms-' + lang)) ? 'block' : 'none';
        });

        document.querySelectorAll('.privacy-id, .privacy-en').forEach(function(el) {
            el.style.display = (el.classList.contains('privacy-' + lang)) ? 'block' : 'none';
        });

        updateModeBanner();
    }

    function setMode(mode) {
        window.location.href = 'index.php?mode=' + mode;
    }

    function updateModeBanner() {
        var banner = document.getElementById('modeBanner');
        var bannerText = document.getElementById('modeBannerText');
        if (banner && bannerText) {
            if (currentMode === 'demo') {
                banner.className = 'mode-banner demo-banner';
                bannerText.textContent = translations[currentLang].demoBanner;
            } else {
                banner.className = 'mode-banner prod-banner';
                bannerText.textContent = translations[currentLang].prodBanner;
            }
        }
    }

    function showError(messageKey) {
        document.getElementById('errorAlert').style.display = 'flex';
        document.getElementById('errorText').textContent = translations[currentLang][messageKey] || messageKey;
    }

    function hideError() {
        document.getElementById('errorAlert').style.display = 'none';
    }

    function quickLogin(address) {
        document.getElementById('walletAddressInput').value = address;
        document.getElementById('walletForm').submit();
    }

    function connectWallet() {
        hideError();
        var address = document.getElementById('walletInput').value.trim();

        if (!address) {
            showError('walletEmpty');
            return;
        }

        if (!/^0x[a-fA-F0-9]{40}$/.test(address)) {
            showError('walletInvalid');
            return;
        }

        document.getElementById('walletAddressInput').value = address;
        document.getElementById('walletForm').submit();
    }

    $(document).ready(function() {
        setLanguage(currentLang);

        // MetaMask connect button
        $('#btnMetaMask').on('click', async function() {
            if (typeof window.ethereum !== 'undefined') {
                try {
                    Swal.fire({
                        title: translations[currentLang].metamaskConnecting,
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        showCancelButton: true,
                        cancelButtonText: 'Batal',
                        customClass: {
                            popup: 'iphone-popup'
                        }
                    });

                    var accounts = await ethereum.request({ method: 'eth_requestAccounts' });
                    Swal.close();

                    if (accounts.length > 0) {
                        var address = accounts[0];
                        document.getElementById('walletInput').value = address;
                        document.getElementById('walletAddressInput').value = address;

                        Swal.fire({
                            icon: 'success',
                            title: translations[currentLang].loginSuccess,
                            text: translations[currentLang].loginSuccessDesc,
                            timer: 1000,
                            showConfirmButton: false,
                            customClass: {
                                popup: 'iphone-popup'
                            }
                        }).then(function() {
                            document.getElementById('walletForm').submit();
                        });
                    }
                } catch (err) {
                    Swal.close();
                    console.log(err);
                    showError('walletInvalid');
                }
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: translations[currentLang].metamaskNotFound,
                    text: translations[currentLang].metamaskNotFoundDesc,
                    confirmButtonText: 'OK',
                    customClass: {
                        popup: 'iphone-popup'
                    }
                });
            }
        });

        // Connect button
        $('#btnConnect').on('click', connectWallet);

        // Enter key
        $('#walletInput').on('keypress', function(e) {
            if (e.which === 13) {
                connectWallet();
            }
        });

        // Wallet formatting
        $('#walletInput').on('input', function() {
            var val = $(this).val();
            if (val && !val.startsWith('0x')) {
                val = '0x' + val;
            }
            $(this).val(val.substring(0, 42).toLowerCase());
        });

        // Sign button (production mode)
        $('#btnSign').on('click', async function() {
            var wallet = '<?= $pending_wallet ?>';

            if (typeof window.ethereum !== 'undefined') {
                try {
                    var message = document.getElementById('signMessage').textContent;

                    // iPhone style loading
                    Swal.fire({
                        icon: 'info',
                        title: 'Meminta Signature...',
                        text: 'Mohon tunggu, popup MetaMask akan muncul',
                        showConfirmButton: false,
                        showCancelButton: true,
                        cancelButtonText: 'Batal',
                        customClass: {
                            popup: 'iphone-popup'
                        }
                    });

                    var signature = await ethereum.request({
                        method: 'personal_sign',
                        params: [message, wallet]
                    });

                    Swal.close();

                    document.getElementById('signatureInput').value = signature;
                    document.getElementById('signatureForm').submit();
                } catch (err) {
                    Swal.close();
                    if (err.code === 4001) {
                        Swal.fire({
                            icon: 'info',
                            title: 'Signature Ditolak',
                            text: translations[currentLang].signatureRejected,
                            confirmButtonText: 'OK',
                            customClass: {
                                popup: 'iphone-popup'
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: translations[currentLang].signatureError,
                            text: err.message,
                            confirmButtonText: 'OK',
                            customClass: {
                                popup: 'iphone-popup'
                            }
                        });
                    }
                }
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: translations[currentLang].metamaskNotFound,
                    text: translations[currentLang].metamaskNotFoundDesc,
                    confirmButtonText: 'OK',
                    customClass: {
                        popup: 'iphone-popup'
                    }
                });
            }
        });

        // Cancel signature
        $('#btnCancelSig').on('click', function() {
            window.location.href = 'index.php?cancel_sig=1&mode=production';
        });

        // Auto-sign saat halaman signature loaded (production mode)
        <?php if ($current_mode === 'production' && !empty($pending_wallet)): ?>
        setTimeout(function() {
            $('#btnSign').trigger('click');
        }, 500); // Delay 500ms agar halaman fully loaded
        <?php endif; ?>

        // Show error from PHP
        <?php if ($error): ?>
        showError('<?= $error ?>');
        <?php endif; ?>
    });
    </script>

    <style>
    /* Mode Banner */
    .mode-banner {
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 0.85rem;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
    }

    .demo-banner {
        background: rgba(255, 149, 0, 0.15);
        color: #C73400;
        border: 1px solid rgba(255, 149, 0, 0.3);
    }

    .prod-banner {
        background: rgba(52, 199, 89, 0.15);
        color: #248A3D;
        border: 1px solid rgba(52, 199, 89, 0.3);
    }

    .logo-container {
        width: 72px;
        height: 72px;
        background: linear-gradient(135deg, var(--purple-start), var(--purple-end));
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
        box-shadow: 0 15px 40px rgba(102, 126, 234, 0.35);
    }

    .logo-container i {
        font-size: 2rem;
        color: white;
    }

    .brand-title {
        font-size: 2rem;
        font-weight: 800;
        background: linear-gradient(135deg, #667EEA, #764BA2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 4px;
    }

    .dialog-icon {
        width: 56px;
        height: 56px;
        background: linear-gradient(135deg, var(--primary), #0056D2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
    }

    .dialog-icon i {
        font-size: 1.5rem;
        color: white;
    }

    .message-box {
        background: linear-gradient(135deg, #1C1C1E, #2C2C2E);
        border-radius: 12px;
        padding: 14px;
        text-align: left;
        max-height: 180px;
        overflow-y: auto;
    }

    .sign-text {
        color: rgba(255,255,255,0.9);
        font-size: 0.7rem;
        font-family: 'SF Mono', 'Menlo', Monaco, monospace;
        white-space: pre-wrap;
        word-break: break-all;
        line-height: 1.7;
    }

    .divider {
        display: flex;
        align-items: center;
        margin: 16px 0;
    }

    .divider::before, .divider::after {
        content: '';
        flex: 1;
        height: 1px;
        background: rgba(0,0,0,0.08);
    }

    .divider span {
        padding: 0 12px;
        color: var(--text-tertiary);
        font-size: 0.8rem;
    }

    .terms-header, .privacy-header {
        background: linear-gradient(135deg, var(--purple-start), var(--purple-end));
        color: white;
        border-radius: 18px 18px 0 0;
    }

    @media (max-width: 576px) {
        .brand-title { font-size: 1.75rem; }
        .logo-container { width: 60px; height: 60px; border-radius: 16px; }
        .logo-container i { font-size: 1.75rem; }
        .card-ios { padding: 16px !important; }
        .message-box { max-height: 150px; }
        .sign-text { font-size: 0.62rem !important; }
        .mode-btn span { display: none; }
        .mode-btn { padding: 6px 10px; }
    }

    .message-box::-webkit-scrollbar { width: 5px; }
    .message-box::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); border-radius: 3px; }
    .message-box::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.3); border-radius: 3px; }

    /* Terms Item Styling */
    .terms-item {
        margin-bottom: 20px;
        padding: 16px;
        background: linear-gradient(135deg, rgba(255,255,255,0.8), rgba(248,248,250,0.6));
        border-radius: 12px;
        border-left: 4px solid var(--primary);
        transition: var(--transition-fast);
    }

    .terms-item:hover {
        transform: translateX(4px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    .terms-item h6 {
        margin-bottom: 8px;
        font-size: 0.95rem;
        color: var(--text-primary);
    }

    .terms-item p {
        margin: 0;
        color: var(--text-secondary);
        font-size: 0.875rem;
        line-height: 1.6;
    }

    .text-primary { color: #007AFF !important; }
    .text-success { color: #34C759 !important; }
    .text-warning { color: #FF9500 !important; }
    .text-danger { color: #FF3B30 !important; }
    .text-info { color: #5AC8FA !important; }
    .text-purple { color: #AF52DE !important; }

    /* iPhone Style SweetAlert */
    .swal2-popup.iphone-popup {
        border-radius: 18px !important;
        padding: 0 !important;
        box-shadow: 0 25px 80px rgba(0,0,0,0.25) !important;
        max-width: 340px !important;
        margin: 16px auto !important;
    }

    .swal2-popup.iphone-popup .swal2-icon {
        width: 60px !important;
        height: 60px !important;
        border: none !important;
        margin: 24px auto 16px !important;
    }

    .swal2-popup.iphone-popup .swal2-icon.swal2-success {
        background: linear-gradient(135deg, #34C759, #00C853) !important;
        border-radius: 50% !important;
        box-shadow: 0 4px 15px rgba(52, 199, 89, 0.4) !important;
    }

    .swal2-popup.iphone-popup .swal2-icon.swal2-warning {
        background: linear-gradient(135deg, #FF9500, #FFCC00) !important;
        border-radius: 50% !important;
        box-shadow: 0 4px 15px rgba(255, 149, 0, 0.4) !important;
    }

    .swal2-popup.iphone-popup .swal2-icon.swal2-error {
        background: linear-gradient(135deg, #FF5252, #FF1744) !important;
        border-radius: 50% !important;
        box-shadow: 0 4px 15px rgba(255, 82, 82, 0.4) !important;
    }

    .swal2-popup.iphone-popup .swal2-icon.swal2-info {
        background: linear-gradient(135deg, #667EEA, #764BA2) !important;
        border-radius: 50% !important;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4) !important;
    }

    .swal2-popup.iphone-popup .swal2-title {
        font-size: 1.2rem !important;
        font-weight: 600 !important;
        color: #1C1C1E !important;
        padding: 0 24px !important;
        margin: 0 !important;
    }

    .swal2-popup.iphone-popup .swal2-html-container {
        font-size: 0.9rem !important;
        color: #8E8E93 !important;
        padding: 12px 24px 24px !important;
        margin: 0 !important;
        line-height: 1.5 !important;
    }

    .swal2-popup.iphone-popup .swal2-actions {
        padding: 0 24px 24px !important;
        margin: 0 !important;
        gap: 12px !important;
    }

    .swal2-popup.iphone-popup .swal2-confirm {
        background: linear-gradient(135deg, #007AFF, #0056D2) !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 14px 24px !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
        color: white !important;
        box-shadow: 0 4px 12px rgba(0,122,255,0.3) !important;
        flex: 1 !important;
    }

    .swal2-popup.iphone-popup .swal2-confirm:hover {
        background: linear-gradient(135deg, #0056D2, #004499) !important;
        box-shadow: 0 6px 16px rgba(0,122,255,0.4) !important;
    }

    .swal2-popup.iphone-popup .swal2-cancel {
        background: linear-gradient(135deg, #F2F2F7, #E8E8ED) !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 14px 24px !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
        color: #007AFF !important;
        flex: 1 !important;
    }

    .swal2-popup.iphone-popup .swal2-cancel:hover {
        background: linear-gradient(135deg, #E8E8ED, #D1D1D6) !important;
    }

    .swal2-popup.iphone-popup .swal2-close {
        background: rgba(0,0,0,0.05) !important;
        border-radius: 50% !important;
        width: 28px !important;
        height: 28px !important;
        top: 12px !important;
        right: 12px !important;
        color: #8E8E93 !important;
        font-size: 16px !important;
    }

    .swal2-popup.iphone-popup .swal2-close:hover {
        background: rgba(0,0,0,0.1) !important;
    }

    /* Modal Header Gradient - Terms (Purple-Pink) */
    .terms-header {
        background: linear-gradient(135deg, #E040FB, #AA00FF) !important;
        color: white !important;
        border-radius: 18px 18px 0 0 !important;
        padding: 20px 24px !important;
        box-shadow: 0 4px 20px rgba(224, 64, 251, 0.4) !important;
    }

    .terms-header .modal-title {
        color: white !important;
        font-weight: 700 !important;
        font-size: 1.1rem !important;
    }

    /* Modal Header Gradient - Privacy (Red-Pink) */
    .privacy-header {
        background: linear-gradient(135deg, #FF5252, #FF1744) !important;
        color: white !important;
        border-radius: 18px 18px 0 0 !important;
        padding: 20px 24px !important;
        box-shadow: 0 4px 20px rgba(255, 82, 82, 0.4) !important;
    }

    .privacy-header .modal-title {
        color: white !important;
        font-weight: 700 !important;
        font-size: 1.1rem !important;
    }

    .modal-body {
        padding: 20px !important;
    }

    .modal-footer {
        padding: 16px 20px 20px !important;
        border: none !important;
        justify-content: center !important;
    }

    /* Button Primary - Purple Gradient */
    .btn-ios-primary {
        background: linear-gradient(135deg, #667EEA, #764BA2) !important;
        color: white !important;
        border: none !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4) !important;
        transition: all 0.3s ease !important;
    }

    .btn-ios-primary:hover {
        background: linear-gradient(135deg, #764BA2, #667EEA) !important;
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5) !important;
        transform: translateY(-2px) !important;
    }

    .btn-ios-primary:active {
        transform: translateY(0) !important;
        box-shadow: 0 2px 10px rgba(102, 126, 234, 0.4) !important;
    }

    /* Button Secondary - White with shadow */
    .btn-ios-secondary {
        background: white !important;
        color: #667EEA !important;
        border: none !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1) !important;
        transition: all 0.3s ease !important;
    }

    .btn-ios-secondary:hover {
        background: #F8F8FA !important;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15) !important;
        transform: translateY(-2px) !important;
    }

    /* Button Success - Green Gradient */
    .btn-ios-success {
        background: linear-gradient(135deg, #34C759, #00C853) !important;
        color: white !important;
        border: none !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 15px rgba(52, 199, 89, 0.4) !important;
        transition: all 0.3s ease !important;
    }

    .btn-ios-success:hover {
        background: linear-gradient(135deg, #00C853, #34C759) !important;
        box-shadow: 0 6px 20px rgba(52, 199, 89, 0.5) !important;
        transform: translateY(-2px) !important;
    }

    /* Button Danger - Red-Pink Gradient */
    .btn-ios-danger {
        background: linear-gradient(135deg, #FF5252, #FF1744) !important;
        color: white !important;
        border: none !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 15px rgba(255, 82, 82, 0.4) !important;
        transition: all 0.3s ease !important;
    }

    .btn-ios-danger:hover {
        background: linear-gradient(135deg, #FF1744, #FF5252) !important;
        box-shadow: 0 6px 20px rgba(255, 82, 82, 0.5) !important;
        transform: translateY(-2px) !important;
    }

    /* Button Warning - Orange-Yellow Gradient */
    .btn-ios-warning {
        background: linear-gradient(135deg, #FF9500, #FFCC00) !important;
        color: white !important;
        border: none !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 15px rgba(255, 149, 0, 0.4) !important;
        transition: all 0.3s ease !important;
    }

    .btn-ios-warning:hover {
        background: linear-gradient(135deg, #FFCC00, #FF9500) !important;
        box-shadow: 0 6px 20px rgba(255, 149, 0, 0.5) !important;
        transform: translateY(-2px) !important;
    }

    /* iPhone Style SweetAlert Buttons */
    .swal2-popup.iphone-popup .swal2-confirm {
        background: linear-gradient(135deg, #667EEA, #764BA2) !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 14px 24px !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
        color: white !important;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4) !important;
        flex: 1 !important;
        transition: all 0.3s ease !important;
    }

    .swal2-popup.iphone-popup .swal2-confirm:hover {
        background: linear-gradient(135deg, #764BA2, #667EEA) !important;
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5) !important;
        transform: translateY(-2px) !important;
    }

    .swal2-popup.iphone-popup .swal2-cancel {
        background: linear-gradient(135deg, #F8F8FA, #E8E8ED) !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 14px 24px !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
        color: #667EEA !important;
        flex: 1 !important;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08) !important;
        transition: all 0.3s ease !important;
    }

    .swal2-popup.iphone-popup .swal2-cancel:hover {
        background: linear-gradient(135deg, #E8E8ED, #D1D1D6) !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12) !important;
        transform: translateY(-1px) !important;
    }

    /* Language & Mode Switcher */
    .language-switcher {
        display: flex;
        gap: 4px;
        background: white !important;
        padding: 4px;
        border-radius: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .lang-btn {
        padding: 6px 16px;
        border-radius: 16px;
        font-size: 0.8rem;
        font-weight: 600;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
        background: transparent;
        color: var(--text-tertiary);
    }

    .lang-btn.active {
        background: linear-gradient(135deg, #667EEA, #764BA2) !important;
        color: white !important;
        box-shadow: 0 2px 10px rgba(102, 126, 234, 0.4) !important;
    }

    .lang-btn:not(.active):hover {
        background: rgba(102, 126, 234, 0.1);
        color: #667EEA;
    }

    .mode-switcher {
        display: flex;
        gap: 4px;
        background: white !important;
        padding: 4px;
        border-radius: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .mode-btn {
        padding: 6px 14px;
        border-radius: 16px;
        font-size: 0.8rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
        background: transparent;
        color: var(--text-tertiary);
    }

    .mode-btn:hover {
        background: rgba(102, 126, 234, 0.1);
        color: #667EEA;
    }

    .mode-btn.active {
        color: white !important;
    }

    .mode-btn[data-mode="demo"].active {
        background: linear-gradient(135deg, #FF9500, #FFCC00) !important;
        box-shadow: 0 2px 10px rgba(255, 149, 0, 0.4) !important;
    }

    .mode-btn[data-mode="production"].active {
        background: linear-gradient(135deg, #667EEA, #764BA2) !important;
        box-shadow: 0 2px 10px rgba(102, 126, 234, 0.4) !important;
    }

    .mode-btn:not(.active) {
        background: transparent;
        color: var(--text-tertiary);
    }
    </style>

</body>
</html>