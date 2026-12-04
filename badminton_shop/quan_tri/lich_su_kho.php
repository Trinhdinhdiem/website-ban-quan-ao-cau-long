
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

// Lấy thông tin tìm kiếm
$tuKhoa = trim($_GET['tuKhoa'] ?? '');
$loaiGiaoDich = $_GET['loaiGiaoDich'] ?? '';

$danhSachLoai = [
    'Nhap' => 'Nhập kho',
    'Xuat' => 'Xuất kho',
    'HoanHang' => 'Hoàn hàng',
    'DieuChinh' => 'Điều chỉnh'
];

// Câu lệnh lấy lịch sử kho
$sql = "SELECT ls.*,
               bt.mauSac,
               bt.size,
               sp.tenSP,
               tk.tenDangNhap,
               pn.maPhieuNhap,
               dh.maDonHang
        FROM lich_su_kho ls
        JOIN bien_the bt
            ON ls.bienThe_id = bt.id
        JOIN san_pham sp
            ON bt.sanPham_id = sp.id
        LEFT JOIN tai_khoan tk
            ON ls.taiKhoan_id = tk.id
        LEFT JOIN phieu_nhap pn
            ON ls.phieuNhap_id = pn.id
        LEFT JOIN don_hang dh
            ON ls.donHang_id = dh.id
        WHERE 1 = 1";

$thamSo = [];

// Tìm kiếm
if ($tuKhoa !== '') {

    $sql .= " AND (
        sp.tenSP LIKE ?
        OR pn.maPhieuNhap LIKE ?
        OR dh.maDonHang LIKE ?
    )";

    $thamSo[] = "%$tuKhoa%";
    $thamSo[] = "%$tuKhoa%";
    $thamSo[] = "%$tuKhoa%";
}

// Lọc loại giao dịch
if (isset($danhSachLoai[$loaiGiaoDich])) {

    $sql .= " AND ls.loaiGiaoDich = ?";

    $thamSo[] = $loaiGiaoDich;
}

$sql .= " ORDER BY ls.ngayGiaoDich DESC,
                   ls.id DESC";

$cauLenh = $ketNoi->prepare($sql);

$cauLenh->execute($thamSo);

$danhSachLichSu = $cauLenh->fetchAll();

// Thống kê lịch sử kho
$thongKe = $ketNoi->query(
    "SELECT
        COUNT(*) AS tongGiaoDich,

        COALESCE(SUM(
            CASE WHEN loaiGiaoDich = 'Nhap'
            THEN soLuong ELSE 0 END
        ), 0) AS tongNhap,

        COALESCE(SUM(
            CASE WHEN loaiGiaoDich = 'Xuat'
            THEN soLuong ELSE 0 END
        ), 0) AS tongXuat,

        COALESCE(SUM(
            CASE WHEN loaiGiaoDich = 'HoanHang'
            THEN soLuong ELSE 0 END
        ), 0) AS tongHoan

     FROM lich_su_kho"
)->fetch();

