<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

$success = '';
$error = '';

// Bảng lưu token xác minh (tạo nếu chưa có)
$createVerificationTableSql = "CREATE TABLE IF NOT EXISTS user_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(128) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
mysqli_query($conn, $createVerificationTableSql);

// Cấu hình mail (SMTP qua PHPMailer)
@include_once __DIR__ . '/mail_config.php';

if (!function_exists('sendVerificationEmail')) {
    function sendVerificationEmail($toEmail, $toName, $verifyUrl) {
        // Thử dùng PHPMailer nếu có
        @include_once __DIR__ . '/vendor/autoload.php';
        if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
                $mail->Password   = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
                $encryption       = defined('SMTP_ENCRYPTION') ? SMTP_ENCRYPTION : 'tls';
                // Cho phép truyền vào chuỗi 'tls' / 'ssl' hoặc hằng số PHPMailer
                if (in_array($encryption, ['tls','ssl'], true)) {
                    $mail->SMTPSecure = $encryption;
                } else {
                    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                }
                $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 587;
                // Debug logging
                $debugLog = '';
                $mail->SMTPDebug = 2;
                $mail->Debugoutput = function ($str, $level) use (&$debugLog) {
                    $debugLog .= gmdate('Y-m-d H:i:s') . " [$level] $str\n";
                };

                $fromEmail        = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : (defined('SMTP_USERNAME') ? SMTP_USERNAME : 'no-reply@localhost');
                $fromName         = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'No-Reply';

                $mail->setFrom($fromEmail, $fromName);
                $mail->addAddress($toEmail, $toName);
                $mail->isHTML(true);
                $mail->Subject = 'Xac nhan dang ky tai khoan';
                $mail->Body    = "<div style=\"font-family:Arial,Helvetica,sans-serif;\"><h2>Xin chao $toName,</h2><p>Vui long nhap vao lien ket ben duoi de xac nhan tai khoan:</p><p><a href='$verifyUrl' style=\"background:#2575fc;color:#fff;padding:10px 14px;border-radius:6px;text-decoration:none;\">Xac nhan tai khoan</a></p><p>Neu khong bam duoc, sao chep lien ket nay vao trinh duyet:<br>$verifyUrl</p><p>Link co hieu luc 24 gio.</p></div>";
                $mail->AltBody = "Xac nhan tai khoan: $verifyUrl";
                $mail->send();
                return true;
            } catch (Throwable $e) {
                @file_put_contents(__DIR__ . '/mail_error.log', "\n==== PHPMailer error ====\n" . ($debugLog ?? '') . "Exception: " . $e->getMessage() . "\n", FILE_APPEND);
                // Fall through to mail() fallback
            }
        }

        // Fallback: mail()
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type:text/html; charset=UTF-8\r\n";
        $headers .= "From: No-Reply <no-reply@" . $_SERVER['HTTP_HOST'] . ">\r\n";
        $ok = @mail($toEmail, 'Xac nhan dang ky tai khoan', "Nhan vao lien ket de xac nhan: $verifyUrl", $headers);
        if (!$ok) {
            @file_put_contents(__DIR__ . '/mail_error.log', "\n==== mail() fallback failed ====\n", FILE_APPEND);
        }
        return $ok;
    }
}

// Xử lý đăng ký tài khoản
if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $sql = "INSERT INTO users (username, password, email, role) VALUES ('$username', '$password', '$email', 'user')";
    if (mysqli_query($conn, $sql)) {
        $userId = mysqli_insert_id($conn);

        // Tạo token và lưu vào bảng xác minh
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 24 * 60 * 60); // 24h
        $insertVerifySql = "INSERT INTO user_verifications (user_id, token, expires_at) VALUES ($userId, '$token', '$expiresAt')";
        mysqli_query($conn, $insertVerifySql);

        $verifyUrl = BASE_URL . "verify.php?token=" . urlencode($token);

        // Gửi email xác nhận qua SMTP/PHPMailer (có fallback mail())
        $emailSent = @sendVerificationEmail($email, $username, $verifyUrl);

        if ($emailSent) {
            $success = "Đăng ký thành công! Vui lòng kiểm tra email để xác nhận tài khoản. Nếu bạn không nhận được email, sử dụng liên kết sau: <a href='$verifyUrl'>Xác minh tài khoản</a>";
        } else {
            $success = "Đăng ký thành công! Tuy nhiên hệ thống chưa gửi được email. Vui lòng dùng liên kết sau để xác nhận: <a href='$verifyUrl'>Xác minh tài khoản</a>. Chi tiết lỗi được ghi trong file mail_error.log.";
        }
    } else {
        $error = "Tên đăng nhập hoặc email đã tồn tại!";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(120deg, #6a11cb, #2575fc);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .container {
            max-width: 420px;
            width: 100%;
            background: #fff;
            padding: 35px;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #2d3436;
            font-weight: bold;
        }

        .register label {
            display: block;
            margin: 10px 0 5px;
            font-weight: 600;
            color: #2d3436;
        }

        .register input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #ccc;
            border-radius: 10px;
            margin-bottom: 18px;
            transition: 0.3s;
            font-size: 15px;
        }

        .register input:focus {
            border-color: #6a11cb;
            outline: none;
            box-shadow: 0 0 8px rgba(106, 17, 203, 0.4);
        }

        .btn {
            width: 100%;
            background: linear-gradient(135deg, #6a11cb, #2575fc);
            color: white;
            padding: 14px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn:hover {
            background: linear-gradient(135deg, #2575fc, #6a11cb);
            transform: translateY(-2px);
        }

        p {
            text-align: center;
            margin-top: 18px;
            font-size: 14px;
            color: #636e72;
        }

        a {
            color: #2575fc;
            font-weight: bold;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .error {
            text-align: center;
            color: red;
            margin-bottom: 10px;
        }
        .success {
            text-align: center;
            color: #0f7b0f;
            background: #e8f7e8;
            border: 1px solid #a6d8a6;
            padding: 10px 12px;
            border-radius: 10px;
            margin-bottom: 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Tạo tài khoản</h2>
        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
        <?php if (!empty($success)) echo "<p class='success'>$success</p>"; ?>
        <form method="post" class="register">
            <label>Tên đăng nhập:</label>
            <input type="text" name="username" required>

            <label>Email:</label>
            <input type="email" name="email" required>

            <label>Mật khẩu:</label>
            <input type="password" name="password" required>

            <button type="submit" name="register" class="btn">Đăng ký</button>
        </form>
        <p>Đã có tài khoản? <a href="<?php echo BASE_URL; ?>login.php">Đăng nhập</a></p>
    </div>
</body>
</html>

<?php mysqli_close($conn); ?>
