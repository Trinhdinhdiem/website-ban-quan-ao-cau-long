
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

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

// Lấy thông tin khách hàng
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM khach_hang
     WHERE taiKhoan_id = ?
       AND trangThai = 1"
);

$cauLenh->execute([$_SESSION['taiKhoan_id']]);

$khachHang = $cauLenh->fetch();

if (!$khachHang) {
    exit("Khách hàng không hợp lệ!");
}

$khachHang_id = (int)$khachHang['id'];

// Lấy danh sách địa chỉ
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM dia_chi
     WHERE khachHang_id = ?
     ORDER BY macDinh DESC, id DESC"
);

$cauLenh->execute([$khachHang_id]);

$danhSachDiaChi = $cauLenh->fetchAll();

// Lấy sản phẩm trong giỏ hàng
$cauLenh = $ketNoi->prepare(
    "SELECT ct.id,
            ct.soLuong,
            bt.id AS bienThe_id,
            bt.mauSac,
            bt.size,
            bt.giaBan,
            sp.tenSP,
            sp.hinhAnh,
            th.tenThuongHieu,
            COALESCE(kh.soLuongTon, 0) AS soLuongTon,
            CASE
                WHEN bt.trangThai = 1
                 AND sp.trangThai = 1
                 AND dm.trangThai = 1
                 AND th.trangThai = 1
                THEN 1 ELSE 0
            END AS dangBan
     FROM gio_hang gh
     JOIN chi_tiet_gio_hang ct
        ON gh.id = ct.gioHang_id
     JOIN bien_the bt
        ON ct.bienThe_id = bt.id
     JOIN san_pham sp
        ON bt.sanPham_id = sp.id
     JOIN danh_muc dm
        ON sp.danhMuc_id = dm.id
     JOIN thuong_hieu th
        ON sp.thuongHieu_id = th.id
     LEFT JOIN kho_hang kh
        ON bt.id = kh.bienThe_id
     WHERE gh.khachHang_id = ?
     ORDER BY ct.id DESC"
);

$cauLenh->execute([$khachHang_id]);

$danhSachSanPham = $cauLenh->fetchAll();

// Nếu giỏ hàng trống thì quay lại
if (empty($danhSachSanPham)) {

    $_SESSION['thongBaoGioHang'] =
        "Giỏ hàng của bạn đang trống!";

    $_SESSION['loaiThongBaoGioHang'] = 'danger';

    header("Location: gio_hang.php");
    exit();
}

// Tính tiền hàng
$tienHang = 0;
$tongSoLuong = 0;

foreach ($danhSachSanPham as $sp) {

    if (
        !$sp['dangBan'] ||
        $sp['soLuong'] < 1 ||
        $sp['soLuong'] > $sp['soLuongTon']
    ) {

        $_SESSION['thongBaoGioHang'] =
            "Có sản phẩm không đủ hàng hoặc đã ngừng bán!";

        $_SESSION['loaiThongBaoGioHang'] = 'danger';

        header("Location: gio_hang.php");
        exit();

    }

    $tienHang += $sp['giaBan'] * $sp['soLuong'];

    $tongSoLuong += (int)$sp['soLuong'];

}

// Phí vận chuyển tạm thời
$phiVanChuyen = 30000;

// Chưa áp dụng khuyến mãi
$tienGiamGia = 0;

$tongTien = $tienHang
    + $phiVanChuyen
    - $tienGiamGia;

// Lấy phương thức thanh toán
$cauLenh = $ketNoi->query(
    "SELECT *
     FROM phuong_thuc_thanh_toan
     WHERE trangThai = 1
     ORDER BY id ASC"
);

$danhSachThanhToan = $cauLenh->fetchAll();

$coTheDatHang =
    !empty($danhSachDiaChi) &&
    !empty($danhSachThanhToan);

$thongBao = $_SESSION['thongBaoDatHang'] ?? '';

