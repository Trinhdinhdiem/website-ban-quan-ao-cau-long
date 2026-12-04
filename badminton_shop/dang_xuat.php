
<?php
session_start();

// Kiểm tra yêu cầu đăng xuất
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    empty($_SESSION['maBaoMat']) ||
    !hash_equals(
        $_SESSION['maBaoMat'],
        $_POST['maBaoMat'] ?? ''
    )
) {
    header("Location: index.php");
    exit();
}

// Xóa thông tin phiên đăng nhập
$_SESSION = [];

// Xóa cookie phiên đăng nhập
if (ini_get("session.use_cookies")) {
    $thamSo = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $thamSo['path'],
        $thamSo['domain'],
        $thamSo['secure'],
        $thamSo['httponly']
    );
}

// Hủy phiên đăng nhập
session_destroy();

// Chuyển về trang chủ
header("Location: index.php");
exit();
