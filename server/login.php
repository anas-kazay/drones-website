<?php
// Simple hard-coded login for admin editor
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$hardUser = 'admin';
$hardPass = 'admin2020';
$error = '';

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']
        );
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

// If already logged in, redirect back
if (!empty($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $ret = isset($_GET['return']) ? urldecode($_GET['return']) : 'edit_accueil.php';
    header('Location: ' . $ret);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = isset($_POST['username']) ? trim($_POST['username']) : '';
    $pass = isset($_POST['password']) ? $_POST['password'] : '';
    if ($user === $hardUser && $pass === $hardPass) {
        // successful login
        session_regenerate_id(true);
        $_SESSION['logged_in'] = true;
        $ret = isset($_GET['return']) ? urldecode($_GET['return']) : 'edit_accueil.php';
        // avoid sending back to external hosts
        if (strpos($ret, 'http://') === 0 || strpos($ret, 'https://') === 0) {
            $ret = 'edit_accueil.php';
        }
        header('Location: ' . $ret);
        exit;
    } else {
        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.'; // Arabic: wrong credentials
    }
}

?><!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>تسجيل الدخول للمحرر</title>
    <style>
        body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial;background:#f3f4f6;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
        .box{background:#fff;padding:24px;border-radius:8px;box-shadow:0 6px 18px rgba(15,23,42,0.12);width:360px}
        h1{font-size:18px;margin:0 0 12px;color:#0f172a}
        label{display:block;margin-bottom:6px;font-size:13px;color:#374151}
        input[type=text],input[type=password]{width:100%;padding:8px;border:1px solid #e6eef8;border-radius:6px;margin-bottom:12px}
        button{background:#0f172a;color:#fff;padding:10px 12px;border:0;border-radius:6px;cursor:pointer;width:100%}
        .msg{padding:10px;border-radius:6px;margin-bottom:12px}
        .error{background:#fee2e2;border:1px solid #fecaca;color:#991b1b}
    </style>
</head>
<body>
<div class="box">
    <h1>دخول محرر الموقع</h1>
    <?php if ($error): ?>
        <div class="msg error"><?php echo htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" action="?<?php echo isset($_GET['return']) ? 'return=' . urlencode($_GET['return']) : '' ?>">
        <label for="username">اسم المستخدم</label>
        <input id="username" name="username" type="text" autocomplete="username" value="">

        <label for="password">كلمة المرور</label>
        <input id="password" name="password" type="password" autocomplete="current-password" value="">

        <div style="margin-top:6px"><button type="submit">تسجيل الدخول</button></div>
    </form>
</div>
</body>
</html>
