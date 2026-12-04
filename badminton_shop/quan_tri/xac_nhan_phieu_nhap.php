<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

// Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: phieu_nhap.php");
    exit();
}

// Kiểm tra mã bảo mật
if (
    empty($_SESSION['maBaoMat']) ||
    !is_string($_POST['maBaoMat'] ?? null) ||
    !hash_equals(
        $_SESSION['maBaoMat'],
        $_POST['maBaoMat']
    )
) {
    exit("Yêu cầu không hợp lệ!");
}

// Lấy ID phiếu nhập
$id = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    exit("ID phiếu nhập không hợp lệ!");
}

try {

    // Bắt đầu giao dịch
    $ketNoi->beginTransaction();

    // Khóa phiếu nhập để tránh xác nhận hai lần
    $cauLenh = $ketNoi->prepare(
        "SELECT * FROM phieu_nhap
         WHERE id = ?
         FOR UPDATE"
    );

    $cauLenh->execute([$id]);

    $phieuNhap = $cauLenh->fetch();

    if (!$phieuNhap) {
        throw new RuntimeException(
            "Phiếu nhập không tồn tại!"
        );
    }

    if ($phieuNhap['trangThai'] !== 'ChoXacNhan') {
        throw new RuntimeException(
            "Phiếu nhập không còn ở trạng thái chờ xác nhận!"
        );
    }

    // Lấy chi tiết phiếu nhập
    $cauLenh = $ketNoi->prepare(
        "SELECT * FROM chi_tiet_phieu_nhap
         WHERE phieuNhap_id = ?
         ORDER BY bienThe_id ASC
         FOR UPDATE"
    );

    $cauLenh->execute([$id]);

    $danhSachChiTiet = $cauLenh->fetchAll();

    if (empty($danhSachChiTiet)) {
        throw new RuntimeException(
            "Phiếu nhập chưa có sản phẩm!"
        );
    }

    // Duyệt từng biến thể sản phẩm
    foreach ($danhSachChiTiet as $chiTiet) {

        $bienThe_id = (int)$chiTiet['bienThe_id'];
        $soLuongNhap = (int)$chiTiet['soLuong'];
        $giaNhap = (float)$chiTiet['giaNhap'];

        if ($soLuongNhap <= 0 || $giaNhap <= 0) {
            throw new RuntimeException(
                "Số lượng hoặc giá nhập không hợp lệ!"
            );
        }

        // Tạo bản ghi kho nếu chưa tồn tại
        $cauLenh = $ketNoi->prepare(
            "INSERT INTO kho_hang
                (bienThe_id, soLuongTon, giaVon)
             VALUES (?, 0, 0)
             ON DUPLICATE KEY UPDATE
                bienThe_id = bienThe_id"
        );

        $cauLenh->execute([$bienThe_id]);

        // Lấy và khóa tồn kho hiện tại
        $cauLenh = $ketNoi->prepare(
            "SELECT * FROM kho_hang
             WHERE bienThe_id = ?
             FOR UPDATE"
        );

        $cauLenh->execute([$bienThe_id]);

        $khoHang = $cauLenh->fetch();

        if (!$khoHang) {
            throw new RuntimeException(
                "Không tìm thấy thông tin kho!"
            );
        }

        $tonTruoc = (int)$khoHang['soLuongTon'];
        $giaVonCu = (float)$khoHang['giaVon'];

        // Tính tồn kho mới
        $tonSau = $tonTruoc + $soLuongNhap;

        // Tính giá vốn bình quân
        $giaVonMoi = round(
            (
                ($tonTruoc * $giaVonCu) +
                ($soLuongNhap * $giaNhap)
            ) / $tonSau,
            2
        );

        // Cập nhật tồn kho và giá vốn
        $cauLenh = $ketNoi->prepare(
            "UPDATE kho_hang
             SET soLuongTon = ?,
                 giaVon = ?
             WHERE bienThe_id = ?"
        );

        $cauLenh->execute([
            $tonSau,
            $giaVonMoi,
            $bienThe_id
        ]);

        // Ghi lịch sử nhập kho
        $cauLenh = $ketNoi->prepare(
            "INSERT INTO lich_su_kho
            (
                bienThe_id,
                taiKhoan_id,
                phieuNhap_id,
                loaiGiaoDich,
                soLuong,
                tonTruoc,
                tonSau,
                ngayGiaoDich,
                ghiChu
            )
            VALUES (?, ?, ?, 'Nhap', ?, ?, ?, NOW(), ?)"
        );

        $cauLenh->execute([
            $bienThe_id,
            $_SESSION['taiKhoan_id'],
            $id,
            $soLuongNhap,
            $tonTruoc,
            $tonSau,
            "Nhập hàng từ phiếu "
                . $phieuNhap['maPhieuNhap']
        ]);

    }

    // Cập nhật trạng thái phiếu nhập
    $cauLenh = $ketNoi->prepare(
        "UPDATE phieu_nhap
         SET trangThai = 'DaXacNhan'
         WHERE id = ?
           AND trangThai = 'ChoXacNhan'"
    );

    $cauLenh->execute([$id]);

    if ($cauLenh->rowCount() !== 1) {
        throw new RuntimeException(
            "Không thể cập nhật trạng thái phiếu!"
        );
    }

    // Hoàn tất giao dịch
    $ketNoi->commit();

    $_SESSION['thongBaoPhieuNhap'] =
        "Xác nhận phiếu nhập thành công! "
        . "Tồn kho đã được cập nhật.";

    header("Location: phieu_nhap.php");
    exit();

} catch (Throwable $e) {

    // Hoàn tác nếu xảy ra lỗi
    if ($ketNoi->inTransaction()) {
        $ketNoi->rollBack();
    }

    error_log($e->getMessage());

    if (
        $e instanceof RuntimeException &&
        !($e instanceof PDOException)
    ) {
        $thongBao = $e->getMessage();
    } else {
        $thongBao = "Xác nhận phiếu nhập thất bại!";
    }

    echo htmlspecialchars($thongBao);

    echo '<br><br>';

    echo '<a href="phieu_nhap.php">
            Quay về danh sách phiếu nhập
          </a>';
}