<?php
session_start();

// Xác định URL cơ sở để xử lý đường dẫn linh hoạt
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');

// Kết nối database
$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

// Lấy thông tin cấu hình từ bảng settings
$sql_settings = "SELECT * FROM settings WHERE setting_id = 1";
$result_settings = mysqli_query($conn, $sql_settings);

if (!$result_settings) {
    die("Lỗi truy vấn settings: " . mysqli_error($conn));
}

if (mysqli_num_rows($result_settings) === 0) {
    die("Không tìm thấy dữ liệu trong bảng settings với setting_id = 1");
}

$settings = mysqli_fetch_assoc($result_settings);

// Khởi tạo giỏ hàng nếu chưa tồn tại
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Xử lý đăng xuất
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . BASE_URL . "index.php");
    exit();
}



// Xử lý áp dụng mã giảm giá
$discount = 0;
if (isset($_POST['apply_coupon'])) {
    $coupon_code = mysqli_real_escape_string($conn, $_POST['coupon_code']);
    $sql = "SELECT * FROM coupons WHERE code = '$coupon_code' AND expiry_date >= CURDATE()";
    $result = mysqli_query($conn, $sql);
    if (mysqli_num_rows($result) > 0) {
        $coupon = mysqli_fetch_assoc($result);
        $discount = $coupon['discount'];
        $_SESSION['coupon'] = ['code' => $coupon_code, 'discount' => $discount];
    } else {
        $_SESSION['coupon_error'] = "Mã giảm giá không hợp lệ hoặc đã hết hạn!";
    }
}

// Xử lý tìm kiếm sản phẩm
$search_query = isset($_GET['search']) ? $_GET['search'] : '';
$search_condition = $search_query ? "WHERE name LIKE '%" . mysqli_real_escape_string($conn, $search_query) . "%'" : '';

// Pagination setup
$products_per_page = 8; // Số sản phẩm trên mỗi trang
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$current_page = max(1, $current_page); // Đảm bảo page >= 1

// Đếm tổng số sản phẩm
$count_sql = "SELECT COUNT(*) as total FROM products $search_condition";
$count_result = mysqli_query($conn, $count_sql);
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_products / $products_per_page);

// Tính offset
$offset = ($current_page - 1) * $products_per_page;

