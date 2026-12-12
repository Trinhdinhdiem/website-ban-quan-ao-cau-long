
<?php

function tinhKhuyenMai(
    PDO $ketNoi,
    string $maKhuyenMai,
    array $danhSachSanPham,
    bool $khoa = false
) {

    $maKhuyenMai = strtoupper(
        trim($maKhuyenMai)
    );

    if ($maKhuyenMai === '') {
        throw new RuntimeException(
            'Vui lòng nhập mã giảm giá!'
        );
    }

    // Tìm chương trình khuyến mãi
    $sql = "
        SELECT *,
            CASE
                WHEN NOW() < ngayBatDau THEN 1
                ELSE 0
            END AS chuaBatDau,
            CASE
                WHEN NOW() > ngayKetThuc THEN 1
                ELSE 0
            END AS daHetHan
        FROM khuyen_mai
        WHERE maKhuyenMai = ?
    ";

    if ($khoa) {
        $sql .= " FOR UPDATE";
    }

    $cauLenh = $ketNoi->prepare($sql);
    $cauLenh->execute([$maKhuyenMai]);

    $khuyenMai = $cauLenh->fetch();

    if (!$khuyenMai) {
        throw new RuntimeException(
            'Mã giảm giá không tồn tại!'
        );
    }

    // Kiểm tra trạng thái
    if ((int)$khuyenMai['trangThai'] !== 1) {
        throw new RuntimeException(
            'Mã giảm giá đã ngừng áp dụng!'
        );
    }

    if ((int)$khuyenMai['chuaBatDau'] === 1) {
        throw new RuntimeException(
            'Mã giảm giá chưa đến thời gian áp dụng!'
        );
    }

    if ((int)$khuyenMai['daHetHan'] === 1) {
        throw new RuntimeException(
            'Mã giảm giá đã hết hạn!'
        );
    }

    // Lấy danh sách sản phẩm được áp dụng
    $sql = "
        SELECT sanPham_id
        FROM chi_tiet_khuyen_mai
        WHERE khuyenMai_id = ?
    ";

    if ($khoa) {
        $sql .= " FOR UPDATE";
    }

    $cauLenh = $ketNoi->prepare($sql);

    $cauLenh->execute([
        $khuyenMai['id']
    ]);

    $sanPhamApDung = array_map(
        'intval',
        $cauLenh->fetchAll(PDO::FETCH_COLUMN)
    );

    $tienHang = 0;
    $tienHangApDung = 0;

    // Tính tổng tiền sản phẩm
    foreach ($danhSachSanPham as $sp) {

        $thanhTien =
            (float)$sp['giaBan']
            * (int)$sp['soLuong'];

        $tienHang += $thanhTien;

        // Không có liên kết nghĩa là áp dụng tất cả
        if (
            empty($sanPhamApDung)
            || in_array(
                (int)$sp['sanPham_id'],
                $sanPhamApDung,
                true
            )
        ) {
            $tienHangApDung += $thanhTien;
        }
    }

    // Kiểm tra đơn hàng tối thiểu
    if (
        $tienHang
        < (float)$khuyenMai['donToiThieu']
    ) {
        throw new RuntimeException(
            'Đơn hàng chưa đạt giá trị tối thiểu '
            . number_format(
                $khuyenMai['donToiThieu'],
                0,
                ',',
                '.'
            )
            . ' đ!'
        );
    }

    // Kiểm tra sản phẩm áp dụng
    if ($tienHangApDung <= 0) {
        throw new RuntimeException(
            'Không có sản phẩm phù hợp với mã giảm giá!'
        );
    }

    // Tính tiền giảm giá
    if ($khuyenMai['loaiGiam'] === 'PhanTram') {

        $tienGiamGia =
            $tienHangApDung
            * (float)$khuyenMai['giaTriGiam']
            / 100;

    } elseif ($khuyenMai['loaiGiam'] === 'TienMat') {

        $tienGiamGia =
            (float)$khuyenMai['giaTriGiam'];

    } else {

        throw new RuntimeException(
            'Loại khuyến mãi không hợp lệ!'
        );
    }

    // Giới hạn mức giảm tối đa
    if ($khuyenMai['giamToiDa'] !== null) {

        $tienGiamGia = min(
            $tienGiamGia,
            (float)$khuyenMai['giamToiDa']
        );
    }

    // Không giảm vượt quá tiền sản phẩm
    $tienGiamGia = max(
        0,
        min(
            round($tienGiamGia),
            $tienHangApDung
        )
    );

    if ($tienGiamGia <= 0) {
        throw new RuntimeException(
            'Mã không tạo ra khoản giảm giá hợp lệ!'
        );
    }

    return [
        'khuyenMai_id' => (int)$khuyenMai['id'],
        'maKhuyenMai' => $khuyenMai['maKhuyenMai'],
        'tenKhuyenMai' => $khuyenMai['tenKhuyenMai'],
        'tienGiamGia' => $tienGiamGia
    ];
}
