
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

function hienThi($giaTri) {
    return htmlspecialchars(
        (string)$giaTri,
        ENT_QUOTES,
        'UTF-8'
    );
}

function dinhDangTien($tien) {
    return number_format($tien, 0, ',', '.') . ' đ';
}

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit();
}

// Chỉ cho khách xem đơn hàng của chính mình
$cauLenh = $ketNoi->prepare(
    "SELECT dh.*,
            pt.tenPhuongThuc,
            tt.trangThai AS trangThaiThanhToan
     FROM don_hang dh
     JOIN khach_hang kh
        ON dh.khachHang_id = kh.id
     JOIN thanh_toan tt
        ON dh.id = tt.donHang_id
     JOIN phuong_thuc_thanh_toan pt
        ON tt.phuongThuc_id = pt.id
     WHERE dh.id = ?
       AND kh.taiKhoan_id = ?
       AND kh.trangThai = 1
     LIMIT 1"
);

$cauLenh->execute([
    $id,
    $_SESSION['taiKhoan_id']
]);

$donHang = $cauLenh->fetch();

if (!$donHang) {
    http_response_code(404);
    exit("Không tìm thấy đơn hàng!");
}

// Lấy chi tiết đơn hàng
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM chi_tiet_don_hang
     WHERE donHang_id = ?
     ORDER BY id ASC"
);

$cauLenh->execute([$id]);

$danhSachSanPham = $cauLenh->fetchAll();

$danhSachTrangThai = [
    'ChoXacNhan' => 'Chờ xác nhận',
    'DaXacNhan' => 'Đã xác nhận',
    'DangGiao' => 'Đang giao hàng',
    'HoanThanh' => 'Hoàn thành',
    'DaHuy' => 'Đã hủy'
];

