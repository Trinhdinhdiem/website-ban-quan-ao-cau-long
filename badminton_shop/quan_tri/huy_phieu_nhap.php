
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

    // Kiểm tra và khóa phiếu nhập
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

    // Không cho hủy phiếu đã xác nhận
    if ($phieuNhap['trangThai'] === 'DaXacNhan') {
        throw new RuntimeException(
            "Không thể hủy phiếu nhập đã xác nhận!"
        );
    }

    // Kiểm tra phiếu đã bị hủy
    if ($phieuNhap['trangThai'] === 'DaHuy') {
        throw new RuntimeException(
            "Phiếu nhập này đã bị hủy!"
        );
    }

    // Chỉ cho hủy phiếu đang chờ xác nhận
    if ($phieuNhap['trangThai'] !== 'ChoXacNhan') {
        throw new RuntimeException(
            "Trạng thái phiếu nhập không hợp lệ!"
        );
    }

    // Cập nhật trạng thái phiếu nhập
    $cauLenh = $ketNoi->prepare(
        "UPDATE phieu_nhap
         SET trangThai = 'DaHuy'
         WHERE id = ?
           AND trangThai = 'ChoXacNhan'"
    );

    $cauLenh->execute([$id]);

    if ($cauLenh->rowCount() !== 1) {
        throw new RuntimeException(
            "Không thể hủy phiếu nhập!"
        );
    }

    // Hoàn tất giao dịch
    $ketNoi->commit();

    $_SESSION['thongBaoPhieuNhap'] =
        "Hủy phiếu nhập thành công!";

    header("Location: phieu_nhap.php");
    exit();

} catch (Throwable $e) {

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
        $thongBao = "Hủy phiếu nhập thất bại!";
    }

    echo htmlspecialchars($thongBao);

    echo '<br><br>';

    echo '<a href="phieu_nhap.php">
            Quay về danh sách phiếu nhập
          </a>';
}
