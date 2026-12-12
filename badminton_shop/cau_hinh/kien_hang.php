<?php
function kienQuery($db,$sql,$args=[]){$q=$db->prepare($sql);$q->execute($args);return $q;}
function kienCheck($ok,$msg){if(!$ok) throw new RuntimeException($msg);}
function kienTien($v){return (int)round((float)$v*100);}
function kienDecimal($v){return intdiv($v,100).'.'.str_pad((string)($v%100),2,'0',STR_PAD_LEFT);}
function kienDanhSach($db,$id){
    $rows=kienQuery($db,'SELECT * FROM kien_hang WHERE donHang_id=? ORDER BY id',[$id])->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as &$r){
        $r['sanPham']=kienQuery($db,'SELECT ct.id AS chiTietDonHang_id,ct.tenSanPham,ct.mauSac,ct.size,k.soLuong FROM chi_tiet_kien_hang k JOIN chi_tiet_don_hang ct ON ct.id=k.chiTietDonHang_id WHERE k.kienHang_id=? AND ct.donHang_id=?',[$r['id'],$id])->fetchAll(PDO::FETCH_ASSOC);
    } unset($r);
    return $rows;
}
function kienTen($s){return ['ChoDongGoi'=>'Chờ đóng gói','DaDongGoi'=>'Đã đóng gói','DangGiaoHang'=>'Đang vận chuyển','DaGiaoHang'=>'Đã giao thành công'][$s]??$s;}
function kienEsc($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function kienDongBo($db,$id,$all){
    if($all){
        kienQuery($db,"UPDATE van_chuyen SET trangThai='DaGiaoHang',ngayNhan=NOW() WHERE donHang_id=?",[$id]);
        kienQuery($db,"UPDATE don_hang SET trangThai='HoanThanh' WHERE id=?",[$id]);
    }else{
        kienQuery($db,"UPDATE van_chuyen SET trangThai='DangGiaoHang',ngayGiao=COALESCE(ngayGiao,NOW()) WHERE donHang_id=?",[$id]);
        kienQuery($db,"UPDATE don_hang SET trangThai='DangGiao' WHERE id=?",[$id]);
    }
}