unset($_SESSION['thongBaoDatHang']);
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Đặt hàng - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <style>

        :root {
            --hong: #e91e63;
            --hong-dam: #ad1457;
            --hong-nhat: #fff5f8;
            --den: #18181b;
        }

        body {
            background: var(--hong-nhat);
            color: var(--den);
            font-family: Arial, sans-serif;
        }

        a {
            text-decoration: none;
        }

        .dau-trang {
            background: var(--hong-dam);
            padding: 20px 0;
        }

        .logo {
            color: white;
            font-size: 26px;
            font-weight: 900;
            font-style: italic;
        }

        .khung {
            background: white;
            border-radius: 18px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 6px 25px rgba(0,0,0,.05);
        }

        .chu-hong {
            color: var(--hong);
        }

        .tien-trinh {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
            margin-bottom: 35px;
        }

        .buoc {
            font-weight: bold;
            color: #999;
        }

        .buoc-hoan-thanh {
            color: #198754;
        }

        .buoc-hien-tai {
            color: var(--hong);
        }

        .lua-chon {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            border: 1px solid #eadde3;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: .2s;
        }

        .lua-chon:hover {
            border-color: var(--hong);
            background: #fffafd;
        }

        .lua-chon:has(input:checked) {
            border-color: var(--hong);
            background: #fff0f5;
        }

        .form-check-input:checked {
            background-color: var(--hong);
            border-color: var(--hong);
        }

        .anh-san-pham {
            width: 90px;
            height: 105px;
            object-fit: contain;
            border-radius: 10px;
            background: #fafafa;
        }

        .nut-hong {
            background: var(--hong);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 16px;
            font-weight: bold;
            transition: .2s;
        }

        .nut-hong:hover {
            background: var(--hong-dam);
        }

        .nut-hong:disabled {
            background: #aaa;
            cursor: not-allowed;
        }

        .tong-tien {
            color: var(--hong);
            font-size: 28px;
            font-weight: 900;
        }

        .tom-tat {
            position: sticky;
            top: 20px;
        }

        .form-control:focus {
            border-color: var(--hong);
            box-shadow: 0 0 0 3px #fce4ec;
        }

        footer {
            background: var(--den);
            color: white;
            padding: 35px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {

            .khung {
                padding: 16px;
            }

            .logo {
                font-size: 19px;
            }

            .tong-tien {
                font-size: 23px;
            }

            .tien-trinh {
                gap: 8px;
                font-size: 12px;
            }

        }

    </style>

</head>

<body>

<header class="dau-trang">

    <div class="container d-flex
                justify-content-between
                align-items-center">

        <a href="index.php" class="logo">

            BADMINTON SHOP

        </a>

        <a href="gio_hang.php"
           class="btn btn-outline-light">

            <i class="bi bi-cart3"></i>

            Giỏ hàng

        </a>

    </div>

</header>

<main class="container py-5">

    <!-- Tiến trình mua hàng -->
    <div class="tien-trinh">

        <span class="buoc buoc-hoan-thanh">

            <i class="bi bi-check-circle-fill"></i>

            Giỏ hàng

        </span>

        <i class="bi bi-chevron-right"></i>

        <span class="buoc buoc-hien-tai">

            2. Đặt hàng

        </span>

        <i class="bi bi-chevron-right"></i>

        <span class="buoc">

            3. Hoàn tất

        </span>

    </div>

    <h1 class="fw-bold mb-4">

        Thông tin đặt hàng

    </h1>

    <?php if ($thongBao !== ''): ?>

        <div class="alert alert-danger">

            <?= hienThi($thongBao) ?>

        </div>

    <?php endif; ?>

    <form method="POST"
          action="xu_ly_dat_hang.php"
          id="formDatHang">

        <input type="hidden"
               name="maBaoMat"
               value="<?= hienThi($_SESSION['maBaoMat']) ?>">

        <div class="row g-4">

            <div class="col-lg-8">

                <!-- Địa chỉ nhận hàng -->
                <section class="khung">

                    <div class="d-flex
                                justify-content-between
                                align-items-center mb-4">

                        <h5 class="fw-bold mb-0">

                            <i class="bi bi-geo-alt-fill chu-hong"></i>

                            Địa chỉ nhận hàng

                        </h5>

                        <a href="dia_chi.php"
                           class="btn btn-outline-danger btn-sm">

                            Quản lý địa chỉ

                        </a>

                    </div>

                    <?php if (empty($danhSachDiaChi)): ?>

                        <div class="alert alert-warning">

                            Bạn chưa có địa chỉ nhận hàng.

                        </div>

                        <a href="dia_chi.php"
                           class="btn btn-danger">

                            <i class="bi bi-plus-lg"></i>

                            Thêm địa chỉ mới

                        </a>

                    <?php else: ?>

                        <?php foreach (
                            $danhSachDiaChi as $i => $dc
                        ): ?>

                            <label class="lua-chon">

                                <input type="radio"
                                       class="form-check-input"
                                       name="diaChi_id"
                                       value="<?= (int)$dc['id'] ?>"
                                       <?= $i === 0 ? 'checked' : '' ?>
                                       required>

                                <div>

                                    <strong>

                                        <?= hienThi($dc['tenNguoiNhan']) ?>

                                        |

                                        <?= hienThi($dc['sdt']) ?>

                                    </strong>

                                    <?php if ($dc['macDinh']): ?>

                                        <span class="badge bg-success">

                                            Mặc định

                                        </span>

                                    <?php endif; ?>

                                    <p class="text-secondary
                                              mb-0 mt-2">

                                        <?= hienThi($dc['diaChiChiTiet']) ?>,

                                        <?= hienThi($dc['phuongXa']) ?>,

                                        <?= hienThi($dc['tinhThanh']) ?>

                                    </p>

                                </div>

                            </label>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </section>

                <!-- Danh sách sản phẩm -->
                <section class="khung">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-bag-heart chu-hong"></i>

                        Sản phẩm đặt mua

                    </h5>

                    <?php foreach ($danhSachSanPham as $sp): ?>

                        <?php

                        $duongDanAnh =
                            'hinh_anh/san_pham/'
                            . basename($sp['hinhAnh'] ?? '');

                        $thanhTien =
                            $sp['giaBan'] * $sp['soLuong'];

                        ?>

                        <div class="d-flex gap-3
                                    border-bottom pb-3 mb-3">

                            <?php if (
                                !empty($sp['hinhAnh']) &&
                                is_file(__DIR__ . '/' . $duongDanAnh)
                            ): ?>

                                <img
                                    src="<?= hienThi($duongDanAnh) ?>"
                                    alt="<?= hienThi($sp['tenSP']) ?>"
                                    class="anh-san-pham">

                            <?php else: ?>

                                <div class="anh-san-pham
                                            d-flex align-items-center
                                            justify-content-center">

                                    <i class="bi bi-image fs-2"></i>

                                </div>

                            <?php endif; ?>

                            <div class="flex-grow-1">

                                <small class="text-secondary">

                                    <?= hienThi($sp['tenThuongHieu']) ?>

                                </small>

                                <h6 class="fw-bold mt-1">

                                    <?= hienThi($sp['tenSP']) ?>

                                </h6>

                                <p class="small text-secondary mb-2">

                                    Màu:
                                    <?= hienThi($sp['mauSac']) ?>

                                    | Size:
                                    <?= hienThi($sp['size']) ?>

                                </p>

                                <div>

                                    <?= dinhDangTien($sp['giaBan']) ?>

                                    × <?= (int)$sp['soLuong'] ?>

                                </div>

                                <div class="fw-bold chu-hong">

                                    <?= dinhDangTien($thanhTien) ?>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                    <a href="gio_hang.php"
                       class="chu-hong">

                        <i class="bi bi-pencil"></i>

                        Chỉnh sửa giỏ hàng

                    </a>

                </section>

                <!-- Phương thức thanh toán -->
                <section class="khung">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-credit-card chu-hong"></i>

                        Phương thức thanh toán

                    </h5>

                    <?php if (empty($danhSachThanhToan)): ?>

                        <div class="alert alert-warning">

                            Chưa có phương thức thanh toán.

                        </div>

                    <?php endif; ?>

                    <?php foreach (
                        $danhSachThanhToan as $i => $pt
                    ): ?>

                        <label class="lua-chon">

                            <input type="radio"
                                   class="form-check-input"
                                   name="phuongThuc_id"
                                   value="<?= (int)$pt['id'] ?>"
                                   <?= $i === 0 ? 'checked' : '' ?>
                                   required>

                            <div>

                                <strong>

                                    <?php

                                    if ($pt['tenPhuongThuc'] === 'COD') {

                                        echo 'Thanh toán khi nhận hàng (COD)';

                                    } elseif (
                                        $pt['tenPhuongThuc'] === 'ChuyenKhoan'
                                    ) {

                                        echo 'Chuyển khoản ngân hàng';

                                    } else {

                                        echo hienThi($pt['tenPhuongThuc']);

                                    }

                                    ?>

                                </strong>

                                <p class="text-secondary
                                          small mt-2 mb-0">

                                    <?= hienThi($pt['moTa'] ?? '') ?>

                                </p>

                            </div>

                        </label>

                    <?php endforeach; ?>

                </section>

                <!-- Ghi chú -->
                <section class="khung">

                    <h5 class="fw-bold mb-3">

                        <i class="bi bi-chat-left-text chu-hong"></i>

                        Ghi chú đơn hàng

                    </h5>

                    <textarea name="ghiChu"
                              class="form-control"
                              rows="3"
                              maxlength="255"
                              placeholder="Ví dụ: Giao hàng vào buổi chiều..."></textarea>

                </section>

            </div>

            <!-- Chi tiết thanh toán -->
            <div class="col-lg-4">

                <section class="khung tom-tat">

                    <h4 class="fw-bold mb-4">

                        Chi tiết thanh toán

                    </h4>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Số lượng</span>

                        <strong>

                            <?= $tongSoLuong ?> chiếc

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Tiền hàng</span>

                        <strong>

                            <?= dinhDangTien($tienHang) ?>

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Phí vận chuyển</span>

                        <strong>

                            <?= dinhDangTien($phiVanChuyen) ?>

                        </strong>

                    </div>

                    <div class="d-flex
                                justify-content-between mb-3">

                        <span>Giảm giá</span>

                        <strong class="text-success">

                            -<?= dinhDangTien($tienGiamGia) ?>

                        </strong>

                    </div>

                    <hr>

                    <div class="mb-4">

                        <span>Tổng thanh toán</span>

                        <div class="tong-tien">

                            <?= dinhDangTien($tongTien) ?>

                        </div>

                    </div>

                    <button type="submit"
                            id="nutDatHang"
                            class="nut-hong w-100"
                            <?= !$coTheDatHang ? 'disabled' : '' ?>>

                        <i class="bi bi-bag-check"></i>

                        XÁC NHẬN ĐẶT HÀNG

                    </button>

                    <?php if (!$coTheDatHang): ?>

                        <p class="text-danger small mt-3">

                            Vui lòng bổ sung địa chỉ
                            và phương thức thanh toán.

                        </p>

                    <?php endif; ?>

                    <div class="text-center
                                text-secondary small mt-4">

                        <i class="bi bi-shield-check"></i>

                        Thông tin mua hàng được bảo mật

                    </div>

                </section>

            </div>

        </div>

    </form>

</main>

<footer class="text-center">

    <h5 class="fw-bold">BADMINTON SHOP</h5>

    <p class="mb-0">

        Website bán quần áo cầu lông - Nhóm 5

    </p>

</footer>

<script>

const formDatHang =
    document.getElementById('formDatHang');

const nutDatHang =
    document.getElementById('nutDatHang');

formDatHang.addEventListener('submit', function(e) {

    if (!confirm('Bạn có chắc chắn muốn đặt hàng không?')) {

        e.preventDefault();
        return;

    }

    // Tạm khóa nút để hạn chế gửi nhiều lần
    nutDatHang.disabled = true;

    nutDatHang.textContent = 'ĐANG XỬ LÝ...';

});

</script>

</body>
</html>