// Hàm hiển thị an toàn
function hienThi($giaTri) {
    return htmlspecialchars(
        (string)$giaTri,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Lịch sử nhập xuất kho</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>

        body {
            background: #f1f5f9;
        }

        .the-thong-ke {
            padding: 22px;
            border-radius: 12px;
            height: 100%;
        }

        .khung-noi-dung {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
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

            Quay về quản trị

        </a>

    </div>

</nav>

<div class="container-fluid px-4 mt-4 mb-4">

    <div class="d-flex justify-content-between
                align-items-center mb-4">

        <h2 class="fw-bold">

            Lịch sử nhập xuất kho

        </h2>

        <a href="kho_hang.php"
           class="btn btn-primary">

            Xem kho hàng

        </a>

    </div>

    <!-- Thống kê -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">

            <div class="the-thong-ke bg-primary text-white">

                <h6>Tổng giao dịch</h6>

                <h2>
                    <?= number_format($thongKe['tongGiaoDich']) ?>
                </h2>

            </div>

        </div>

        <div class="col-md-3">

            <div class="the-thong-ke bg-success text-white">

                <h6>Tổng số lượng nhập</h6>

                <h2>
                    <?= number_format($thongKe['tongNhap']) ?>
                </h2>

            </div>

        </div>

        <div class="col-md-3">

            <div class="the-thong-ke bg-danger text-white">

                <h6>Tổng số lượng xuất</h6>

                <h2>
                    <?= number_format($thongKe['tongXuat']) ?>
                </h2>

            </div>

        </div>

        <div class="col-md-3">

            <div class="the-thong-ke bg-warning text-dark">

                <h6>Tổng số lượng hoàn</h6>

                <h2>
                    <?= number_format($thongKe['tongHoan']) ?>
                </h2>

            </div>

        </div>

    </div>

    <!-- Tìm kiếm và lọc -->
    <div class="khung-noi-dung mb-4">

        <form method="GET" class="row g-3">

            <div class="col-md-6">

                <label class="form-label">

                    Tìm kiếm

                </label>

                <input type="text"
                       name="tuKhoa"
                       class="form-control"
                       placeholder="Tên sản phẩm, mã phiếu nhập, mã đơn hàng..."
                       value="<?= hienThi($tuKhoa) ?>">

            </div>

            <div class="col-md-3">

                <label class="form-label">

                    Loại giao dịch

                </label>

                <select name="loaiGiaoDich"
                        class="form-select">

                    <option value="">

                        Tất cả giao dịch

                    </option>

                    <?php foreach ($danhSachLoai as $ma => $ten): ?>

                        <option value="<?= hienThi($ma) ?>"
                            <?= $loaiGiaoDich === $ma ? 'selected' : '' ?>>

                            <?= hienThi($ten) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-md-3 d-flex align-items-end gap-2">

                <button type="submit"
                        class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a href="lich_su_kho.php"
                   class="btn btn-secondary">

                    Làm mới

                </a>

            </div>

        </form>

    </div>

    <!-- Bảng lịch sử -->
    <div class="khung-noi-dung">

        <h4 class="fw-bold mb-4">

            Danh sách lịch sử kho

        </h4>

        <div class="table-responsive">

            <table class="table table-bordered
                          table-hover align-middle">

                <thead class="table-dark">

                    <tr>

                        <th>ID</th>
                        <th>Thời gian</th>
                        <th>Sản phẩm</th>
                        <th>Màu sắc</th>
                        <th>Size</th>
                        <th>Giao dịch</th>
                        <th>Số lượng</th>
                        <th>Tồn trước</th>
                        <th>Tồn sau</th>
                        <th>Mã chứng từ</th>
                        <th>Người thực hiện</th>
                        <th>Ghi chú</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($danhSachLichSu as $ls): ?>

                        <?php

                        $chenhLech =
                            (int)$ls['tonSau'] -
                            (int)$ls['tonTruoc'];

                        $mau = match ($ls['loaiGiaoDich']) {
                            'Nhap' => 'success',
                            'Xuat' => 'danger',
                            'HoanHang' => 'primary',
                            default => 'warning text-dark'
                        };

                        ?>

                        <tr>

                            <td>
                                <?= (int)$ls['id'] ?>
                            </td>

                            <td>

                                <?= date(
                                    'd/m/Y H:i',
                                    strtotime($ls['ngayGiaoDich'])
                                ) ?>

                            </td>

                            <td class="fw-bold">

                                <?= hienThi($ls['tenSP']) ?>

                            </td>

                            <td>

                                <?= hienThi($ls['mauSac']) ?>

                            </td>

                            <td>

                                <?= hienThi($ls['size']) ?>

                            </td>

                            <td>

                                <span class="badge bg-<?= $mau ?>">

                                    <?= hienThi(
                                        $danhSachLoai[$ls['loaiGiaoDich']]
                                        ?? $ls['loaiGiaoDich']
                                    ) ?>

                                </span>

                            </td>

                            <td class="fw-bold
                                <?= $chenhLech < 0
                                    ? 'text-danger'
                                    : 'text-success' ?>">

                                <?= $chenhLech > 0 ? '+' : '' ?>

                                <?= $chenhLech ?>

                            </td>

                            <td>

                                <?= (int)$ls['tonTruoc'] ?>

                            </td>

                            <td class="fw-bold">

                                <?= (int)$ls['tonSau'] ?>

                            </td>

                            <td>

                                <?php if ($ls['phieuNhap_id'] && $ls['maPhieuNhap']): ?>

                                    <a href="chi_tiet_phieu_nhap.php?id=<?= (int)$ls['phieuNhap_id'] ?>">

                                        <?= hienThi($ls['maPhieuNhap']) ?>

                                    </a>

                                <?php elseif ($ls['maDonHang']): ?>

                                    <?= hienThi($ls['maDonHang']) ?>

                                <?php else: ?>

                                    ---

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= hienThi(
                                    $ls['tenDangNhap']
                                    ?? 'Hệ thống'
                                ) ?>

                            </td>

                            <td>

                                <?= hienThi($ls['ghiChu'] ?? '') ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($danhSachLichSu)): ?>

                        <tr>

                            <td colspan="12"
                                class="text-center text-muted py-4">

                                Chưa có lịch sử giao dịch phù hợp!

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
