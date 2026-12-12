<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../phpmailer/src/Exception.php';
require_once __DIR__ . '/../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/src/SMTP.php';

function guiEmail($emailNhan, $tieuDe, $noiDung)
{
    try {
        $cauHinh = require 'C:/xampp/bao_mat/gmail.php';

        $thu = new PHPMailer(true);

        $thu->isSMTP();
        $thu->Host = $cauHinh['mayChuSMTP'];
        $thu->SMTPAuth = true;
        $thu->Username = $cauHinh['email'];
        $thu->Password = $cauHinh['matKhauUngDung'];
        $thu->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $thu->Port = $cauHinh['congSMTP'];

        $thu->CharSet = 'UTF-8';
        $thu->Timeout = 20;
        $thu->SMTPDebug = 0;

        $thu->setFrom(
            $cauHinh['email'],
            $cauHinh['tenNguoiGui']
        );

        $thu->addAddress($emailNhan);

        $thu->isHTML(true);
        $thu->Subject = $tieuDe;
        $thu->Body = $noiDung;
        $thu->AltBody = strip_tags($noiDung);

        $thu->send();

        return true;

    } catch (\Throwable $loi) {
        error_log('BADMINTON SHOP: Gui email that bai.');
        return false;
    }
}