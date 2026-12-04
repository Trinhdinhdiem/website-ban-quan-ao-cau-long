
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$thongBao = "";
$tenNhaCungCap = "";
$sdt = "";
$email = "";
$diaChi = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tenNhaCungCap = trim($_POST['tenNhaCungCap'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $diaChi = trim($_POST['diaChi'] ?? '');

    if (!hash_equals(
        $_SESSION['maBaoMat'],
        $_POST['maBaoMat'] ?? ''
    )) {

        $thongBao = "Yêu cầu không hợp lệ!";

    } elseif ($tenNhaCungCap === "") {

        $thongBao = "Vui lòng nhập tên nhà cung cấp!";

    } elseif (mb_strlen($tenNhaCungCap) > 150) {

        $thongBao = "Tên nhà cung cấp quá dài!";

    } elseif (!preg_match('/^0[0-9]{9,10}$/', $sdt)) {

        $thongBao = "Số điện thoại không hợp lệ!";

    } elseif (
        $email !== "" &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $thongBao = "Email không hợp lệ!";

    } elseif ($diaChi === "") {

        $thongBao = "Vui lòng nhập địa chỉ!";

    } else {

        try {

            $cauLenh = $ketNoi->prepare(
                "INSERT INTO nha_cung_cap
                (
                    tenNhaCungCap,
                    sdt,
                    email,
                    diaChi,
                    trangThai
                )
                VALUES (?, ?, ?, ?, 1)"
            );

            $cauLenh->execute([
                $tenNhaCungCap,
                $sdt,
                $email,
                $diaChi
            ]);

            $_SESSION['thongBaoNhaCungCap'] =
                "Thêm nhà cung cấp thành công!";

            header("Location: nha_cung_cap.php");
            exit();

        } catch (PDOException $e) {

            $thongBao = "Không thể thêm nhà cung cấp!";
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

    <title>Thêm nhà cung cấp - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>

        body {
            background: #f1f5f9;
        }

        .khung-noi-dung {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a href="index.php"
           class="navbar-brand fw-bold">

            BADMINTON - QUẢN TRỊ

        </a>

        <a href="nha_cung_cap.php"
           class="btn btn-outline-light">

            Quay về danh sách

        </a>

    </div>

</nav>

<div class="container">

    <div class="khung-noi-dung">

        <h2 class="fw-bold mb-4">
            Thêm nhà cung cấp mới
        </h2>

        <?php if ($thongBao !== ""): ?>

            <div class="alert alert-danger">

                <?= htmlspecialchars($thongBao) ?>

            </div>

        <?php endif; ?>

        <form method="POST">

            <input type="hidden"
                   name="maBaoMat"
                   value="<?= htmlspecialchars($_SESSION['maBaoMat']) ?>">

            <div class="mb-3">

                <label class="form-label">
                    Tên nhà cung cấp
                    <span class="text-danger">*</span>
                </label>

                <input type="text"
                       name="tenNhaCungCap"
                       class="form-control"
                       maxlength="150"
                       placeholder="Nhập tên nhà cung cấp"
                       value="<?= htmlspecialchars($tenNhaCungCap) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Số điện thoại
                    <span class="text-danger">*</span>
                </label>

                <input type="tel"
                       name="sdt"
                       class="form-control"
                       placeholder="Nhập số điện thoại"
                       value="<?= htmlspecialchars($sdt) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Email
                </label>

                <input type="email"
                       name="email"
                       class="form-control"
                       placeholder="Nhập email"
                       value="<?= htmlspecialchars($email) ?>">

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Địa chỉ
                    <span class="text-danger">*</span>
                </label>

                <textarea name="diaChi"
                          class="form-control"
                          rows="4"
                          placeholder="Nhập địa chỉ nhà cung cấp"
                          required><?= htmlspecialchars($diaChi) ?></textarea>

            </div>

            <hr>

            <button type="submit"
                    class="btn btn-success">

                Lưu nhà cung cấp

            </button>

            <a href="nha_cung_cap.php"
               class="btn btn-secondary">

                Hủy bỏ

            </a>

        </form>

    </div>

</div>

</body>
</html>
