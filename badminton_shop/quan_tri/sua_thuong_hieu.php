
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$thongBao = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

// Lấy ID thương hiệu cần sửa
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit("ID thương hiệu không hợp lệ!");
}

// Lấy thông tin thương hiệu
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM thuong_hieu WHERE id = ?"
);

$cauLenh->execute([$id]);

$thuongHieu = $cauLenh->fetch();

if (!$thuongHieu) {
    exit("Thương hiệu không tồn tại!");
}

$tenThuongHieu = $thuongHieu['tenThuongHieu'];
$moTa = $thuongHieu['moTa'] ?? '';
$trangThai = $thuongHieu['trangThai'];

// Xử lý khi nhấn nút cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tenThuongHieu = trim($_POST['tenThuongHieu'] ?? '');
    $moTa = trim($_POST['moTa'] ?? '');
    $trangThai = $_POST['trangThai'] ?? '';

    if (!hash_equals(
        $_SESSION['maBaoMat'],
        $_POST['maBaoMat'] ?? ''
    )) {

        $thongBao = "Yêu cầu không hợp lệ!";

    } elseif ($tenThuongHieu === "") {

        $thongBao = "Vui lòng nhập tên thương hiệu!";

    } elseif (mb_strlen($tenThuongHieu) > 100) {

        $thongBao = "Tên thương hiệu không được quá 100 ký tự!";

    } elseif (!in_array($trangThai, ['0', '1'], true)) {

        $thongBao = "Trạng thái không hợp lệ!";

    } else {

        // Kiểm tra trùng tên với thương hiệu khác
        $kiemTra = $ketNoi->prepare(
            "SELECT id FROM thuong_hieu
             WHERE tenThuongHieu = ?
             AND id != ?"
        );

        $kiemTra->execute([$tenThuongHieu, $id]);

        if ($kiemTra->fetch()) {

            $thongBao = "Tên thương hiệu đã tồn tại!";

        } else {

            try {

                // Cập nhật thương hiệu
                $cauLenh = $ketNoi->prepare(
                    "UPDATE thuong_hieu
                     SET tenThuongHieu = ?,
                         moTa = ?,
                         trangThai = ?
                     WHERE id = ?"
                );

                $cauLenh->execute([
                    $tenThuongHieu,
                    $moTa,
                    $trangThai,
                    $id
                ]);

                $_SESSION['thongBaoThuongHieu'] =
                    "Cập nhật thương hiệu thành công!";

                header("Location: thuong_hieu.php");
                exit();

            } catch (PDOException $e) {

                $thongBao = "Không thể cập nhật thương hiệu!";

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

    <title>Sửa thương hiệu - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
        }

        .khung-noi-dung {
            max-width: 750px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">

        <a class="navbar-brand fw-bold" href="index.php">
            BADMINTON - QUẢN TRỊ
        </a>

        <a href="thuong_hieu.php"
           class="btn btn-outline-light">
            Quay về thương hiệu
        </a>

    </div>
</nav>

<div class="container">

    <div class="khung-noi-dung">

        <h2 class="fw-bold mb-4">
            Sửa thương hiệu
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
                    ID thương hiệu
                </label>

                <input type="text"
                       class="form-control"
                       value="<?= $id ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Tên thương hiệu
                </label>

                <input type="text"
                       name="tenThuongHieu"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($tenThuongHieu) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Mô tả
                </label>

                <textarea name="moTa"
                          class="form-control"
                          rows="4"><?= htmlspecialchars($moTa) ?></textarea>

            </div>

            <div class="mb-4">

                <label class="form-label">
                    Trạng thái
                </label>

                <select name="trangThai"
                        class="form-select">

                    <option value="1"
                        <?= $trangThai == 1 ? 'selected' : '' ?>>
                        Hoạt động
                    </option>

                    <option value="0"
                        <?= $trangThai == 0 ? 'selected' : '' ?>>
                        Ngừng hoạt động
                    </option>

                </select>

            </div>

            <button type="submit"
                    class="btn btn-primary">
                Cập nhật thương hiệu
            </button>

            <a href="thuong_hieu.php"
               class="btn btn-secondary">
                Hủy bỏ
            </a>

        </form>

    </div>

</div>

</body>
</html>
