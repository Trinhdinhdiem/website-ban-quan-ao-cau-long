
<?php
require_once __DIR__ . '/cau_hinh/phan_quyen.php';

kiemTraQuyen(['KhachHang']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dia_chi.php");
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

$hanhDong = $_POST['hanhDong'] ?? '';

$id = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
);

if (
    !in_array(
        $hanhDong,
        ['luu', 'xoa', 'macDinh'],
        true
    ) ||
    $id === false ||
    $id === null ||
    $id < 0 ||
    ($hanhDong !== 'luu' && $id < 1)
) {
    exit("Dữ liệu không hợp lệ!");
}

function layChuoi($tenTruong) {

    $giaTri = $_POST[$tenTruong] ?? '';

    return is_string($giaTri)
        ? trim($giaTri) : '';

}

try {

    $ketNoi->beginTransaction();

    // Khóa khách hàng để tránh nhiều địa chỉ mặc định
    $cauLenh = $ketNoi->prepare(
        "SELECT id FROM khach_hang
         WHERE taiKhoan_id = ?
           AND trangThai = 1
         FOR UPDATE"
    );

    $cauLenh->execute([
        $_SESSION['taiKhoan_id']
    ]);

    $khachHang = $cauLenh->fetch();

    if (!$khachHang) {

        throw new RuntimeException(
            "Khách hàng không hợp lệ!"
        );

    }

    $khachHang_id = (int)$khachHang['id'];

    // Kiểm tra quyền sở hữu địa chỉ
    if ($id > 0) {

        $cauLenh = $ketNoi->prepare(
            "SELECT * FROM dia_chi
             WHERE id = ?
               AND khachHang_id = ?
             FOR UPDATE"
        );

        $cauLenh->execute([
            $id,
            $khachHang_id
        ]);

        $diaChi = $cauLenh->fetch();

        if (!$diaChi) {

            throw new RuntimeException(
                "Địa chỉ không thuộc tài khoản của bạn!"
            );

        }

    }

    // Thêm hoặc chỉnh sửa địa chỉ
    if ($hanhDong === 'luu') {

        $tenNguoiNhan = layChuoi('tenNguoiNhan');
        $sdt = layChuoi('sdt');
        $tinhThanh = layChuoi('tinhThanh');
        $phuongXa = layChuoi('phuongXa');
        $diaChiChiTiet = layChuoi('diaChiChiTiet');

        $macDinh =
            ($_POST['macDinh'] ?? '') === '1'
                ? 1 : 0;

        if (
            $tenNguoiNhan === '' ||
            $sdt === '' ||
            $tinhThanh === '' ||
            $phuongXa === '' ||
            $diaChiChiTiet === ''
        ) {

            throw new RuntimeException(
                "Vui lòng nhập đầy đủ thông tin!"
            );

        }

        if (!preg_match('/^0[0-9]{9}$/', $sdt)) {

            throw new RuntimeException(
                "Số điện thoại phải có 10 chữ số!"
            );

        }

        if (
            mb_strlen($tenNguoiNhan) > 100 ||
            mb_strlen($tinhThanh) > 100 ||
            mb_strlen($phuongXa) > 100 ||
            mb_strlen($diaChiChiTiet) > 255
        ) {

            throw new RuntimeException(
                "Thông tin địa chỉ quá dài!"
            );

        }

        // Địa chỉ đầu tiên tự động làm mặc định
        $cauLenh = $ketNoi->prepare(
            "SELECT COUNT(*) FROM dia_chi
             WHERE khachHang_id = ?"
        );

        $cauLenh->execute([$khachHang_id]);

        $soDiaChi = (int)$cauLenh->fetchColumn();

        if ($soDiaChi === 0) {
            $macDinh = 1;
        }

        // Bỏ mặc định ở các địa chỉ cũ
        if ($macDinh === 1) {

            $cauLenh = $ketNoi->prepare(
                "UPDATE dia_chi
                 SET macDinh = 0
                 WHERE khachHang_id = ?"
            );

            $cauLenh->execute([$khachHang_id]);

        }

        if ($id > 0) {

            // Cập nhật địa chỉ
            $cauLenh = $ketNoi->prepare(
                "UPDATE dia_chi
                 SET tenNguoiNhan = ?,
                     sdt = ?,
                     tinhThanh = ?,
                     phuongXa = ?,
                     diaChiChiTiet = ?,
                     macDinh = ?
                 WHERE id = ?
                   AND khachHang_id = ?"
            );

            $cauLenh->execute([
                $tenNguoiNhan,
                $sdt,
                $tinhThanh,
                $phuongXa,
                $diaChiChiTiet,
                $macDinh,
                $id,
                $khachHang_id
            ]);

            $thongBao =
                "Cập nhật địa chỉ thành công!";

        } else {

            // Thêm địa chỉ mới
            $cauLenh = $ketNoi->prepare(
                "INSERT INTO dia_chi
                    (khachHang_id,
                     tenNguoiNhan,
                     sdt,
                     tinhThanh,
                     phuongXa,
                     diaChiChiTiet,
                     macDinh)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $cauLenh->execute([
                $khachHang_id,
                $tenNguoiNhan,
                $sdt,
                $tinhThanh,
                $phuongXa,
                $diaChiChiTiet,
                $macDinh
            ]);

            $thongBao =
                "Thêm địa chỉ thành công!";

        }

    } elseif ($hanhDong === 'macDinh') {

        // Bỏ mặc định của tất cả địa chỉ cũ
        $cauLenh = $ketNoi->prepare(
            "UPDATE dia_chi
             SET macDinh = 0
             WHERE khachHang_id = ?"
        );

        $cauLenh->execute([$khachHang_id]);

        // Đặt địa chỉ được chọn làm mặc định
        $cauLenh = $ketNoi->prepare(
            "UPDATE dia_chi
             SET macDinh = 1
             WHERE id = ?
               AND khachHang_id = ?"
        );

        $cauLenh->execute([
            $id,
            $khachHang_id
        ]);

        $thongBao =
            "Đã thay đổi địa chỉ mặc định!";

    } elseif ($hanhDong === 'xoa') {

        // Không xóa địa chỉ đã liên kết đơn hàng
        $cauLenh = $ketNoi->prepare(
            "SELECT COUNT(*) FROM don_hang
             WHERE diaChi_id = ?"
        );

        $cauLenh->execute([$id]);

        if ((int)$cauLenh->fetchColumn() > 0) {

            throw new RuntimeException(
                "Địa chỉ đã được sử dụng trong đơn hàng, không thể xóa!"
            );

        }

        $cauLenh = $ketNoi->prepare(
            "DELETE FROM dia_chi
             WHERE id = ?
               AND khachHang_id = ?"
        );

        $cauLenh->execute([
            $id,
            $khachHang_id
        ]);

        $thongBao =
            "Đã xóa địa chỉ thành công!";

    }

    // Đảm bảo còn địa chỉ thì phải có mặc định
    $cauLenh = $ketNoi->prepare(
        "SELECT COUNT(*) FROM dia_chi
         WHERE khachHang_id = ?
           AND macDinh = 1"
    );

    $cauLenh->execute([$khachHang_id]);

    if ((int)$cauLenh->fetchColumn() === 0) {

        $cauLenh = $ketNoi->prepare(
            "SELECT id FROM dia_chi
             WHERE khachHang_id = ?
             ORDER BY id ASC
             LIMIT 1"
        );

        $cauLenh->execute([$khachHang_id]);

        $idMacDinh = $cauLenh->fetchColumn();

        if ($idMacDinh) {

            $cauLenh = $ketNoi->prepare(
                "UPDATE dia_chi
                 SET macDinh = 1
                 WHERE id = ?
                   AND khachHang_id = ?"
            );

            $cauLenh->execute([
                $idMacDinh,
                $khachHang_id
            ]);

        }

    }

    $ketNoi->commit();

    $_SESSION['thongBaoDiaChi'] = $thongBao;

    $_SESSION['loaiThongBaoDiaChi'] = 'success';

} catch (Throwable $e) {

    if ($ketNoi->inTransaction()) {
        $ketNoi->rollBack();
    }

    error_log($e->getMessage());

    $_SESSION['thongBaoDiaChi'] =
        ($e instanceof RuntimeException &&
         !($e instanceof PDOException))
        ? $e->getMessage()
        : "Xử lý địa chỉ thất bại!";

    $_SESSION['loaiThongBaoDiaChi'] = 'danger';

}

header("Location: dia_chi.php");
exit();
