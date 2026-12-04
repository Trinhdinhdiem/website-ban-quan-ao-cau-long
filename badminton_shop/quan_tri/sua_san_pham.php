
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$thongBao = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

// Lấy ID sản phẩm cần sửa
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit("ID sản phẩm không hợp lệ!");
}

// Lấy thông tin sản phẩm
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM san_pham WHERE id = ?"
);

$cauLenh->execute([$id]);

$sanPham = $cauLenh->fetch();

if (!$sanPham) {
    exit("Sản phẩm không tồn tại!");
}

$tenSP = $sanPham['tenSP'];
$moTa = $sanPham['moTa'] ?? '';
$hinhAnhCu = $sanPham['hinhAnh'];
$danhMuc_id = (int)$sanPham['danhMuc_id'];
$thuongHieu_id = (int)$sanPham['thuongHieu_id'];
$trangThai = $sanPham['trangThai'];

$thuMucAnh = __DIR__ . '/../hinh_anh/san_pham/';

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

// Xử lý khi nhấn cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tenSP = trim($_POST['tenSP'] ?? '');
    $moTa = trim($_POST['moTa'] ?? '');

    $danhMuc_id = (int)($_POST['danhMuc_id'] ?? 0);
    $thuongHieu_id = (int)($_POST['thuongHieu_id'] ?? 0);

    $trangThai = $_POST['trangThai'] ?? '';

    $hinhAnhMoi = $hinhAnhCu;
    $duongDanAnhMoi = null;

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

        $thongBao = "Danh mục không hợp lệ!";

    } elseif (!in_array(
        $thuongHieu_id,
        array_map('intval', array_column($danhSachThuongHieu, 'id')),
        true
    )) {

        $thongBao = "Thương hiệu không hợp lệ!";

    } elseif (!in_array($trangThai, ['0', '1'], true)) {

        $thongBao = "Trạng thái không hợp lệ!";

    } else {

        // Kiểm tra danh mục và thương hiệu đang hoạt động
        if ($trangThai === '1') {

            $kiemTra = $ketNoi->prepare(
                "SELECT dm.id
                 FROM danh_muc dm
                 JOIN thuong_hieu th ON th.id = ?
                 WHERE dm.id = ?
                 AND dm.trangThai = 1
                 AND th.trangThai = 1"
            );

            $kiemTra->execute([
                $thuongHieu_id,
                $danhMuc_id
            ]);

            if (!$kiemTra->fetch()) {
                $thongBao = "Danh mục hoặc thương hiệu đang ngừng hoạt động!";
            }
        }

        // Xử lý ảnh mới nếu người dùng chọn
        if (
            $thongBao === "" &&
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

                    $hinhAnhMoi = bin2hex(random_bytes(16))
                        . '.'
                        . $dinhDangChoPhep[$loaiAnh];

                    $duongDanAnhMoi = $thuMucAnh . $hinhAnhMoi;

                    if (!is_dir($thuMucAnh)) {

                        $thongBao = "Chưa có thư mục lưu ảnh!";

                    } elseif (!move_uploaded_file(
                        $tepAnh['tmp_name'],
                        $duongDanAnhMoi
                    )) {

                        $thongBao = "Không thể lưu hình ảnh mới!";

                    }
                }
            }
        }

        // Cập nhật cơ sở dữ liệu
        if ($thongBao === "") {

            try {

                $cauLenh = $ketNoi->prepare(
                    "UPDATE san_pham
                     SET tenSP = ?,
                         moTa = ?,
                         hinhAnh = ?,
                         danhMuc_id = ?,
                         thuongHieu_id = ?,
                         trangThai = ?
                     WHERE id = ?"
                );

                $cauLenh->execute([
                    $tenSP,
                    $moTa,
                    $hinhAnhMoi,
                    $danhMuc_id,
                    $thuongHieu_id,
                    $trangThai,
                    $id
                ]);

                $_SESSION['thongBaoSanPham'] =
                    "Cập nhật sản phẩm thành công!";

                header("Location: san_pham.php");
                exit();

            } catch (PDOException $e) {

                // Xóa ảnh mới nếu cập nhật thất bại
                if (
                    $duongDanAnhMoi !== null &&
                    is_file($duongDanAnhMoi)
                ) {
                    unlink($duongDanAnhMoi);
                }

                $thongBao = "Không thể cập nhật sản phẩm!";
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

    <title>Sửa sản phẩm - Badminton Shop</title>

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
            Sửa sản phẩm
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
                            ID sản phẩm
                        </label>

                        <input type="text"
                               class="form-control"
                               value="<?= $id ?>"
                               readonly>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Tên sản phẩm
                        </label>

                        <input type="text"
                               name="tenSP"
                               class="form-control"
                               maxlength="200"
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

                            <?php foreach ($danhSachDanhMuc as $danhMuc): ?>

                                <option value="<?= (int)$danhMuc['id'] ?>"
                                    <?= $danhMuc_id == $danhMuc['id'] ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($danhMuc['tenDanhMuc']) ?>

                                    <?= $danhMuc['trangThai'] == 0 ? ' (Ngừng hoạt động)' : '' ?>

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

                            <?php foreach ($danhSachThuongHieu as $thuongHieu): ?>

                                <option value="<?= (int)$thuongHieu['id'] ?>"
                                    <?= $thuongHieu_id == $thuongHieu['id'] ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($thuongHieu['tenThuongHieu']) ?>

                                    <?= $thuongHieu['trangThai'] == 0 ? ' (Ngừng hoạt động)' : '' ?>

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
                                  rows="5"><?= htmlspecialchars($moTa) ?></textarea>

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
                             alt="Ảnh sản phẩm"

                             <?php if (!empty($hinhAnhCu)): ?>

                                 src="../hinh_anh/san_pham/<?= rawurlencode(basename($hinhAnhCu)) ?>"

                             <?php else: ?>

                                 style="display: none;"

                             <?php endif; ?>
                        >

                        <p id="chuHuongDan"
                           class="text-muted"
                           <?= !empty($hinhAnhCu) ? 'style="display:none;"' : '' ?>>

                            Chưa có hình ảnh

                        </p>

                        <input type="file"
                               name="hinhAnh"
                               id="hinhAnh"
                               class="form-control mt-3"
                               accept="image/jpeg,image/png,image/webp">

                        <small class="text-muted">
                            JPG, PNG, WEBP - Tối đa 5MB
                        </small>

                        <p class="text-muted mt-3 mb-0">
                            Không chọn ảnh mới nếu muốn giữ ảnh cũ.
                        </p>

                    </div>

                </div>

            </div>

            <hr>

            <button type="submit"
                    class="btn btn-primary">
                Cập nhật sản phẩm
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

    const anhCu = anhXemTruoc.getAttribute('src');

    function khoiPhucAnhCu() {

        if (anhCu) {
            anhXemTruoc.src = anhCu;
            anhXemTruoc.style.display = 'block';
            chuHuongDan.style.display = 'none';
        } else {
            anhXemTruoc.removeAttribute('src');
            anhXemTruoc.style.display = 'none';
            chuHuongDan.style.display = 'block';
        }
    }

    hinhAnh.addEventListener('change', function () {

        const tep = this.files[0];

        if (!tep) {
            khoiPhucAnhCu();
            return;
        }

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(tep.type)) {
            alert('Định dạng hình ảnh không hợp lệ!');
            this.value = '';
            khoiPhucAnhCu();
            return;
        }

        if (tep.size > 5 * 1024 * 1024) {
            alert('Hình ảnh không được vượt quá 5MB!');
            this.value = '';
            khoiPhucAnhCu();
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
