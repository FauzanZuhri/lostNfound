<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/icons.php';
$admin_name = $_SESSION['nama_lengkap'] ?? 'Admin';
$current_page = basename($_SERVER['PHP_SELF']);

// Ambil jumlah klaim pending untuk badge notifikasi admin
$pending_claims_count = 0;
if (isset($koneksi) && $koneksi) {
    $q_pending = mysqli_query($koneksi, "SELECT COUNT(*) as c FROM klaim_barang WHERE status_klaim = 'Pending'");
    if ($q_pending) {
        $pending_claims_count = intval(mysqli_fetch_assoc($q_pending)['c'] ?? 0);
    }
}
?>
<header class="site-header site-header-admin">
    <div class="header-inner">
        <a href="index.php" class="brand-logo">
            <span class="brand-icon"><?php echo icon('shield', '', 18); ?></span>
            <span class="brand-text">Lost<span class="brand-accent">&amp;</span>Found</span>
            <span class="admin-badge" style="margin-left: 6px; font-size: 11px;">Admin Portal</span>
        </a>

        <button type="button" class="mobile-toggle" aria-label="Toggle Menu Admin" onclick="document.querySelector('.site-header-admin').classList.toggle('nav-open')">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <nav class="nav-menu admin-nav-menu">
            <a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <?php echo icon('dashboard', '', 15); ?> Dashboard
            </a>
            <a href="kategori.php" class="<?php echo ($current_page == 'kategori.php') ? 'active' : ''; ?>">
                <?php echo icon('category', '', 15); ?> Kategori
            </a>
            <a href="barang.php" class="<?php echo ($current_page == 'barang.php') ? 'active' : ''; ?>">
                <?php echo icon('package', '', 15); ?> Semua Barang
            </a>
            <a href="klaim.php" class="<?php echo ($current_page == 'klaim.php') ? 'active' : ''; ?>">
                <?php echo icon('scale', '', 15); ?> Kelola Klaim
                <?php if ($pending_claims_count > 0): ?>
                    <span class="nav-counter-badge" title="<?php echo $pending_claims_count; ?> klaim menunggu verifikasi"><?php echo $pending_claims_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="pengguna.php" class="<?php echo ($current_page == 'pengguna.php') ? 'active' : ''; ?>">
                <?php echo icon('users', '', 15); ?> Pengguna
            </a>
        </nav>

        <div class="auth-nav">
            <div class="admin-user-pill" title="Sedang bertugas sebagai Administrator">
                <span class="user-avatar-dot"></span>
                <span class="admin-user-name"><?php echo htmlspecialchars($admin_name); ?></span>
            </div>
            <a href="../index.php" class="btn-nav btn-preview-web" target="_blank" title="Buka Tampilan Siswa / Publik di Tab Baru">
                <?php echo icon('external', '', 14); ?> Lihat Web Publik
            </a>
            <a href="../auth/logout.php" class="btn-nav btn-logout">
                <?php echo icon('logout', '', 14); ?> Keluar
            </a>
        </div>
    </div>
</header>
<div class="mobile-backdrop" onclick="document.querySelectorAll('.site-header, .site-header-admin').forEach(h => h.classList.remove('nav-open'))"></div>

<script>
// Tutup menu admin saat tombol Escape ditekan
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        var header = document.querySelector('.site-header-admin');
        if (header) header.classList.remove('nav-open');
    }
});
</script>
