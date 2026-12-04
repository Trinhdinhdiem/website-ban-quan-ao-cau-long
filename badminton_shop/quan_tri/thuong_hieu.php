
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

// Kiểm tra quyền truy cập
kiemTraQuyen(['Admin', 'NhanVien']);

// Nhận từ khóa tìm kiếm
$tuKhoa = trim($_GET['tuKhoa'] ?? '');

// Lấy danh sách thương hiệu
$cauLenh = $ketNoi->prepare(
    "SELECT * FROM thuong_hieu
     WHERE tenThuongHieu LIKE ?
     ORDER BY id ASC"
);

$cauLenh->execute(["%$tuKhoa%"]);

$danhSachThuongHieu = $cauLenh->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý thương hiệu - Badminton Shop</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <style>
        body {
            background: #f1f5f9;
        }

        .khung-noi-dung {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">

        <a class="navbar-brand fw-bold" href="index.php">
            BADMINTON - QUẢN TRỊ
        </a>

        <a href="index.php"
           class="btn btn-outline-light">
            Quay về tổng quan
        </a>

    </div>
</nav>

<div class="container mt-4">

    <div class="khung-noi-dung">

       <div class="d-flex justify-content-between align-items-center mb-4">

    <h2 class="fw-bold mb-0">
        Quản lý thương hiệu
    </h2>

    <a href="them_thuong_hieu.php"
       class="btn btn-success">
        + Thêm thương hiệu
    </a>

</div>

<?php if (isset($_SESSION['thongBaoThuongHieu'])): ?>

    <div class="alert alert-success">

        <?= htmlspecialchars($_SESSION['thongBaoThuongHieu']) ?>

    </div>

    <?php unset($_SESSION['thongBaoThuongHieu']); ?>

<?php endif; ?>

        <!-- Form tìm kiếm -->
        <form method="GET" class="row g-2 mb-4">

            <div class="col-md-6">

                <input type="text"
                       name="tuKhoa"
                       class="form-control"
                       placeholder="Nhập tên thương hiệu cần tìm..."
                       value="<?= htmlspecialchars($tuKhoa) ?>">

            </div>

            <div class="col-auto">

                <button class="btn btn-primary">
                    Tìm kiếm
                </button>

                <a href="thuong_hieu.php"
                   class="btn btn-secondary">
                    Làm mới
                </a>

            </div>

        </form>

        <p>
            Tổng số thương hiệu:
            <strong><?= count($danhSachThuongHieu) ?></strong>
        </p>

      
<!-- Bảng thương hiệu -->
<div class="table-responsive">

    <table class="table table-bordered table-hover align-middle">

        <thead class="table-dark">

            <tr>
                <th>ID</th>
                <th>Tên thương hiệu</th>
                <th>Mô tả</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>

        </thead>

        <tbody>

            <?php foreach ($danhSachThuongHieu as $thuongHieu): ?>

                <tr>

                    <td>
                        <?= $thuongHieu['id'] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($thuongHieu['tenThuongHieu']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($thuongHieu['moTa'] ?? '') ?>
                    </td>

                    <td>

                        <?php if ($thuongHieu['trangThai'] == 1): ?>

                            <span class="badge bg-success">
                                Hoạt động
                            </span>

                        <?php else: ?>

                            <span class="badge bg-secondary">
                                Ngừng hoạt động
                            </span>

                        <?php endif; ?>

                    </td>

                    <td>

                        <a href="sua_thuong_hieu.php?id=<?= (int)$thuongHieu['id'] ?>"
                           class="btn btn-warning btn-sm">
                            Sửa
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php if (empty($danhSachThuongHieu)): ?>

                <tr>

                    <td colspan="5" class="text-center">
                        Không tìm thấy thương hiệu!
                    </td>

                </tr>

            <?php endif; ?>

        </tbody>

    </table>


        </div>

    </div>

</div>

</body>
</html>
