
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$thongBao = "";
$tenSP = "";
$moTa = "";
$danhMuc_id = 0;
$thuongHieu_id = 0;
$trangThai = 1;

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

// Lấy danh mục đang hoạt động
$danhSachDanhMuc = $ketNoi->query(
    "SELECT * FROM danh_muc
     WHERE trangThai = 1
     ORDER BY thuTuHienThi ASC"
)->fetchAll();

// Lấy thương hiệu đang hoạt động
$danhSachThuongHieu = $ketNoi->query(
    "SELECT * FROM thuong_hieu
     WHERE trangThai = 1
     ORDER BY tenThuongHieu ASC"
)->fetchAll();

// Xử lý khi nhấn lưu sản phẩm
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tenSP = trim($_POST['tenSP'] ?? '');
    $moTa = trim($_POST['moTa'] ?? '');

    $danhMuc_id = (int)($_POST['danhMuc_id'] ?? 0);
    $thuongHieu_id = (int)($_POST['thuongHieu_id'] ?? 0);

    $trangThai = $_POST['trangThai'] ?? '';

    $hinhAnh = null;
    $duongDanAnh = null;

    // Kiểm tra dữ liệu
    if (!hash_equals(
        $_SESSION['maBaoMat'],
        $_POST['maBaoMat'] ?? ''
    )) {

        $thongBao = "Yêu cầu không hợp lệ!";

    } elseif ($tenSP === "") {

        $thongBao = "Vui lòng nhập tên sản phẩm!";

    } elseif (mb_strlen($tenSP) > 200) {

        $thongBao = "Tên sản phẩm không được quá 200 ký tự!";

    } elseif (!in_array(
        $danhMuc_id,
        array_map('intval', array_column($danhSachDanhMuc, 'id')),
        true
    )) {

        $thongBao = "Vui lòng chọn danh mục hợp lệ!";

    } elseif (!in_array(
        $thuongHieu_id,
        array_map('intval', array_column($danhSachThuongHieu, 'id')),
        true
    )) {

        $thongBao = "Vui lòng chọn thương hiệu hợp lệ!";

    } elseif (!in_array($trangThai, ['0', '1'], true)) {

        $thongBao = "Trạng thái không hợp lệ!";

    } else {

        // Kiểm tra hình ảnh tải lên
        if (
            isset($_FILES['hinhAnh']) &&
            $_FILES['hinhAnh']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $tepAnh = $_FILES['hinhAnh'];

            if ($tepAnh['error'] !== UPLOAD_ERR_OK) {

                $thongBao = "Tải hình ảnh thất bại!";

            } elseif ($tepAnh['size'] > 5 * 1024 * 1024) {

                $thongBao = "Hình ảnh không được vượt quá 5MB!";

            } else {

                $kiemTraTep = new finfo(FILEINFO_MIME_TYPE);

                $loaiAnh = $kiemTraTep->file(
                    $tepAnh['tmp_name']
                );

                $dinhDangChoPhep = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (
                    !isset($dinhDangChoPhep[$loaiAnh]) ||
                    @getimagesize($tepAnh['tmp_name']) === false
                ) {

                    $thongBao = "Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP!";

                } else {

                    // Tạo tên ảnh ngẫu nhiên
                    $hinhAnh = bin2hex(random_bytes(16))
                        . '.'
                        . $dinhDangChoPhep[$loaiAnh];

                    $thuMucAnh = __DIR__
                        . '/../hinh_anh/san_pham/';

                    $duongDanAnh = $thuMucAnh . $hinhAnh;

                    if (!is_dir($thuMucAnh)) {

                        $thongBao = "Chưa có thư mục lưu ảnh!";

                    } elseif (!move_uploaded_file(
                        $tepAnh['tmp_name'],
                        $duongDanAnh
                    )) {

                        $thongBao = "Không thể lưu hình ảnh!";

                    }
                }
            }
        }

        // Lưu sản phẩm nếu không có lỗi
        if ($thongBao === "") {

            try {

                $cauLenh = $ketNoi->prepare(
                    "INSERT INTO san_pham
                    (
                        tenSP,
                        moTa,
                        hinhAnh,
                        trangThai,
                        danhMuc_id,
                        thuongHieu_id
                    )
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $cauLenh->execute([
                    $tenSP,
                    $moTa,
                    $hinhAnh,
                    $trangThai,
                    $danhMuc_id,
                    $thuongHieu_id
                ]);

                $_SESSION['thongBaoSanPham'] =
                    "Thêm sản phẩm thành công!";

                header("Location: san_pham.php");
                exit();

            } catch (PDOException $e) {

                // Xóa ảnh nếu lưu dữ liệu thất bại
                if (
                    $duongDanAnh !== null &&
                    is_file($duongDanAnh)
                ) {
                    unlink($duongDanAnh);
                }

                $thongBao = "Không thể thêm sản phẩm!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Thêm sản phẩm - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
        }

        .khung-noi-dung {
            max-width: 950px;
            margin: 30px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        #anhXemTruoc {
            width: 100%;
            max-height: 320px;
            object-fit: contain;
            border-radius: 10px;
            display: none;
        }

        .khung-anh {
            border: 2px dashed #ced4da;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            background: #f8f9fa;
        }
    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark">

    <div class="container">

        <a class="navbar-brand fw-bold" href="index.php">
            BADMINTON - QUẢN TRỊ
        </a>

        <a href="san_pham.php"
           class="btn btn-outline-light">
            Quay về sản phẩm
        </a>

    </div>

</nav>

<div class="container">

    <div class="khung-noi-dung">

        <h2 class="fw-bold mb-4">
            Thêm sản phẩm mới
        </h2>

        <?php if ($thongBao !== ""): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($thongBao) ?>
            </div>

        <?php endif; ?>

        <form method="POST"
              enctype="multipart/form-data">

            <input type="hidden"
                   name="maBaoMat"
                   value="<?= htmlspecialchars($_SESSION['maBaoMat']) ?>">

            <div class="row g-4">

                <div class="col-md-7">

                    <div class="mb-3">

                        <label class="form-label">
                            Tên sản phẩm
                            <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="tenSP"
                               class="form-control"
                               maxlength="200"
                               placeholder="Nhập tên sản phẩm"
                               value="<?= htmlspecialchars($tenSP) ?>"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Danh mục
                        </label>

                        <select name="danhMuc_id"
                                class="form-select"
                                required>

                            <option value="">
                                -- Chọn danh mục --
                            </option>

                            <?php foreach ($danhSachDanhMuc as $danhMuc): ?>

                                <option value="<?= (int)$danhMuc['id'] ?>"
                                    <?= $danhMuc_id == $danhMuc['id'] ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($danhMuc['tenDanhMuc']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Thương hiệu
                        </label>

                        <select name="thuongHieu_id"
                                class="form-select"
                                required>

                            <option value="">
                                -- Chọn thương hiệu --
                            </option>

                            <?php foreach ($danhSachThuongHieu as $thuongHieu): ?>

                                <option value="<?= (int)$thuongHieu['id'] ?>"
                                    <?= $thuongHieu_id == $thuongHieu['id'] ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($thuongHieu['tenThuongHieu']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Mô tả sản phẩm
                        </label>

                        <textarea name="moTa"
                                  class="form-control"
                                  rows="5"
                                  placeholder="Nhập mô tả sản phẩm"><?= htmlspecialchars($moTa) ?></textarea>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Trạng thái
                        </label>

                        <select name="trangThai"
                                class="form-select">

                            <option value="1"
                                <?= $trangThai == 1 ? 'selected' : '' ?>>
                                Hoạt động
                            </option>

                            <option value="0"
                                <?= $trangThai == 0 ? 'selected' : '' ?>>
                                Ngừng hoạt động
                            </option>

                        </select>

                    </div>

                </div>

                <div class="col-md-5">

                    <label class="form-label">
                        Hình ảnh sản phẩm
                    </label>

                    <div class="khung-anh">

                        <img id="anhXemTruoc"
                             alt="Ảnh xem trước">

                        <p id="chuHuongDan"
                           class="text-muted py-5">
                            Chưa chọn hình ảnh
                        </p>

                        <input type="file"
                               name="hinhAnh"
                               id="hinhAnh"
                               class="form-control mt-3"
                               accept="image/jpeg,image/png,image/webp">

                        <small class="text-muted">
                            JPG, PNG, WEBP - Tối đa 5MB
                        </small>

                    </div>

                </div>

            </div>

            <hr>

            <button type="submit"
                    class="btn btn-success">
                Lưu sản phẩm
            </button>

            <a href="san_pham.php"
               class="btn btn-secondary">
                Hủy bỏ
            </a>

        </form>

    </div>

</div>

<script>
    const hinhAnh = document.getElementById('hinhAnh');
    const anhXemTruoc = document.getElementById('anhXemTruoc');
    const chuHuongDan = document.getElementById('chuHuongDan');

    hinhAnh.addEventListener('change', function () {

        const tep = this.files[0];

        if (!tep) {
            anhXemTruoc.removeAttribute('src');
            anhXemTruoc.style.display = 'none';
            chuHuongDan.style.display = 'block';
            return;
        }

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(tep.type)) {
            alert('Định dạng hình ảnh không hợp lệ!');
            this.value = '';
            anhXemTruoc.style.display = 'none';
            chuHuongDan.style.display = 'block';
            return;
        }

        if (tep.size > 5 * 1024 * 1024) {
            alert('Hình ảnh không được vượt quá 5MB!');
            this.value = '';
            anhXemTruoc.style.display = 'none';
            chuHuongDan.style.display = 'block';
            return;
        }

        const docTep = new FileReader();

        docTep.onload = function (suKien) {

            anhXemTruoc.src = suKien.target.result;
            anhXemTruoc.style.display = 'block';
            chuHuongDan.style.display = 'none';

        };

        docTep.readAsDataURL(tep);

    });
</script>

</body>
</html>
