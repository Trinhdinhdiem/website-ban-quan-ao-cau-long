<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/ket_noi.php';

function kiemTraQuyen($danhSachQuyen) {

    global $ketNoi;

    // Kiểm tra đăng nhập
    if (!isset($_SESSION['taiKhoan_id'])) {

        header("Location: /badminton_shop/dang_nhap.php");
        exit();
    }

    // Lấy thông tin tài khoản hiện tại
    $cauLenh = $ketNoi->prepare("
        SELECT
            tk.trangThai,
            tk.phienBanDangNhap,
            vt.tenVaiTro
        FROM tai_khoan tk
        JOIN vai_tro vt ON tk.vaiTro_id = vt.id
        WHERE tk.id = ?
    ");

    $cauLenh->execute([
        $_SESSION['taiKhoan_id']
    ]);

    $taiKhoan = $cauLenh->fetch();

    // Kiểm tra tài khoản và phiên đăng nhập
    if (
        !$taiKhoan ||
        (int)$taiKhoan['trangThai'] !== 1 ||
        !isset($_SESSION['phienBanDangNhap']) ||
        (int)$_SESSION['phienBanDangNhap'] !==
        (int)$taiKhoan['phienBanDangNhap']
    ) {

        $_SESSION = [];

        session_destroy();

        header("Location: /badminton_shop/dang_nhap.php");
        exit();
    }

    // Kiểm tra quyền truy cập
    if (
        !in_array(
            $taiKhoan['tenVaiTro'],
            $danhSachQuyen,
            true
        )
    ) {

        http_response_code(403);

        exit("Bạn không có quyền truy cập trang này!");
    }

    // Đồng bộ vai trò
    $_SESSION['vaiTro'] = $taiKhoan['tenVaiTro'];
}
// Kiểm tra phiên đăng nhập trên trang công khai
function kiemTraPhienDangNhap() {

    global $ketNoi;

    // Khách chưa đăng nhập vẫn được xem sản phẩm
    if (!isset($_SESSION['taiKhoan_id'])) {
        return false;
    }

    $cauLenh = $ketNoi->prepare("
        SELECT
            tk.trangThai,
            tk.phienBanDangNhap,
            tk.tenDangNhap,
            vt.tenVaiTro
        FROM tai_khoan tk
        JOIN vai_tro vt ON tk.vaiTro_id = vt.id
        WHERE tk.id = ?
    ");

    $cauLenh->execute([
        $_SESSION['taiKhoan_id']
    ]);

    $taiKhoan = $cauLenh->fetch();

    if (
        !$taiKhoan ||
        (int)$taiKhoan['trangThai'] !== 1 ||
        !isset($_SESSION['phienBanDangNhap']) ||
        (int)$_SESSION['phienBanDangNhap'] !==
        (int)$taiKhoan['phienBanDangNhap']
    ) {

        $_SESSION = [];

        session_regenerate_id(true);

        return false;
    }

    $_SESSION['vaiTro'] = $taiKhoan['tenVaiTro'];

    $_SESSION['tenDangNhap'] = $taiKhoan['tenDangNhap'];

    return true;
}