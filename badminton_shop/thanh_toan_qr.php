
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';
require_once __DIR__ . '/cau_hinh/ngan_hang.php';

kiemTraQuyen(['KhachHang']);

header('Cache-Control: no-store');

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

// Lấy ID đơn hàng
$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit();
}

// Lấy thông tin đơn hàng của khách đang đăng nhập
$cauLenh = $ketNoi->prepare(
    "SELECT dh.*,
            tt.trangThai AS trangThaiThanhToan,
            pt.tenPhuongThuc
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

// Chỉ áp dụng QR cho đơn chuyển khoản
if ($donHang['tenPhuongThuc'] !== 'ChuyenKhoan') {

    header("Location: dat_hang_thanh_cong.php?id=" . $id);
    exit();

}

// Kiểm tra trạng thái đơn hàng
$coTheThanhToan =
    $donHang['trangThai'] === 'ChoXacNhan' &&
    $donHang['trangThaiThanhToan'] === 'ChuaThanhToan';

// Lấy số tiền và nội dung chuyển khoản
$soTien = (int)$donHang['tongTien'];

$noiDungChuyenKhoan = $donHang['maDonHang'];

// Kiểm tra cấu hình ngân hàng
$daCauHinh =
    preg_match('/^[0-9]{6,19}$/', $soTaiKhoan) &&
    trim($chuTaiKhoan) !== '' &&
    $soTien > 0 &&
    $soTien == $donHang['tongTien'];

$maQR = '';

// Tạo đường dẫn VietQR
if ($daCauHinh && $coTheThanhToan) {

    $maQR = "https://img.vietqr.io/image/"
        . $maNganHang
        . "-"
        . $soTaiKhoan
 . "-compact2.png?"
        . http_build_query([
            'amount' => $soTien,
            'addInfo' => $noiDungChuyenKhoan,
            'accountName' => $chuTaiKhoan
        ], '', '&', PHP_QUERY_RFC3986);

}
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Thanh toán QR - Badminton Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <style>

        :root {
            --hong: #e91e63;
            --hong-dam: #ad1457;
            --hong-nhat: #fff5f8;
        }

        body {
            background: var(--hong-nhat);
            font-family: Arial, sans-serif;
            color: #18181b;
        }

        .dau-trang {
            background: var(--hong-dam);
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

        .khung-thanh-toan {
            max-width: 650px;
            margin: 40px auto;
            background: white;
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(173,20,87,.09);
        }

        .bieu-tuong {
            width: 75px;
            height: 75px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #fce4ec;
            color: var(--hong);
            font-size: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chu-hong {
            color: var(--hong);
        }

        .khung-qr {
            background: #ffffff;
            border: 2px solid #f8bbd0;
            border-radius: 20px;
            padding: 15px;
            max-width: 340px;
            margin: 25px auto;
        }

        .anh-qr {
            width: 100%;
            height: auto;
            display: block;
        }

        .thong-tin {
            background: #fff5f8;
            border-radius: 15px;
            padding: 20px;
        }

        .dong-thong-tin {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding: 14px 0;
            border-bottom: 1px solid #f3dce5;
        }

        .dong-thong-tin:last-child {
            border-bottom: none;
        }

        .so-tien {
            font-size: 30px;
            font-weight: 900;
            color: var(--hong);
        }

        .nut-sao-chep {
            background: #fce4ec;
            color: var(--hong-dam);
            border: none;
            padding: 7px 12px;
            border-radius: 8px;
        }

        .nut-sao-chep:hover {
            background: #f8bbd0;
        }

        .nut-hong {
            display: block;
            background: var(--hong);
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-decoration: none;
            text-align: center;
            font-weight: bold;
        }

        .nut-hong:hover {
            background: var(--hong-dam);
            color: white;
        }

        footer {
            background: #18181b;
            color: white;
            padding: 30px;
            text-align: center;
        }

        @media (max-width: 576px) {

            .khung-thanh-toan {
                padding: 18px;
                margin: 20px auto;
            }

            .logo {
                font-size: 20px;
            }

            .so-tien {
                font-size: 25px;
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

    <div class="khung-thanh-toan">

        <div class="text-center">

            <div class="bieu-tuong">

                <i class="bi bi-qr-code-scan"></i>

            </div>

            <h2 class="fw-bold chu-hong">

                Thanh toán chuyển khoản

            </h2>

            <p class="text-secondary">

                Mã đơn hàng:
                <?= hienThi($donHang['maDonHang']) ?>

            </p>

        </div>

        <?php if (!$coTheThanhToan): ?>

            <div class="alert alert-info">

                Đơn hàng không còn ở trạng thái
                chờ thanh toán chuyển khoản.

            </div>

        <?php elseif (!$daCauHinh): ?>

            <div class="alert alert-warning">

                Hệ thống chưa cấu hình tài khoản
                ngân hàng hợp lệ.

                Vui lòng liên hệ cửa hàng.

            </div>

        <?php else: ?>

            <div class="text-center">

                <span class="badge bg-warning text-dark p-2">

                    <i class="bi bi-clock"></i>

                    Đang chờ thanh toán

                </span>

                <p class="text-secondary mt-3">

                    Mở ứng dụng ngân hàng
                    và quét mã QR bên dưới.

                </p>

            </div>

            <!-- Hiển thị mã QR -->
            <div class="khung-qr">

                <img
                    src="<?= hienThi($maQR) ?>"
                    class="anh-qr"
                    alt="Mã VietQR thanh toán"
                    referrerpolicy="no-referrer"
                    onerror="this.hidden=true; document.getElementById('loiQR').hidden=false;">

                <p id="loiQR"
                   class="text-danger text-center"
                   hidden>

                    Không tải được mã QR.
                    Vui lòng kiểm tra kết nối Internet.

                </p>

            </div>

            <!-- Thông tin chuyển khoản -->
            <div class="thong-tin">

                <h5 class="fw-bold mb-3">

                    Thông tin chuyển khoản

                </h5>

                <div class="dong-thong-tin">

                    <span>Ngân hàng</span>

                    <strong>

                        <?= hienThi($tenNganHang) ?>

                    </strong>

                </div>

                <div class="dong-thong-tin">

                    <span>Chủ tài khoản</span>

                    <strong>

                        <?= hienThi($chuTaiKhoan) ?>

                    </strong>

                </div>

                <div class="dong-thong-tin">

                    <span>Số tài khoản</span>

                    <div>

                        <strong id="soTaiKhoan">

                            <?= hienThi($soTaiKhoan) ?>

                        </strong>

                        <button type="button"
                                class="nut-sao-chep"
                                onclick="saoChep('soTaiKhoan')">

                            <i class="bi bi-copy"></i>

                        </button>

                    </div>

                </div>

                <div class="dong-thong-tin">

                    <span>Số tiền</span>

                    <strong class="so-tien">

                        <?= dinhDangTien($soTien) ?>

                    </strong>

                </div>

                <div class="dong-thong-tin">

                    <span>Nội dung chuyển khoản</span>

                    <div>

                        <strong id="noiDungCK">

                            <?= hienThi($noiDungChuyenKhoan) ?>

                        </strong>

                        <button type="button"
                                class="nut-sao-chep"
                                onclick="saoChep('noiDungCK')">

                            <i class="bi bi-copy"></i>

                        </button>

                    </div>

                </div>

            </div>

            <div class="alert alert-warning mt-4">

                <strong>

                    <i class="bi bi-exclamation-triangle"></i>

                    Lưu ý khi thanh toán

                </strong>

                <ul class="mb-0 mt-2">

                    <li>Chuyển đúng số tiền.</li>

                    <li>Không thay đổi nội dung chuyển khoản.</li>

                    <li>Kiểm tra tên người nhận trước khi chuyển.</li>

                    <li>Đơn hàng sẽ được xác nhận sau khi
                        cửa hàng kiểm tra giao dịch.</li>

                </ul>

            </div>

            <a href="dat_hang_thanh_cong.php?id=<?= $id ?>"
               class="nut-hong mt-4">

                <i class="bi bi-check-circle"></i>

                TÔI ĐÃ CHUYỂN KHOẢN

            </a>

            <p class="text-secondary text-center small mt-3">

                Nút này không tự động xác nhận đã nhận tiền.

            </p>

        <?php endif; ?>

        <a href="dat_hang_thanh_cong.php?id=<?= $id ?>"
           class="btn btn-outline-secondary w-100 mt-3">

            Xem thông tin đơn hàng

        </a>

        <a href="index.php"
           class="btn btn-light w-100 mt-2">

            <i class="bi bi-arrow-left"></i>

            Quay về trang chủ

        </a>

    </div>

</main>

<footer>

    <h5 class="fw-bold">BADMINTON SHOP</h5>

    <p class="mb-0">

        Website bán quần áo cầu lông - Nhóm 5

    </p>

</footer>

<script>

async function saoChep(id) {

    const noiDung =
        document.getElementById(id).textContent.trim();

    try {

        await navigator.clipboard.writeText(noiDung);

        alert('Đã sao chép: ' + noiDung);

    } catch (loi) {

        prompt('Cậu có thể sao chép nội dung sau:', noiDung);

    }

}

</script>

</body>
</html>