$trangThai = $danhSachTrangThai[
    $donHang['trangThai']
] ?? $donHang['trangThai'];
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Đặt hàng thành công - Badminton Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>

        body {
            background: #fff5f8;
            font-family: Arial, sans-serif;
            color: #18181b;
        }

        .dau-trang {
            background: #ad1457;
            padding: 22px;
            text-align: center;
        }

        .logo {
            color: white;
            font-size: 26px;
            font-weight: 900;
            font-style: italic;
            text-decoration: none;
        }

        .khung-thanh-cong {
            max-width: 850px;
            margin: 45px auto;
            background: white;
            border-radius: 25px;
            padding: 35px;
            box-shadow: 0 10px 40px rgba(173,20,87,.08);
        }

        .bieu-tuong {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #fce4ec;
            color: #e91e63;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 65px;
            animation: hienRa .5s ease;
        }

        @keyframes hienRa {
            from {
                transform: scale(.5);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .chu-hong {
            color: #e91e63;
        }

        .thong-tin {
            background: #fff5f8;
            padding: 22px;
            border-radius: 15px;
            margin-top: 25px;
        }

        .tong-tien {
            font-size: 28px;
            font-weight: 900;
            color: #e91e63;
        }

        .nut-hong {
            display: block;
            background: #e91e63;
            color: white;
            padding: 15px;
            border-radius: 10px;
            font-weight: bold;
            text-decoration: none;
            text-align: center;
        }

        .nut-hong:hover {
            background: #ad1457;
            color: white;
        }

        footer {
            background: #18181b;
            color: white;
            padding: 30px;
            text-align: center;
        }

        @media (max-width: 768px) {

            .khung-thanh-cong {
                padding: 20px;
                margin: 25px auto;
            }

            .logo {
                font-size: 20px;
            }

            .tong-tien {
                font-size: 23px;
            }

        }

    </style>

</head>

<body>

<header class="dau-trang">

    <a href="index.php" class="logo">

        BADMINTON SHOP

    </a>

</header>

<main class="container">

    <div class="khung-thanh-cong">

        <div class="text-center">

            <div class="bieu-tuong">

                <i class="bi bi-check-circle-fill"></i>

            </div>

            <h1 class="fw-bold chu-hong">

                Đặt hàng thành công!

            </h1>

            <p class="text-secondary">

                Cảm ơn bạn đã tin tưởng và mua sắm
                tại Badminton Shop.

            </p>

        </div>

        <!-- Thông tin đơn hàng -->
        <div class="thong-tin">

            <h5 class="fw-bold mb-4">

                Thông tin đơn hàng

            </h5>

            <div class="d-flex justify-content-between
                        flex-wrap gap-2 mb-3">

                <span>Mã đơn hàng</span>

                <strong>

                    <?= hienThi($donHang['maDonHang']) ?>

                </strong>

            </div>

            <div class="d-flex justify-content-between
                        flex-wrap gap-2 mb-3">

                <span>Ngày đặt hàng</span>

                <strong>

                    <?= date(
                        'd/m/Y H:i',
                        strtotime($donHang['ngayDat'])
                    ) ?>

                </strong>

            </div>

            <div class="d-flex justify-content-between
                        mb-3">

                <span>Trạng thái</span>

                <strong class="text-warning">

                    <?= hienThi($trangThai) ?>

                </strong>

            </div>

            <div class="d-flex justify-content-between
                        flex-wrap gap-2">

                <span>Thanh toán</span>

                <strong>

                    <?= $donHang['tenPhuongThuc'] === 'COD'
                        ? 'Khi nhận hàng (COD)'
                        : 'Chuyển khoản ngân hàng' ?>

                </strong>

            </div>

        </div>

        <!-- Địa chỉ nhận hàng -->
        <div class="thong-tin">

            <h5 class="fw-bold mb-3">

                <i class="bi bi-geo-alt-fill chu-hong"></i>

                Thông tin nhận hàng

            </h5>

            <p class="mb-2">

                <strong>Người nhận:</strong>

                <?= hienThi($donHang['tenNguoiNhan']) ?>

            </p>

            <p class="mb-2">

                <strong>Số điện thoại:</strong>

                <?= hienThi($donHang['sdtNhanHang']) ?>

            </p>

            <p class="mb-0">

                <strong>Địa chỉ:</strong>

                <?= hienThi($donHang['diaChiNhanHang']) ?>

            </p>

        </div>

        <!-- Danh sách sản phẩm -->
        <div class="mt-4">

            <h5 class="fw-bold mb-3">

                Sản phẩm đã đặt

            </h5>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead class="table-light">

                        <tr>

                            <th>Sản phẩm</th>

                            <th>Số lượng</th>

                            <th>Thành tiền</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach (
                            $danhSachSanPham as $sp
                        ): ?>

                            <tr>

                                <td>

                                    <strong>

                                        <?= hienThi($sp['tenSanPham']) ?>

                                    </strong>

                                    <div class="small text-secondary">

                                        Màu:
                                        <?= hienThi($sp['mauSac']) ?>

                                        | Size:
                                        <?= hienThi($sp['size']) ?>

                                    </div>

                                </td>

                                <td>

                                    <?= (int)$sp['soLuong'] ?>

                                </td>

                                <td class="fw-bold chu-hong">

                                    <?= dinhDangTien($sp['thanhTien']) ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <!-- Tổng tiền -->
        <div class="thong-tin">

            <div class="d-flex justify-content-between mb-3">

                <span>Tiền hàng</span>

                <strong>

                    <?= dinhDangTien($donHang['tienHang']) ?>

                </strong>

            </div>

            <div class="d-flex justify-content-between mb-3">

                <span>Phí vận chuyển</span>

                <strong>

                    <?= dinhDangTien($donHang['phiVanChuyen']) ?>

                </strong>

            </div>

            <div class="d-flex justify-content-between mb-3">

                <span>Giảm giá</span>

                <strong>

                    -<?= dinhDangTien($donHang['tienGiamGia']) ?>

                </strong>

            </div>

            <hr>

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap">

                <strong>Tổng thanh toán</strong>

                <span class="tong-tien">

                    <?= dinhDangTien($donHang['tongTien']) ?>

                </span>

            </div>

        </div>

        <?php if (
            $donHang['tenPhuongThuc'] === 'ChuyenKhoan' &&
            $donHang['trangThaiThanhToan'] === 'ChuaThanhToan'
        ): ?>

            <div class="alert alert-warning mt-4">

                Đơn hàng đã được tạo nhưng chưa thanh toán.
                Chức năng chuyển khoản đang được hoàn thiện.

            </div>

        <?php endif; ?>
        

        
<?php if (
    $donHang['tenPhuongThuc'] === 'ChuyenKhoan' &&
    $donHang['trangThaiThanhToan'] === 'ChuaThanhToan' &&
    $donHang['trangThai'] === 'ChoXacNhan'
): ?>

    <a href="thanh_toan_qr.php?id=<?= $id ?>"
       class="nut-hong mt-4">

        <i class="bi bi-qr-code"></i>

        THANH TOÁN BẰNG MÃ QR

    </a>

<?php endif; ?>

<a href="index.php"
   class="nut-hong mt-4">
   <a href="don_hang_cua_toi.php"
   class="nut-hong mt-4">

    <i class="bi bi-receipt"></i>

    XEM ĐƠN HÀNG CỦA TÔI

</a>

    <i class="bi bi-bag-heart"></i>

    TIẾP TỤC MUA SẮM

</a>

    </div>

</main>

<footer>

    <h5 class="fw-bold">BADMINTON SHOP</h5>

    <p class="mb-0">

        Website bán quần áo cầu lông - Nhóm 5

    </p>

</footer>

</body>
</html>