// Xử lý đặt hàng COD (thanh toán khi nhận hàng)
if (isset($_POST['checkout']) && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $total = (int)$_POST['total'];
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $coupon_code = isset($_SESSION['coupon']['code']) ? $_SESSION['coupon']['code'] : '';

    // Lưu đơn hàng (COD)
    $sql = "INSERT INTO orders (user_id, total, address, status, coupon_code) VALUES ($user_id, $total, '$address', 'Chờ giao hàng (COD)', '$coupon_code')";
    if (mysqli_query($conn, $sql)) {
        $order_id = mysqli_insert_id($conn);
        foreach ($_SESSION['cart'] as $key => $item) {
            list($product_id, $size, $color) = explode('-', $key);
            $quantity = (int)$item['quantity'];
            $sql_item = "INSERT INTO order_items (order_id, product_id, size, color, quantity) VALUES ($order_id, $product_id, '$size', '$color', $quantity)";
            mysqli_query($conn, $sql_item);
        }

        // Gửi email xác nhận đặt hàng COD
        $sql_user = "SELECT email FROM users WHERE user_id = $user_id";
        $user_result = mysqli_query($conn, $sql_user);
        $user = mysqli_fetch_assoc($user_result);
        if ($user && !empty($user['email'])) {
            $to = $user['email'];
            $subject = "Xác nhận đơn hàng (COD) #$order_id";
            $coupon_info = $coupon_code ? "Mã giảm giá: $coupon_code\n" : "";
            $message = "Kính gửi khách hàng,\n\nĐơn hàng #$order_id của bạn đã được đặt thành công.\nTổng tiền: " . number_format($total) . " VNĐ.\n$coupon_infoHình thức thanh toán: COD (thanh toán khi nhận hàng).\nĐịa chỉ giao hàng: $address\n\nTrân trọng,\nCửa hàng quần áo";
            $headers = "From: no-reply@clothingstore.com";
            @mail($to, $subject, $message, $headers);
        }

        // Dọn giỏ hàng và chuyển hướng về trang đơn hàng
        $_SESSION['cart'] = [];
        unset($_SESSION['coupon']);
        unset($_SESSION['coupon_error']);
        header("Location: " . BASE_URL . "orders.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cửa hàng quần áo</title>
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
            max-width: 1440px;
            margin: 0 auto;
            padding: 0 24px;
        }

        /* Header Styles */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .header h1 {
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .nav-bar {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 25px;
            transition: all 0.3s ease;
            border: 2px solid rgba(255,255,255,0.3);
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .btn-danger {
            background: rgba(220, 53, 69, 0.8);
            border-color: rgba(220, 53, 69, 0.8);
        }

        .btn-danger:hover {
            background: rgba(220, 53, 69, 1);
        }

        .user-welcome {
            background: rgba(255, 255, 255, 0.3) !important;
            font-weight: 600;
        }

        /* Banner Section */
        .banner-section {
            margin-bottom: 30px;
        }

        .banner-content {
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .banner-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            display: block;
        }

        .banner-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.8) 0%, rgba(118, 75, 162, 0.8) 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: white;
            padding: 40px;
        }

        .banner-overlay h2 {
            font-size: 2.5rem;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .banner-overlay p {
            font-size: 1.2rem;
            margin-bottom: 25px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        .banner-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            border: 2px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .banner-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Search Section */
        .search-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .search-form {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            justify-content: center;
        }

        .search-form input[type="text"] {
            flex: 1;
            max-width: 400px;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .search-form input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-search {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        /* Products Grid */
        .products-section {
            margin-bottom: 40px;
        }

        .section-title {
            font-size: 2rem;
            text-align: center;
            margin-bottom: 30px;
            color: #333;
            position: relative;
        }

        .section-title:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 2px;
        }

        .products {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .product {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .product:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }

        .product img {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .product h3 {
            font-size: 1.3rem;
            margin-bottom: 10px;
            color: #333;
        }

        .product-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: #e74c3c;
            margin-bottom: 10px;
        }

        .product-info {
            margin-bottom: 15px;
            font-size: 0.9rem;
            color: #666;
        }

        .product-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .form-row {
            display: flex;
            gap: 10px;
        }

        .product-form select,
        .product-form input[type="number"] {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .product-form select:focus,
        .product-form input[type="number"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-add-cart {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .btn-add-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .product-detail-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .product-detail-link:hover {
            color: #764ba2;
        }

        /* Pagination */
        .pagination-wrapper {
            display: flex;
            justify-content: center;
            margin: 40px 0;
        }

        .pagination {
            display: flex;
            list-style: none;
            gap: 5px;
            background: white;
            padding: 15px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .pagination a,
        .pagination span {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
            min-width: 45px;
            height: 45px;
        }

        .pagination a {
            color: #667eea;
            border: 2px solid #e0e0e0;
        }

        .pagination a:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
            transform: translateY(-2px);
        }

        .pagination .current {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: 2px solid transparent;
        }

        .pagination .disabled {
            color: #ccc;
            border-color: #f0f0f0;
            cursor: not-allowed;
        }

        /* Cart Section */
        .cart-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .cart-table th,
        .cart-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        .cart-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .cart-total {
            font-size: 1.2rem;
            font-weight: bold;
            color: #e74c3c;
        }

        .coupon-form {
            display: flex;
            gap: 15px;
            margin: 20px 0;
            align-items: center;
        }

        .coupon-form input {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            flex: 1;
            max-width: 300px;
        }

        .checkout-form {
            margin-top: 20px;
        }

        .checkout-form input[type="text"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .btn-checkout {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-checkout:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        /* Contact Section */
        .contact-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .contact-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .contact-form input,
        .contact-form textarea {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .contact-form input:focus,
        .contact-form textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .contact-form textarea {
            grid-column: 1 / -1;
            min-height: 120px;
            resize: vertical;
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            text-align: center;
            padding: 30px 0;
            margin-top: 50px;
        }

        .footer p {
            margin-bottom: 10px;
        }

        /* Zalo Chat */
        .zalo-chat {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }

        .zalo-chat img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: transform 0.3s ease;
        }

        .zalo-chat img:hover {
            transform: scale(1.1);
        }

        /* Error Messages */
        .coupon-error {
            color: #e74c3c;
            background: #ffeaea;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 10px 0;
            border: 1px solid #f5c6cb;
        }

        .no-products {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            color: #666;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-bar {
                flex-direction: column;
            }
            
            .search-form {
                flex-direction: column;
            }
            
            .search-form input[type="text"] {
                max-width: 100%;
            }
            
            .products {
                grid-template-columns: 1fr;
            }
            
            .pagination {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .cart-table {
                font-size: 14px;
            }
            
            .contact-form {
                grid-template-columns: 1fr;
            }

            .banner-overlay h2 {
                font-size: 1.8rem;
            }

            .banner-overlay p {
                font-size: 1rem;
            }

            .banner-image {
                height: 200px;
            }

            .banner-overlay {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Debug Info (remove this after testing) -->
    <?php if (isset($_GET['debug'])): ?>
        <div style="background: #f0f0f0; padding: 10px; margin: 10px; border: 1px solid #ccc;">
            <strong>Debug Info:</strong><br>
            Session ID: <?php echo session_id(); ?><br>
            Session Status: <?php echo session_status() == PHP_SESSION_ACTIVE ? "Active" : "Not Active"; ?><br>
            user_id: <?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'Not set'; ?><br>
            username: <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : 'Not set'; ?><br>
            is_admin: <?php echo isset($_SESSION['is_admin']) ? $_SESSION['is_admin'] : 'Not set'; ?><br>
        </div>
    <?php endif; ?>

    <div class="header">
        <div class="container">
            <h1><i class="fas fa-tshirt"></i> Cửa hàng quần áo</h1>
            <div class="nav-bar">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="btn user-welcome"><i class="fas fa-user"></i> Xin chào, <?php echo $_SESSION['username']; ?>!</span>
                    <?php if (!isset($_SESSION['is_admin']) || (int)$_SESSION['is_admin'] !== 1): ?>
                        <a href="<?php echo BASE_URL; ?>profile.php" class="btn"><i class="fas fa-id-card"></i> Hồ sơ</a>
                        <a href="<?php echo BASE_URL; ?>orders.php" class="btn"><i class="fas fa-shopping-bag"></i> Đơn hàng</a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>admin.php" class="btn"><i class="fas fa-cogs"></i> Quản lý</a>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>index.php?logout=1" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>" class="btn"><i class="fas fa-sign-in-alt"></i> Đăng nhập</a>
                    <a href="<?php echo BASE_URL; ?>register.php" class="btn"><i class="fas fa-user-plus"></i> Đăng ký</a>
                <?php endif; ?>
                <?php 
                $cart_count = 0;
                if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                    foreach ($_SESSION['cart'] as $item) { $cart_count += (int)$item['quantity']; }
                }
                ?>
                <a href="<?php echo BASE_URL; ?>cart.php" class="btn" style="position: relative;">
                    <i class="fas fa-shopping-cart"></i> Giỏ hàng
                    <?php if ($cart_count > 0): ?>
                        <span style="position: absolute; top: -8px; right: -8px; background: #e74c3c; color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold;">
                            <?php echo $cart_count; ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="<?php echo BASE_URL; ?>news.php" class="btn"><i class="fas fa-newspaper"></i> Tin tức</a>
                <a href="<?php echo BASE_URL; ?>contact.php" class="btn"><i class="fas fa-phone"></i> Liên hệ</a>
            </div>
        </div>
    </div>

    <!-- Banner Section -->
    <div class="banner-section">
        <div class="container">
            <div class="banner-content">
                <img src="<?php echo BASE_URL; ?>images/product/banner.png" alt="Banner" class="banner-image">
                <div class="banner-overlay">
                    <h2>Chào mừng đến với cửa hàng quần áo</h2>
                    <p>Khám phá bộ sưu tập mới nhất với nhiều ưu đãi hấp dẫn</p>
                    <?php if (!isset($_SESSION['user_id']) || (isset($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1)): ?>
                        <a href="<?php echo BASE_URL; ?>register.php" class="banner-btn">Đăng ký ngay</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Search Section -->
        <div class="search-section">
            <form method="get" class="search-form">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Tìm kiếm sản phẩm...">
                <button type="submit" class="btn-search"><i class="fas fa-search"></i> Tìm kiếm</button>
                <?php if ($search_query): ?>
                    <a href="<?php echo BASE_URL; ?>index.php" class="btn"><i class="fas fa-times"></i> Xóa tìm kiếm</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Products Section -->
        <div class="products-section">
            <h2 class="section-title">
                <?php if ($search_query): ?>
                    Kết quả tìm kiếm cho "<?php echo htmlspecialchars($search_query); ?>" (<?php echo $total_products; ?> sản phẩm)
                <?php else: ?>
                    Sản phẩm của chúng tôi
                <?php endif; ?>
            </h2>
            
            <div class="products">
                <?php
                $sql = "SELECT * FROM products $search_condition LIMIT $products_per_page OFFSET $offset";
                $result = mysqli_query($conn, $sql);

                if (!$result || mysqli_num_rows($result) == 0) {
                    echo '<div class="no-products"><i class="fas fa-search" style="font-size: 48px; margin-bottom: 20px; color: #ccc;"></i><h3>Không tìm thấy sản phẩm nào</h3><p>Thử tìm kiếm với từ khóa khác</p></div>';
                } else {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $product_id = isset($row['id']) ? (int)$row['id'] : 0;
                        $name       = htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8');
                        $price      = isset($row['price']) ? number_format($row['price']) : 0;
                        $sizes      = array_filter(explode(',', (string)($row['size'] ?? '')));
                        $colors     = array_filter(explode(',', (string)($row['color'] ?? '')));
                        $image      = htmlspecialchars($row['image'] ?? '', ENT_QUOTES, 'UTF-8');

                        // Tạo đường dẫn ảnh
                        $image_path = BASE_URL . 'images/product/' . $image;
                        if (empty($image)) {
                            $image_path = BASE_URL . 'images/default.jpg';
                        }

                        echo '<div class="product">';
                        echo '<img src="' . $image_path . '" alt="' . $name . '">';
                        echo '<h3>' . $name . '</h3>';
                        echo '<div class="product-price">' . $price . ' VNĐ</div>';
                        echo '<div class="product-info">';
                        echo '<p><i class="fas fa-palette"></i> Màu: ' . (!empty($colors) ? implode(', ', $colors) : 'Không có') . '</p>';
                        echo '<p><i class="fas fa-ruler"></i> Size: ' . (!empty($sizes) ? implode(', ', $sizes) : 'Không có') . '</p>';
                        echo '</div>';
                        echo '<p><a href="' . BASE_URL . 'product_details.php?product_id=' . $product_id . '" class="product-detail-link"><i class="fas fa-eye"></i> Xem chi tiết</a></p>';

                        echo '<form method="post" class="product-form">';
                        echo '<input type="hidden" name="product_id" value="' . $product_id . '">';
                        
                        echo '<div class="form-row">';
                        echo '<select name="size">';
                        if (!empty($sizes)) {
                            foreach ($sizes as $size) {
                                echo '<option value="' . htmlspecialchars($size, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($size, ENT_QUOTES, 'UTF-8') . '</option>';
                            }
                        } else {
                            echo '<option value="">Không có</option>';
                        }
                        echo '</select>';

                        echo '<select name="color">';
                        if (!empty($colors)) {
                            foreach ($colors as $color) {
                                echo '<option value="' . htmlspecialchars($color, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($color, ENT_QUOTES, 'UTF-8') . '</option>';
                            }
                        } else {
                            echo '<option value="">Không có</option>';
                        }
                        echo '</select>';
                        echo '</div>';

                        echo '<div class="form-row">';
                        echo '<input type="number" name="quantity" value="1" min="1" max="100" style="flex: 1;">';
                        echo '</div>';
                        
                        echo '</form>';
                        echo '</div>';
                    }
                }
                ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination-wrapper">
                <ul class="pagination">
                    <!-- Previous Button -->
                    <?php if ($current_page > 1): ?>
                        <li><a href="?page=<?php echo ($current_page - 1); ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>"><i class="fas fa-chevron-left"></i></a></li>
                    <?php else: ?>
                        <li><span class="disabled"><i class="fas fa-chevron-left"></i></span></li>
                    <?php endif; ?>

                    <!-- Page Numbers -->
                    <?php
                    $start_page = max(1, $current_page - 2);
                    $end_page = min($total_pages, $current_page + 2);
                    
                    // Show first page if we're not near it
                    if ($start_page > 1) {
                        echo '<li><a href="?page=1' . ($search_query ? '&search=' . urlencode($search_query) : '') . '">1</a></li>';
                        if ($start_page > 2) {
                            echo '<li><span class="disabled">...</span></li>';
                        }
                    }
                    
                    // Show pages around current page
                    for ($i = $start_page; $i <= $end_page; $i++) {
                        if ($i == $current_page) {
                            echo '<li><span class="current">' . $i . '</span></li>';
                        } else {
                            echo '<li><a href="?page=' . $i . ($search_query ? '&search=' . urlencode($search_query) : '') . '">' . $i . '</a></li>';
                        }
                    }
                    
                    // Show last page if we're not near it
                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) {
                            echo '<li><span class="disabled">...</span></li>';
                        }
                        echo '<li><a href="?page=' . $total_pages . ($search_query ? '&search=' . urlencode($search_query) : '') . '">' . $total_pages . '</a></li>';
                    }
                    ?>

                    <!-- Next Button -->
                    <?php if ($current_page < $total_pages): ?>
                        <li><a href="?page=<?php echo ($current_page + 1); ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>"><i class="fas fa-chevron-right"></i></a></li>
                    <?php else: ?>
                        <li><span class="disabled"><i class="fas fa-chevron-right"></i></span></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div style="text-align: center; margin: 20px 0; color: #666;">
                Trang <?php echo $current_page; ?> / <?php echo $total_pages; ?> - Hiển thị <?php echo min($products_per_page, $total_products - $offset); ?> trong tổng số <?php echo $total_products; ?> sản phẩm
            </div>
            <?php endif; ?>
        </div>

        <!-- Cart Section -->
        <div id="cart" class="cart-section">
            <h2 class="section-title"><i class="fas fa-shopping-cart"></i> Giỏ hàng</h2>
            <?php
            if (empty($_SESSION['cart'])) {
                echo '<div style="text-align: center; padding: 40px; color: #666;">';
                echo '<i class="fas fa-shopping-cart" style="font-size: 48px; margin-bottom: 20px; color: #ddd;"></i>';
                echo '<h3>Giỏ hàng trống</h3>';
                echo '<p>Thêm sản phẩm vào giỏ hàng để bắt đầu mua sắm</p>';
                echo '</div>';
            } else {
                echo '<div style="overflow-x: auto;">';
                echo '<table class="cart-table">';
                echo '<thead><tr><th>Sản phẩm</th><th>Size</th><th>Màu</th><th>Số lượng</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead>';
                echo '<tbody>';
                $subtotal = 0;
                foreach ($_SESSION['cart'] as $key => $item) {
                    list($product_id, $size, $color) = explode('-', $key);
                    $sql = "SELECT * FROM products WHERE id = $product_id";
                    $result = mysqli_query($conn, $sql);
                    $product = mysqli_fetch_assoc($result);
                    $item_total = $product['price'] * $item['quantity'];
                    $subtotal += $item_total;
                    echo '<tr>';
                    echo '<td><strong>' . $product['name'] . '</strong></td>';
                    echo '<td>' . $item['size'] . '</td>';
                    echo '<td>' . $item['color'] . '</td>';
                    echo '<td>' . $item['quantity'] . '</td>';
                    echo '<td>' . number_format($product['price']) . ' VNĐ</td>';
                    echo '<td><strong>' . number_format($item_total) . ' VNĐ</strong></td>';
                    echo '</tr>';
                }
                
                $discount_amount = isset($_SESSION['coupon']['discount']) ? ($subtotal * $_SESSION['coupon']['discount'] / 100) : 0;
                $total = $subtotal - $discount_amount;
                
                echo '</tbody>';
                echo '<tfoot>';
                echo '<tr><td colspan="5"><strong>Tổng cộng:</strong></td><td class="cart-total">' . number_format($subtotal) . ' VNĐ</td></tr>';
                if ($discount_amount > 0) {
                    echo '<tr><td colspan="5"><strong>Giảm giá (' . $_SESSION['coupon']['code'] . '):</strong></td><td style="color: #28a745;">-' . number_format($discount_amount) . ' VNĐ</td></tr>';
                }
                echo '<tr style="background: #f8f9fa;"><td colspan="5"><strong>Thành tiền:</strong></td><td class="cart-total" style="font-size: 1.3rem;">' . number_format($total) . ' VNĐ</td></tr>';
                echo '</tfoot>';
                echo '</table>';
                echo '</div>';

                // Coupon Form
                echo '<div class="coupon-form">';
                echo '<input type="text" name="coupon_code" placeholder="Nhập mã giảm giá..." form="coupon-form">';
                echo '<form method="post" style="display: inline;" id="coupon-form">';
                echo '<input type="hidden" name="coupon_code" value="">';
                echo '<button type="submit" name="apply_coupon" class="btn-search"><i class="fas fa-tag"></i> Áp dụng</button>';
                echo '</form>';
                echo '</div>';

                // Update coupon code from input
                echo '<script>';
                echo 'document.querySelector("input[name=\'coupon_code\']").addEventListener("input", function() {';
                echo '    document.querySelector("#coupon-form input[name=\'coupon_code\']").value = this.value;';
                echo '});';
                echo '</script>';

                if (isset($_SESSION['coupon_error'])) {
                    echo '<div class="coupon-error"><i class="fas fa-exclamation-triangle"></i> ' . $_SESSION['coupon_error'] . '</div>';
                    unset($_SESSION['coupon_error']);
                }

                // Checkout Form
                if (isset($_SESSION['user_id'])) {
                    echo '<div class="checkout-form">';
                    echo '<a class="btn-checkout" href="' . BASE_URL . 'checkout.php"><i class="fas fa-cash-register"></i> Thanh toán (COD)</a>';
                    echo '</div>';
                } else {
                    echo '<div style="text-align: center; padding: 20px; background: #fff3cd; border-radius: 8px; border: 1px solid #ffeaa7; margin-top: 20px;">';
                    echo '<i class="fas fa-info-circle" style="color: #856404; margin-right: 8px;"></i>';
                    echo '<span style="color: #856404;">Vui lòng đăng nhập để thanh toán.</span>';
                    echo '</div>';
                }
            }
            ?>
        </div>

        <!-- Contact Section -->
        <div class="contact-section">
            <h2 class="section-title"><i class="fas fa-envelope"></i> Liên hệ với chúng tôi</h2>
            <form method="post" action="<?php echo BASE_URL; ?>contact.php" class="contact-form">
                <input type="email" name="email" placeholder="Địa chỉ email" required>
                <input type="text" name="name" placeholder="Họ và tên" required>
                <input type="tel" name="phone" placeholder="Số điện thoại" required>
                <input type="text" name="address" placeholder="Địa chỉ đầy đủ" required>
                <textarea name="message" placeholder="Nội dung tin nhắn" required></textarea>
                <button type="submit" name="submit_contact" class="btn-checkout" style="max-width: 200px;"><i class="fas fa-paper-plane"></i> Gửi tin nhắn</button>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <div class="container">
            <p><i class="fas fa-map-marker-alt"></i> <strong>Địa chỉ cửa hàng:</strong> Chân Lạc, Yên Trung, Bắc Ninh</p>
            <p><i class="fas fa-envelope"></i> <strong>Email:</strong> contact@clothingstore.com | <i class="fas fa-phone"></i> <strong>Hotline:</strong> 0913112004</p>
            <p style="margin-top: 20px; font-size: 14px; opacity: 0.8;">© 2024 Cửa hàng quần áo. Tất cả quyền được bảo lưu.</p>
        </div>
    </div>

    <!-- Zalo Chat -->
    <div class="zalo-chat">
        <a href="<?php echo $settings['zalo_chat_url']; ?>" target="_blank" title="Chat với chúng tôi qua Zalo">
            <img src="https://cdn.haitrieu.com/wp-content/uploads/2022/01/Icon-Zalo-Circle.png" alt="Chat Zalo">
        </a>
    </div>

    <!-- Back to top button -->
    <div id="backToTop" style="position: fixed; bottom: 100px; right: 30px; display: none; z-index: 999;">
        <button onclick="scrollToTop()" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 50%; width: 50px; height: 50px; cursor: pointer; box-shadow: 0 4px 15px rgba(0,0,0,0.2); transition: all 0.3s ease;">
            <i class="fas fa-chevron-up"></i>
        </button>
    </div>

    <script>
        // Back to top functionality
        window.onscroll = function() {
            if (document.body.scrollTop > 300 || document.documentElement.scrollTop > 300) {
                document.getElementById("backToTop").style.display = "block";
            } else {
                document.getElementById("backToTop").style.display = "none";
            }
        };

        function scrollToTop() {
            document.body.scrollTop = 0;
            document.documentElement.scrollTop = 0;
        }

        // Add loading animation for forms
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
                    submitBtn.disabled = true;
                }
            });
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>