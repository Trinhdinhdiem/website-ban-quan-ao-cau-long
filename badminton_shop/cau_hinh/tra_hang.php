<?php
require_once __DIR__.'/kien_hang.php';
function thE($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function thMoney($v){return number_format((float)$v, ((float)$v==floor((float)$v)?0:2),',','.').' đ';}
function thText($v,$max){kienCheck(is_string($v)&&trim($v)!==''&&mb_strlen(trim($v))<=$max,'Thông tin nhập không hợp lệ.');return trim($v);}
function thStatus($s){return ['ChoDuyet'=>'Chờ duyệt','ChoGuiHang'=>'Chờ gửi trả hàng','DangTraHang'=>'Đang trả hàng','ChoHoanTien'=>'Chờ hoàn tiền','DaHoanTien'=>'Đã hoàn tiền','TuChoi'=>'Đã từ chối'][$s]??$s;}
function thOrder($db,$id,$admin=false,$lock=false){
 $sql='SELECT dh.*,kh.taiKhoan_id FROM don_hang dh JOIN khach_hang kh ON kh.id=dh.khachHang_id WHERE dh.id=?';
 $args=[$id];if(!$admin){$sql.=' AND kh.taiKhoan_id=? AND kh.trangThai=1';$args[]=$_SESSION['taiKhoan_id'];}
 $r=kienQuery($db,$sql.($lock?' FOR UPDATE':''),$args)->fetch(PDO::FETCH_ASSOC);
 kienCheck($r,'Không tìm thấy đơn hàng.');return $r;
}
function thItems($db,$dh){
 $id=$dh['id'];
 $rows=kienQuery($db,"SELECT ct.*,bt.hinhAnh AS anhBienThe,sp.hinhAnh AS anhSanPham,
 (SELECT COALESCE(SUM(t.soLuong),0) FROM chi_tiet_tra_hang t JOIN yeu_cau_tra_hang y ON y.id=t.yeuCau_id WHERE t.chiTietDonHang_id=ct.id AND y.trangThai<>'TuChoi') AS daTra,
 (SELECT COALESCE(SUM(t.soTienHoan),0) FROM chi_tiet_tra_hang t JOIN yeu_cau_tra_hang y ON y.id=t.yeuCau_id WHERE t.chiTietDonHang_id=ct.id AND y.trangThai<>'TuChoi') AS tienDaTra,
 (SELECT COALESCE(SUM(k.soLuong),0) FROM chi_tiet_kien_hang k JOIN kien_hang kh ON kh.id=k.kienHang_id WHERE k.chiTietDonHang_id=ct.id AND kh.donHang_id=ct.donHang_id AND kh.trangThai='DaGiaoHang' AND kh.ngayNhan BETWEEN NOW()-INTERVAL 7 DAY AND NOW()) AS duocTra
 FROM chi_tiet_don_hang ct LEFT JOIN bien_the bt ON bt.id=ct.bienThe_id LEFT JOIN san_pham sp ON sp.id=bt.sanPham_id WHERE ct.donHang_id=? ORDER BY ct.id",[$id])->fetchAll(PDO::FETCH_ASSOC);
 $has=kienQuery($db,'SELECT COUNT(*) FROM kien_hang WHERE donHang_id=?',[$id])->fetchColumn();
 $old=!$has && kienQuery($db,"SELECT COUNT(*) FROM van_chuyen WHERE donHang_id=? AND trangThai='DaGiaoHang' AND ngayNhan BETWEEN NOW()-INTERVAL 7 DAY AND NOW()",[$id])->fetchColumn();
 $gross=0;foreach($rows as $r)$gross+=kienTien($r['donGia'])*(int)$r['soLuong'];
 $discount=kienTien($dh['tienGiamGia']);$valid=$gross>0&&$gross===kienTien($dh['tienHang'])&&$discount>=0&&$discount<=$gross;
 $running=0;
 foreach($rows as &$r){
  $n=(int)$r['soLuong'];$g=kienTien($r['donGia'])*$n;
  $net=$valid?($g-((int)round($discount*($running+$g)/$gross)-(int)round($discount*$running/$gross))):0;
  $running+=$g;$r['net']=$net;
  $r['conTra']=$valid?max(0,min($n,$old?$n:(int)$r['duocTra'])-(int)$r['daTra']):0;
 }unset($r);return $rows;
}
function thPayment($db,$dh,$lock=false){
 $rows=kienQuery($db,"SELECT * FROM thanh_toan WHERE donHang_id=? AND trangThai='DaThanhToan'".($lock?' FOR UPDATE':''),[$dh['id']])->fetchAll(PDO::FETCH_ASSOC);
 return count($rows)===1 && kienTien($rows[0]['soTien'])===kienTien($dh['tongTien'])?$rows[0]:null;
}
function thImage($r,$prefix=''){
 foreach(['anhBienThe'=>'bien_the','anhSanPham'=>'san_pham'] as $col=>$dir){
  $name=basename((string)($r[$col]??''));if($name!==''&&is_file(dirname(__DIR__).'/hinh_anh/'.$dir.'/'.$name))return $prefix.'hinh_anh/'.$dir.'/'.rawurlencode($name);
 }return '';
}
function thNotify($db,$dh,$rid,$title,$msg){
 kienQuery($db,"INSERT INTO thong_bao(taiKhoan_id,tieuDe,noiDung,loaiThongBao,duongDan,daDoc,ngayTao) VALUES(?,?,?,'TraHang',?,0,NOW())",[$dh['taiKhoan_id'],$title,$msg.' · Đơn '.$dh['maDonHang'],'tra_hang.php?id='.$dh['id'].'&yc='.$rid]);
}
function thProofDir(){return dirname(dirname(__DIR__),2).DIRECTORY_SEPARATOR.'badminton_tra_hang_rieng';}
function thUploads(){
 $f=$_FILES['anh']??null;kienCheck(is_array($f)&&is_array($f['error'])&&count($f['error'])<=3,'Chọn tối đa 3 ảnh.');
 $out=[];foreach($f['error'] as $i=>$err){
  if($err===UPLOAD_ERR_NO_FILE)continue;
  kienCheck($err===UPLOAD_ERR_OK&&is_uploaded_file($f['tmp_name'][$i])&&$f['size'][$i]<=5*1024*1024,'Ảnh tối đa 5 MB.');
  $info=@getimagesize($f['tmp_name'][$i]);$mime=$info['mime']??'';
  kienCheck(in_array($mime,['image/jpeg','image/png','image/webp'],true)&&$info[0]*$info[1]<=25000000,'Chỉ nhận JPG, PNG, WEBP hợp lệ.');
  $out[]=[$f['tmp_name'][$i],bin2hex(random_bytes(24)).'.'.['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]];
 }kienCheck($out,'Cần ít nhất một ảnh minh chứng.');return $out;
}
function thRequests($db,$id){return kienQuery($db,'SELECT y.*,h.soTien,h.maGiaoDich,h.ngayHoanTien FROM yeu_cau_tra_hang y LEFT JOIN hoan_tien h ON h.yeuCau_id=y.id WHERE y.donHang_id=? ORDER BY y.id DESC',[$id])->fetchAll(PDO::FETCH_ASSOC);}
function thDetails($db,$rid){return kienQuery($db,"SELECT t.*,ct.tenSanPham,ct.mauSac,ct.size,ct.bienThe_id,bt.hinhAnh anhBienThe,sp.hinhAnh anhSanPham FROM chi_tiet_tra_hang t JOIN chi_tiet_don_hang ct ON ct.id=t.chiTietDonHang_id LEFT JOIN bien_the bt ON bt.id=ct.bienThe_id LEFT JOIN san_pham sp ON sp.id=bt.sanPham_id WHERE t.yeuCau_id=? ORDER BY ct.bienThe_id, t.id",[$rid])->fetchAll(PDO::FETCH_ASSOC);}

function thProofData($name){
 if(!is_string($name)||!preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/D',$name))return '';
 $p=thProofDir().DIRECTORY_SEPARATOR.$name;
 if(!is_file($p)||!is_readable($p)||filesize($p)>5*1024*1024)return '';
 $info=@getimagesize($p);$mime=$info['mime']??'';
 if(!in_array($mime,['image/jpeg','image/png','image/webp'],true))return '';
 $bytes=@file_get_contents($p);
 return $bytes===false?'':'data:'.$mime.';base64,'.base64_encode($bytes);
}
