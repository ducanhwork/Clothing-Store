<?php
session_start();

if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
}

// Handle cart actions
if (isset($_POST['remove_item'])) {
    $item_key = $_POST['remove_item'];
    if (isset($_SESSION['cart'][$item_key])) {
        unset($_SESSION['cart'][$item_key]);
    }
}

if (isset($_POST['update_quantity'])) {
    $item_key = $_POST['item_key'];
    $new_quantity = (int)$_POST['new_quantity'];
    
    if (isset($_SESSION['cart'][$item_key]) && $new_quantity > 0) {
        $_SESSION['cart'][$item_key]['quantity'] = $new_quantity;
    } elseif ($new_quantity <= 0) {
        unset($_SESSION['cart'][$item_key]);
    }
}



// Calculate total
$total = 0;
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
        $cart_count += $item['quantity'];
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng - Clothing Store</title>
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
            background-color: #f8f9fa;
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

        .cart-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
            margin-bottom: 30px;
        }

        .cart-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .cart-header h2 {
            font-size: 2rem;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-cart h3 {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .empty-cart p {
            margin-bottom: 30px;
            font-size: 1.1rem;
        }

        .continue-shopping-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .continue-shopping-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto auto auto;
            gap: 20px;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #eee;
            margin-bottom: 20px;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
        }

        .item-details h3 {
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .item-meta {
            color: #666;
            font-size: 0.9rem;
        }

        .item-price {
            font-size: 1.2rem;
            font-weight: 600;
            color: #e74c3c;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-input {
            width: 60px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
        }

        .update-btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.8rem;
        }

        .remove-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.8rem;
        }

        .cart-summary {
            background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            padding: 30px;
            border-radius: 15px;
            text-align: center;
        }

        .cart-summary h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .total-amount {
            font-size: 2rem;
            font-weight: 700;
            color: #e67e22;
            margin-bottom: 20px;
        }

        .checkout-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 25px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .checkout-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        @media (max-width: 768px) {
            .cart-item {
                grid-template-columns: 80px 1fr;
                gap: 15px;
            }

            .item-price, .quantity-controls, .remove-btn {
                grid-column: 2;
                justify-self: start;
            }

            .header-content {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }

            .header-title {
                font-size: 1.5rem;
            }

            .container {
                padding: 10px;
            }

            .cart-container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <a href="<?php echo BASE_URL; ?>index.php" class="nav-btn">← Quay lại trang chủ</a>
                <h1 class="header-title">Giỏ hàng</h1>
                <div class="header-nav">
                    <?php 
                    // Calculate cart items count
                    $cart_count = 0;
                    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                        foreach ($_SESSION['cart'] as $item) {
                            $cart_count += $item['quantity'];
                        }
                    }
                    ?>
                    
                    <a href="<?php echo BASE_URL; ?>cart.php" class="nav-btn" style="position: relative;">
                        🛒 Giỏ hàng
                        <?php if ($cart_count > 0): ?>
                            <span style="position: absolute; top: -8px; right: -8px; background: #e74c3c; color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold;"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <span class="user-welcome"><i class="fas fa-user"></i> Xin chào, <?php echo $_SESSION['username']; ?>!</span>
                        <a href="<?php echo BASE_URL; ?>orders.php" class="nav-btn"><i class="fas fa-shopping-bag"></i> Đơn hàng</a>
                        <a href="<?php echo BASE_URL; ?>index.php?logout=1" class="nav-btn btn-danger"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
                        <?php if ($_SESSION['is_admin'] == 1): ?>
                            <a href="<?php echo BASE_URL; ?>admin.php" class="nav-btn"><i class="fas fa-cogs"></i> Quản lý</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="nav-btn"><i class="fas fa-sign-in-alt"></i> Đăng nhập</a>
                        <a href="<?php echo BASE_URL; ?>register.php" class="nav-btn"><i class="fas fa-user-plus"></i> Đăng ký</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="cart-container">
            <div class="cart-header">
                <h2>🛒 Giỏ hàng của bạn</h2>
                <p>Tổng cộng: <?php echo $cart_count; ?> sản phẩm</p>
            </div>

            <?php if (empty($_SESSION['cart'])): ?>
                <div class="empty-cart">
                    <h3>Giỏ hàng trống</h3>
                    <p>Bạn chưa có sản phẩm nào trong giỏ hàng.</p>
                    <a href="<?php echo BASE_URL; ?>index.php" class="continue-shopping-btn">🛍️ Tiếp tục mua sắm</a>
                </div>
            <?php else: ?>
                <?php foreach ($_SESSION['cart'] as $key => $item): ?>
                    <div class="cart-item">
                        <img src="<?php echo BASE_URL . 'images/product/' . $item['image']; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="item-image">
                        
                        <div class="item-details">
                            <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                            <div class="item-meta">
                                Kích cỡ: <?php echo htmlspecialchars($item['size']); ?> | 
                                Màu sắc: <?php echo htmlspecialchars($item['color']); ?>
                            </div>
                        </div>
                        
                        <div class="item-price">
                            <?php echo number_format($item['price']); ?> VNĐ
                        </div>
                        
                        <div class="quantity-controls">
                            <form method="post" style="display: flex; align-items: center; gap: 10px;">
                                <input type="hidden" name="item_key" value="<?php echo $key; ?>">
                                <input type="number" name="new_quantity" value="<?php echo $item['quantity']; ?>" min="1" class="quantity-input">
                                <button type="submit" name="update_quantity" class="update-btn">Cập nhật</button>
                            </form>
                        </div>
                        
                        <form method="post" style="display: inline;">
                            <button type="submit" name="remove_item" value="<?php echo $key; ?>" class="remove-btn" onclick="return confirm('Bạn có chắc muốn xóa sản phẩm này?')">Xóa</button>
                        </form>
                    </div>
                <?php endforeach; ?>

                <div class="cart-summary">
                    <h3>Tổng cộng</h3>
                    <div class="total-amount"><?php echo number_format($total); ?> VNĐ</div>
                    
                    <?php if (isset($_SESSION['user_id']) && (!isset($_SESSION['is_admin']) || (int)$_SESSION['is_admin'] !== 1)): ?>
                        <a href="<?php echo BASE_URL; ?>checkout.php" class="checkout-btn">🧾 Đặt hàng (COD)</a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="checkout-btn">🔐 Đăng nhập để thanh toán</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
