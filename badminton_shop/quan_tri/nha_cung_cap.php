
<?php
require_once __DIR__ . '/../cau_hinh/phan_quyen.php';

kiemTraQuyen(['Admin', 'NhanVien']);

$tuKhoa = trim($_GET['tuKhoa'] ?? '');

$cauLenh = $ketNoi->prepare(
    "SELECT * FROM nha_cung_cap
     WHERE tenNhaCungCap LIKE ?
        OR sdt LIKE ?
        OR email LIKE ?
     ORDER BY id DESC"
);

$cauLenh->execute([
    "%$tuKhoa%",
    "%$tuKhoa%",
    "%$tuKhoa%"
]);

$danhSachNhaCungCap = $cauLenh->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Quản lý nhà cung cấp - Badminton Shop</title>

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

    <div class="container-fluid px-4">

        <a href="index.php"
           class="navbar-brand fw-bold">

            BADMINTON - QUẢN TRỊ

        </a>

        <a href="index.php"
           class="btn btn-outline-light">

            Quay về tổng quan

        </a>

    </div>

</nav>

<div class="container-fluid px-4 mt-4">

    <div class="khung-noi-dung">

        <div class="d-flex justify-content-between
                    align-items-center mb-4">

            <h2 class="fw-bold mb-0">
                Quản lý nhà cung cấp
            </h2>

            <a href="them_nha_cung_cap.php"
               class="btn btn-success">

                + Thêm nhà cung cấp

            </a>

        </div>

        <?php if (isset($_SESSION['thongBaoNhaCungCap'])): ?>

            <div class="alert alert-success">

                <?= htmlspecialchars(
                    $_SESSION['thongBaoNhaCungCap']
                ) ?>

            </div>

            <?php unset($_SESSION['thongBaoNhaCungCap']); ?>

        <?php endif; ?>

        <!-- Form tìm kiếm -->
        <form method="GET" class="row g-3 mb-4">

            <div class="col-md-8">

                <input type="text"
                       name="tuKhoa"
                       class="form-control"
                       placeholder="Nhập tên, số điện thoại hoặc email..."
                       value="<?= htmlspecialchars($tuKhoa) ?>">

            </div>

            <div class="col-md-4">

                <button type="submit"
                        class="btn btn-primary">

                    Tìm kiếm

                </button>

                <a href="nha_cung_cap.php"
                   class="btn btn-secondary">

                    Làm mới

                </a>

            </div>

        </form>

        <p>
            Tổng số nhà cung cấp:
            <strong>
                <?= count($danhSachNhaCungCap) ?>
            </strong>
        </p>

        <!-- Bảng nhà cung cấp -->
        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead class="table-dark">

                    <tr>
                        <th>ID</th>
                        <th>Tên nhà cung cấp</th>
                        <th>Số điện thoại</th>
                        <th>Email</th>
                        <th>Địa chỉ</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($danhSachNhaCungCap as $nhaCungCap): ?>

                        <tr>

                            <td>
                                <?= (int)$nhaCungCap['id'] ?>
                            </td>

                            <td class="fw-bold">

                                <?= htmlspecialchars(
                                    $nhaCungCap['tenNhaCungCap']
                                ) ?>

                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $nhaCungCap['sdt'] ?? ''
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $nhaCungCap['email'] ?? ''
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $nhaCungCap['diaChi'] ?? ''
                                ) ?>
                            </td>

                            <td>

                                <?php if ($nhaCungCap['trangThai'] == 1): ?>

                                    <span class="badge bg-success">
                                        Đang hợp tác
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">
                                        Ngừng hợp tác
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <a href="sua_nha_cung_cap.php?id=<?= (int)$nhaCungCap['id'] ?>"
                                   class="btn btn-warning btn-sm">

                                    Sửa

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (empty($danhSachNhaCungCap)): ?>

                        <tr>

                            <td colspan="7"
                                class="text-center text-muted py-4">

                                Không tìm thấy nhà cung cấp!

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
