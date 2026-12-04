
<?php
$mayChu = "localhost";
$tenCSDL = "badminton_shop";
$tenDangNhap = "root";
$matKhau = "";

try {
    $ketNoi = new PDO(
        "mysql:host=$mayChu;dbname=$tenCSDL;charset=utf8mb4",
        $tenDangNhap,
        $matKhau
    );

    $ketNoi->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $ketNoi->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {
    exit("Kết nối cơ sở dữ liệu thất bại!");
}
