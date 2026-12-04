
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$thongBao = "";

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

// Lấy danh sách nhà cung cấp đang hợp tác
$danhSachNhaCungCap = $ketNoi->query(
    "SELECT * FROM nha_cung_cap
     WHERE trangThai = 1
     ORDER BY tenNhaCungCap"
)->fetchAll();

// Lấy danh sách biến thể sản phẩm
$danhSachBienThe = $ketNoi->query(
    "SELECT bt.id, bt.mauSac, bt.size,
            sp.tenSP
     FROM bien_the bt
     JOIN san_pham sp
         ON bt.sanPham_id = sp.id
     WHERE bt.trangThai = 1
       AND sp.trangThai = 1
     ORDER BY sp.tenSP, bt.id"
)->fetchAll();

// Xử lý lưu phiếu nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nhaCungCap_id = filter_var(
        $_POST['nhaCungCap_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $danhSachId = $_POST['bienThe_id'] ?? [];
    $danhSachSoLuong = $_POST['soLuong'] ?? [];
    $danhSachGiaNhap = $_POST['giaNhap'] ?? [];

    $ghiChu = trim($_POST['ghiChu'] ?? '');

    try {

        // Kiểm tra mã bảo mật
        if (!hash_equals(
            $_SESSION['maBaoMat'],
            $_POST['maBaoMat'] ?? ''
        )) {
            throw new RuntimeException(
                "Yêu cầu không hợp lệ!"
            );
        }

        if (!$nhaCungCap_id || $nhaCungCap_id < 1) {
            throw new RuntimeException(
                "Vui lòng chọn nhà cung cấp!"
            );
        }

        if (
            !is_array($danhSachId) ||
            !is_array($danhSachSoLuong) ||
            !is_array($danhSachGiaNhap) ||
            count($danhSachId) === 0 ||
            count($danhSachId) > 100 ||
            count($danhSachId) !== count($danhSachSoLuong) ||
            count($danhSachId) !== count($danhSachGiaNhap)
        ) {
            throw new RuntimeException(
                "Danh sách sản phẩm không hợp lệ!"
            );
        }

        // Bắt đầu giao dịch
        $ketNoi->beginTransaction();

        // Kiểm tra nhà cung cấp
        $kiemTra = $ketNoi->prepare(
            "SELECT id FROM nha_cung_cap
             WHERE id = ? AND trangThai = 1
             FOR UPDATE"
        );

        $kiemTra->execute([$nhaCungCap_id]);

        if (!$kiemTra->fetch()) {
            throw new RuntimeException(
                "Nhà cung cấp không hợp lệ!"
            );
        }

        $tongTien = 0;
        $chiTiet = [];
        $daChon = [];

        foreach ($danhSachId as $viTri => $id) {

            $bienThe_id = filter_var(
                $id,
                FILTER_VALIDATE_INT
            );

            $soLuong = filter_var(
                $danhSachSoLuong[$viTri] ?? '',
                FILTER_VALIDATE_INT
            );

            $giaNhap = filter_var(
                $danhSachGiaNhap[$viTri] ?? '',
                FILTER_VALIDATE_INT
            );

            if (
                !$bienThe_id ||
                $bienThe_id < 1 ||
                !$soLuong ||
                $soLuong < 1 ||
                $soLuong > 100000 ||
                !$giaNhap ||
                $giaNhap < 1 ||
                $giaNhap > 100000000
            ) {
                throw new RuntimeException(
                    "Sản phẩm, số lượng hoặc giá nhập không hợp lệ!"
                );
            }

            // Không cho chọn trùng biến thể
            if (in_array($bienThe_id, $daChon, true)) {
                throw new RuntimeException(
                    "Không được chọn trùng biến thể!"
                );
            }

            $daChon[] = $bienThe_id;

            // Kiểm tra biến thể tồn tại
            $kiemTra = $ketNoi->prepare(
                "SELECT bt.id
                 FROM bien_the bt
                 JOIN san_pham sp
                     ON bt.sanPham_id = sp.id
                 WHERE bt.id = ?
                   AND bt.trangThai = 1
                   AND sp.trangThai = 1"
            );

            $kiemTra->execute([$bienThe_id]);

            if (!$kiemTra->fetch()) {
                throw new RuntimeException(
                    "Biến thể sản phẩm không hợp lệ!"
                );
            }

            $thanhTien = $soLuong * $giaNhap;

            $tongTien += $thanhTien;

            $chiTiet[] = [
                $bienThe_id,
                $soLuong,
                $giaNhap,
                $thanhTien
            ];
        }

        // Tự động tạo mã phiếu nhập
        $maPhieuNhap = "PN"
            . date("YmdHis")
            . strtoupper(bin2hex(random_bytes(3)));

        // Lưu thông tin phiếu nhập
        $cauLenh = $ketNoi->prepare(
            "INSERT INTO phieu_nhap
            (
                maPhieuNhap,
                nhaCungCap_id,
                taiKhoan_id,
                ngayNhap,
                tongTien,
                trangThai,
                ghiChu
            )
            VALUES (?, ?, ?, NOW(), ?, 'ChoXacNhan', ?)"
        );

        $cauLenh->execute([
            $maPhieuNhap,
            $nhaCungCap_id,
            $_SESSION['taiKhoan_id'],
            $tongTien,
            $ghiChu
        ]);

        $phieuNhap_id = $ketNoi->lastInsertId();

        // Lưu chi tiết phiếu nhập
        $cauLenh = $ketNoi->prepare(
            "INSERT INTO chi_tiet_phieu_nhap
            (
                phieuNhap_id,
                bienThe_id,
                soLuong,
                giaNhap,
                thanhTien
            )
            VALUES (?, ?, ?, ?, ?)"
        );

        foreach ($chiTiet as $dong) {

            $cauLenh->execute([
                $phieuNhap_id,
                $dong[0],
                $dong[1],
                $dong[2],
                $dong[3]
            ]);
        }

        // Hoàn tất giao dịch
        $ketNoi->commit();

        $_SESSION['thongBaoPhieuNhap'] =
            "Tạo phiếu nhập thành công!";

        header("Location: phieu_nhap.php");
        exit();

    } catch (Throwable $e) {

        if ($ketNoi->inTransaction()) {
            $ketNoi->rollBack();
        }

        if (
            $e instanceof RuntimeException &&
            !($e instanceof PDOException)
        ) {
            $thongBao = $e->getMessage();
        } else {
            $thongBao = "Không thể tạo phiếu nhập!";
            error_log($e->getMessage());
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

    <title>Tạo phiếu nhập hàng</title>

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
            font-size: 28px;
            font-weight: bold;
            color: #dc3545;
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

        <a href="phieu_nhap.php"
           class="btn btn-outline-light">

            Quay về phiếu nhập

        </a>

    </div>

</nav>

<div class="container-fluid px-4 mt-4">

    <h2 class="fw-bold mb-4">
        Tạo phiếu nhập hàng
    </h2>

    <?php if ($thongBao !== ""): ?>

        <div class="alert alert-danger">

            <?= htmlspecialchars($thongBao) ?>

        </div>

    <?php endif; ?>

    <form method="POST">

        <input type="hidden"
               name="maBaoMat"
               value="<?= htmlspecialchars($_SESSION['maBaoMat']) ?>">

        <!-- Thông tin phiếu nhập -->
        <div class="khung-noi-dung">

            <h4 class="fw-bold mb-3">
                Thông tin phiếu nhập
            </h4>

            <div class="row g-3">

                <div class="col-md-4">

                    <label class="form-label">
                        Mã phiếu nhập
                    </label>

                    <input type="text"
                           class="form-control"
                           value="Tự động tạo"
                           readonly>

                </div>

                <div class="col-md-4">

                    <label class="form-label">
                        Nhà cung cấp
                    </label>

                    <select name="nhaCungCap_id"
                            class="form-select"
                            required>

                        <option value="">
                            -- Chọn nhà cung cấp --
                        </option>

                        <?php foreach ($danhSachNhaCungCap as $ncc): ?>

                            <option value="<?= (int)$ncc['id'] ?>">

                                <?= htmlspecialchars(
                                    $ncc['tenNhaCungCap']
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-md-4">

                    <label class="form-label">
                        Người lập phiếu
                    </label>

                    <input type="text"
                           class="form-control"
                           value="<?= htmlspecialchars($_SESSION['tenDangNhap']) ?>"
                           readonly>

                </div>

            </div>

        </div>

        <!-- Danh sách sản phẩm nhập -->
        <div class="khung-noi-dung">

            <h4 class="fw-bold mb-3">
                Sản phẩm nhập hàng
            </h4>

            <div class="table-responsive">

                <table class="table table-bordered align-middle">

                    <thead class="table-dark">

                        <tr>

                            <th style="min-width: 280px">
                                Biến thể sản phẩm
                            </th>

                            <th>Số lượng</th>

                            <th>Giá nhập (VNĐ)</th>

                            <th>Thành tiền</th>

                            <th>Thao tác</th>

                        </tr>

                    </thead>

                    <tbody id="danhSachNhap">

                    </tbody>

                </table>

            </div>

            <button type="button"
                    class="btn btn-success"
                    onclick="themDong()">

                + Thêm sản phẩm

            </button>

            <hr>

            <div class="text-end">

                <h5>Tổng tiền nhập hàng:</h5>

                <div class="tong-tien"
                     id="tongTien">

                    0 đ

                </div>

            </div>

        </div>

        <!-- Ghi chú -->
        <div class="khung-noi-dung">

            <label class="form-label fw-bold">
                Ghi chú
            </label>

            <textarea name="ghiChu"
                      class="form-control"
                      rows="3"
                      placeholder="Nhập ghi chú nếu có"></textarea>

            <div class="alert alert-info mt-3">

                Phiếu nhập sau khi lưu sẽ ở trạng thái
                chờ xác nhận. Số lượng tồn kho chưa
                được cập nhật.

            </div>

            <button type="submit"
                    class="btn btn-primary">

                Lưu phiếu nhập

            </button>

            <a href="phieu_nhap.php"
               class="btn btn-secondary">

                Hủy bỏ

            </a>

        </div>

    </form>

</div>

<!-- Mẫu dòng sản phẩm -->
<template id="mauDong">

    <tr>

        <td>

            <select name="bienThe_id[]"
                    class="form-select"
                    required>

                <option value="">
                    -- Chọn sản phẩm --
                </option>

                <?php foreach ($danhSachBienThe as $bt): ?>

                    <option value="<?= (int)$bt['id'] ?>">

                        <?= htmlspecialchars(
                            $bt['tenSP']
                            . " - "
                            . $bt['mauSac']
                            . " - Size "
                            . $bt['size']
                        ) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </td>

        <td>

            <input type="number"
                   name="soLuong[]"
                   class="form-control so-luong"
                   min="1"
                   max="100000"
                   value="1"
                   oninput="tinhTongTien()"
                   required>

        </td>

        <td>

            <input type="number"
                   name="giaNhap[]"
                   class="form-control gia-nhap"
                   min="1"
                   max="100000000"
                   placeholder="Nhập giá"
                   oninput="tinhTongTien()"
                   required>

        </td>

        <td class="thanh-tien text-danger fw-bold">

            0 đ

        </td>

        <td>

            <button type="button"
                    class="btn btn-danger btn-sm"
                    onclick="xoaDong(this)">

                Xóa

            </button>

        </td>

    </tr>

</template>

<script>

    function dinhDangTien(soTien) {

        return Number(soTien)
            .toLocaleString('vi-VN') + ' đ';

    }

    function themDong() {

        const danhSach = document.getElementById(
            'danhSachNhap'
        );

        if (danhSach.rows.length >= 100) {
            alert('Chỉ được thêm tối đa 100 dòng!');
            return;
        }

        const mau = document.getElementById(
            'mauDong'
        );

        danhSach.appendChild(
            mau.content.cloneNode(true)
        );

        tinhTongTien();

    }

    function xoaDong(nut) {

        const danhSach = document.getElementById(
            'danhSachNhap'
        );

        if (danhSach.rows.length <= 1) {

            alert('Phải có ít nhất một sản phẩm!');
            return;

        }

        nut.closest('tr').remove();

        tinhTongTien();

    }

    function tinhTongTien() {

        let tongTien = 0;

        const danhSachDong = document.querySelectorAll(
            '#danhSachNhap tr'
        );

        danhSachDong.forEach(function(dong) {

            const soLuong = Number(
                dong.querySelector('.so-luong').value
            ) || 0;

            const giaNhap = Number(
                dong.querySelector('.gia-nhap').value
            ) || 0;

            const thanhTien = soLuong * giaNhap;

            dong.querySelector(
                '.thanh-tien'
            ).textContent = dinhDangTien(thanhTien);

            tongTien += thanhTien;

        });

        document.getElementById(
            'tongTien'
        ).textContent = dinhDangTien(tongTien);

    }

    // Tạo sẵn một dòng khi mở trang
    themDong();

</script>

</body>
</html>
