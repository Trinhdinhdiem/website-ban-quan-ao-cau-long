
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

// Nhận dữ liệu tìm kiếm và lọc
$tuKhoa = trim($_GET['tuKhoa'] ?? '');

$danhMuc_id = (int)($_GET['danhMuc_id'] ?? 0);

$thuongHieu_id = (int)($_GET['thuongHieu_id'] ?? 0);

// Lấy danh sách danh mục
$danhSachDanhMuc = $ketNoi->query(
    "SELECT * FROM danh_muc
     ORDER BY thuTuHienThi ASC, id ASC"
)->fetchAll();

// Lấy danh sách thương hiệu
$danhSachThuongHieu = $ketNoi->query(
    "SELECT * FROM thuong_hieu
     ORDER BY tenThuongHieu ASC"
)->fetchAll();

// Truy vấn danh sách sản phẩm
$sql = "SELECT sp.*,
               dm.tenDanhMuc,
               th.tenThuongHieu
        FROM san_pham sp
        LEFT JOIN danh_muc dm
            ON sp.danhMuc_id = dm.id
        LEFT JOIN thuong_hieu th
            ON sp.thuongHieu_id = th.id
        WHERE sp.tenSP LIKE ?";

$thamSo = ["%$tuKhoa%"];

// Lọc theo danh mục
if ($danhMuc_id > 0) {

    $sql .= " AND sp.danhMuc_id = ?";

    $thamSo[] = $danhMuc_id;
}

// Lọc theo thương hiệu
if ($thuongHieu_id > 0) {

    $sql .= " AND sp.thuongHieu_id = ?";

    $thamSo[] = $thuongHieu_id;
}

$sql .= " ORDER BY sp.id DESC";

$cauLenh = $ketNoi->prepare($sql);

$cauLenh->execute($thamSo);

$danhSachSanPham = $cauLenh->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý sản phẩm - Badminton Shop</title>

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
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }

        .chua-co-anh {
            width: 80px;
            height: 80px;
            background: #e9ecef;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: #6c757d;
        }
    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark">

    <div class="container-fluid px-4">

        <a class="navbar-brand fw-bold" href="index.php">
            BADMINTON - QUẢN TRỊ
        </a>

        <a href="index.php"
           class="btn btn-outline-light">
            Quay về tổng quan
        </a>

    </div>

</nav>

<div class="container-fluid px-4 mt-4">

    <div class="khung-noi-dung">

        <div class="d-flex justify-content-between align-items-center mb-4">

    <h2 class="fw-bold mb-0">
        Quản lý sản phẩm
    </h2>

    <a href="them_san_pham.php"
       class="btn btn-success">
        + Thêm sản phẩm
    </a>

</div>

<?php if (isset($_SESSION['thongBaoSanPham'])): ?>

    <div class="alert alert-success">

        <?= htmlspecialchars($_SESSION['thongBaoSanPham']) ?>

    </div>

    <?php unset($_SESSION['thongBaoSanPham']); ?>

<?php endif; ?>
        <!-- Form tìm kiếm và lọc -->
        <form method="GET" class="row g-3 mb-4">

            <div class="col-md-4">

                <label class="form-label">
                    Tên sản phẩm
                </label>

                <input type="text"
                       name="tuKhoa"
                       class="form-control"
                       placeholder="Nhập tên sản phẩm..."
                       value="<?= htmlspecialchars($tuKhoa) ?>">

            </div>

            <div class="col-md-3">

                <label class="form-label">
                    Danh mục
                </label>

                <select name="danhMuc_id"
                        class="form-select">

                    <option value="0">
                        Tất cả danh mục
                    </option>

                    <?php foreach ($danhSachDanhMuc as $danhMuc): ?>

                        <option value="<?= (int)$danhMuc['id'] ?>"
                            <?= $danhMuc_id == $danhMuc['id'] ? 'selected' : '' ?>>

                            <?= htmlspecialchars($danhMuc['tenDanhMuc']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-3">

                <label class="form-label">
                    Thương hiệu
                </label>

                <select name="thuongHieu_id"
                        class="form-select">

                    <option value="0">
                        Tất cả thương hiệu
                    </option>

                    <?php foreach ($danhSachThuongHieu as $thuongHieu): ?>

                        <option value="<?= (int)$thuongHieu['id'] ?>"
                            <?= $thuongHieu_id == $thuongHieu['id'] ? 'selected' : '' ?>>

                            <?= htmlspecialchars($thuongHieu['tenThuongHieu']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">

                <button type="submit"
                        class="btn btn-primary">
                    Lọc
                </button>

                <a href="san_pham.php"
                   class="btn btn-secondary">
                    Làm mới
                </a>

            </div>

        </form>

        <p>
            Tổng số sản phẩm tìm thấy:
            <strong><?= count($danhSachSanPham) ?></strong>
        </p>

       
<!-- Bảng sản phẩm -->
<div class="table-responsive">

    <table class="table table-bordered table-hover align-middle">

        <thead class="table-dark">

            <tr>
                <th>ID</th>
                <th>Hình ảnh</th>
                <th>Tên sản phẩm</th>
                <th>Danh mục</th>
                <th>Thương hiệu</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>

        </thead>

        <tbody>

            <?php foreach ($danhSachSanPham as $sanPham): ?>

                <tr>

                    <td>
                        <?= (int)$sanPham['id'] ?>
                    </td>

                    <td>

                        <?php if (!empty($sanPham['hinhAnh'])): ?>

                            <img
                                src="../hinh_anh/san_pham/<?= rawurlencode(basename($sanPham['hinhAnh'])) ?>"
                                class="anh-san-pham"
                                alt="<?= htmlspecialchars($sanPham['tenSP']) ?>">

                        <?php else: ?>

                            <div class="chua-co-anh">
                                Chưa có ảnh
                            </div>

                        <?php endif; ?>

                    </td>

                    <td class="fw-bold">
                        <?= htmlspecialchars($sanPham['tenSP']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($sanPham['tenDanhMuc'] ?? '') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($sanPham['tenThuongHieu'] ?? '') ?>
                    </td>

                    <td>

                        <?php if ($sanPham['trangThai'] == 1): ?>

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

    <a href="sua_san_pham.php?id=<?= (int)$sanPham['id'] ?>"
       class="btn btn-warning btn-sm">
        Sửa
    </a>

    <a href="bien_the.php?id=<?= (int)$sanPham['id'] ?>"
       class="btn btn-primary btn-sm">
        Biến thể
    </a>

</td>

                </tr>

            <?php endforeach; ?>

            <?php if (empty($danhSachSanPham)): ?>

                <tr>

                    <td colspan="7"
                        class="text-center text-muted py-4">

                        Không tìm thấy sản phẩm!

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
