<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/icons.php';
$is_logged_in = isset($_SESSION['id_pengguna']);
$user_name = $is_logged_in ? $_SESSION['nama_lengkap'] : '';
$user_role = $is_logged_in ? $_SESSION['peran'] : '';
$current_page = basename($_SERVER['PHP_SELF']);

// Ambil nama depan / nama panggilan ringkas agar tidak memanjangkan navbar
$display_name = $user_name;
if (!empty($user_name)) {
    $parts = explode(' ', trim($user_name));
    $display_name = $parts[0];
}

// Deteksi otomatis apakah file pemanggil berada di root atau dalam subfolder
if (!isset($base_path)) {
    $script_dir = str_replace('\\', '/', dirname($_SERVER['PHP_SELF']));
    $script_folder = basename($script_dir);
    if (in_array($script_folder, ['pages', 'auth', 'actions', 'includes', 'admin'])) {
        $base_path = '../';
    } else {
        $base_path = './';
    }
}
?>
<header class="site-header">
    <div class="header-inner">
        <a href="<?php echo $base_path; ?>index.php" class="brand-logo">
            <span class="brand-icon"><?php echo icon('search', '', 18); ?></span>
            <span class="brand-text">Lost<span class="brand-accent">&amp;</span>Found</span>
        </a>

        <button type="button" class="mobile-toggle" aria-label="Toggle Menu" onclick="document.querySelector('.site-header').classList.toggle('nav-open')">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <nav class="nav-menu">
            <a href="<?php echo $base_path; ?>index.php" class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Beranda</a>
            <a href="<?php echo $base_path; ?>pages/barang_hilang.php" class="nav-link <?php echo ($current_page == 'barang_hilang.php') ? 'active' : ''; ?>">Barang Hilang</a>
            <a href="<?php echo $base_path; ?>pages/barang_ditemukan.php" class="nav-link <?php echo ($current_page == 'barang_ditemukan.php') ? 'active' : ''; ?>">Barang Temuan</a>
            <a href="<?php echo $base_path; ?>pages/report.php" class="btn-lapor-nav <?php echo ($current_page == 'report.php') ? 'active' : ''; ?>">
                <?php echo icon('plus', '', 14); ?> Lapor Barang
            </a>
        </nav>

        <div class="auth-nav">
            <?php if ($is_logged_in): ?>
                <div class="user-dropdown">
                    <button type="button" class="user-dropdown-btn" onclick="this.parentElement.classList.toggle('active')" aria-haspopup="true">
                        <span class="user-avatar-dot"></span>
                        <span class="user-name-text"><?php echo htmlspecialchars($display_name); ?></span>
                        <span class="dropdown-chevron">▾</span>
                    </button>
                    <div class="user-dropdown-menu">
                        <div class="user-dropdown-header">
                            <div class="full-name"><?php echo htmlspecialchars($user_name); ?></div>
                            <span class="role-pill"><?php echo htmlspecialchars($user_role); ?></span>
                        </div>
                        <a href="<?php echo $base_path; ?>pages/my_reports.php" class="dropdown-item <?php echo ($current_page == 'my_reports.php') ? 'active' : ''; ?>">
                            <?php echo icon('clipboard', '', 15); ?> Aktivitas Saya
                        </a>
                        <?php if ($user_role === 'Admin'): ?>
                            <a href="<?php echo $base_path; ?>admin/index.php" class="dropdown-item" style="color: #9A5B13; font-weight: 700;">
                                <?php echo icon('shield', '', 15); ?> Panel Admin
                            </a>
                        <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <a href="<?php echo $base_path; ?>auth/logout.php" class="dropdown-item text-danger">
                            <?php echo icon('logout', '', 15); ?> Logout
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?php echo $base_path; ?>auth/login.php" class="btn-nav btn-login">Masuk</a>
                <a href="<?php echo $base_path; ?>auth/register.php" class="btn-nav btn-register">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<div class="mobile-backdrop" onclick="document.querySelectorAll('.site-header, .site-header-admin').forEach(h => h.classList.remove('nav-open'))"></div>

<script>
// Tutup dropdown jika klik di luar area profil
document.addEventListener('click', function(e) {
    var dropdown = document.querySelector('.user-dropdown');
    if (dropdown && !dropdown.contains(e.target)) {
        dropdown.classList.remove('active');
    }
});

// Aksesibilitas keyboard: Tutup dropdown & menu mobile saat menekan Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        var dropdown = document.querySelector('.user-dropdown');
        if (dropdown) dropdown.classList.remove('active');
        var header = document.querySelector('.site-header');
        if (header) header.classList.remove('nav-open');
    }
});
</script>
