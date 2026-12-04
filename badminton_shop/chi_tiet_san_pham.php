
<?php
session_start();

require_once __DIR__ . '/cau_hinh/ket_noi.php';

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

// Lấy ID sản phẩm
$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    exit("Sản phẩm không hợp lệ!");
}

// Lấy thông tin sản phẩm
$cauLenh = $ketNoi->prepare(
    "SELECT sp.*,
            dm.tenDanhMuc,
            th.tenThuongHieu
     FROM san_pham sp
     JOIN danh_muc dm
        ON sp.danhMuc_id = dm.id
     JOIN thuong_hieu th
        ON sp.thuongHieu_id = th.id
     WHERE sp.id = ?
       AND sp.trangThai = 1
       AND dm.trangThai = 1
       AND th.trangThai = 1"
);

$cauLenh->execute([$id]);

$sanPham = $cauLenh->fetch();

if (!$sanPham) {
    http_response_code(404);
    exit("Sản phẩm không tồn tại!");
}

// Lấy biến thể và tồn kho
$cauLenh = $ketNoi->prepare(
    "SELECT bt.id,
            bt.mauSac,
            bt.size,
            bt.giaBan,
            COALESCE(kh.soLuongTon, 0) AS soLuongTon
     FROM bien_the bt
     LEFT JOIN kho_hang kh
        ON bt.id = kh.bienThe_id
     WHERE bt.sanPham_id = ?
       AND bt.trangThai = 1
     ORDER BY bt.id"
);

$cauLenh->execute([$id]);

$danhSachBienThe = $cauLenh->fetchAll();

$danhSachMau = array_unique(
    array_column($danhSachBienThe, 'mauSac')
);

