<?php
session_start();

require_once __DIR__ . '/cau_hinh/ket_noi.php';

header('Cache-Control: no-store');

if (empty($_SESSION['datLaiMatKhau'])) {
    header('Location: quen_mat_khau.php');
    exit;
}

if (empty($_SESSION['maBaoMat'])) {
    $_SESSION['maBaoMat'] = bin2hex(random_bytes(32));
}

$duLieu = $_SESSION['datLaiMatKhau'];

$taiKhoan_id = (int)$duLieu['taiKhoan_id'];
$otp_id = (int)$duLieu['otp_id'];

$thongBao = '';
$thanhCong = false;

function layOTP($ketNoi, $otp_id, $taiKhoan_id, $khoa = false) {

    $sql = "
        SELECT *,
        TIMESTAMPDIFF(
            SECOND, NOW(), ngayHetHan
        ) AS thoiGianConLai
        FROM dat_lai_mat_khau
        WHERE id = ?
        AND taiKhoan_id = ?
    ";

    if ($khoa) {
        $sql .= " FOR UPDATE";
    }

    $cauLenh = $ketNoi->prepare($sql);

    $cauLenh->execute([
        $otp_id,
        $taiKhoan_id
    ]);

    return $cauLenh->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $maBaoMat = $_POST['maBaoMat'] ?? '';

    $maOTP = is_string($_POST['maOTP'] ?? null)
        ? trim($_POST['maOTP']) : '';

    if (!is_string($maBaoMat) ||
        !hash_equals($_SESSION['maBaoMat'], $maBaoMat)) {

        $thongBao = 'Yêu cầu không hợp lệ!';

    } elseif (!preg_match('/^[0-9]{6}$/D', $maOTP)) {

        $thongBao = 'Vui lòng nhập đủ 6 chữ số!';

    } else {

        try {

            $ketNoi->beginTransaction();

            $cauLenh = $ketNoi->prepare("
                SELECT tk.id, tk.phienBanDangNhap
                FROM tai_khoan tk
                JOIN khach_hang kh
                    ON kh.taiKhoan_id = tk.id
                JOIN vai_tro vt
                    ON vt.id = tk.vaiTro_id
                WHERE tk.id = ?
                AND kh.email = ?
                AND tk.trangThai = 1
                AND kh.trangThai = 1
                AND vt.tenVaiTro = 'KhachHang'
                FOR UPDATE
            ");

            $cauLenh->execute([
                $taiKhoan_id,
                $duLieu['email']
            ]);

            $taiKhoan = $cauLenh->fetch();

            $otp = layOTP(
                $ketNoi,
                $otp_id,
                $taiKhoan_id,
                true
            );

            if (!$taiKhoan || !$otp) {

                $thongBao = 'Yêu cầu xác thực không hợp lệ!';

            } elseif ((int)$otp['daSuDung'] === 1) {

                $thongBao = 'Mã OTP không còn sử dụng được!';

            } elseif ((int)$otp['thoiGianConLai'] <= 0) {

                $thongBao = 'Mã OTP đã hết hạn!';

            } elseif ((int)$otp['soLanNhapSai'] >= 5) {

                $thongBao = 'Bạn đã nhập sai quá nhiều lần!';

            } elseif (!password_verify(
                $maOTP,
                $otp['maOTP']
            )) {

                $soLanSai = (int)$otp['soLanNhapSai'] + 1;

                $cauLenh = $ketNoi->prepare("
                    UPDATE dat_lai_mat_khau
                    SET soLanNhapSai = ?,
                        daSuDung = ?
                    WHERE id = ?
                ");

                $cauLenh->execute([
                    $soLanSai,
                    $soLanSai >= 5 ? 1 : 0,
                    $otp_id
                ]);

                $conLai = max(0, 5 - $soLanSai);

                if ($conLai > 0) {

                    $thongBao =
                        'Mã OTP không chính xác! Bạn còn '
                        . $conLai . ' lần thử.';

                } else {

                    $thongBao =
                        'Bạn đã nhập sai 5 lần. Vui lòng yêu cầu mã mới!';
                }

            } else {

                // Vô hiệu hóa mã OTP đã xác thực

                $cauLenh = $ketNoi->prepare("
                    UPDATE dat_lai_mat_khau
                    SET daSuDung = 1
                    WHERE id = ?
                ");

                $cauLenh->execute([$otp_id]);

                $thanhCong = true;
            }

            $ketNoi->commit();

            if ($thanhCong) {

                session_regenerate_id(true);

                $_SESSION['xacThucOTP'] = [
                    'taiKhoan_id' => $taiKhoan_id,
                    'otp_id' => $otp_id,
                    'email' => $duLieu['email'],
                    'phienBanDangNhap' =>
                        (int)$taiKhoan['phienBanDangNhap'],
                    'hetHan' => time() + 300
                ];

                unset($_SESSION['datLaiMatKhau']);

                header('Location: dat_lai_mat_khau.php', true, 303);
                exit;
            }

        } catch (Throwable $loi) {

            if ($ketNoi->inTransaction()) {
                $ketNoi->rollBack();
            }

            $thanhCong = false;

            error_log('Loi xac thuc OTP.');

            $thongBao = 'Hệ thống gặp lỗi. Vui lòng thử lại!';
        }
    }
}

$otp = layOTP(
    $ketNoi,
    $otp_id,
    $taiKhoan_id
);

$thoiGian = $otp
    ? max(0, (int)$otp['thoiGianConLai'])
    : 0;

$biKhoa = !$otp
    || (int)$otp['daSuDung'] === 1
    || (int)$otp['soLanNhapSai'] >= 5
    || $thoiGian <= 0;

?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Xác thực OTP | BADMINTON SHOP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>

        body {
            margin: 0;
            background: #fff5f8;
            font-family: Arial, sans-serif;
        }

        .thanh-dau {
            background: white;
            padding: 22px;
            box-shadow: 0 3px 15px #00000008;
        }

        .logo {
            color: #e91e63;
            font-size: 25px;
            font-weight: 800;
            text-decoration: none;
        }

        .khu-vuc-chinh {
            min-height: 80vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }

        .hop-xac-thuc {
            background: white;
            width: 100%;
            max-width: 480px;
            border-radius: 18px;
            box-shadow: 0 15px 50px #e91e6320;
            overflow: hidden;
        }

        .tieu-de {
            padding: 22px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .quay-lai {
            color: #e91e63;
            font-size: 25px;
        }

        .noi-dung {
            padding: 30px;
            text-align: center;
        }

        .bieu-tuong {
            width: 85px;
            height: 85px;
            margin: 0 auto 20px;
            background: #fce4ec;
            color: #e91e63;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
        }

        .danh-sach-otp {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin: 25px 0;
        }

        .o-otp {
            width: 48px;
            min-width: 0;
            height: 58px;
            border: 1px solid #ccc;
            border-radius: 8px;
            text-align: center;
            font-size: 25px;
            font-weight: bold;
            color: #e91e63;
            outline: none;
        }

        .o-otp:focus {
            border: 2px solid #e91e63;
            box-shadow: 0 0 0 3px #fce4ec;
        }

        .nut-xac-nhan {
            width: 100%;
            border: none;
            background: #e91e63;
            color: white;
            padding: 15px;
            border-radius: 8px;
            font-weight: bold;
        }

        .nut-xac-nhan:hover {
            background: #c2185b;
        }

        .nut-xac-nhan:disabled {
            background: #e6a0b9;
            cursor: not-allowed;
        }

        .dem-nguoc {
            color: #e91e63;
            font-weight: bold;
        }

        .lien-ket {
            color: #e91e63;
            text-decoration: none;
        }

        .chan-trang {
            text-align: center;
            color: #888;
            padding: 20px;
            font-size: 14px;
        }

        @media (max-width: 420px) {

            .noi-dung {
                padding: 22px 15px;
            }

            .o-otp {
                width: 40px;
                height: 50px;
            }

            .danh-sach-otp {
                gap: 5px;
            }
        }

    </style>

</head>

<body>

<header class="thanh-dau">

    <div class="container">

        <a href="index.php" class="logo">

            <i class="bi bi-bag-heart"></i>
            BADMINTON SHOP

        </a>

    </div>

</header>

<main class="khu-vuc-chinh">

    <div class="hop-xac-thuc">

        <div class="tieu-de">

            <a href="quen_mat_khau.php"
               class="quay-lai">

                <i class="bi bi-arrow-left"></i>

            </a>

            <h5 class="mb-0">Xác minh tài khoản</h5>

        </div>

        <div class="noi-dung">

            <?php if ($thanhCong): ?>

                <div class="bieu-tuong">

                    <i class="bi bi-check-circle"></i>

                </div>

                <h3 class="text-success fw-bold">

                    Xác thực thành công!

                </h3>

                <p class="text-secondary">

                    Mã OTP của bạn đã được xác nhận.
                    Bạn có thể đặt lại mật khẩu
                    trong bước tiếp theo.

                </p>

                <div class="alert alert-success">

                    Xác minh tài khoản thành công.

                </div>

            <?php else: ?>

                <div class="bieu-tuong">

                    <i class="bi bi-shield-check"></i>

                </div>

                <h3 class="fw-bold">

                    Nhập mã xác thực

                </h3>

                <p class="text-secondary">

                    Mã OTP đã được gửi đến email:

                </p>

                <p class="fw-bold">

                    <?= htmlspecialchars(
                        $duLieu['email'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </p>

                <?php if ($thongBao !== ''): ?>

                    <div class="alert alert-danger">

                        <?= htmlspecialchars(
                            $thongBao,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>

                <?php endif; ?>

                <form method="POST" id="formOTP">

                    <input type="hidden"
                           name="maBaoMat"
                           value="<?= htmlspecialchars(
                               $_SESSION['maBaoMat'],
                               ENT_QUOTES,
                               'UTF-8'
                           ) ?>">

                    <input type="hidden"
                           name="maOTP"
                           id="maOTP">

                    <div class="danh-sach-otp">

                        <?php for ($i = 0; $i < 6; $i++): ?>

                            <input type="text"
                                   class="o-otp"
                                   inputmode="numeric"
                                   maxlength="1"
                                   aria-label="Chữ số <?= $i + 1 ?>"
                                   <?= $i === 0
                                       ? 'autocomplete="one-time-code"'
                                       : 'autocomplete="off"' ?>
                                   <?= $biKhoa ? 'disabled' : '' ?>
                                   required>

                        <?php endfor; ?>

                    </div>

                    <p class="dem-nguoc"
                       id="demNguoc"></p>

                    <button type="submit"
                            class="nut-xac-nhan"
                            id="nutXacNhan"
                            <?= $biKhoa ? 'disabled' : '' ?>>

                        XÁC NHẬN

                    </button>

                </form>

                <div class="mt-4">

                    <p class="text-secondary mb-2">

                        Bạn chưa nhận được mã?

                    </p>

                    <a href="quen_mat_khau.php"
                       class="lien-ket fw-bold">

                        Gửi lại mã OTP

                    </a>

                </div>

            <?php endif; ?>

        </div>

    </div>

</main>

<footer class="chan-trang">

    © <?= date('Y') ?> BADMINTON SHOP.
    All rights reserved.

</footer>

<?php if (!$thanhCong): ?>

<script>

    const cacO = document.querySelectorAll('.o-otp');

    const nutXacNhan =
        document.getElementById('nutXacNhan');

    const demNguoc =
        document.getElementById('demNguoc');

    let thoiGian = <?= (int)$thoiGian ?>;

    const biKhoa = <?= $biKhoa ? 'true' : 'false' ?>;

    cacO.forEach((o, viTri) => {

        o.addEventListener('input', function () {

            this.value = this.value
                .replace(/[^0-9]/g, '')
                .slice(0, 1);

            if (this.value && viTri < 5) {

                cacO[viTri + 1].focus();

            }

        });

        o.addEventListener('keydown', function (e) {

            if (e.key === 'Backspace'
                && !this.value
                && viTri > 0) {

                cacO[viTri - 1].focus();

            }

        });

        o.addEventListener('paste', function (e) {

            e.preventDefault();

            const ma = e.clipboardData
                .getData('text')
                .replace(/[^0-9]/g, '')
                .slice(0, 6);

            if (ma.length === 6) {

                cacO.forEach((oNhap, i) => {

                    oNhap.value = ma[i];

                });

                cacO[5].focus();

            }

        });

    });

    function capNhatDemNguoc() {

        if (biKhoa || thoiGian <= 0) {

            demNguoc.textContent =
                'Mã OTP không còn hiệu lực. Vui lòng yêu cầu mã mới.';

            nutXacNhan.disabled = true;

            cacO.forEach(o => o.disabled = true);

            return;
        }

        const phut = Math.floor(thoiGian / 60);

        const giay = thoiGian % 60;

        demNguoc.textContent =
            'Mã hết hạn sau ' +
            String(phut).padStart(2, '0') + ':' +
            String(giay).padStart(2, '0');

        thoiGian--;

        setTimeout(capNhatDemNguoc, 1000);
    }

    capNhatDemNguoc();

    if (!biKhoa) {
        cacO[0].focus();
    }

    document.getElementById('formOTP')
        .addEventListener('submit', function (e) {

            const ma = Array.from(cacO)
                .map(o => o.value)
                .join('');

            if (!/^[0-9]{6}$/.test(ma)) {

                e.preventDefault();

                alert('Vui lòng nhập đủ 6 chữ số!');

                return;
            }

            document.getElementById('maOTP').value = ma;

            nutXacNhan.disabled = true;

            nutXacNhan.textContent =
                'ĐANG XÁC THỰC...';

        });

</script>

<?php endif; ?>

</body>
</html>