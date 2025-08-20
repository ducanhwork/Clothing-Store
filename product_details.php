<?php
session_start();

if (!defined('BASE_URL')) {
    define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
}

$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

if ($product_id <= 0) {
    header("Location: " . BASE_URL . "index.php");
    exit();
}

$sql = "SELECT * FROM products WHERE id = $product_id";
$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) == 0) {
    echo "Không tìm thấy sản phẩm hoặc lỗi truy vấn: " . mysqli_error($conn);
    exit();
}

$product = mysqli_fetch_assoc($result);
$review_success = false;

// Handle Add to Cart
if (isset($_POST['add_to_cart'])) {
    $size = mysqli_real_escape_string($conn, $_POST['size']);
    $color = mysqli_real_escape_string($conn, $_POST['color']);
    $quantity = (int)$_POST['quantity'];
    
    if ($quantity > 0) {
        // Initialize cart if not exists
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array();
        }
        
        // Create unique key for cart item
        $cart_key = $product_id . '-' . $size . '-' . $color;
        
        // Check if item already exists in cart
        if (isset($_SESSION['cart'][$cart_key])) {
            $_SESSION['cart'][$cart_key]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$cart_key] = array(
                'product_id' => $product_id,
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['image'],
                'size' => $size,
                'color' => $color,
                'quantity' => $quantity
            );
        }
        
        header("Location: " . BASE_URL . "cart.php");
        exit();
    }
}

