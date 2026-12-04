
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$thongBao = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

// Lấy ID nhà cung cấp
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit("ID nhà cung cấp không hợp lệ!");
}

// Lấy thông tin nhà cung cấp
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM nha_cung_cap WHERE id = ?"
);

$cauLenh->execute([$id]);

$nhaCungCap = $cauLenh->fetch();

if (!$nhaCungCap) {
    exit("Nhà cung cấp không tồn tại!");
}

$tenNhaCungCap = $nhaCungCap['tenNhaCungCap'];
$sdt = $nhaCungCap['sdt'] ?? '';
$email = $nhaCungCap['email'] ?? '';
$diaChi = $nhaCungCap['diaChi'] ?? '';
$trangThai = (string)$nhaCungCap['trangThai'];

// Xử lý cập nhật nhà cung cấp
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tenNhaCungCap = trim($_POST['tenNhaCungCap'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $diaChi = trim($_POST['diaChi'] ?? '');
    $trangThai = $_POST['trangThai'] ?? '';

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

    } elseif (!in_array($trangThai, ['0', '1'], true)) {

        $thongBao = "Trạng thái không hợp lệ!";

    } else {

        try {

            $cauLenh = $ketNoi->prepare(
                "UPDATE nha_cung_cap
                 SET tenNhaCungCap = ?,
                     sdt = ?,
                     email = ?,
                     diaChi = ?,
                     trangThai = ?
                 WHERE id = ?"
            );

            $cauLenh->execute([
                $tenNhaCungCap,
                $sdt,
                $email,
                $diaChi,
                $trangThai,
                $id
            ]);

            $_SESSION['thongBaoNhaCungCap'] =
                "Cập nhật nhà cung cấp thành công!";

            header("Location: nha_cung_cap.php");

            exit();

        } catch (PDOException $e) {

            $thongBao = "Không thể cập nhật nhà cung cấp!";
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

    <title>Sửa nhà cung cấp - Badminton Shop</title>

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
            Sửa nhà cung cấp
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
                    ID nhà cung cấp
                </label>

                <input type="text"
                       class="form-control"
                       value="<?= $id ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Tên nhà cung cấp
                </label>

                <input type="text"
                       name="tenNhaCungCap"
                       class="form-control"
                       maxlength="150"
                       value="<?= htmlspecialchars($tenNhaCungCap) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Số điện thoại
                </label>

                <input type="tel"
                       name="sdt"
                       class="form-control"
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
                       value="<?= htmlspecialchars($email) ?>">

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Địa chỉ
                </label>

                <textarea name="diaChi"
                          class="form-control"
                          rows="4"
                          required><?= htmlspecialchars($diaChi) ?></textarea>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Trạng thái
                </label>

                <select name="trangThai"
                        class="form-select">

                    <option value="1"
                        <?= $trangThai === '1' ? 'selected' : '' ?>>

                        Đang hợp tác

                    </option>

                    <option value="0"
                        <?= $trangThai === '0' ? 'selected' : '' ?>>

                        Ngừng hợp tác

                    </option>

                </select>

            </div>

            <hr>

            <button type="submit"
                    class="btn btn-primary">

                Cập nhật nhà cung cấp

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
