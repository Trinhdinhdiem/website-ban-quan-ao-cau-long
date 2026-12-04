
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

// Kiểm tra quyền truy cập
kiemTraQuyen(['Admin', 'NhanVien']);

// Nhận từ khóa tìm kiếm
$tuKhoa = trim($_GET['tuKhoa'] ?? '');

// Lấy danh sách danh mục
$cauLenh = $ketNoi->prepare(
    "SELECT *
     FROM danh_muc
     WHERE tenDanhMuc LIKE ?
     ORDER BY thuTuHienThi ASC, id ASC"
);

$cauLenh->execute(["%$tuKhoa%"]);

$danhSachDanhMuc = $cauLenh->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý danh mục - Badminton Shop</title>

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

<!-- Thanh tiêu đề -->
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
        Quản lý danh mục
    </h2>

    <a href="them_danh_muc.php"
       class="btn btn-success">
        + Thêm danh mục
    </a>

</div>

<?php if (isset($_SESSION['thongBaoDanhMuc'])): ?>

    <div class="alert alert-success">

        <?= htmlspecialchars($_SESSION['thongBaoDanhMuc']) ?>

    </div>

    <?php unset($_SESSION['thongBaoDanhMuc']); ?>

<?php endif; ?>

        <!-- Form tìm kiếm -->
        <form method="GET" class="row g-2 mb-4">

            <div class="col-md-6">

                <input type="text"
                       name="tuKhoa"
                       class="form-control"
                       placeholder="Nhập tên danh mục cần tìm..."
                       value="<?= htmlspecialchars($tuKhoa) ?>">

            </div>

            <div class="col-auto">

                <button class="btn btn-primary">
                    Tìm kiếm
                </button>

                <a href="danh_muc.php"
                   class="btn btn-secondary">
                    Làm mới
                </a>

            </div>

        </form>

        <p>
            Tổng số danh mục:
            <strong><?= count($danhSachDanhMuc) ?></strong>
        </p>

        <!-- Bảng danh sách danh mục -->
        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-dark">

                    <tr>
                        <th>ID</th>
                        <th>Tên danh mục</th>
                        <th>Mô tả</th>
                        <th>Thứ tự</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($danhSachDanhMuc as $danhMuc): ?>

                        <tr>

                            <td>
                                <?= $danhMuc['id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($danhMuc['tenDanhMuc']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($danhMuc['moTa'] ?? '') ?>
                            </td>

                            <td>
                                <?= $danhMuc['thuTuHienThi'] ?>
                            </td>

                            <td>

                                <?php if ($danhMuc['trangThai'] == 1): ?>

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
    <a href="sua_danh_muc.php?id=<?= (int)$danhMuc['id'] ?>"
       class="btn btn-warning btn-sm">
        Sửa
    </a>
</td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($danhSachDanhMuc)): ?>

                        <tr>
                          <td colspan="6" class="text-center">
                                Không tìm thấy danh mục!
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
