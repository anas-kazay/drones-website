<?php
// Shared header for admin edit pages
// Start session and require authentication for admin pages.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current = basename($_SERVER['PHP_SELF']);
$links = [
    'edit_accueil.php' => 'الرئيسية',
    'edit_apropos.php' => 'من نحن',
    'edit_services.php' => 'الخدمات',
    'edit_blog.php' => 'المدونة',
    'edit_contact.php' => 'اتصل بنا',
    'edit_equipe.php' => 'الفريق',
];

// If user is not authenticated, redirect to login page. We output a small
// JavaScript redirect because these header files are included after some
// HTML has already been emitted in the admin pages.
if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // don't redirect when already on the login page
    if ($current !== 'login.php') {
        $return = urlencode($_SERVER['REQUEST_URI']);
        echo "<script>location.href='login.php?return={$return}';</script>";
        exit;
    }
}
?>
<header class="admin-header">
    <div class="admin-header-inner">
        <div class="admin-left" dir="rtl">

            <?php foreach ($links as $file => $label):
                $active = ($current === $file) ? ' active' : '';
            ?>
                <a class="nav-link<?php echo $active ?>" href="<?php echo $file ?>"><?php echo htmlspecialchars($label) ?></a>
            <?php endforeach; ?>
        </div>

    </div>
</header>
<style>
    .admin-header{background:#0f172a;color:#fff;padding:12px 16px;margin-bottom:20px;border-radius:8px}
    .admin-header-inner{max-width:1200px;margin:0 auto;display:flex;justify-content:center;align-items:center}
    .admin-left{display:flex;align-items:center;gap:8px}
    .admin-right{display:flex;align-items:center}
    .nav-link{color:#e6eef8;text-decoration:none;padding:6px 8px;border-radius:6px;font-weight:600}
    .nav-link:hover{background:rgba(255,255,255,0.04)}
    .nav-link.active{background:rgba(255,255,255,0.08);text-decoration:underline}
</style>