$duongDanAnh = 'hinh_anh/san_pham/'
    . basename($sanPham['hinhAnh'] ?? '');
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>
        <?= hienThi($sanPham['tenSP']) ?>
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <style>

        body {
            background: #fff7fa;
            font-family: Arial, sans-serif;
            color: #222;
        }

        .dau-trang {
            background: #ad1457;
            padding: 18px 0;
        }

        .khung-san-pham {
            background: white;
            border-radius: 20px;
            padding: 35px;
            box-shadow: 0 8px 30px rgba(0,0,0,.06);
        }

        .anh-san-pham {
            width: 100%;
            height: 480px;
            object-fit: contain;
            border-radius: 15px;
            background: #fafafa;
        }

        .thuong-hieu {
            color: #ad1457;
            letter-spacing: 3px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .gia-ban {
            color: #e91e63;
            font-size: 34px;
            font-weight: bold;
        }

        .nut-hong {
            background: #e91e63;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 10px;
            font-weight: bold;
        }

        .nut-hong:hover {
            background: #ad1457;
            color: white;
        }

        .nut-hong:disabled {
            background: #aaa;
            color: white;
        }

        .khung-mo-ta {
            background: white;
            border-radius: 15px;
            padding: 30px;
        }

        .chan-trang {
            background: #18181b;
            color: white;
            padding: 30px;
            margin-top: 50px;
        }

        @media (max-width: 768px) {

            .khung-san-pham {
                padding: 18px;
            }

            .anh-san-pham {
                height: 320px;
            }

        }

    </style>

</head>

<body>

<header class="dau-trang">

    <div class="container d-flex
                justify-content-between
                align-items-center">

        <a href="index.php"
           class="text-white text-decoration-none
                  fs-3 fw-bold">

            BADMINTON SHOP

        </a>

        <a href="index.php"
           class="btn btn-outline-light">

            <i class="bi bi-house"></i>

            Trang chủ

        </a>

    </div>

</header>

<main class="container py-4">

<?php if (!empty($_SESSION['thongBaoGioHang'])): ?>

    <div class="alert alert-success">

        <i class="bi bi-check-circle-fill"></i>

        <?= hienThi($_SESSION['thongBaoGioHang']) ?>

    </div>

    <?php unset($_SESSION['thongBaoGioHang']); ?>

<?php endif; ?>


    <!-- Đường dẫn điều hướng -->
    <div class="mb-4 text-secondary">

        <a href="index.php"
           class="text-decoration-none text-secondary">

            Trang chủ

        </a>

        /

        <?= hienThi($sanPham['tenDanhMuc']) ?>

        /

        <?= hienThi($sanPham['tenSP']) ?>

    </div>

    <div class="khung-san-pham">

        <div class="row g-5">

            <!-- Hình ảnh sản phẩm -->
            <div class="col-lg-6">

                <?php if (
                    !empty($sanPham['hinhAnh']) &&
                    is_file(__DIR__ . '/' . $duongDanAnh)
                ): ?>

                    <img
                        src="<?= hienThi($duongDanAnh) ?>"
                        alt="<?= hienThi($sanPham['tenSP']) ?>"
                        class="anh-san-pham">

                <?php else: ?>

                    <div class="bg-light rounded
                                text-center py-5">

                        <i class="bi bi-image fs-1"></i>

                        <p>Chưa có hình ảnh</p>

                    </div>

                <?php endif; ?>

            </div>

            <!-- Thông tin sản phẩm -->
            <div class="col-lg-6">

                <div class="thuong-hieu">

                    <?= hienThi(
                        $sanPham['tenThuongHieu']
                    ) ?>

                </div>

                <h1 class="fw-bold mt-3">

                    <?= hienThi($sanPham['tenSP']) ?>

                </h1>

                <p class="text-secondary">

                    Mã sản phẩm: SP<?= (int)$sanPham['id'] ?>

                </p>

                <div class="gia-ban"
                     id="giaBan">

                    Chọn màu và size

                </div>

                <hr>

                <form method="POST"
                      action="them_gio_hang.php"
                      id="formMuaHang">

                    <input type="hidden"
                           name="maBaoMat"
                           value="<?= hienThi($_SESSION['maBaoMat']) ?>">

                    <input type="hidden"
                           name="bienThe_id"
                           id="bienThe_id">

                    <!-- Chọn màu sắc -->
                    <div class="mb-4">

                        <label class="form-label fw-bold">

                            Màu sắc

                        </label>

                        <select id="mauSac"
                                class="form-select"
                                required>

                            <option value="">

                                -- Chọn màu sắc --

                            </option>

                            <?php foreach ($danhSachMau as $mau): ?>

                                <option value="<?= hienThi($mau) ?>">

                                    <?= hienThi($mau) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Chọn size -->
                    <div class="mb-4">

                        <label class="form-label fw-bold">

                            Kích thước

                        </label>

                        <select id="size"
                                class="form-select"
                                required disabled>

                            <option value="">

                                -- Chọn size --

                            </option>

                        </select>

                    </div>

                    <!-- Tồn kho -->
                    <div id="thongBaoTonKho"
                         class="mb-3 text-secondary">

                        Vui lòng chọn màu sắc và size.

                    </div>

                    <!-- Số lượng -->
                    <label class="form-label fw-bold">

                        Số lượng

                    </label>

                    <div class="input-group mb-4"
                         style="max-width: 170px">

                        <button type="button"
                                class="btn btn-outline-secondary"
                                id="giam">

                            −

                        </button>

                        <input type="number"
                               name="soLuong"
                               id="soLuong"
                               class="form-control text-center"
                               value="1"
                               min="1"
                               required
                               disabled>

                        <button type="button"
                                class="btn btn-outline-secondary"
                                id="tang">

                            +

                        </button>

                    </div>

                    <div class="mb-3">

                        Tạm tính:

                        <strong id="tamTinh"
                                class="text-danger">

                            0 đ

                        </strong>

                    </div>

                    <button type="submit"
                            class="nut-hong w-100"
                            id="nutThemGio"
                            disabled>

                        <i class="bi bi-cart-plus"></i>

                        THÊM VÀO GIỎ HÀNG

                    </button>

                </form>

                <div class="row mt-4 text-center">

                    <div class="col-4">

                        <i class="bi bi-truck fs-3 text-danger"></i>

                        <p class="small">Giao hàng</p>

                    </div>

                    <div class="col-4">

                        <i class="bi bi-shield-check fs-3 text-danger"></i>

                        <p class="small">Mua hàng an tâm</p>

                    </div>

                    <div class="col-4">

                        <i class="bi bi-headset fs-3 text-danger"></i>

                        <p class="small">Hỗ trợ khách hàng</p>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Mô tả sản phẩm -->
    <section class="khung-mo-ta mt-4">

        <h4 class="fw-bold mb-3">

            MÔ TẢ SẢN PHẨM

        </h4>

        <p>

            <?= nl2br(hienThi(
                $sanPham['moTa']
                ?: 'Chưa có mô tả sản phẩm.'
            )) ?>

        </p>

        <table class="table">

            <tr>

                <th>Thương hiệu</th>

                <td>

                    <?= hienThi(
                        $sanPham['tenThuongHieu']
                    ) ?>

                </td>

            </tr>

            <tr>

                <th>Danh mục</th>

                <td>

                    <?= hienThi(
                        $sanPham['tenDanhMuc']
                    ) ?>

                </td>

            </tr>

        </table>

    </section>

</main>

<footer class="chan-trang text-center">

    <h5>BADMINTON SHOP</h5>

    <p class="mb-0">Website bán quần áo cầu lông - Nhóm 5</p>

</footer>

<script>

// Dữ liệu biến thể lấy từ PHP
const danhSachBienThe = <?= json_encode(
    $danhSachBienThe,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_INVALID_UTF8_SUBSTITUTE
) ?>;

const mauSac = document.getElementById('mauSac');
const size = document.getElementById('size');
const soLuong = document.getElementById('soLuong');
const giaBan = document.getElementById('giaBan');
const tamTinh = document.getElementById('tamTinh');
const thongBao = document.getElementById('thongBaoTonKho');
const nutThemGio = document.getElementById('nutThemGio');
const bienThe_id = document.getElementById('bienThe_id');

let bienTheDangChon = null;

function dinhDangTien(tien) {

    return Number(tien).toLocaleString('vi-VN') + ' đ';

}

// Khi khách chọn màu
mauSac.addEventListener('change', function () {

    size.innerHTML =
        '<option value="">-- Chọn size --</option>';

    const danhSachSize = danhSachBienThe.filter(
        bt => bt.mauSac === mauSac.value
    );

    danhSachSize.forEach(function (bt) {

        const option = document.createElement('option');

        option.value = bt.id;

        option.textContent = bt.size +
            (Number(bt.soLuongTon) <= 0
                ? ' - Hết hàng'
                : '');

        size.appendChild(option);

    });

    size.disabled = !mauSac.value;

    capNhatBienThe();

});

// Khi khách chọn size
size.addEventListener('change', capNhatBienThe);

function capNhatBienThe() {

    bienTheDangChon = danhSachBienThe.find(
        bt => String(bt.id) === size.value
    ) || null;

    soLuong.value = 1;

    bienThe_id.value = '';

    nutThemGio.disabled = true;

    soLuong.disabled = true;

    if (!bienTheDangChon) {

        giaBan.textContent = 'Chọn màu và size';

        thongBao.textContent =
            'Vui lòng chọn màu sắc và size.';

        thongBao.className = 'mb-3 text-secondary';

        tamTinh.textContent = '0 đ';

        return;

    }

    giaBan.textContent =
        dinhDangTien(bienTheDangChon.giaBan);

    const tonKho = Number(
        bienTheDangChon.soLuongTon
    );

    if (tonKho <= 0) {

        thongBao.textContent = 'Sản phẩm đã hết hàng!';

        thongBao.className = 'mb-3 text-danger';

        tamTinh.textContent = '0 đ';

        return;

    }

    thongBao.textContent =
        'Còn ' + tonKho + ' sản phẩm trong kho';

    thongBao.className = 'mb-3 text-success';

    bienThe_id.value = bienTheDangChon.id;

    soLuong.max = tonKho;

    soLuong.disabled = false;

    nutThemGio.disabled = false;

    capNhatTamTinh();

}

function capNhatTamTinh() {

    if (!bienTheDangChon || soLuong.disabled) {

        return;

    }

    let sl = Math.floor(Number(soLuong.value));

    if (!Number.isFinite(sl) || sl < 1) {

        sl = 1;

    }

    const tonKho = Number(
        bienTheDangChon.soLuongTon
    );

    sl = Math.min(sl, tonKho);

    soLuong.value = sl;

    tamTinh.textContent = dinhDangTien(
        sl * Number(bienTheDangChon.giaBan)
    );

}

document.getElementById('tang')
    .addEventListener('click', function () {

        if (!soLuong.disabled) {

            soLuong.value = Number(soLuong.value) + 1;

            capNhatTamTinh();

        }

    });

document.getElementById('giam')
    .addEventListener('click', function () {

        if (!soLuong.disabled) {

            soLuong.value = Number(soLuong.value) - 1;

            capNhatTamTinh();

        }

    });

soLuong.addEventListener('change', capNhatTamTinh);

document.getElementById('formMuaHang')
    .addEventListener('submit', function (e) {

        capNhatTamTinh();

        if (!bienTheDangChon || nutThemGio.disabled) {

            e.preventDefault();

            alert('Vui lòng chọn sản phẩm còn hàng!');

        }

    });

</script>

</body>
</html>
