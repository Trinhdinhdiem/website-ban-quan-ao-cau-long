<?php
require_once __DIR__.'/kien_hang.php';
function huyMoiNhat($db,$id,$lock=false){
    return kienQuery($db,'SELECT * FROM yeu_cau_huy_don WHERE donHang_id=? ORDER BY id DESC LIMIT 1'.($lock?' FOR UPDATE':''),[$id])->fetch(PDO::FETCH_ASSOC);
}
function huyDangCho($yc){return $yc && $yc['trangThai']==='ChoDuyet';}
function huyLyDo($v){
    kienCheck(is_string($v)&&trim($v)!==''&&mb_strlen(trim($v))<=500,'Vui lòng nhập lý do từ 1 đến 500 ký tự.');
    return trim($v);
}
function huyKiemTra($db,$dh){
    $id=$dh['id'];
    kienCheck(in_array($dh['trangThai'],['ChoXacNhan','DaXacNhan'],true),'Đơn không còn được phép hủy.');
    $tt=kienQuery($db,'SELECT * FROM thanh_toan WHERE donHang_id=? FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);
    kienCheck($tt,'Thiếu thông tin thanh toán.');
    foreach($tt as $t) kienCheck($t['trangThai']==='ChuaThanhToan','Đơn đã thanh toán cần xử lý hoàn tiền riêng.');
    $qr=kienQuery($db,"SELECT CASE WHEN trangThai='ChoThanhToan' AND ngayHetHan<=NOW() THEN 'HetHan' ELSE trangThai END FROM thanh_toan_qr WHERE donHang_id=? FOR UPDATE",[$id])->fetchAll(PDO::FETCH_COLUMN);
    kienCheck(!in_array('ThanhCong',$qr,true),'Đơn QR đã thanh toán cần hoàn tiền riêng.');
    kienCheck(!in_array('ChoThanhToan',$qr,true),'Phiên QR đang chờ thanh toán. Vui lòng đợi hết hạn trước khi hủy.');
    $vc=kienQuery($db,'SELECT * FROM van_chuyen WHERE donHang_id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
    kienCheck($vc && $vc['trangThai']==='ChoGiaoHang','Đơn đã bàn giao hoặc không còn chờ giao.');
    $ks=kienQuery($db,'SELECT * FROM kien_hang WHERE donHang_id=? ORDER BY id FOR UPDATE',[$id])->fetchAll(PDO::FETCH_ASSOC);
    foreach($ks as $k) kienCheck(in_array($k['trangThai'],['ChoDongGoi','DaDongGoi'],true)&&empty($k['ngayGiao']),'Đã bàn giao một phần đơn, không thể hủy toàn bộ.');
}
function huyThucHien($db,$dh,$lyDo,$actor){
    $id=$dh['id'];
    huyKiemTra($db,$dh);
    $items=kienQuery($db,'SELECT bienThe_id,SUM(soLuong) AS soLuong FROM chi_tiet_don_hang WHERE donHang_id=? GROUP BY bienThe_id ORDER BY bienThe_id',[$id])->fetchAll(PDO::FETCH_ASSOC);
    kienCheck($items,'Đơn không có sản phẩm.');
    foreach($items as $sp){
        $b=(int)$sp['bienThe_id'];$n=(int)$sp['soLuong'];
        $ls=kienQuery($db,"SELECT COALESCE(SUM(CASE WHEN loaiGiaoDich='Xuat' THEN soLuong ELSE 0 END),0) daXuat, COALESCE(SUM(CASE WHEN loaiGiaoDich='HoanHang' THEN soLuong ELSE 0 END),0) daHoan FROM lich_su_kho WHERE donHang_id=? AND bienThe_id=?",[$id,$b])->fetch(PDO::FETCH_ASSOC);
        kienCheck($n>0&&(int)$ls['daXuat']===$n&&(int)$ls['daHoan']===0,'Lịch sử xuất kho không khớp hoặc đã hoàn hàng.');
        $k=kienQuery($db,'SELECT * FROM kho_hang WHERE bienThe_id=? FOR UPDATE',[$b])->fetch(PDO::FETCH_ASSOC);
        kienCheck($k,'Không tìm thấy tồn kho.');
        $old=(int)$k['soLuongTon'];$new=$old+$n;
        kienCheck(kienQuery($db,'UPDATE kho_hang SET soLuongTon=? WHERE id=?',[$new,$k['id']])->rowCount()===1,'Không thể hoàn kho.');
        kienQuery($db,"INSERT INTO lich_su_kho(bienThe_id,taiKhoan_id,donHang_id,loaiGiaoDich,soLuong,tonTruoc,tonSau,ngayGiaoDich,ghiChu) VALUES(?,?,?,'HoanHang',?,?,?,NOW(),?)",[$b,$actor,$id,$n,$old,$new,'Hoàn kho do hủy đơn '.$dh['maDonHang']]);
    }
    kienQuery($db,"UPDATE kien_hang SET trangThai='DaHuy',tienThuHo=0 WHERE donHang_id=?",[$id]);
    kienCheck(kienQuery($db,"UPDATE van_chuyen SET trangThai='DaHuy' WHERE donHang_id=? AND trangThai='ChoGiaoHang'",[$id])->rowCount()===1,'Không thể hủy vận chuyển.');
    kienCheck(kienQuery($db,"UPDATE don_hang SET trangThai='DaHuy',lyDoHuy=? WHERE id=? AND trangThai IN ('ChoXacNhan','DaXacNhan')",[$lyDo,$id])->rowCount()===1,'Không thể hủy đơn.');
}