if (isset($_POST['submit_review']) && isset($_SESSION['user_id'])) {
    $user_id = (int)$_SESSION['user_id'];
    $username = $_SESSION['username'];
    $rating = (int)$_POST['rating'];
    $comment = mysqli_real_escape_string($conn, $_POST['comment']);

    if ($rating >= 1 && $rating <= 5) {
        // Check if user already reviewed this product
        $check_sql = "SELECT id FROM product_reviews WHERE product_id = $product_id AND user_name = '$username'";
        $check_result = mysqli_query($conn, $check_sql);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update existing review
            $sql = "UPDATE product_reviews SET rating = $rating, COMMENT = '$comment', created_at = NOW() 
                    WHERE product_id = $product_id AND user_name = '$username'";
        } else {
            // Insert new review
            $sql = "INSERT INTO product_reviews (product_id, user_name, rating, COMMENT) 
                    VALUES ($product_id, '$username', $rating, '$comment')";
        }
        
        if (mysqli_query($conn, $sql)) {
            $review_success = true;
        } else {
            echo "<p style='color:red;'>Có lỗi xảy ra khi gửi đánh giá: " . mysqli_error($conn) . "</p>";
        }
    } else {
        echo "<p style='color:red;'>Đánh giá phải từ 1 đến 5 sao!</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết sản phẩm - <?php echo htmlspecialchars($product['name']); ?></title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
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

        .back-btn {
            display: inline-flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 25px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .product-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .product-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            padding: 40px;
        }

        .product-image {
            position: relative;
        }

        .product-image img {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .product-info h2 {
            font-size: 2.5rem;
            color: #2c3e50;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .price {
            font-size: 2rem;
            color: #e74c3c;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .product-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 25px;
        }

        .meta-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }

        .meta-label {
            font-weight: 600;
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .meta-value {
            font-size: 1.1rem;
            color: #333;
        }

        .description {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid #27ae60;
        }

        .description h3 {
            color: #27ae60;
            margin-bottom: 10px;
        }

        .cart-form {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            padding: 30px;
            border-radius: 15px;
            color: white;
        }

        .cart-form h3 {
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .form-group select,
        .form-group input {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.9);
            color: #333;
        }

        .add-to-cart-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 25px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .add-to-cart-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .reviews-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 40px;
        }

        .reviews-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .reviews-header h2 {
            font-size: 2rem;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .rating-summary {
            background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 30px;
        }

        .avg-rating {
            font-size: 3rem;
            font-weight: 700;
            color: #e67e22;
            margin-bottom: 5px;
        }

        .review-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #3498db;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .reviewer-name {
            font-weight: 600;
            color: #2c3e50;
        }

        .review-rating {
            font-size: 1.2rem;
        }

        .review-form {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            padding: 30px;
            border-radius: 15px;
            margin-top: 30px;
        }

        .review-form h3 {
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .review-form select,
        .review-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            margin-bottom: 15px;
        }

        .review-form textarea {
            height: 100px;
            resize: vertical;
        }

        .submit-review-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .submit-review-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .success-message {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: #2c3e50;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }

        .login-prompt {
            background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-top: 20px;
        }

        .login-prompt a {
            color: #e67e22;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .product-details {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px;
            }

            .product-meta {
                grid-template-columns: 1fr;
            }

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

            .product-info h2 {
                font-size: 2rem;
            }

            .container {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-content">
                <a href="<?php echo BASE_URL; ?>index.php" class="back-btn">← Quay lại trang chủ</a>
                <h1 class="header-title">Chi tiết sản phẩm</h1>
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

        <?php if (isset($cart_success) && $cart_success): ?>
            <div class="success-message" style="margin-bottom: 20px;">
                ✅ Sản phẩm đã được thêm vào giỏ hàng thành công!
                <a href="<?php echo BASE_URL; ?>cart.php" style="color: #2c3e50; text-decoration: underline; margin-left: 10px;">Xem giỏ hàng</a>
            </div>
        <?php endif; ?>

        <div class="product-container">
            <div class="product-details">
                <div class="product-image">
                    <img src="<?php echo BASE_URL . 'images/product/' . $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                </div>
                
                <div class="product-info">
                    <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                    <div class="price"><?php echo number_format($product['price']); ?> VNĐ</div>
                    
                    <div class="product-meta">
                        <div class="meta-item">
                            <div class="meta-label">Kích cỡ</div>
                            <div class="meta-value"><?php echo htmlspecialchars($product['size']); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Màu sắc</div>
                            <div class="meta-value"><?php echo htmlspecialchars($product['color']); ?></div>
                        </div>
                    </div>

                    <?php if (!empty($product['product_details'])): ?>
                    <div class="description">
                        <h3>Mô tả sản phẩm</h3>
                        <p><?php echo htmlspecialchars($product['product_details']); ?></p>
                    </div>
                    <?php endif; ?>

                    <div class="cart-form">
                        <h3>Chọn tùy chọn</h3>
                        <form method="post">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            
                            <div class="form-group">
                                <label>Kích cỡ:</label>
                                <select name="size" required>
                                    <?php foreach (explode(',', $product['size']) as $size): ?>
                                        <option value="<?php echo trim($size); ?>"><?php echo trim($size); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Màu sắc:</label>
                                <select name="color" required>
                                    <?php foreach (explode(',', $product['color']) as $color): ?>
                                        <option value="<?php echo trim($color); ?>"><?php echo trim($color); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Số lượng:</label>
                                <input type="number" name="quantity" value="1" min="1" max="100" required>
                            </div>

                            <button type="submit" name="add_to_cart" class="add-to-cart-btn">
                                🛒 Thêm vào giỏ hàng
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="reviews-section" id="reviews">
            <div class="reviews-header">
                <h2>Đánh giá sản phẩm</h2>
            </div>

            <?php if ($review_success): ?>
                <div class="success-message">
                    ✅ Cảm ơn bạn đã gửi đánh giá!
                </div>
                <script>window.location.hash = '#reviews';</script>
            <?php endif; ?>

            <?php
            $sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM product_reviews WHERE product_id = $product_id";
            $result = mysqli_query($conn, $sql);

            if ($result && mysqli_num_rows($result) > 0) {
                $review_summary = mysqli_fetch_assoc($result);
                if ($review_summary['total_reviews'] > 0) {
                    echo '<div class="rating-summary">';
                    echo '<div class="avg-rating">' . number_format($review_summary['avg_rating'], 1) . '/5</div>';
                    echo '<p>' . str_repeat('⭐', round($review_summary['avg_rating'])) . '</p>';
                    echo '<p>Dựa trên ' . $review_summary['total_reviews'] . ' đánh giá</p>';
                    echo '</div>';
                }
            }

            $sql = "SELECT r.*, r.user_name as username FROM product_reviews r 
                    WHERE r.product_id = $product_id 
                    ORDER BY r.created_at DESC";
            $result = mysqli_query($conn, $sql);

            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<div class="review-item">';
                    echo '<div class="review-header">';
                    echo '<span class="reviewer-name">👤 ' . htmlspecialchars($row['username']) . '</span>';
                    echo '<span class="review-rating">' . str_repeat('⭐', $row['rating']) . '</span>';
                    echo '</div>';
                                         echo '<p>' . htmlspecialchars($row['COMMENT']) . '</p>';
                    echo '<small style="color: #666;">📅 ' . $row['created_at'] . '</small>';
                    echo '</div>';
                }
            } else {
                echo '<p style="text-align: center; color: #666; font-style: italic;">Chưa có đánh giá nào cho sản phẩm này.</p>';
            }
            ?>

            <?php if (isset($_SESSION['user_id'])): ?>
                <?php
                // Check if user already reviewed this product
                $user_review_sql = "SELECT rating, COMMENT FROM product_reviews WHERE product_id = $product_id AND user_name = '" . mysqli_real_escape_string($conn, $_SESSION['username']) . "'";
                $user_review_result = mysqli_query($conn, $user_review_sql);
                $user_review = mysqli_fetch_assoc($user_review_result);
                ?>
                
                <div class="review-form">
                    <h3>📝 <?php echo $user_review ? 'Cập nhật đánh giá của bạn' : 'Gửi đánh giá của bạn'; ?></h3>
                    
                    <?php if ($user_review): ?>
                        <div style="background: #e3f2fd; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                            <p><strong>Đánh giá hiện tại của bạn:</strong></p>
                            <p>⭐ <?php echo str_repeat('⭐', $user_review['rating']); ?></p>
                                                         <p><?php echo htmlspecialchars($user_review['COMMENT']); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post">
                        <label>Đánh giá:</label>
                        <select name="rating" required>
                            <option value="5" <?php echo ($user_review && $user_review['rating'] == 5) ? 'selected' : ''; ?>>⭐⭐⭐⭐⭐ Tuyệt vời</option>
                            <option value="4" <?php echo ($user_review && $user_review['rating'] == 4) ? 'selected' : ''; ?>>⭐⭐⭐⭐ Tốt</option>
                            <option value="3" <?php echo ($user_review && $user_review['rating'] == 3) ? 'selected' : ''; ?>>⭐⭐⭐ Bình thường</option>
                            <option value="2" <?php echo ($user_review && $user_review['rating'] == 2) ? 'selected' : ''; ?>>⭐⭐ Không tốt</option>
                            <option value="1" <?php echo ($user_review && $user_review['rating'] == 1) ? 'selected' : ''; ?>>⭐ Rất tệ</option>
                        </select>
                        
                                                 <label>Bình luận:</label>
                         <textarea name="comment" placeholder="Chia sẻ trải nghiệm của bạn về sản phẩm này..." required><?php echo $user_review ? htmlspecialchars($user_review['COMMENT']) : ''; ?></textarea>
                        
                        <button type="submit" name="submit_review" class="submit-review-btn">
                            <?php echo $user_review ? '🔄 Cập nhật đánh giá' : '🚀 Gửi đánh giá'; ?>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="login-prompt">
                    <p>🔐 Vui lòng <a href="<?php echo BASE_URL; ?>login.php?redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">đăng nhập</a> để gửi đánh giá sản phẩm.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

<?php
mysqli_close($conn);
?>
