<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

// Kiểm tra người dùng đã đăng nhập và có đơn hàng hợp lệ
if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

$order_pk_id = (int)$_GET['order_id'];
$user_id = (int)$_SESSION['user_id'];
$sql = "SELECT * FROM orders WHERE id = $order_pk_id AND user_id = $user_id";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) == 0) {
    header("Location: " . BASE_URL . "orders.php");
    exit();
}
$order = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết đơn hàng</title>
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
            padding: 20px;
        }

        .container {
            width: 95%;
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            margin-bottom: 30px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .order-info {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .order-info h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.8rem;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }

        .info-item strong {
            color: #2c3e50;
            display: block;
            margin-bottom: 5px;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-item span {
            color: #333;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .status-success {
            color: #27ae60 !important;
        }

        .status-pending {
            color: #f39c12 !important;
        }

        .status-failed {
            color: #e74c3c !important;
        }

        .details {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .details h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.8rem;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }

        .order-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .order-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .order-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .order-table tr:hover {
            background: #f8f9fa;
        }

        .order-table tr:last-child td {
            border-bottom: none;
        }

        .price {
            color: #e74c3c;
            font-weight: bold;
        }

        .total-row {
            background: #f8f9fa !important;
            font-weight: bold;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 25px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-back {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .btn-back:hover {
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .order-table {
                font-size: 14px;
            }

            .order-table th,
            .order-table td {
                padding: 10px;
            }

            .btn {
                display: block;
                width: 100%;
                text-align: center;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-receipt"></i> Chi tiết đơn hàng #<?php echo htmlspecialchars($order['order_id']); ?></h1>
        </div>

        <div class="order-info">
            <h2><i class="fas fa-info-circle"></i> Thông tin đơn hàng</h2>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Trạng thái</strong>
                    <span class="<?php echo strpos($order['status'], 'thành công') !== false ? 'status-success' : (strpos($order['status'], 'thất bại') !== false ? 'status-failed' : 'status-pending'); ?>">
                        <?php echo $order['status']; ?>
                    </span>
                </div>
                <div class="info-item">
                    <strong>Tổng tiền</strong>
                    <span class="price"><?php echo number_format($order['total']); ?> VNĐ</span>
                </div>
                <div class="info-item">
                    <strong>Địa chỉ giao hàng</strong>
                    <span><?php echo htmlspecialchars($order['customer_address']); ?></span>
                </div>
                <?php if (!empty($order['coupon_code'])): ?>
                <div class="info-item">
                    <strong>Mã giảm giá</strong>
                    <span><?php echo $order['coupon_code']; ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($order['vnpay_transaction_id'])): ?>
                <div class="info-item">
                    <strong>Mã giao dịch VNPay</strong>
                    <span><?php echo $order['vnpay_transaction_id']; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="details">
            <h2><i class="fas fa-shopping-bag"></i> Chi tiết sản phẩm</h2>
            <table class="order-table">
                <thead>
                    <tr>
                        <th><i class="fas fa-box"></i> Sản phẩm</th>
                        <th><i class="fas fa-ruler"></i> Size</th>
                        <th><i class="fas fa-palette"></i> Màu</th>
                        <th><i class="fas fa-hashtag"></i> Số lượng</th>
                        <th><i class="fas fa-tag"></i> Giá</th>
                        <th><i class="fas fa-calculator"></i> Tổng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Hiển thị chi tiết sản phẩm trong đơn hàng
                    $sql = "SELECT od.*, p.name, p.price FROM order_details od JOIN products p ON od.product_id = p.id WHERE od.order_id = $order_pk_id";
                    $result = mysqli_query($conn, $sql);
                    $total_items = 0;
                    while ($row = mysqli_fetch_assoc($result)) {
                        $subtotal = (float)$row['price'] * (int)$row['quantity'];
                        $total_items += (int)$row['quantity'];
                        echo '<tr>';
                        echo '<td><strong>' . htmlspecialchars($row['name']) . '</strong></td>';
                        echo '<td>-</td>';
                        echo '<td>-</td>';
                        echo '<td>' . (int)$row['quantity'] . '</td>';
                        echo '<td class="price">' . number_format((float)$row['price']) . ' VNĐ</td>';
                        echo '<td class="price">' . number_format($subtotal) . ' VNĐ</td>';
                        echo '</tr>';
                    }
                    ?>
                    <tr class="total-row">
                        <td colspan="3"><strong>Tổng số sản phẩm: <?php echo $total_items; ?></strong></td>
                        <td colspan="2"><strong>Tổng tiền:</strong></td>
                        <td class="price"><strong><?php echo number_format($order['total']); ?> VNĐ</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <a href="<?php echo BASE_URL; ?>orders.php" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> Quay lại danh sách đơn hàng
        </a>
    </div>
</body>
</html>

<?php
mysqli_close($conn);
?>