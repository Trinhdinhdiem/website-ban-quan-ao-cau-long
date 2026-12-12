<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';
require_once __DIR__ . '/cau_hinh/thanh_toan_qr.php';

kiemTraQuyen(['KhachHang']);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function traKetQua($thanhCong, $thongBao, $duLieu = [])
{
    echo json_encode(
        array_merge([
            'thanhCong' => $thanhCong,
            'thongBao' => $thongBao
        ], $duLieu),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

// Chỉ chấp nhận yêu cầu POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    traKetQua(false, 'Yêu cầu không hợp lệ!');
}

// Kiểm tra mã bảo mật
$maBaoMat = $_POST['maBaoMat'] ?? '';

if (
    !is_string($maBaoMat) ||
    empty($_SESSION['maBaoMat']) ||
    !hash_equals($_SESSION['maBaoMat'], $maBaoMat)
) {
    traKetQua(false, 'Mã bảo mật không hợp lệ!');
}

// Chỉ xử lý giao dịch mô phỏng
if (!laThanhToanMoPhong()) {
    traKetQua(false, 'Chế độ thanh toán không hợp lệ!');
}

$donHang_id = filter_input(
    INPUT_POST,
    'donHang_id',
    FILTER_VALIDATE_INT
);

if (!$donHang_id || $donHang_id < 1) {
    traKetQua(false, 'Đơn hàng không hợp lệ!');
}

try {
    $ketNoi->beginTransaction();

    // Kiểm tra đơn hàng thuộc khách hàng hiện tại
    $cauLenh = $ketNoi->prepare("
        SELECT dh.*
        FROM don_hang dh
        JOIN khach_hang kh
            ON dh.khachHang_id = kh.id
        WHERE dh.id = ?
          AND kh.taiKhoan_id = ?
          AND kh.trangThai = 1
        FOR UPDATE
    ");

    $cauLenh->execute([
        $donHang_id,
        $_SESSION['taiKhoan_id']
    ]);

    $donHang = $cauLenh->fetch();

    if (!$donHang) {
        throw new RuntimeException(
            'Không tìm thấy đơn hàng!'
        );
    }

    // Kiểm tra trạng thái đơn hàng
    if (!in_array(
        $donHang['trangThai'],
        ['ChoXacNhan', 'ChoThanhToan'],
        true
    )) {
        throw new RuntimeException(
            'Đơn hàng không thể thanh toán!'
        );
    }

    // Kiểm tra phương thức thanh toán
    $cauLenh = $ketNoi->prepare("
        SELECT tt.*, pt.tenPhuongThuc
        FROM thanh_toan tt
        JOIN phuong_thuc_thanh_toan pt
            ON tt.phuongThuc_id = pt.id
        WHERE tt.donHang_id = ?
        ORDER BY tt.id DESC
        LIMIT 1
        FOR UPDATE
    ");

    $cauLenh->execute([$donHang_id]);
    $thanhToan = $cauLenh->fetch();

    if (
        !$thanhToan ||
        $thanhToan['tenPhuongThuc'] !== 'ChuyenKhoan' ||
        $thanhToan['trangThai'] !== 'ChuaThanhToan' ||
        (float)$thanhToan['soTien'] !==
            (float)$donHang['tongTien'] ||
        (float)$donHang['tongTien'] <= 0
    ) {
        throw new RuntimeException(
            'Đơn hàng không đủ điều kiện tạo QR!'
        );
    }

    // Kiểm tra giao dịch đã thành công chưa
    $cauLenh = $ketNoi->prepare("
        SELECT id
        FROM thanh_toan_qr
        WHERE donHang_id = ?
          AND trangThai = 'ThanhCong'
          AND cheDo = 'MoPhong'
        LIMIT 1
        FOR UPDATE
    ");

    $cauLenh->execute([$donHang_id]);

    if ($cauLenh->fetch()) {
        $ketNoi->commit();

        traKetQua(true, 'Đã xác nhận thanh toán mô phỏng!', [
            'trangThai' => 'ThanhCong'
        ]);
    }

    // Đánh dấu các mã QR đã hết hạn
    $cauLenh = $ketNoi->prepare("
        UPDATE thanh_toan_qr
        SET trangThai = 'HetHan'
        WHERE donHang_id = ?
          AND trangThai = 'ChoThanhToan'
          AND cheDo = 'MoPhong'
          AND ngayHetHan <= NOW()
    ");

    $cauLenh->execute([$donHang_id]);

    // Hủy phiên QR cũ trước khi tạo phiên mới
    $cauLenh = $ketNoi->prepare("
        UPDATE thanh_toan_qr
        SET trangThai = 'DaHuy'
        WHERE donHang_id = ?
          AND trangThai = 'ChoThanhToan'
          AND cheDo = 'MoPhong'
    ");

    $cauLenh->execute([$donHang_id]);

    // Tạo mã xác thực ngẫu nhiên
    $maXacThuc = bin2hex(random_bytes(32));

    // Chỉ lưu mã băm trong cơ sở dữ liệu
    $maXacThucLuu = hash('sha256', $maXacThuc);

    $soTien = $donHang['tongTien'];
    $thoiHan = max(1, min(300, (int)$thoiHanQR));

    // Lưu phiên thanh toán
    $cauLenh = $ketNoi->prepare("
        INSERT INTO thanh_toan_qr (
            donHang_id,
            maXacThuc,
            soTien,
            ngayTao,
            ngayHetHan,
            trangThai,
            cheDo
        )
        VALUES (
            ?, ?, ?, NOW(),
            DATE_ADD(NOW(), INTERVAL ? SECOND),
            'ChoThanhToan',
            'MoPhong'
        )
    ");

    $cauLenh->execute([
        $donHang_id,
        $maXacThucLuu,
        $soTien,
        $thoiHan
    ]);

    $phienQR_id = $ketNoi->lastInsertId();

    $duongDanQR = layDuongDanThanhToanQR()
        . '/?ma=' . rawurlencode($maXacThuc);

    $ketNoi->commit();

    traKetQua(true, 'Tạo mã QR thành công!', [
        'phienQR_id' => (int)$phienQR_id,
        'donHang_id' => $donHang_id,
        'maDonHang' => $donHang['maDonHang'],
        'soTien' => $soTien,
        'duongDanQR' => $duongDanQR,
        'thoiHan' => $thoiHan,
        'trangThai' => 'ChoThanhToan'
    ]);

} catch (RuntimeException $e) {

    if ($ketNoi->inTransaction()) {
        $ketNoi->rollBack();
    }

    if ($e instanceof PDOException) {
        error_log($e->getMessage());
        traKetQua(false, 'Không thể tạo mã QR!');
    }

    traKetQua(false, $e->getMessage());

} catch (Throwable $e) {

    if ($ketNoi->inTransaction()) {
        $ketNoi->rollBack();
    }

    error_log($e->getMessage());

    traKetQua(false, 'Không thể tạo mã QR!');
}