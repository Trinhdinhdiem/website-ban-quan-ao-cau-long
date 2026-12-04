
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

// Chỉ Admin và nhân viên được truy cập
kiemTraQuyen(['Admin', 'NhanVien']);

$soSanPham = $ketNoi->query(
    "SELECT COUNT(*) FROM san_pham"
)->fetchColumn();

$soDonHang = $ketNoi->query(
    "SELECT COUNT(*) FROM don_hang"
)->fetchColumn();

$soKhachHang = $ketNoi->query(
    "SELECT COUNT(*) FROM khach_hang"
)->fetchColumn();

$soLuongTon = $ketNoi->query(
    "SELECT COALESCE(SUM(soLuongTon), 0)
     FROM kho_hang"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Trang quản trị - Badminton Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
        }

        .menu {
            background: #172033;
            min-height: 100vh;
            padding: 25px;
            color: white;
        }

        .menu a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 6px;
        }

        .menu a:hover {
            background: #334155;
        }

        .the-thong-ke {
            border: none;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
    </style>
</head>

<body>

<div class="container-fluid">
    <div class="row">

        <!-- Menu quản trị -->
        <div class="col-md-3 col-lg-2 menu">

            <h4 class="fw-bold">BADMINTON</h4>
            <p>Quản trị hệ thống</p>

            <hr>

            <a href="index.php">Tổng quan</a>
            <a href="danh_muc.php">Quản lý danh mục</a>
           <a href="thuong_hieu.php">Quản lý thương hiệu</a>
           <a href="san_pham.php">Quản lý sản phẩm</a>
           <a href="kho_hang.php">Quản lý kho hàng</a>
                     <a href="nha_cung_cap.php">
                   Quản lý nhà cung cấp
                      </a>
                      <a href="phieu_nhap.php">
                   Quản lý phiếu nhập hàng
                     </a>
                     <a href="lich_su_kho.php">
                    Lịch sử nhập xuất kho
                        </a> 
            <a href="#">Quản lý đơn hàng</a>

            <?php if ($_SESSION['vaiTro'] === 'Admin'): ?>

                <a href="#">Quản lý tài khoản</a>
                <a href="#">Quản lý khuyến mãi</a>
                <a href="#">Thống kê doanh thu</a>

            <?php endif; ?>

            <hr>

            <a href="../index.php">
                Về trang chủ
            </a>

            <form action="../dang_xuat.php" method="POST">

                <input type="hidden"
                       name="maBaoMat"
                       value="<?= htmlspecialchars($_SESSION['maBaoMat'] ?? '') ?>">

                <button class="btn btn-danger w-100 mt-3">
                    Đăng xuất
                </button>

            </form>

        </div>

        <!-- Nội dung quản trị -->
        <div class="col-md-9 col-lg-10 p-4">

            <h2 class="fw-bold">Tổng quan hệ thống</h2>

            <p>
                Xin chào,
                <?= htmlspecialchars($_SESSION['tenDangNhap']) ?>

                (<?= htmlspecialchars($_SESSION['vaiTro']) ?>)
            </p>

            <div class="row g-3 mt-3">

                <div class="col-md-6 col-xl-3">
                    <div class="card the-thong-ke bg-primary text-white">
                        <h5>Sản phẩm</h5>
                        <h2><?= $soSanPham ?></h2>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="card the-thong-ke bg-success text-white">
                        <h5>Đơn hàng</h5>
                        <h2><?= $soDonHang ?></h2>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="card the-thong-ke bg-warning">
                        <h5>Khách hàng</h5>
                        <h2><?= $soKhachHang ?></h2>
                    </div>
                </div>

                <div class="col-md-6 col-xl-3">
                    <div class="card the-thong-ke bg-danger text-white">
                        <h5>Tồn kho</h5>
                        <h2><?= $soLuongTon ?></h2>
                    </div>
                </div>

            </div>

            <div class="card p-4 mt-4">

                <h4>Chào mừng đến trang quản trị</h4>

                <p>
                    Hệ thống quản lý website bán
                    quần áo cầu lông - Nhóm 5.
                </p>

            </div>

        </div>

    </div>
</div>

</body>
</html>
