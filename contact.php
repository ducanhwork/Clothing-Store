<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

// Xử lý gửi form liên hệ
if (isset($_POST['submit_contact'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);

    $sql = "INSERT INTO contacts (email, name, phone, address, message) VALUES ('$email', '$name', '$phone', '$address', '$message')";
    if (mysqli_query($conn, $sql)) {
        // Gửi email xác nhận liên hệ
        $to = $email;
        $subject = "Xác nhận liên hệ từ Cửa hàng quần áo";
        $body = "Kính gửi $name,\n\nChúng tôi đã nhận được thông tin liên hệ của bạn.\nNội dung: $message\nChúng tôi sẽ phản hồi sớm nhất có thể.\n\nTrân trọng,\nCửa hàng quần áo";
        $headers = "From: no-reply@clothingstore.com";
        mail($to, $subject, $body, $headers);
        echo "<p>Gửi liên hệ thành công!</p>";
    } else {
        echo "<p>Lỗi khi gửi liên hệ!</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên hệ</title>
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
            max-width: 800px;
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

        .header h2 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .contact {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 1rem;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin-right: 15px;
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

        .success-message {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: #2c3e50;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
            border-left: 4px solid #27ae60;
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

        .contact-info {
            background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }

        .contact-info h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }

        .contact-info p {
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .contact-info i {
            margin-right: 10px;
            color: #e67e22;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .header h2 {
                font-size: 2rem;
            }

            .contact {
                padding: 20px;
            }

            .btn {
                display: block;
                width: 100%;
                margin-bottom: 10px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-phone"></i> Liên hệ với chúng tôi</h2>
            <p>Chúng tôi luôn sẵn sàng hỗ trợ và giải đáp mọi thắc mắc của bạn</p>
        </div>

        <div class="contact-info">
            <h3><i class="fas fa-info-circle"></i> Thông tin liên hệ</h3>
            <p><i class="fas fa-map-marker-alt"></i> <strong>Địa chỉ:</strong> Chân Lạc, Yên Trung, Bắc Ninh</p>
            <p><i class="fas fa-phone"></i> <strong>Hotline:</strong> 0913112004</p>
            <p><i class="fas fa-envelope"></i> <strong>Email:</strong> contact@clothingstore.com</p>
        </div>

        <?php if (isset($_POST['submit_contact'])): ?>
            <?php if (mysqli_query($conn, $sql)): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> Gửi liên hệ thành công! Chúng tôi sẽ phản hồi sớm nhất có thể.
                </div>
            <?php else: ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> Lỗi khi gửi liên hệ! Vui lòng thử lại.
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <form method="post" class="contact">
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Địa chỉ email:</label>
                <input type="email" name="email" required placeholder="Nhập email của bạn">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-user"></i> Họ & tên:</label>
                <input type="text" name="name" required placeholder="Nhập họ tên đầy đủ">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-phone"></i> Điện thoại:</label>
                <input type="tel" name="phone" required placeholder="Nhập số điện thoại">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> Địa chỉ đầy đủ:</label>
                <input type="text" name="address" required placeholder="Nhập địa chỉ của bạn">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-comment"></i> Nội dung:</label>
                <textarea name="message" required placeholder="Nhập nội dung tin nhắn của bạn..."></textarea>
            </div>
            
            <button type="submit" name="submit_contact" class="btn">
                <i class="fas fa-paper-plane"></i> Gửi tin nhắn
            </button>
        </form>
        
        <a href="<?php echo BASE_URL; ?>index.php" class="btn btn-home">
            <i class="fas fa-home"></i> Quay lại trang chủ
        </a>
    </div>
</body>
</html>

<?php
mysqli_close($conn);
?>