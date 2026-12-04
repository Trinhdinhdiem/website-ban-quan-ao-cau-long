
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/ket_noi.php';

function kiemTraQuyen($danhSachQuyen) {
    global $ketNoi;

    // Kiểm tra đã đăng nhập chưa
    if (!isset($_SESSION['taiKhoan_id'])) {
        header("Location: /badminton_shop/dang_nhap.php");
        exit();
    }

    // Kiểm tra quyền hiện tại trong cơ sở dữ liệu
    $cauLenh = $ketNoi->prepare(
        "SELECT tk.trangThai, vt.tenVaiTro
         FROM tai_khoan tk
         JOIN vai_tro vt ON tk.vaiTro_id = vt.id
         WHERE tk.id = ?"
    );

    $cauLenh->execute([$_SESSION['taiKhoan_id']]);
    $taiKhoan = $cauLenh->fetch();

    // Kiểm tra tài khoản và quyền truy cập
    if (
        !$taiKhoan ||
        $taiKhoan['trangThai'] != 1 ||
        !in_array(
            $taiKhoan['tenVaiTro'],
            $danhSachQuyen,
            true
        )
    ) {
        http_response_code(403);
        exit("Bạn không có quyền truy cập trang này!");
    }

    $_SESSION['vaiTro'] = $taiKhoan['tenVaiTro'];
}
