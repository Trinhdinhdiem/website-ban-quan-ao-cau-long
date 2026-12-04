
<?php
require_once __DIR__ . '/cau_hinh/ket_noi.php';

session_start();

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

$thongBao = "";
$thanhCong = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $hoTen = trim($_POST['hoTen'] ?? '');
    $tenDangNhap = trim($_POST['tenDangNhap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $matKhau = $_POST['matKhau'] ?? '';
    $xacNhanMatKhau = $_POST['xacNhanMatKhau'] ?? '';

    // Kiểm tra dữ liệu
    if (!hash_equals($_SESSION['maBaoMat'], $_POST['maBaoMat'] ?? '')) {
        $thongBao = "Yêu cầu không hợp lệ!";
    } elseif (
        $hoTen === "" ||
        $tenDangNhap === "" ||
        $email === "" ||
        $sdt === "" ||
        $matKhau === ""
    ) {
        $thongBao = "Vui lòng nhập đầy đủ thông tin!";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $thongBao = "Email không hợp lệ!";

    } elseif (!preg_match('/^0[0-9]{9}$/', $sdt)) {
        $thongBao = "Số điện thoại không hợp lệ!";

    } elseif (strlen($matKhau) < 8 || strlen($matKhau) > 72) {
        $thongBao = "Mật khẩu phải từ 8 đến 72 byte!";

    } elseif ($matKhau !== $xacNhanMatKhau) {
        $thongBao = "Mật khẩu xác nhận không khớp!";

    } else {

        // Kiểm tra tên đăng nhập
        $kiemTra = $ketNoi->prepare(
            "SELECT id FROM tai_khoan
             WHERE tenDangNhap = ?"
        );

        $kiemTra->execute([$tenDangNhap]);

        // Kiểm tra email
        $kiemTraEmail = $ketNoi->prepare(
            "SELECT id FROM khach_hang
             WHERE email = ?"
        );

        $kiemTraEmail->execute([$email]);

        if ($kiemTra->fetch()) {
            $thongBao = "Tên đăng nhập đã tồn tại!";

        } elseif ($kiemTraEmail->fetch()) {
            $thongBao = "Email đã được sử dụng!";

        } else {

            try {
                $ketNoi->beginTransaction();

                // Lấy vai trò khách hàng
                $cauLenh = $ketNoi->prepare(
                    "SELECT id FROM vai_tro
                     WHERE tenVaiTro = ?"
                );

                $cauLenh->execute(['KhachHang']);
                $vaiTro = $cauLenh->fetchColumn();

                if (!$vaiTro) {
                    throw new Exception("Thiếu vai trò khách hàng");
                }

                // Băm mật khẩu
                $matKhauMaHoa = password_hash(
                    $matKhau,
                    PASSWORD_DEFAULT
                );

                // Thêm tài khoản
                $themTaiKhoan = $ketNoi->prepare(
                    "INSERT INTO tai_khoan
                    (tenDangNhap, matKhau, vaiTro_id, trangThai)
                    VALUES (?, ?, ?, 1)"
                );

                $themTaiKhoan->execute([
                    $tenDangNhap,
                    $matKhauMaHoa,
                    $vaiTro
                ]);

                $taiKhoanId = $ketNoi->lastInsertId();

                // Thêm thông tin khách hàng
                $themKhachHang = $ketNoi->prepare(
                    "INSERT INTO khach_hang
                    (taiKhoan_id, hoTen, sdt, email, trangThai)
                    VALUES (?, ?, ?, ?, 1)"
                );

                $themKhachHang->execute([
                    $taiKhoanId,
                    $hoTen,
                    $sdt,
                    $email
                ]);

                $ketNoi->commit();

                $thanhCong = true;
                $thongBao = "Đăng ký tài khoản thành công!";

            } catch (Exception $e) {

                if ($ketNoi->inTransaction()) {
                    $ketNoi->rollBack();
                }

                $thongBao = "Đăng ký thất bại. Vui lòng thử lại!";
            }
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

    <title>Đăng ký - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
        }

        .khung-dang-ky {
            max-width: 500px;
            margin: 40px auto;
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

    <div class="khung-dang-ky">

        <h2 class="text-center tieu-de">
            BADMINTON SHOP
        </h2>

        <h4 class="text-center mb-4">
            Đăng ký tài khoản
        </h4>

        <?php if ($thongBao !== ""): ?>

            <div class="alert <?php echo $thanhCong
                ? 'alert-success' : 'alert-danger'; ?>">

                <?php echo htmlspecialchars($thongBao); ?>

            </div>

        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="maBaoMat"
                   value="<?php echo htmlspecialchars($_SESSION['maBaoMat']); ?>">

            <div class="mb-3">
                <label class="form-label">Họ và tên</label>
                <input type="text"
                       name="hoTen"
                       class="form-control"
                       maxlength="100"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Tên đăng nhập</label>
                <input type="text"
                       name="tenDangNhap"
                       class="form-control"
                       maxlength="100"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email"
                       name="email"
                       class="form-control"
                       maxlength="100"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Số điện thoại</label>
                <input type="tel"
                       name="sdt"
                       class="form-control"
                       maxlength="10"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Mật khẩu</label>
                <input type="password"
                       name="matKhau"
                       id="matKhau"
                       class="form-control"
                       minlength="8"
                       maxlength="72"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Xác nhận mật khẩu
                </label>

                <input type="password"
                       name="xacNhanMatKhau"
                       id="xacNhanMatKhau"
                       class="form-control"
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
                Đăng ký
            </button>

            <a href="index.php"
               class="btn btn-outline-secondary w-100 mt-3">
                Quay về trang chủ
            </a>

        </form>

    </div>

</div>

<script>
    function doiHienThiMatKhau() {
        const hien = document.getElementById(
            "hienMatKhau"
        ).checked;

        const kieu = hien ? "text" : "password";

        document.getElementById("matKhau").type = kieu;

        document.getElementById(
            "xacNhanMatKhau"
        ).type = kieu;
    }
</script>

</body>
</html>
