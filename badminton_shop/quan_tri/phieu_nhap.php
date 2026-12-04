
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$tuKhoa = trim($_GET['tuKhoa'] ?? '');

// Lấy danh sách phiếu nhập
$cauLenh = $ketNoi->prepare(
    "SELECT pn.*,
            ncc.tenNhaCungCap,
            tk.tenDangNhap
     FROM phieu_nhap pn
     JOIN nha_cung_cap ncc
         ON pn.nhaCungCap_id = ncc.id
     JOIN tai_khoan tk
         ON pn.taiKhoan_id = tk.id
     WHERE pn.maPhieuNhap LIKE ?
        OR ncc.tenNhaCungCap LIKE ?
     ORDER BY pn.id DESC"
);

$cauLenh->execute([
    "%$tuKhoa%",
    "%$tuKhoa%"
]);

$danhSachPhieuNhap = $cauLenh->fetchAll();

// Thống kê phiếu nhập
$thongKe = $ketNoi->query(
    "SELECT
        COUNT(*) AS tongPhieuNhap,
        COALESCE(SUM(
            CASE WHEN trangThai = 'ChoXacNhan'
            THEN 1 ELSE 0 END
        ), 0) AS choXacNhan,
        COALESCE(SUM(
            CASE WHEN trangThai = 'DaXacNhan'
            THEN 1 ELSE 0 END
        ), 0) AS daXacNhan,
        COALESCE(SUM(
            CASE WHEN trangThai = 'DaXacNhan'
            THEN tongTien ELSE 0 END
        ), 0) AS tongTienNhap
     FROM phieu_nhap"
)->fetch();
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý phiếu nhập - Badminton Shop</title>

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

    <div class="d-flex justify-content-between
                align-items-center mb-4">

        <h2 class="fw-bold mb-0">
            Quản lý phiếu nhập hàng
        </h2>

        <a href="them_phieu_nhap.php"
           class="btn btn-success">

            + Tạo phiếu nhập

        </a>

    </div>

    <?php if (isset($_SESSION['thongBaoPhieuNhap'])): ?>

        <div class="alert alert-success">

            <?= htmlspecialchars(
                $_SESSION['thongBaoPhieuNhap']
            ) ?>

        </div>

        <?php unset($_SESSION['thongBaoPhieuNhap']); ?>

    <?php endif; ?>

    <!-- Thống kê phiếu nhập -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">

            <div class="the-thong-ke bg-primary">

                <h6>Tổng phiếu nhập</h6>

                <h2 class="fw-bold">

                    <?= (int)$thongKe['tongPhieuNhap'] ?>

                </h2>

            </div>

        </div>

        <div class="col-md-3">

            <div class="the-thong-ke bg-warning text-dark">

                <h6>Chờ xác nhận</h6>

                <h2 class="fw-bold">

                    <?= (int)$thongKe['choXacNhan'] ?>

                </h2>

            </div>

        </div>

        <div class="col-md-3">

            <div class="the-thong-ke bg-success">

                <h6>Đã xác nhận</h6>

                <h2 class="fw-bold">

                    <?= (int)$thongKe['daXacNhan'] ?>

                </h2>

            </div>

        </div>

        <div class="col-md-3">

            <div class="the-thong-ke bg-danger">

                <h6>Tổng tiền nhập hàng</h6>

                <h2 class="fw-bold">

                    <?= number_format(
                        $thongKe['tongTienNhap'],
                        0,
                        ',',
                        '.'
                    ) ?> đ

                </h2>

            </div>

        </div>

    </div>

    <div class="khung-noi-dung">

        <h4 class="fw-bold mb-4">
            Danh sách phiếu nhập
        </h4>

        <!-- Form tìm kiếm -->
        <form method="GET" class="row g-3 mb-4">

            <div class="col-md-8">

                <input type="text"
                       name="tuKhoa"
                       class="form-control"
                       placeholder="Nhập mã phiếu hoặc tên nhà cung cấp..."
                       value="<?= htmlspecialchars($tuKhoa) ?>">

            </div>

            <div class="col-md-4">

                <button type="submit"
                        class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a href="phieu_nhap.php"
                   class="btn btn-secondary">

                    Làm mới

                </a>

            </div>

        </form>

        <p>

            Tổng số kết quả:

            <strong>
                <?= count($danhSachPhieuNhap) ?>
            </strong>

        </p>

        <!-- Bảng phiếu nhập -->
        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-dark">

                    <tr>

                        <th>ID</th>
                        <th>Mã phiếu nhập</th>
                        <th>Nhà cung cấp</th>
                        <th>Người lập phiếu</th>
                        <th>Ngày nhập</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($danhSachPhieuNhap as $phieuNhap): ?>

                        <tr>

                            <td>
                                <?= (int)$phieuNhap['id'] ?>
                            </td>

                            <td class="fw-bold">

                                <?= htmlspecialchars(
                                    $phieuNhap['maPhieuNhap']
                                ) ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $phieuNhap['tenNhaCungCap']
                                ) ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $phieuNhap['tenDangNhap']
                                ) ?>

                            </td>

                            <td>

                                <?= date(
                                    'd/m/Y H:i',
                                    strtotime($phieuNhap['ngayNhap'])
                                ) ?>

                            </td>

                            <td class="text-danger fw-bold">

                                <?= number_format(
                                    $phieuNhap['tongTien'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ

                            </td>

                            <td>

                                <?php if ($phieuNhap['trangThai'] === 'ChoXacNhan'): ?>

                                    <span class="badge bg-warning text-dark">
                                        Chờ xác nhận
                                    </span>

                                <?php elseif ($phieuNhap['trangThai'] === 'DaXacNhan'): ?>

                                    <span class="badge bg-success">
                                        Đã xác nhận
                                    </span>

                                <?php elseif ($phieuNhap['trangThai'] === 'DaHuy'): ?>

                                    <span class="badge bg-danger">
                                        Đã hủy
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">

                                        <?= htmlspecialchars(
                                            $phieuNhap['trangThai']
                                        ) ?>

                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <a href="chi_tiet_phieu_nhap.php?id=<?= (int)$phieuNhap['id'] ?>"
                                   class="btn btn-info btn-sm">

                                    Chi tiết

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($danhSachPhieuNhap)): ?>

                        <tr>

                            <td colspan="8"
                                class="text-center text-muted py-4">

                                Chưa có phiếu nhập hàng!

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
