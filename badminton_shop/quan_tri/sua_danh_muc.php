
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$thongBao = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

// Lấy ID danh mục cần sửa
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit("ID danh mục không hợp lệ!");
}

// Lấy thông tin danh mục
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM danh_muc WHERE id = ?"
);

$cauLenh->execute([$id]);

$danhMuc = $cauLenh->fetch();

if (!$danhMuc) {
    exit("Danh mục không tồn tại!");
}

$tenDanhMuc = $danhMuc['tenDanhMuc'];
$moTa = $danhMuc['moTa'] ?? '';
$thuTuHienThi = $danhMuc['thuTuHienThi'];
$trangThai = $danhMuc['trangThai'];

// Xử lý khi nhấn nút cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tenDanhMuc = trim($_POST['tenDanhMuc'] ?? '');
    $moTa = trim($_POST['moTa'] ?? '');

    $thuTuHienThi = filter_var(
        $_POST['thuTuHienThi'] ?? '',
        FILTER_VALIDATE_INT
    );

    $trangThai = $_POST['trangThai'] ?? '';

    if (!hash_equals(
        $_SESSION['maBaoMat'],
        $_POST['maBaoMat'] ?? ''
    )) {

        $thongBao = "Yêu cầu không hợp lệ!";

    } elseif ($tenDanhMuc === "") {

        $thongBao = "Vui lòng nhập tên danh mục!";

    } elseif (mb_strlen($tenDanhMuc) > 100) {

        $thongBao = "Tên danh mục không được quá 100 ký tự!";

    } elseif (
        $thuTuHienThi === false ||
        $thuTuHienThi < 0
    ) {

        $thongBao = "Thứ tự hiển thị không hợp lệ!";

    } elseif (!in_array($trangThai, ['0', '1'], true)) {

        $thongBao = "Trạng thái không hợp lệ!";

    } else {

        // Kiểm tra trùng tên với danh mục khác
        $kiemTra = $ketNoi->prepare(
            "SELECT id FROM danh_muc
             WHERE tenDanhMuc = ?
             AND id != ?"
        );

        $kiemTra->execute([$tenDanhMuc, $id]);

        if ($kiemTra->fetch()) {

            $thongBao = "Tên danh mục đã tồn tại!";

        } else {

            try {

                // Cập nhật thông tin danh mục
                $cauLenh = $ketNoi->prepare(
                    "UPDATE danh_muc
                     SET tenDanhMuc = ?,
                         moTa = ?,
                         thuTuHienThi = ?,
                         trangThai = ?
                     WHERE id = ?"
                );

                $cauLenh->execute([
                    $tenDanhMuc,
                    $moTa,
                    $thuTuHienThi,
                    $trangThai,
                    $id
                ]);

                $_SESSION['thongBaoDanhMuc'] =
                    "Cập nhật danh mục thành công!";

                header("Location: danh_muc.php");
                exit();

            } catch (PDOException $e) {

                $thongBao = "Không thể cập nhật danh mục!";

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

    <title>Sửa danh mục - Badminton Shop</title>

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

        <a href="danh_muc.php"
           class="btn btn-outline-light">
            Quay về danh mục
        </a>

    </div>
</nav>

<div class="container">

    <div class="khung-noi-dung">

        <h2 class="fw-bold mb-4">
            Sửa danh mục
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
                    ID danh mục
                </label>

                <input type="text"
                       class="form-control"
                       value="<?= $id ?>"
                       readonly>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Tên danh mục
                </label>

                <input type="text"
                       name="tenDanhMuc"
                       class="form-control"
                       maxlength="100"
                       value="<?= htmlspecialchars($tenDanhMuc) ?>"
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

            <div class="mb-3">

                <label class="form-label">
                    Thứ tự hiển thị
                </label>

                <input type="number"
                       name="thuTuHienThi"
                       class="form-control"
                       min="0"
                       value="<?= htmlspecialchars((string)$thuTuHienThi) ?>"
                       required>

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
                Cập nhật danh mục
            </button>

            <a href="danh_muc.php"
               class="btn btn-secondary">
                Hủy bỏ
            </a>

        </form>

    </div>

</div>

</body>
</html>
