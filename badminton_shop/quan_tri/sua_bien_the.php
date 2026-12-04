
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$thongBao = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

// Lấy ID biến thể
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit("ID biến thể không hợp lệ!");
}

// Lấy thông tin biến thể và sản phẩm
$cauLenh = $ketNoi->prepare(
    "SELECT bt.*, sp.tenSP, sp.hinhAnh,
            COALESCE(kh.soLuongTon, 0) AS soLuongTon
     FROM bien_the bt
     JOIN san_pham sp
         ON bt.sanPham_id = sp.id
     LEFT JOIN kho_hang kh
         ON bt.id = kh.bienThe_id
     WHERE bt.id = ?"
);

$cauLenh->execute([$id]);

$bienThe = $cauLenh->fetch();

if (!$bienThe) {
    exit("Biến thể không tồn tại!");
}

$sanPham_id = (int)$bienThe['sanPham_id'];
$mauSac = $bienThe['mauSac'];
$size = $bienThe['size'];
$giaBan = number_format($bienThe['giaBan'], 0, '.', '');
$trangThai = (string)$bienThe['trangThai'];

$danhSachSize = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

// Xử lý cập nhật biến thể
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mauSac = trim($_POST['mauSac'] ?? '');
    $size = $_POST['size'] ?? '';
    $giaBan = trim($_POST['giaBan'] ?? '');
    $trangThai = $_POST['trangThai'] ?? '';

    if (!hash_equals(
        $_SESSION['maBaoMat'],
        $_POST['maBaoMat'] ?? ''
    )) {

        $thongBao = "Yêu cầu không hợp lệ!";

    } elseif ($mauSac === "") {

        $thongBao = "Vui lòng nhập màu sắc!";

    } elseif (mb_strlen($mauSac) > 50) {

        $thongBao = "Màu sắc không được quá 50 ký tự!";

    } elseif (!in_array($size, $danhSachSize, true)) {

        $thongBao = "Kích thước không hợp lệ!";

    } elseif (
        !ctype_digit($giaBan) ||
        $giaBan <= 0 ||
        $giaBan > 100000000
    ) {

        $thongBao = "Giá bán không hợp lệ!";

    } elseif (!in_array($trangThai, ['0', '1'], true)) {

        $thongBao = "Trạng thái không hợp lệ!";

    } else {

        try {

            // Kiểm tra trùng màu sắc và size
            $kiemTra = $ketNoi->prepare(
                "SELECT id FROM bien_the
                 WHERE sanPham_id = ?
                 AND mauSac = ?
                 AND size = ?
                 AND id <> ?"
            );

            $kiemTra->execute([
                $sanPham_id,
                $mauSac,
                $size,
                $id
            ]);

            if ($kiemTra->fetch()) {

                $thongBao =
                    "Màu sắc và size này đã tồn tại!";

            } else {

                // Cập nhật biến thể
                $cauLenh = $ketNoi->prepare(
                    "UPDATE bien_the
                     SET mauSac = ?,
                         size = ?,
                         giaBan = ?,
                         trangThai = ?
                     WHERE id = ?"
                );

                $cauLenh->execute([
                    $mauSac,
                    $size,
                    $giaBan,
                    $trangThai,
                    $id
                ]);

                $_SESSION['thongBaoBienThe'] =
                    "Cập nhật biến thể thành công!";

                header(
                    "Location: bien_the.php?id="
                    . $sanPham_id
                );

                exit();
            }

        } catch (PDOException $e) {

            $thongBao = "Không thể cập nhật biến thể!";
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

    <title>Sửa biến thể - Badminton Shop</title>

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

        .anh-san-pham {
            width: 110px;
            height: 110px;
            object-fit: contain;
            border-radius: 10px;
            border: 1px solid #ddd;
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

        <a href="bien_the.php?id=<?= $sanPham_id ?>"
           class="btn btn-outline-light">

            Quay về biến thể

        </a>

    </div>

</nav>

<div class="container">

    <div class="khung-noi-dung">

        <h2 class="fw-bold mb-4">
            Sửa biến thể sản phẩm
        </h2>

        <div class="d-flex align-items-center gap-3 mb-4">

            <?php if (!empty($bienThe['hinhAnh'])): ?>

                <img
                    src="../hinh_anh/san_pham/<?= rawurlencode(basename($bienThe['hinhAnh'])) ?>"
                    class="anh-san-pham"
                    alt="Ảnh sản phẩm">

            <?php endif; ?>

            <div>

                <h5>
                    <?= htmlspecialchars($bienThe['tenSP']) ?>
                </h5>

                <p class="text-muted mb-1">
                    ID sản phẩm: <?= $sanPham_id ?>
                </p>

                <p class="text-muted mb-0">
                    ID biến thể: <?= $id ?>
                </p>

            </div>

        </div>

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
                    Màu sắc
                </label>

                <input type="text"
                       name="mauSac"
                       class="form-control"
                       maxlength="50"
                       value="<?= htmlspecialchars($mauSac) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Kích thước
                </label>

                <select name="size"
                        class="form-select"
                        required>

                    <?php foreach ($danhSachSize as $kichThuoc): ?>

                        <option value="<?= $kichThuoc ?>"
                            <?= $size === $kichThuoc ? 'selected' : '' ?>>

                            <?= $kichThuoc ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Giá bán (VNĐ)
                </label>

                <input type="number"
                       name="giaBan"
                       class="form-control"
                       min="1"
                       max="100000000"
                       step="1"
                       value="<?= htmlspecialchars($giaBan) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Số lượng tồn kho
                </label>

                <input type="number"
                       class="form-control"
                       value="<?= (int)$bienThe['soLuongTon'] ?>"
                       readonly>

                <small class="text-muted">
                    Số lượng tồn được cập nhật tại chức năng quản lý kho.
                </small>

            </div>

            <div class="mb-3">

                <label class="form-label">
                    Trạng thái
                </label>

                <select name="trangThai"
                        class="form-select">

                    <option value="1"
                        <?= $trangThai === '1' ? 'selected' : '' ?>>

                        Hoạt động

                    </option>

                    <option value="0"
                        <?= $trangThai === '0' ? 'selected' : '' ?>>

                        Ngừng hoạt động

                    </option>

                </select>

            </div>

            <hr>

            <button type="submit"
                    class="btn btn-primary">

                Cập nhật biến thể

            </button>

            <a href="bien_the.php?id=<?= $sanPham_id ?>"
               class="btn btn-secondary">

                Hủy bỏ

            </a>

        </form>

    </div>

</div>

</body>
</html>
