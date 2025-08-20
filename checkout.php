<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');

// Require login
if (!isset($_SESSION['user_id']) || (isset($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1)) {
    header('Location: ' . BASE_URL . 'login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

// Require cart
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header('Location: ' . BASE_URL . 'cart.php');
    exit();
}

$conn = mysqli_connect('localhost', 'root', '', 'clothing_store');
if (!$conn) { die('Kết nối thất bại: ' . mysqli_connect_error()); }


$place_error = '';

// Recalculate totals from session
function calculateCartTotals(): array {
    $subtotal = 0;
    $items = [];
    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $key => $item) {
            $quantity = (int)($item['quantity'] ?? 1);
            $price = (int)($item['price'] ?? 0);
            $lineTotal = $price * $quantity;
            $subtotal += $lineTotal;
            $items[] = [ 'key' => $key, 'product_id' => (int)$item['product_id'], 'name' => $item['name'], 'size' => $item['size'], 'color' => $item['color'], 'price' => $price, 'quantity' => $quantity, 'line_total' => $lineTotal ];
        }
    }
    $discountPercent = isset($_SESSION['coupon']['discount']) ? (float)$_SESSION['coupon']['discount'] : 0.0;
    $discountAmount = $subtotal * $discountPercent / 100.0;
    $total = $subtotal - $discountAmount;
    return [ 'items' => $items, 'subtotal' => $subtotal, 'discount_percent' => $discountPercent, 'discount_amount' => $discountAmount, 'total' => $total ];
}

$totals = calculateCartTotals();

// Handle order placement
if (isset($_POST['place_order'])) {
    $address = mysqli_real_escape_string($conn, trim($_POST['address'] ?? ''));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone'] ?? ''));

    if ($address === '' || $phone === '') {
        $place_error = 'Vui lòng nhập đầy đủ địa chỉ và số điện thoại.';
    } else {
        $user_id = (int)$_SESSION['user_id'];
        $total = (float)$totals['total'];

        // Lấy thông tin user để lưu cùng đơn hàng
        $userRes = mysqli_query($conn, 'SELECT username, email FROM users WHERE id = ' . $user_id . ' LIMIT 1');
        $user = $userRes ? mysqli_fetch_assoc($userRes) : null;
        $customer_name = $user ? mysqli_real_escape_string($conn, $user['username']) : '';
        $customer_email = $user ? mysqli_real_escape_string($conn, $user['email']) : '';

        $full_address = mysqli_real_escape_string($conn, $address . ' | SĐT: ' . $phone);

        // Tạo đơn hàng theo schema mới
        $sql = "INSERT INTO orders (order_date, user_id, customer_name, customer_email, customer_address, total, status) VALUES (CURDATE(), $user_id, '$customer_name', '$customer_email', '$full_address', $total, 'Chuẩn bị hàng')";
        if (mysqli_query($conn, $sql)) {
            $order_pk_id = mysqli_insert_id($conn);

            // Tạo mã đơn công khai dựa trên id
            $public_order_id = 5000 + (int)$order_pk_id;
            @mysqli_query($conn, "UPDATE orders SET order_id = $public_order_id WHERE id = $order_pk_id");

            // Lưu chi tiết
            foreach ($totals['items'] as $it) {
                $product_id = (int)$it['product_id'];
                // Lấy lại thông tin sản phẩm để lưu giá/ảnh chính xác
                $pRes = mysqli_query($conn, 'SELECT name, price, image FROM products WHERE id = ' . $product_id . ' LIMIT 1');
                $p = $pRes ? mysqli_fetch_assoc($pRes) : null;
                $pName = $p ? mysqli_real_escape_string($conn, $p['name']) : mysqli_real_escape_string($conn, (string)$it['name']);
                $pImage = $p ? mysqli_real_escape_string($conn, $p['image']) : '';
                $pPrice = $p ? (float)$p['price'] : (float)$it['price'];
                $quantity = (int)$it['quantity'];
                mysqli_query($conn, "INSERT INTO order_details (order_id, product_id, quantity, price, name, image) VALUES ($order_pk_id, $product_id, $quantity, $pPrice, '$pName', '$pImage')");
            }

            // Clear cart and coupon
            $_SESSION['cart'] = [];
            unset($_SESSION['coupon'], $_SESSION['coupon_error']);

            header('Location: ' . BASE_URL . 'orders.php');
            exit();
        } else {
            $place_error = 'Không thể tạo đơn hàng: ' . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán - Checkout</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; margin: 0; }
        .container { width: 95%; max-width: 1400px; margin: 0 auto; padding: 24px; }
        .grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .card { background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 8px 24px rgba(0,0,0,.08); }
        h2 { margin: 0 0 15px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #eee; text-align: left; }
        th { background: #f8f9fb; }
        .price { color: #e74c3c; font-weight: 600; }
        .summary-row { display: flex; justify-content: space-between; margin: 8px 0; }
        .total { font-size: 1.2rem; font-weight: 700; }
        .form-group { margin-bottom: 12px; }
        label { display: block; font-weight: 600; margin-bottom: 6px; }
        input[type=text], input[type=tel] { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; }
        .btn { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border: none; padding: 14px 18px; border-radius: 10px; cursor: pointer; font-weight: 600; width: 100%; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(102,126,234,.3); }
        .error { background: #fdecea; color: #b71c1c; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; }
        @media (max-width: 900px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-cash-register"></i> Thanh toán (COD)</h2>
        <div class="grid">
            <div class="card">
                <h3>Giỏ hàng</h3>
                <table>
                    <thead><tr><th>Sản phẩm</th><th>Thuộc tính</th><th>Số lượng</th><th>Đơn giá</th><th>Tạm tính</th></tr></thead>
                    <tbody>
                        <?php foreach ($totals['items'] as $it): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($it['name']); ?></td>
                            <td><?php echo 'Size: ' . htmlspecialchars($it['size']) . ' | Màu: ' . htmlspecialchars($it['color']); ?></td>
                            <td><?php echo (int)$it['quantity']; ?></td>
                            <td class="price"><?php echo number_format($it['price']); ?> VNĐ</td>
                            <td class="price"><?php echo number_format($it['line_total']); ?> VNĐ</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h3>Thông tin giao hàng</h3>
                <?php if ($place_error): ?><div class="error"><?php echo htmlspecialchars($place_error); ?></div><?php endif; ?>
                <form method="post">
                    <div class="form-group">
                        <label for="phone">Số điện thoại</label>
                        <input type="tel" id="phone" name="phone" placeholder="Ví dụ: 0912 345 678" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Địa chỉ nhận hàng</label>
                        <input type="text" id="address" name="address" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành" required>
                    </div>
                    <div class="summary-row"><span>Tạm tính</span><span class="price"><?php echo number_format($totals['subtotal']); ?> VNĐ</span></div>
                    <?php if ($totals['discount_percent'] > 0): ?>
                    <div class="summary-row"><span>Giảm giá (<?php echo (float)$totals['discount_percent']; ?>%)</span><span style="color:#28a745; font-weight:600;">- <?php echo number_format($totals['discount_amount']); ?> VNĐ</span></div>
                    <?php endif; ?>
                    <div class="summary-row total"><span>Thành tiền</span><span class="price"><?php echo number_format($totals['total']); ?> VNĐ</span></div>
                    <button type="submit" name="place_order" class="btn"><i class="fas fa-shopping-bag"></i> Đặt hàng</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>

<?php mysqli_close($conn); ?>


