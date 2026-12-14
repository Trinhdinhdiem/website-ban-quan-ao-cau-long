<?php
$cheDoThanhToanQR = 'MoPhong';

$duongDanThanhToanQR = 'https://cbs-pdf-oil-telling.trycloudflare.com';

$thoiHanQR = 300;

function layDuongDanThanhToanQR() {
    global $duongDanThanhToanQR;
    return rtrim($duongDanThanhToanQR, '/');
}

function laThanhToanMoPhong() {
    global $cheDoThanhToanQR;
    return $cheDoThanhToanQR === 'MoPhong';
}