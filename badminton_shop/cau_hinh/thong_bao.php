<?php

require_once __DIR__ . '/ket_noi.php';

function taoThongBao(
    $taiKhoan_id,
    $tieuDe,
    $noiDung,
    $loaiThongBao = 'HeThong',
    $duongDan = null
) {
    global $ketNoi;

    $cauLenh = $ketNoi->prepare(
        "INSERT INTO thong_bao (
            taiKhoan_id,
            tieuDe,
            noiDung,
            loaiThongBao,
            duongDan,
            daDoc,
            ngayTao
        ) VALUES (?, ?, ?, ?, ?, 0, NOW())"
    );

    return $cauLenh->execute([
        $taiKhoan_id,
        $tieuDe,
        $noiDung,
        $loaiThongBao,
        $duongDan
    ]);
}

function demThongBaoChuaDoc($taiKhoan_id)
{
    global $ketNoi;

    $cauLenh = $ketNoi->prepare(
        "SELECT COUNT(*)
         FROM thong_bao
         WHERE taiKhoan_id = ?
         AND daDoc = 0"
    );

    $cauLenh->execute([$taiKhoan_id]);

    return (int)$cauLenh->fetchColumn();
}

function layDanhSachThongBao($taiKhoan_id)
{
    global $ketNoi;

    $cauLenh = $ketNoi->prepare(
        "SELECT *
         FROM thong_bao
         WHERE taiKhoan_id = ?
         ORDER BY ngayTao DESC, id DESC"
    );

    $cauLenh->execute([$taiKhoan_id]);

    return $cauLenh->fetchAll();
}