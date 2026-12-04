
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

// Lấy thông tin tìm kiếm
$tuKhoa = trim($_GET['tuKhoa'] ?? '');
$trangThai = $_GET['trangThai'] ?? '';

// Câu lệnh lấy danh sách kho hàng
$sql = "SELECT kh.*,
               bt.mauSac,
               bt.size,
               bt.giaBan,
               sp.tenSP,
               sp.hinhAnh
        FROM kho_hang kh
        JOIN bien_the bt
            ON kh.bienThe_id = bt.id
        JOIN san_pham sp
            ON bt.sanPham_id = sp.id
        WHERE 1 = 1";

$thamSo = [];

// Tìm kiếm sản phẩm
if ($tuKhoa !== '') {

    $sql .= " AND sp.tenSP LIKE ?";
    $thamSo[] = "%$tuKhoa%";

}

// Lọc theo số lượng tồn kho
if ($trangThai === 'hetHang') {

    $sql .= " AND kh.soLuongTon = 0";

} elseif ($trangThai === 'sapHet') {

    $sql .= " AND kh.soLuongTon BETWEEN 1 AND 5";

} elseif ($trangThai === 'conHang') {

    $sql .= " AND kh.soLuongTon > 5";

}

$sql .= " ORDER BY kh.id DESC";

$cauLenh = $ketNoi->prepare($sql);
$cauLenh->execute($thamSo);

$danhSachKho = $cauLenh->fetchAll();

// Thống kê toàn bộ kho hàng
$thongKe = $ketNoi->query(
    "SELECT
        COUNT(*) AS tongBienThe,
        COALESCE(SUM(soLuongTon), 0) AS tongTonKho,
        COALESCE(SUM(
            CASE WHEN soLuongTon = 0
            THEN 1 ELSE 0 END
        ), 0) AS hetHang,
        COALESCE(SUM(
            CASE WHEN soLuongTon BETWEEN 1 AND 5
            THEN 1 ELSE 0 END
        ), 0) AS sapHet
     FROM kho_hang"
)->fetch();
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý kho hàng - Badminton Shop</title>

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

        .the-thong-ke {
            padding: 25px;
            border-radius: 12px;
            color: white;
            height: 100%;
        }

        .anh-san-pham {
            width: 65px;
            height: 65px;
            object-fit: contain;
            border-radius: 8px;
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

        <a href="index.php"
           class="btn btn-outline-light">

            Quay về tổng quan

        </a>

    </div>

</nav>

<div class="container-fluid px-4 mt-4">

    <h2 class="fw-bold mb-4">
        Quản lý kho hàng
    </h2>

    <!-- Thống kê kho hàng -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">

            <div class="the-thong-ke bg-primary">

                <h6>Tổng biến thể trong kho</h6>

                <h2 class="fw-bold">
                    <?= (int)$thongKe['tongBienThe'] ?>
                </h2>

            </div>

        </div>

        <div class="col-md-3">

            <div class="the-thong-ke bg-success">

                <h6>Tổng số lượng tồn kho</h6>

                <h2 class="fw-bold">
                    <?= (int)$thongKe['tongTonKho'] ?>
                </h2>

            </div>

        </div>

        <div class="col-md-3">

            <div class="the-thong-ke bg-warning text-dark">

                <h6>Biến thể sắp hết hàng</h6>

                <h2 class="fw-bold">
                    <?= (int)$thongKe['sapHet'] ?>
                </h2>

            </div>

        </div>

        <div class="col-md-3">

            <div class="the-thong-ke bg-danger">

                <h6>Biến thể hết hàng</h6>

                <h2 class="fw-bold">
                    <?= (int)$thongKe['hetHang'] ?>
                </h2>

            </div>

        </div>

    </div>

    <div class="khung-noi-dung">

        <h4 class="fw-bold mb-4">
            Danh sách tồn kho
        </h4>

        <!-- Form tìm kiếm -->
        <form method="GET" class="row g-3 mb-4">

            <div class="col-md-5">

                <label class="form-label">
                    Tên sản phẩm
                </label>

                <input type="text"
                       name="tuKhoa"
                       class="form-control"
                       placeholder="Nhập tên sản phẩm..."
                       value="<?= htmlspecialchars($tuKhoa) ?>">

            </div>

            <div class="col-md-4">

                <label class="form-label">
                    Tình trạng kho
                </label>

                <select name="trangThai"
                        class="form-select">

                    <option value="">
                        Tất cả
                    </option>

                    <option value="conHang"
                        <?= $trangThai === 'conHang' ? 'selected' : '' ?>>
                        Tồn trên 5
                    </option>

                    <option value="sapHet"
                        <?= $trangThai === 'sapHet' ? 'selected' : '' ?>>
                        Sắp hết hàng
                    </option>

                    <option value="hetHang"
                        <?= $trangThai === 'hetHang' ? 'selected' : '' ?>>
                        Hết hàng
                    </option>

                </select>

            </div>

            <div class="col-md-3 d-flex align-items-end gap-2">

                <button class="btn btn-primary"
                        type="submit">
                    Tìm kiếm
                </button>

                <a href="kho_hang.php"
                   class="btn btn-secondary">
                    Làm mới
                </a>

            </div>

        </form>

        <p>
            Tổng số kết quả:
            <strong><?= count($danhSachKho) ?></strong>
        </p>

        <!-- Bảng kho hàng -->
        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-dark">

                    <tr>
                        <th>ID kho</th>
                        <th>Hình ảnh</th>
                        <th>Tên sản phẩm</th>
                        <th>Màu sắc</th>
                        <th>Size</th>
                        <th>Giá vốn</th>
                        <th>Giá bán</th>
                        <th>Tồn kho</th>
                        <th>Vị trí kho</th>
                        <th>Tình trạng</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($danhSachKho as $kho): ?>

                        <tr>

                            <td>
                                <?= (int)$kho['id'] ?>
                            </td>

                            <td>

                                <?php if (!empty($kho['hinhAnh'])): ?>

                                    <img
                                        src="../hinh_anh/san_pham/<?= rawurlencode(basename($kho['hinhAnh'])) ?>"
                                        class="anh-san-pham"
                                        alt="Ảnh sản phẩm">

                                <?php else: ?>

                                    Chưa có ảnh

                                <?php endif; ?>

                            </td>

                            <td class="fw-bold">
                                <?= htmlspecialchars($kho['tenSP']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($kho['mauSac']) ?>
                            </td>

                            <td>

                                <span class="badge bg-primary">
                                    <?= htmlspecialchars($kho['size']) ?>
                                </span>

                            </td>

                            <td>

                                <?= number_format(
                                    $kho['giaVon'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ

                            </td>

                            <td class="text-danger fw-bold">

                                <?= number_format(
                                    $kho['giaBan'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ

                            </td>

                            <td class="fw-bold">

                                <?= (int)$kho['soLuongTon'] ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $kho['viTriKho'] ?: 'Chưa xác định'
                                ) ?>

                            </td>

                            <td>

                                <?php if ($kho['soLuongTon'] == 0): ?>

                                    <span class="badge bg-danger">
                                        Hết hàng
                                    </span>

                                <?php elseif ($kho['soLuongTon'] <= 5): ?>

                                    <span class="badge bg-warning text-dark">
                                        Sắp hết hàng
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-success">
                                        Còn hàng
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($danhSachKho)): ?>

                        <tr>

                            <td colspan="10"
                                class="text-center text-muted py-4">

                                Không tìm thấy dữ liệu kho hàng!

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
