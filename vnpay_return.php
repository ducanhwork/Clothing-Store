<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

// Lấy thông tin cấu hình từ bảng settings
$sql_settings = "SELECT * FROM settings WHERE setting_id = 1";
$result_settings = mysqli_query($conn, $sql_settings);
$settings = mysqli_fetch_assoc($result_settings);

// Xử lý phản hồi từ VNPay
$vnp_HashSecret = $settings['vnpay_hashsecret'];
$vnp_SecureHash = $_GET['vnp_SecureHash'];
$inputData = array();
foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) == "vnp_") {
        $inputData[$key] = $value;
    }
}
unset($inputData['vnp_SecureHash']);
ksort($inputData);
$hashData = "";
$i = 0;
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashData .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashData .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}
$secureHash = hash_hmac("sha512", $hashData, $vnp_HashSecret);

$payment_success = false;
$order_id = '';
$message = '';

if ($secureHash == $vnp_SecureHash) {
    // Với schema hiện tại, vnp_TxnRef nên là orders.order_id (mã công khai). Ta tìm id thật từ order_id
    $public_order_id = (int)$_GET['vnp_TxnRef'];
    $lookup = mysqli_query($conn, "SELECT id FROM orders WHERE order_id = $public_order_id LIMIT 1");
    $rowId = $lookup ? mysqli_fetch_assoc($lookup) : null;
    $order_id = $rowId ? (int)$rowId['id'] : 0;
    $vnpay_transaction_id = $_GET['vnp_TransactionNo'];
    $response_code = $_GET['vnp_ResponseCode'];
    $payment_success = ($response_code == '00');
    $status = $payment_success ? 'Giao thành công' : 'Giao hàng thất bại';

    // Cập nhật trạng thái đơn hàng và mã giao dịch VNPay
    // Đảm bảo các cột tồn tại
    @mysqli_query($conn, "ALTER TABLE orders ADD COLUMN vnpay_transaction_id VARCHAR(64) NULL");
    $sql = "UPDATE orders SET status = '$status', vnpay_transaction_id = '$vnpay_transaction_id' WHERE id = $order_id";
    mysqli_query($conn, $sql);

    // Gửi email thông báo kết quả thanh toán
    $sql_order = "SELECT o.*, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = $order_id";
    $order_result = mysqli_query($conn, $sql_order);
    $order = mysqli_fetch_assoc($order_result);
    
    if ($order) {
        $to = $order['email'];
        $subject = "Kết quả thanh toán đơn hàng #$order_id";
        $message = "Kính gửi khách hàng,\n\nThanh toán đơn hàng #$order_id của bạn đã " . ($payment_success ? "thành công" : "thất bại") . ".\nMã giao dịch VNPay: $vnpay_transaction_id.\nTrạng thái đơn hàng: $status.\n\nTrân trọng,\nCửa hàng quần áo";
        $headers = "From: no-reply@clothingstore.com";
        mail($to, $subject, $message, $headers);
    }
} else {
    $message = "Chữ ký không hợp lệ!";
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết quả thanh toán - VNPay</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            width: 100%;
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            overflow: hidden;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            background: <?php echo $payment_success ? 'linear-gradient(135deg, #27ae60 0%, #2ecc71 100%)' : 'linear-gradient(135deg, #e74c3c 0%, #c0392b 100%)'; ?>;
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .header i {
            font-size: 4rem;
            margin-bottom: 20px;
            display: block;
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .content {
            padding: 40px 30px;
            text-align: center;
        }

        .status-message {
            font-size: 1.3rem;
            margin-bottom: 30px;
            color: <?php echo $payment_success ? '#27ae60' : '#e74c3c'; ?>;
            font-weight: 600;
        }

        .order-info {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border-left: 4px solid <?php echo $payment_success ? '#27ae60' : '#e74c3c'; ?>;
        }

        .order-info h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #666;
        }

        .info-value {
            color: #2c3e50;
            font-weight: 600;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin: 0 10px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-home {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .btn-home:hover {
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        .error-message {
            background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            color: #2c3e50;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
            border-left: 4px solid #e74c3c;
        }

        @media (max-width: 768px) {
            .container {
                margin: 10px;
            }

            .header {
                padding: 30px 20px;
            }

            .header h1 {
                font-size: 1.5rem;
            }

            .content {
                padding: 30px 20px;
            }

            .btn {
                display: block;
                width: 100%;
                margin: 10px 0;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <?php if ($payment_success): ?>
                <i class="fas fa-check-circle"></i>
                <h1>Thanh toán thành công!</h1>
                <p>Cảm ơn bạn đã mua sắm tại cửa hàng chúng tôi</p>
            <?php else: ?>
                <i class="fas fa-times-circle"></i>
                <h1>Thanh toán thất bại</h1>
                <p>Vui lòng thử lại hoặc liên hệ hỗ trợ</p>
            <?php endif; ?>
        </div>

        <div class="content">
            <?php if ($message && !$payment_success): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($order_id): ?>
                <div class="order-info">
                    <h3><i class="fas fa-receipt"></i> Thông tin đơn hàng</h3>
                    <div class="info-item">
                        <span class="info-label">Mã đơn hàng:</span>
                        <span class="info-value">#<?php echo $order_id; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Trạng thái:</span>
                        <span class="info-value" style="color: <?php echo $payment_success ? '#27ae60' : '#e74c3c'; ?>;">
                            <?php echo $payment_success ? 'Thành công' : 'Thất bại'; ?>
                        </span>
                    </div>
                    <?php if (isset($vnpay_transaction_id)): ?>
                    <div class="info-item">
                        <span class="info-label">Mã giao dịch VNPay:</span>
                        <span class="info-value"><?php echo $vnpay_transaction_id; ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="status-message">
                <?php if ($payment_success): ?>
                    <i class="fas fa-check-circle"></i> Đơn hàng của bạn đã được xử lý thành công!
                <?php else: ?>
                    <i class="fas fa-times-circle"></i> Có lỗi xảy ra trong quá trình thanh toán
                <?php endif; ?>
            </div>

            <a href="<?php echo BASE_URL; ?>orders.php" class="btn">
                <i class="fas fa-list"></i> Xem đơn hàng
            </a>
            <a href="<?php echo BASE_URL; ?>index.php" class="btn btn-home">
                <i class="fas fa-home"></i> Về trang chủ
            </a>
        </div>
    </div>
</body>
</html>

<?php
mysqli_close($conn);
?>