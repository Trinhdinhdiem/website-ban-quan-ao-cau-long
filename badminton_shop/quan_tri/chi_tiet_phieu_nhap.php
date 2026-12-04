
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

// Lấy ID phiếu nhập
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit("ID phiếu nhập không hợp lệ!");
}

// Lấy thông tin phiếu nhập
$cauLenh = $ketNoi->prepare(
    "SELECT pn.*,
            ncc.tenNhaCungCap,
            ncc.sdt,
            ncc.email,
            ncc.diaChi,
            tk.tenDangNhap
     FROM phieu_nhap pn
     JOIN nha_cung_cap ncc
         ON pn.nhaCungCap_id = ncc.id
     JOIN tai_khoan tk
         ON pn.taiKhoan_id = tk.id
     WHERE pn.id = ?"
);

$cauLenh->execute([$id]);

$phieuNhap = $cauLenh->fetch();

if (!$phieuNhap) {
    exit("Phiếu nhập không tồn tại!");
}

// Lấy danh sách sản phẩm trong phiếu nhập
$cauLenh = $ketNoi->prepare(
    "SELECT ct.*,
            bt.mauSac,
            bt.size,
            sp.tenSP,
            sp.hinhAnh
     FROM chi_tiet_phieu_nhap ct
     JOIN bien_the bt
         ON ct.bienThe_id = bt.id
     JOIN san_pham sp
         ON bt.sanPham_id = sp.id
     WHERE ct.phieuNhap_id = ?
     ORDER BY ct.id ASC"
);

$cauLenh->execute([$id]);

$danhSachChiTiet = $cauLenh->fetchAll();

// Tính tổng số lượng nhập
$tongSoLuong = 0;

foreach ($danhSachChiTiet as $chiTiet) {

    $tongSoLuong += $chiTiet['soLuong'];

}
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Chi tiết phiếu nhập - Badminton Shop</title>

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
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .tong-tien {
            color: #dc3545;
            font-size: 28px;
            font-weight: bold;
        }

        @media print {

            .khong-in {
                display: none !important;
            }

            body {
                background: white;
            }

            .khung-noi-dung {
                box-shadow: none;
                border: 1px solid #ddd;
            }

        }

    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark khong-in">

    <div class="container-fluid px-4">

        <a href="index.php"
           class="navbar-brand fw-bold">

            BADMINTON - QUẢN TRỊ

        </a>

        <a href="phieu_nhap.php"
           class="btn btn-outline-light">

            Quay về phiếu nhập

        </a>

    </div>

</nav>

