
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$thongBao = "";
$mauSac = "";
$size = "";
$giaBan = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

// Lấy ID sản phẩm
$sanPham_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$sanPham_id || $sanPham_id < 1) {
    exit("ID sản phẩm không hợp lệ!");
}

// Lấy thông tin sản phẩm
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM san_pham WHERE id = ?"
);

$cauLenh->execute([$sanPham_id]);

$sanPham = $cauLenh->fetch();

if (!$sanPham) {
    exit("Sản phẩm không tồn tại!");
}

// Danh sách kích thước
$danhSachSize = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

// Xử lý thêm biến thể
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mauSac = trim($_POST['mauSac'] ?? '');
    $size = $_POST['size'] ?? '';
    $giaBan = trim($_POST['giaBan'] ?? '');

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

        $thongBao = "Vui lòng chọn size hợp lệ!";

    } elseif (
        !ctype_digit($giaBan) ||
        $giaBan <= 0 ||
        $giaBan > 100000000
    ) {

        $thongBao = "Giá bán không hợp lệ!";

    } else {

        try {

            // Kiểm tra biến thể đã tồn tại chưa
            $kiemTra = $ketNoi->prepare(
                "SELECT id FROM bien_the
                 WHERE sanPham_id = ?
                 AND mauSac = ?
                 AND size = ?"
            );

            $kiemTra->execute([
                $sanPham_id,
                $mauSac,
                $size
            ]);

            if ($kiemTra->fetch()) {

                $thongBao =
                    "Màu sắc và size này đã tồn tại!";

            } else {

                $ketNoi->beginTransaction();

                // Thêm biến thể
                $cauLenh = $ketNoi->prepare(
                    "INSERT INTO bien_the
                    (
                        sanPham_id,
                        mauSac,
                        size,
                        giaBan,
                        trangThai
                    )
                    VALUES (?, ?, ?, ?, 1)"
                );

                $cauLenh->execute([
                    $sanPham_id,
                    $mauSac,
                    $size,
                    $giaBan
                ]);

                // Lấy ID biến thể vừa tạo
                $bienThe_id = $ketNoi->lastInsertId();

                // Khởi tạo kho hàng cho biến thể
                $cauLenhKho = $ketNoi->prepare(
                    "INSERT INTO kho_hang
                    (
                        bienThe_id,
                        soLuongTon,
                        giaVon
                    )
                    VALUES (?, 0, 0)"
                );

                $cauLenhKho->execute([$bienThe_id]);

                $ketNoi->commit();

                $_SESSION['thongBaoBienThe'] =
                    "Thêm biến thể thành công!";

                header(
                    "Location: bien_the.php?id="
                    . $sanPham_id
                );

                exit();
            }

        } catch (PDOException $e) {

            if ($ketNoi->inTransaction()) {
                $ketNoi->rollBack();
            }

            $thongBao = "Không thể thêm biến thể!";
        }
    }
}

// Lấy danh sách biến thể
$cauLenh = $ketNoi->prepare(
    "SELECT bt.*,
            COALESCE(kh.soLuongTon, 0) AS soLuongTon
     FROM bien_the bt
     LEFT JOIN kho_hang kh
         ON bt.id = kh.bienThe_id
     WHERE bt.sanPham_id = ?
     ORDER BY bt.id DESC"
);

$cauLenh->execute([$sanPham_id]);

