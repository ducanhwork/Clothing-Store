<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tin tức</title>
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
            text-align: center;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            margin-bottom: 20px;
        }

        .btn:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .news, .coupons, .best-sellers {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .news h2, .coupons h2, .best-sellers h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.8rem;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }

        .news-item {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s ease;
            border-left: 4px solid #667eea;
        }

        .news-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .news-item img {
            max-width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .news-item h3 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 1.3rem;
        }

        .news-item p {
            color: #666;
            margin-bottom: 8px;
        }

        .news-item a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .news-item a:hover {
            color: #764ba2;
        }

        .coupons ul {
            list-style: none;
            padding: 0;
        }

        .coupons li {
            background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 10px;
            border-left: 4px solid #e67e22;
            font-weight: 500;
        }

        .best-sellers .product-item {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #27ae60;
        }

        .best-sellers img {
            max-width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
        }

        .best-sellers h3 {
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .best-sellers .price {
            color: #e74c3c;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .best-sellers .quantity {
            color: #27ae60;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .news-item, .best-sellers .product-item {
                flex-direction: column;
                text-align: center;
            }

            .news-item img, .best-sellers img {
                max-width: 100%;
                height: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-newspaper"></i> Tin tức & Cập nhật</h1>
        </div>
        <a href="<?php echo BASE_URL; ?>index.php" class="btn"><i class="fas fa-home"></i> Quay lại trang chủ</a>

        <!-- Hiển thị sản phẩm mới -->
<div class="news">
    <h2>Sản phẩm mới</h2>
    <?php
    $sql = "SELECT id, name, price, image FROM products ORDER BY id DESC";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $imageFile = $row['image'];
            $imagePath = 'images/product/' . $imageFile;
            $fullPath = $_SERVER['DOCUMENT_ROOT'] . '/project_thuc_tap/' . $imagePath;

            // Nếu ảnh không tồn tại trên máy chủ, bỏ qua sản phẩm này
            if (!file_exists($fullPath)) {
                continue;
            }

            echo '<div class="news-item">';
            echo '<img src="' . BASE_URL . $imagePath . '" alt="' . htmlspecialchars($row['name']) . '">';
            echo '<div>';
            echo '<h3>' . htmlspecialchars($row['name']) . '</h3>';
            echo '<p>Giá: ' . number_format($row['price']) . ' VNĐ</p>';
            echo '<p><a href="' . BASE_URL . 'product_details.php?product_id=' . $row['id'] . '">Xem chi tiết</a></p>';
            echo '</div>';
            echo '</div>';
        }
    } else {
        echo '<p>Không có sản phẩm mới hoặc lỗi truy vấn: ' . mysqli_error($conn) . '</p>';
    }
    ?>
</div>

        <!-- Hiển thị mã giảm giá -->
        <div class="coupons">
            <h2>Mã giảm giá</h2>
            <?php
            $sql = "SELECT * FROM coupons WHERE expiry_date >= CURDATE()";
            $result = mysqli_query($conn, $sql);

            if ($result) {
                if (mysqli_num_rows($result) > 0) {
                    echo '<ul>';
                    while ($row = mysqli_fetch_assoc($result)) {
                        echo '<li>Mã: ' . (isset($row['code']) ? htmlspecialchars($row['code']) : '') .
                             ' - Giảm: ' . (isset($row['discount']) ? $row['discount'] : '0') . '% - Hết hạn: ' .
                             (isset($row['expiry_date']) ? $row['expiry_date'] : 'Không rõ') . '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<p>Không có mã giảm giá nào hiện tại.</p>';
                }
            } else {
                echo '<p>Lỗi truy vấn mã giảm giá: ' . mysqli_error($conn) . '</p>';
            }
            ?>
        </div>

       <div class="best-sellers">
    <h2>Sản phẩm bán chạy</h2>
    <?php
    $sql = "SELECT 
                p.id,
                p.name AS ten_san_pham,
                p.price AS gia,
                p.image AS hinh_anh,
                SUM(od.quantity) AS so_luong
            FROM order_details od
            JOIN products p ON od.product_id = p.id
            GROUP BY p.id, p.name, p.price, p.image
            ORDER BY so_luong DESC
            LIMIT 5";

    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            echo '<div class="news-item">';

            $fileName = basename($row['hinh_anh']);
            $localPath = $_SERVER['DOCUMENT_ROOT'] . '/project_thuc_tap/images/product/' . $fileName;
            $imagePath = BASE_URL . 'images/product/' . $fileName;

            if (!file_exists($localPath)) {
                $imagePath = BASE_URL . 'images/product/no-image.png';
            }

            echo '<img src="' . $imagePath . '" 
                    alt="' . htmlspecialchars($row['ten_san_pham']) . '" width="150">';

            echo '<div>';
            echo '<h3>' . htmlspecialchars($row['ten_san_pham']) . '</h3>';
            echo '<p>Giá: ' . number_format($row['gia']) . ' VNĐ</p>';
            echo '<p>Đã bán: ' . $row['so_luong'] . ' sản phẩm</p>';
            echo '<p><a href="' . BASE_URL . 'product_details.php?product_id=' . $row['id'] . '">Xem chi tiết</a></p>';
            echo '</div>';
            echo '</div>';
        }
    } else {
        echo '<p>Không có sản phẩm nào bán chạy.</p>';
    }
    ?>
</div>


