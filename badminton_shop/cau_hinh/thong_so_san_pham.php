<?php
// Danh sách tiêu chí dùng chung cho trang quản trị và trang so sánh.
// Mỗi thông số thuộc về mẫu sản phẩm, không thay thế thông tin biến thể.
function tsCauHinhTheoDanhMuc($tenDanhMuc)
{
    $ten = mb_strtolower(trim((string)$tenDanhMuc), 'UTF-8');
    if (strpos($ten, 'vợt') !== false) {
        return [
            'vot_trong_luong' => ['Trọng lượng tham khảo', 'Ví dụ: 4U (ghi rõ biến thể nếu cần)'],
            'vot_can_bang' => ['Điểm cân bằng', 'Nhẹ đầu / cân bằng / nặng đầu; ghi mm nếu có'],
            'vot_do_cung' => ['Độ cứng thân vợt', 'Dẻo / trung bình / cứng'],
            'vot_suc_cang' => ['Sức căng dây (lbs)', 'Ghi khoảng khuyến nghị hoặc mức tối đa, phân biệt rõ'],
            'vot_khung' => ['Chất liệu khung', 'Theo thông tin của nhà sản xuất'],
            'vot_than' => ['Chất liệu thân vợt', 'Theo thông tin của nhà sản xuất'],
            'vot_loi_choi' => ['Lối chơi phù hợp', 'Tấn công / phòng thủ / toàn diện'],
            'vot_trinh_do' => ['Trình độ phù hợp', 'Mới chơi / trung cấp / nâng cao'],
        ];
    }
    if (strpos($ten, 'giày') !== false) {
        return [
            'giay_trong_luong' => ['Trọng lượng', 'Ghi g/chiếc và size dùng để đo'],
            'giay_than' => ['Chất liệu thân giày', 'Theo thông tin của nhà sản xuất'],
            'giay_de' => ['Chất liệu đế giày', 'Theo thông tin của nhà sản xuất'],
            'giay_dem' => ['Công nghệ đệm', 'Tên công nghệ hoặc vật liệu đệm'],
            'giay_form' => ['Form giày', 'Ôm chân / tiêu chuẩn / rộng'],
            'giay_do_bam' => ['Độ bám / chống trượt', 'Mô tả thiết kế đế thực tế'],
            'giay_thoang' => ['Độ thoáng khí', 'Mô tả lưới hoặc cấu tạo thông khí'],
            'giay_ho_tro' => ['Hỗ trợ bàn chân', 'Mô tả công nghệ ổn định, chống xoắn nếu có'],
        ];
    }
    if (strpos($ten, 'balo') !== false || strpos($ten, 'ba lô') !== false || strpos($ten, 'ba-lô') !== false || strpos($ten, 'túi') !== false) {
        return [
            'balo_kich_thuoc' => ['Kích thước (cm)', 'Dài × rộng × cao'],
            'balo_so_ngan' => ['Số ngăn', 'Ghi số ngăn và ngăn đựng vợt/giày nếu có'],
            'balo_chat_lieu' => ['Chất liệu', 'Theo thông tin của nhà sản xuất'],
            'balo_chong_nuoc' => ['Khả năng kháng nước', 'Chỉ ghi khả năng đã được xác nhận'],
            'balo_trong_luong' => ['Trọng lượng', 'Ghi g hoặc kg'],
        ];
    }
    if (strpos($ten, 'quần') !== false || strpos($ten, 'áo') !== false || strpos($ten, 'trang phục') !== false) {
        return [
            'ao_chat_lieu' => ['Chất liệu vải', 'Thành phần và tỷ lệ vải nếu có'],
            'ao_kieu_dang' => ['Kiểu dáng', 'Regular fit / slim fit / rộng'],
            'ao_co_gian' => ['Độ co giãn', 'Mô tả chất vải thực tế'],
            'ao_tham_hut' => ['Khả năng thấm hút', 'Theo thông tin của nhà sản xuất'],
            'ao_thoang' => ['Độ thoáng khí', 'Mô tả công nghệ vải nếu có'],
        ];
    }
    return [];
}

function tsLayNhieu(PDO $ketNoi, array $ids)
{
    if (!$ids) return [];
    $dauHoi = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $ketNoi->prepare(
        "SELECT sanPham_id, maThongSo, giaTri FROM thong_so_san_pham
         WHERE sanPham_id IN ($dauHoi)"
    );
    $stmt->execute($ids);
    $ketQua = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $dong) {
        $ketQua[(int)$dong['sanPham_id']][$dong['maThongSo']] = $dong['giaTri'];
    }
    return $ketQua;
}