$danhSachBienThe = $cauLenh->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý biến thể - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>

        body {
            background: #f1f5f9;
        }

        .khung-noi-dung {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .anh-san-pham {
            width: 120px;
            height: 120px;
            object-fit: contain;
            border-radius: 10px;
            border: 1px solid #ddd;
        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark">

    <div class="container-fluid px-4">

        <a href="index.php"
           class="navbar-brand fw-bold">

            BADMINTON - QUẢN TRỊ

        </a>

        <a href="san_pham.php"
           class="btn btn-outline-light">

            Quay về sản phẩm

        </a>

    </div>

</nav>

<div class="container-fluid px-4 mt-4">

    <!-- Thông tin sản phẩm -->
    <div class="khung-noi-dung mb-4">

        <h2 class="fw-bold mb-4">
            Quản lý biến thể sản phẩm
        </h2>

        <div class="d-flex align-items-center gap-4">

            <?php if (!empty($sanPham['hinhAnh'])): ?>

                <img
                    src="../hinh_anh/san_pham/<?= rawurlencode(basename($sanPham['hinhAnh'])) ?>"
                    class="anh-san-pham"
                    alt="Ảnh sản phẩm">

            <?php endif; ?>

            <div>

                <h4>
                    <?= htmlspecialchars($sanPham['tenSP']) ?>
                </h4>

                <p class="text-muted mb-1">

                    ID sản phẩm:
                    <?= (int)$sanPham['id'] ?>

                </p>

                <p class="mb-0">

                    Tổng số biến thể:
                    <strong>
                        <?= count($danhSachBienThe) ?>
                    </strong>

                </p>

            </div>

        </div>

    </div>

    <!-- Form thêm biến thể -->
    <div class="khung-noi-dung mb-4">

        <h4 class="fw-bold mb-3">
            Thêm biến thể mới
        </h4>

        <?php if ($thongBao !== ""): ?>

            <div class="alert alert-danger">

                <?= htmlspecialchars($thongBao) ?>

            </div>

        <?php endif; ?>

        <?php if (isset($_SESSION['thongBaoBienThe'])): ?>

            <div class="alert alert-success">

                <?= htmlspecialchars($_SESSION['thongBaoBienThe']) ?>

            </div>

            <?php unset($_SESSION['thongBaoBienThe']); ?>

        <?php endif; ?>

        <form method="POST" class="row g-3">

            <input type="hidden"
                   name="maBaoMat"
                   value="<?= htmlspecialchars($_SESSION['maBaoMat']) ?>">

            <div class="col-md-4">

                <label class="form-label">
                    Màu sắc
                </label>

                <input type="text"
                       name="mauSac"
                       class="form-control"
                       maxlength="50"
                       placeholder="Ví dụ: Trắng xanh"
                       value="<?= htmlspecialchars($mauSac) ?>"
                       required>

            </div>

            <div class="col-md-3">

                <label class="form-label">
                    Kích thước
                </label>

                <select name="size"
                        class="form-select"
                        required>

                    <option value="">
                        -- Chọn size --
                    </option>

                    <?php foreach ($danhSachSize as $kichThuoc): ?>

                        <option
                            value="<?= $kichThuoc ?>"
                            <?= $size === $kichThuoc ? 'selected' : '' ?>>

                            <?= $kichThuoc ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-3">

                <label class="form-label">
                    Giá bán (VNĐ)
                </label>

                <input type="number"
                       name="giaBan"
                       class="form-control"
                       min="1"
                       max="100000000"
                       step="1"
                       placeholder="250000"
                       value="<?= htmlspecialchars($giaBan) ?>"
                       required>

            </div>

            <div class="col-md-2 d-flex align-items-end">

                <button type="submit"
                        class="btn btn-success w-100">

                    + Thêm biến thể

                </button>

            </div>

        </form>

    </div>


   
<!-- Danh sách biến thể -->
<div class="khung-noi-dung">

    <h4 class="fw-bold mb-3">
        Danh sách biến thể
    </h4>

    <div class="table-responsive">

        <table class="table table-bordered table-hover align-middle">

            <thead class="table-dark">

                <tr>
                    <th>ID</th>
                    <th>Màu sắc</th>
                    <th>Size</th>
                    <th>Giá bán</th>
                    <th>Số lượng tồn</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($danhSachBienThe as $bienThe): ?>

                    <tr>

                        <td>
                            <?= (int)$bienThe['id'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($bienThe['mauSac']) ?>
                        </td>

                        <td>

                            <span class="badge bg-primary">

                                <?= htmlspecialchars($bienThe['size']) ?>

                            </span>

                        </td>

                        <td class="text-danger fw-bold">

                            <?= number_format(
                                $bienThe['giaBan'],
                                0,
                                ',',
                                '.'
                            ) ?> đ

                        </td>

                        <td>
                            <?= (int)$bienThe['soLuongTon'] ?>
                        </td>

                        <td>

                            <?php if ($bienThe['trangThai'] == 1): ?>

                                <span class="badge bg-success">
                                    Hoạt động
                                </span>

                            <?php else: ?>

                                <span class="badge bg-secondary">
                                    Ngừng hoạt động
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <a href="sua_bien_the.php?id=<?= (int)$bienThe['id'] ?>"
                               class="btn btn-warning btn-sm">

                                Sửa

                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($danhSachBienThe)): ?>

                    <tr>

                        <td colspan="7"
                            class="text-center text-muted py-4">

                            Sản phẩm chưa có biến thể!

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</div>

</body>
</html>
