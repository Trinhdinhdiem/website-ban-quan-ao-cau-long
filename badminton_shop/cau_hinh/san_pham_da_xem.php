<?php
// Lưu tối đa 8 sản phẩm đã xem trong phiên PHP, không cần tạo bảng mới.
// Tách lịch sử khách vãng lai và tài khoản đăng nhập.
function sxgLayId()
{
    $chuSoHuu = isset($_SESSION['taiKhoan_id'])
        ? 'tk:' . (int)$_SESSION['taiKhoan_id']
        : 'khach';
    $lichSu = $_SESSION['sanPhamDaXem'] ?? [];

    if (!is_array($lichSu) || ($lichSu['chuSoHuu'] ?? '') !== $chuSoHuu) {
        $_SESSION['sanPhamDaXem'] = ['chuSoHuu' => $chuSoHuu, 'ids' => []];
    }

    $ids = $_SESSION['sanPhamDaXem']['ids'] ?? [];
    if (!is_array($ids)) {
        return [];
    }
    return array_slice(array_values(array_unique(array_filter(
        array_map('intval', $ids),
        function ($id) { return $id > 0; }
    ))), 0, 8);
}

// Ghi lại khi khách thực sự mở một sản phẩm hợp lệ.
function sxgGhiNhan($sanPham_id)
{
    $id = (int)$sanPham_id;
    if ($id <= 0) return;

    $ids = sxgLayId();
    $ids = array_values(array_filter($ids, function ($cu) use ($id) {
        return $cu !== $id;
    }));
    array_unshift($ids, $id);
    $_SESSION['sanPhamDaXem']['ids'] = array_slice($ids, 0, 8);
}

function sxgXoaLichSu()
{
    sxgLayId();
    $_SESSION['sanPhamDaXem']['ids'] = [];
}

// Chỉ lưu ID. Luôn truy vấn giá và tình trạng sản phẩm hiện tại từ MySQL.
function sxgLayDanhSach($ketNoi)
{
    $ids = sxgLayId();
    if (!$ids) return [];

    $dauHoi = implode(',', array_fill(0, count($ids), '?'));

    try {
        $cauLenh = $ketNoi->prepare(
            "SELECT sp.id, sp.tenSP, sp.hinhAnh, th.tenThuongHieu,
                    (SELECT MIN(bt.giaBan) FROM bien_the bt
                     WHERE bt.sanPham_id = sp.id AND bt.trangThai = 1 AND bt.giaBan > 0) AS giaThapNhat,
                    (SELECT MAX(bt.giaBan) FROM bien_the bt
                     WHERE bt.sanPham_id = sp.id AND bt.trangThai = 1 AND bt.giaBan > 0) AS giaCaoNhat,
                    EXISTS (SELECT 1 FROM bien_the bt
                            JOIN kho_hang kh ON kh.bienThe_id = bt.id
                            WHERE bt.sanPham_id = sp.id AND bt.trangThai = 1
                              AND bt.giaBan > 0 AND kh.soLuongTon > 0) AS conHang
             FROM san_pham sp
             JOIN danh_muc dm ON dm.id = sp.danhMuc_id
             JOIN thuong_hieu th ON th.id = sp.thuongHieu_id
             WHERE sp.id IN ($dauHoi)
               AND sp.trangThai = 1 AND dm.trangThai = 1 AND th.trangThai = 1"
        );
        $cauLenh->execute($ids);
        $theoId = [];
        foreach ($cauLenh->fetchAll(PDO::FETCH_ASSOC) as $sp) {
            $theoId[(int)$sp['id']] = $sp;
        }

        // Hiển thị sản phẩm vừa xem gần nhất trước, bỏ sản phẩm đã ẩn/xóa.
        $ketQua = [];
        foreach ($ids as $id) {
            if (isset($theoId[$id])) $ketQua[] = $theoId[$id];
        }
        return $ketQua;
    } catch (Throwable $e) {
        // Lỗi lịch sử xem không được làm hỏng trang chủ.
        error_log('Lỗi sản phẩm đã xem: ' . $e->getMessage());
        return [];
    }
}
