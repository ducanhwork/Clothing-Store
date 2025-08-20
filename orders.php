<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

// Kiểm tra người dùng đã đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đơn hàng của bạn</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .container {
            width: 95%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 24px;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
            border-radius: 10px;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-title {
            font-size: 2rem;
            font-weight: 600;
            margin: 0;
        }

        .header-nav {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .nav-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 20px;
            transition: all 0.3s ease;
            border: 2px solid rgba(255, 255, 255, 0.3);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .nav-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .nav-btn.btn-danger {
            background: rgba(220, 53, 69, 0.8);
            border-color: rgba(220, 53, 69, 0.8);
        }

        .nav-btn.btn-danger:hover {
            background: rgba(220, 53, 69, 1);
        }

        .user-welcome {
            background: rgba(255, 255, 255, 0.3) !important;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .orders {
            background: white;
            border-radius: 15px;
            padding: 28px;
            margin-top: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .orders table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .orders th,
        .orders td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .orders th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
        }

        .orders tr:hover {
            background-color: #f8f9fa;
        }

        .btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }

            .header-title {
                font-size: 1.5rem;
            }

            .header-nav {
                justify-content: center;
            }

            .nav-btn {
                font-size: 0.8rem;
                padding: 6px 12px;
            }

            .orders {
                padding: 15px;
            }

            .orders table {
                font-size: 14px;
            }

            .orders th,
            .orders td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <h1 class="header-title"><i class="fas fa-shopping-bag"></i> Đơn hàng của bạn</h1>
                <div class="header-nav">
                    <span class="user-welcome"><i class="fas fa-user"></i> Xin chào, <?php echo $_SESSION['username']; ?>!</span>
                    <a href="<?php echo BASE_URL; ?>index.php" class="nav-btn"><i class="fas fa-home"></i> Trang chủ</a>
                    <a href="<?php echo BASE_URL; ?>index.php?logout=1" class="nav-btn btn-danger"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
                    <?php if ($_SESSION['is_admin'] == 1): ?>
                        <a href="<?php echo BASE_URL; ?>admin.php" class="nav-btn"><i class="fas fa-cogs"></i> Quản lý</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="orders">
            <table border="1">
                <tr><th>Mã đơn</th><th>Tổng tiền</th><th>Địa chỉ</th><th>Trạng thái</th><th>Chi tiết</th></tr>
                <?php
                // Hiển thị danh sách đơn hàng của người dùng (schema mới)
                $user_id = (int)$_SESSION['user_id'];
                $sql = "SELECT id, order_id, customer_address, total, status FROM orders WHERE user_id = $user_id ORDER BY id DESC";
                $result = mysqli_query($conn, $sql);
                if (!$result) {
                    echo '<tr><td colspan="5">Lỗi truy vấn: ' . htmlspecialchars(mysqli_error($conn)) . '</td></tr>';
                } elseif (mysqli_num_rows($result) === 0) {
                    echo '<tr><td colspan="5">Bạn chưa có đơn hàng nào.</td></tr>';
                } else {
                    while ($row = mysqli_fetch_assoc($result)) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($row['order_id']) . '</td>';
                        echo '<td>' . number_format((float)$row['total']) . ' VNĐ</td>';
                        echo '<td>' . htmlspecialchars($row['customer_address']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['status']) . '</td>';
                        echo '<td><a href="' . BASE_URL . 'order_details.php?order_id=' . (int)$row['id'] . '" class="btn">Xem chi tiết</a></td>';
                        echo '</tr>';
                    }
                }
                ?>
            </table>
        </div>
    </div>
</body>
</html>

<?php
mysqli_close($conn);
?>