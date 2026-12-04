
<?php
session_start();

require_once __DIR__ . '/cau_hinh/ket_noi.php';

$thongBao = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $tenDangNhap = trim($_POST['tenDangNhap'] ?? '');
    $matKhau = $_POST['matKhau'] ?? '';

    if (!hash_equals(
        $_SESSION['maBaoMat'],
        $_POST['maBaoMat'] ?? ''
    )) {
        $thongBao = "Yêu cầu không hợp lệ!";

    } elseif ($tenDangNhap === "" || $matKhau === "") {

        $thongBao = "Vui lòng nhập đầy đủ thông tin!";

    } else {

        // Tìm tài khoản và vai trò
        $cauLenh = $ketNoi->prepare(
            "SELECT tk.*, vt.tenVaiTro
             FROM tai_khoan tk
             INNER JOIN vai_tro vt
             ON tk.vaiTro_id = vt.id
             WHERE tk.tenDangNhap = ?"
        );

        $cauLenh->execute([$tenDangNhap]);

        $taiKhoan = $cauLenh->fetch();

        // Kiểm tra mật khẩu
        if (!$taiKhoan || !password_verify(
            $matKhau,
            $taiKhoan['matKhau']
        )) {

            $thongBao = "Sai tên đăng nhập hoặc mật khẩu!";

        } elseif ($taiKhoan['trangThai'] != 1) {

            $thongBao = "Tài khoản đã bị khóa!";

        } else {

            // Tạo lại mã phiên đăng nhập
            session_regenerate_id(true);

            // Lưu thông tin đăng nhập
            $_SESSION['taiKhoan_id'] = $taiKhoan['id'];
            $_SESSION['tenDangNhap'] = $taiKhoan['tenDangNhap'];
            $_SESSION['vaiTro'] = $taiKhoan['tenVaiTro'];

            // Chuyển về trang chủ
           if (
    $_SESSION['vaiTro'] === 'Admin' ||
    $_SESSION['vaiTro'] === 'NhanVien'
) {
    header("Location: quan_tri/index.php");
} else {
    header("Location: index.php");
}

exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Đăng nhập - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
        }

        .khung-dang-nhap {
            max-width: 450px;
            margin: 80px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .tieu-de {
            color: #198754;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="khung-dang-nhap">

        <h2 class="text-center tieu-de">
            BADMINTON SHOP
        </h2>

        <h4 class="text-center mb-4">
            Đăng nhập tài khoản
        </h4>

        <?php if ($thongBao !== ""): ?>

            <div class="alert alert-danger">
                <?php echo htmlspecialchars($thongBao); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="maBaoMat"
                value="<?php echo htmlspecialchars($_SESSION['maBaoMat']); ?>">

            <div class="mb-3">
                <label class="form-label">
                    Tên đăng nhập
                </label>

                <input type="text"
                       name="tenDangNhap"
                       class="form-control"
                       placeholder="Nhập tên đăng nhập"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Mật khẩu
                </label>

                <input type="password"
                       name="matKhau"
                       id="matKhau"
                       class="form-control"
                       placeholder="Nhập mật khẩu"
                       required>
            </div>

            <div class="form-check mb-3">

                <input type="checkbox"
                       class="form-check-input"
                       id="hienMatKhau"
                       onchange="doiHienThiMatKhau()">

                <label class="form-check-label"
                       for="hienMatKhau">
                    Hiện mật khẩu
                </label>

            </div>

            <button type="submit"
                    class="btn btn-success w-100">
                Đăng nhập
            </button>

            <p class="text-center mt-3">
                Chưa có tài khoản?
                <a href="dang_ky.php">Đăng ký ngay</a>
            </p>

            <a href="index.php"
               class="btn btn-outline-secondary w-100">
                Quay về trang chủ
            </a>

        </form>

    </div>

</div>

<script>
    function doiHienThiMatKhau() {
        const matKhau = document.getElementById("matKhau");

        const hien = document.getElementById(
            "hienMatKhau"
        ).checked;

        matKhau.type = hien ? "text" : "password";
    }
</script>

</body>
</html>