<div class="container-fluid px-4 mt-4">

    <div class="d-flex justify-content-between
                align-items-center mb-4">

        <h2 class="fw-bold mb-0">

            Chi tiết phiếu nhập hàng

        </h2>

        <button type="button"
                class="btn btn-secondary khong-in"
                onclick="window.print()">

            In phiếu nhập

        </button>

    </div>

    <!-- Thông tin phiếu nhập -->
    <div class="khung-noi-dung">

        <h4 class="fw-bold mb-4">

            Thông tin phiếu nhập

        </h4>

        <div class="row">

            <div class="col-md-6">

                <p>

                    <strong>Mã phiếu nhập:</strong>

                    <?= htmlspecialchars(
                        $phieuNhap['maPhieuNhap']
                    ) ?>

                </p>

                <p>

                    <strong>Người lập phiếu:</strong>

                    <?= htmlspecialchars(
                        $phieuNhap['tenDangNhap']
                    ) ?>

                </p>

                <p>

                    <strong>Ngày nhập:</strong>

                    <?= date(
                        'd/m/Y H:i',
                        strtotime($phieuNhap['ngayNhap'])
                    ) ?>

                </p>

                <p>

                    <strong>Trạng thái:</strong>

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

                        <?= htmlspecialchars(
                            $phieuNhap['trangThai']
                        ) ?>

                    <?php endif; ?>

                </p>

            </div>

            <div class="col-md-6">

                <p>

                    <strong>Nhà cung cấp:</strong>

                    <?= htmlspecialchars(
                        $phieuNhap['tenNhaCungCap']
                    ) ?>

                </p>

                <p>

                    <strong>Số điện thoại:</strong>

                    <?= htmlspecialchars(
                        $phieuNhap['sdt'] ?? ''
                    ) ?>

                </p>

                <p>

                    <strong>Email:</strong>

                    <?= htmlspecialchars(
                        $phieuNhap['email'] ?? ''
                    ) ?>

                </p>

                <p>

                    <strong>Địa chỉ:</strong>

                    <?= htmlspecialchars(
                        $phieuNhap['diaChi'] ?? ''
                    ) ?>

                </p>

            </div>

        </div>

    </div>

    <!-- Danh sách sản phẩm -->
    <div class="khung-noi-dung">

        <h4 class="fw-bold mb-4">

            Danh sách sản phẩm nhập

        </h4>

        <div class="table-responsive">

            <table class="table table-bordered
                          table-hover align-middle">

                <thead class="table-dark">

                    <tr>

                        <th>STT</th>
                        <th>Tên sản phẩm</th>
                        <th>Màu sắc</th>
                        <th>Size</th>
                        <th>Số lượng</th>
                        <th>Giá nhập</th>
                        <th>Thành tiền</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($danhSachChiTiet as $viTri => $chiTiet): ?>

                        <tr>

                            <td>
                                <?= $viTri + 1 ?>
                            </td>

                            <td class="fw-bold">

                                <?= htmlspecialchars(
                                    $chiTiet['tenSP']
                                ) ?>

                            </td>

                            <td>

                                <?= htmlspecialchars(
                                    $chiTiet['mauSac']
                                ) ?>

                            </td>

                            <td>

                                <span class="badge bg-primary">

                                    <?= htmlspecialchars(
                                        $chiTiet['size']
                                    ) ?>

                                </span>

                            </td>

                            <td>

                                <?= (int)$chiTiet['soLuong'] ?>

                            </td>

                            <td>

                                <?= number_format(
                                    $chiTiet['giaNhap'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ

                            </td>

                            <td class="text-danger fw-bold">

                                <?= number_format(
                                    $chiTiet['thanhTien'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($danhSachChiTiet)): ?>

                        <tr>

                            <td colspan="7"
                                class="text-center text-muted">

                                Không có sản phẩm!

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="text-end mt-4">

            <p>

                Tổng số biến thể:

                <strong>
                    <?= count($danhSachChiTiet) ?>
                </strong>

            </p>

            <p>

                Tổng số lượng nhập:

                <strong>
                    <?= $tongSoLuong ?> chiếc
                </strong>

            </p>

            <h5>Tổng tiền nhập hàng:</h5>

            <div class="tong-tien">

                <?= number_format(
                    $phieuNhap['tongTien'],
                    0,
                    ',',
                    '.'
                ) ?> đ

            </div>

        </div>

    </div>

    <!-- Ghi chú -->
    <div class="khung-noi-dung">

        <h4 class="fw-bold mb-3">

            Ghi chú

        </h4>

        <p>

            <?= nl2br(htmlspecialchars(
                $phieuNhap['ghiChu'] ?: 'Không có ghi chú'
            )) ?>

        </p>

    </div>

    <!-- Các nút thao tác -->
    <div class="khung-noi-dung khong-in">

        <?php if ($phieuNhap['trangThai'] === 'ChoXacNhan'): ?>

            <div class="alert alert-warning">

                Phiếu nhập đang chờ xác nhận.
                Số lượng hàng chưa được cộng vào kho.

            </div>

            <form method="POST"
                  action="xac_nhan_phieu_nhap.php"
                  class="d-inline"
                  onsubmit="return confirm('Bạn có chắc chắn muốn xác nhận nhập hàng vào kho?');">

                <input type="hidden"
                       name="id"
                       value="<?= (int)$id ?>">

                <input type="hidden"
                       name="maBaoMat"
                       value="<?= htmlspecialchars($_SESSION['maBaoMat']) ?>">

                <button type="submit"
                        class="btn btn-success">

                    Xác nhận nhập hàng

                </button>

            </form>

            <form method="POST"
                  action="huy_phieu_nhap.php"
                  class="d-inline"
                  onsubmit="return confirm('Bạn có chắc chắn muốn hủy phiếu nhập?');">

                <input type="hidden"
                       name="id"
                       value="<?= (int)$id ?>">

                <input type="hidden"
                       name="maBaoMat"
                       value="<?= htmlspecialchars($_SESSION['maBaoMat']) ?>">

                <button type="submit"
                        class="btn btn-danger">

                    Hủy phiếu nhập

                </button>

            </form>

        <?php elseif ($phieuNhap['trangThai'] === 'DaXacNhan'): ?>

            <div class="alert alert-success">

                Phiếu nhập đã được xác nhận.

            </div>

        <?php elseif ($phieuNhap['trangThai'] === 'DaHuy'): ?>

            <div class="alert alert-danger">

                Phiếu nhập này đã bị hủy.

            </div>

        <?php endif; ?>

        <a href="phieu_nhap.php"
           class="btn btn-secondary">

            Quay lại

        </a>

    </div>

</div>

</body>
</html>
