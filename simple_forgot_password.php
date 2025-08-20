<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');

$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

$message = '';
$error = '';

// Nạp cấu hình SMTP và autoload (nếu có)
@include_once __DIR__ . '/mail_config.php';
@include_once __DIR__ . '/vendor/autoload.php';

if (!function_exists('sendResetEmail')) {
    function sendResetEmail($toEmail, $toName, $resetLink) {
        // Ưu tiên dùng PHPMailer nếu đã cài đặt
        if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = defined('SMTP_USERNAME') ? SMTP_USERNAME : '';
                $mail->Password   = defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '';
                $encryption       = defined('SMTP_ENCRYPTION') ? SMTP_ENCRYPTION : 'tls';
                if (in_array($encryption, ['tls','ssl'], true)) {
                    $mail->SMTPSecure = $encryption;
                } else {
                    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                }
                $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 587;

                // Debug -> ghi log file
                $debugLog = '';
                $mail->SMTPDebug = 2;
                $mail->Debugoutput = function ($str, $level) use (&$debugLog) {
                    $debugLog .= gmdate('Y-m-d H:i:s') . " [$level] $str\n";
                };

                $fromEmail = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : (defined('SMTP_USERNAME') ? SMTP_USERNAME : 'no-reply@localhost');
                $fromName  = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'No-Reply';
                $mail->setFrom($fromEmail, $fromName);
                $mail->addAddress($toEmail, $toName);
                $mail->isHTML(true);
                $mail->Subject = 'Yeu cau dat lai mat khau';
                $mail->Body    = "<div style=\"font-family:Arial,Helvetica,sans-serif;\"><p>Xin chao <strong>$toName</strong>,</p><p>Ban vua yeu cau dat lai mat khau. Bam vao lien ket sau (hieu luc 60 phut):</p><p><a href='$resetLink' style=\"background:#2575fc;color:#fff;padding:10px 14px;border-radius:6px;text-decoration:none;\">Dat lai mat khau</a></p><p>Neu khong bam duoc, copy lien ket: $resetLink</p></div>";
                $mail->AltBody = "Dat lai mat khau: $resetLink";
                $mail->send();
                return true;
            } catch (Throwable $e) {
                @file_put_contents(__DIR__ . '/mail_error.log', "\n==== PHPMailer error (forgot) ====\n" . ($debugLog ?? '') . "Exception: " . $e->getMessage() . "\n", FILE_APPEND);
            }
        }

        // Fallback mail()
        $headers = "From: no-reply@" . $_SERVER['HTTP_HOST'];
        $ok = @mail($toEmail, 'Yeu cau dat lai mat khau', "Xin chao $toName,\nLien ket: $resetLink", $headers);
        if (!$ok) {
            @file_put_contents(__DIR__ . '/mail_error.log', "\n==== mail() fallback failed (forgot) ====\n", FILE_APPEND);
        }
        return $ok;
    }
}

// Lấy secret từ bảng settings để ký token
$settings_result = mysqli_query($conn, "SELECT vnpay_hashsecret FROM settings WHERE setting_id = 1");
$settings = $settings_result ? mysqli_fetch_assoc($settings_result) : null;
$app_secret = $settings && !empty($settings['vnpay_hashsecret']) ? $settings['vnpay_hashsecret'] : 'fallback_secret_key';

function create_reset_token($username, $secret, $ttl_seconds = 1800) {
    $exp = time() + $ttl_seconds;
    $payload = $username . '|' . $exp;
    $sig = hash_hmac('sha256', $payload, $secret);
    return base64_encode($payload . '|' . $sig);
}

function verify_reset_token($token, $secret) {
    $decoded = base64_decode($token, true);
    if ($decoded === false) return [false, ''];
    $parts = explode('|', $decoded);
    if (count($parts) !== 3) return [false, ''];
    list($username, $exp, $sig) = $parts;
    if (!ctype_digit($exp) || (int)$exp < time()) return [false, ''];
    $expected_sig = hash_hmac('sha256', $username . '|' . $exp, $secret);
    if (!hash_equals($expected_sig, $sig)) return [false, ''];
    return [true, $username];
}

// Gửi yêu cầu đặt lại mật khẩu: nhập username hoặc email -> gửi mail chứa link đặt lại
if (isset($_POST['request_reset'])) {
    $username_or_email = mysqli_real_escape_string($conn, $_POST['username_or_email']);
    $sql = "SELECT username, email FROM users WHERE username = '$username_or_email' OR email = '$username_or_email' LIMIT 1";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $reset_token = create_reset_token($user['username'], $app_secret, 3600);
        $reset_link = BASE_URL . 'simple_forgot_password.php?token=' . urlencode($reset_token);

        $to = $user['email'];
        if (!empty($to)) {
            if (sendResetEmail($to, $user['username'], $reset_link)) {
                $message = '📧 Đã gửi email chứa liên kết đặt lại mật khẩu. Vui lòng kiểm tra hộp thư.';
            } else {
                $error = '❌ Không gửi được email. Vui lòng thử lại sau. (xem mail_error.log)';
            }
        } else {
            $error = '❌ Tài khoản không có email. Vui lòng liên hệ hỗ trợ.';
        }
    } else {
        $error = '❌ Không tìm thấy người dùng với thông tin đã nhập.';
    }
}

// Nhận link đặt lại (bước 2): hiển thị form nhập mật khẩu mới khi token hợp lệ
$valid_token = false;
$token_username = '';
if (isset($_GET['token'])) {
    list($ok, $uname) = verify_reset_token($_GET['token'], $app_secret);
    if ($ok) {
        $valid_token = true;
        $token_username = $uname;
    } else {
        $error = '❌ Liên kết không hợp lệ hoặc đã hết hạn.';
    }
}

// Đặt lại mật khẩu (bước 3) bằng token hợp lệ, không thay đổi cấu trúc DB
if (isset($_POST['reset_with_token'])) {
    $token = $_POST['token'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    list($ok, $uname) = verify_reset_token($token, $app_secret);
    if (!$ok) {
        $error = '❌ Liên kết không hợp lệ hoặc đã hết hạn.';
    } else if (strlen($new_password) < 6) {
        $error = '❌ Mật khẩu phải có ít nhất 6 ký tự.';
    } else if ($new_password !== $confirm_password) {
        $error = '❌ Mật khẩu xác nhận không khớp.';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        $sql = "UPDATE users SET password = '$hashed_password' WHERE username = '" . mysqli_real_escape_string($conn, $uname) . "'";
        if (mysqli_query($conn, $sql)) {
            $message = '✅ Mật khẩu đã được đặt lại thành công! Bạn có thể đăng nhập với mật khẩu mới.';
        } else {
            $error = '❌ Có lỗi xảy ra khi đặt lại mật khẩu. Vui lòng thử lại.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu đơn giản</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(120deg, #6a11cb, #2575fc);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            width: 100%;
            max-width: 450px;
            background: #fff;
            padding: 40px;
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
            margin-bottom: 30px;
            color: #2d3436;
            font-weight: bold;
            font-size: 1.8rem;
        }

        .description {
            text-align: center;
            color: #636e72;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2d3436;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #6a11cb;
            box-shadow: 0 0 0 3px rgba(106, 17, 203, 0.1);
        }

        .password-requirements {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            color: #636e72;
        }

        .password-requirements ul {
            margin: 10px 0 0 0;
            padding-left: 20px;
        }

        .password-requirements li {
            margin-bottom: 5px;
        }

        .btn {
            width: 100%;
            background: linear-gradient(135deg, #6a11cb, #2575fc);
            color: white;
            padding: 15px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .btn:hover {
            background: linear-gradient(135deg, #2575fc, #6a11cb);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(106, 17, 203, 0.3);
        }

        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .links {
            text-align: center;
            margin-top: 20px;
        }

        .links a {
            color: #6a11cb;
            text-decoration: none;
            font-weight: 600;
            margin: 0 10px;
            transition: color 0.3s ease;
        }

        .links a:hover {
            color: #2575fc;
            text-decoration: underline;
        }

        .icon {
            font-size: 3rem;
            text-align: center;
            margin-bottom: 20px;
            color: #6a11cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">
            <i class="fas fa-key"></i>
        </div>
        
        <h2>🔑 Quên mật khẩu</h2>
        
        <div class="description">
            Nhập tên đăng nhập hoặc email để nhận liên kết đặt lại mật khẩu qua email. Chúng tôi sẽ không thay đổi bất kỳ bảng dữ liệu nào trong hệ thống.
        </div>

        <?php if ($message): ?>
            <div class="message success">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (!$valid_token): ?>
        <form method="post">
            <div class="form-group">
                <label for="username_or_email">
                    <i class="fas fa-user"></i> Tên đăng nhập hoặc Email:
                </label>
                <input type="text" id="username_or_email" name="username_or_email" required 
                       placeholder="Nhập tên đăng nhập hoặc email..." 
                       value="<?php echo isset($_POST['username_or_email']) ? htmlspecialchars($_POST['username_or_email']) : ''; ?>">
            </div>

            <button type="submit" name="request_reset" class="btn">
                <i class="fas fa-paper-plane"></i> Gửi liên kết đặt lại
            </button>
        </form>
        <?php else: ?>
        <form method="post">
            <div class="password-requirements">
                <strong>Yêu cầu mật khẩu:</strong>
                <ul>
                    <li>Ít nhất 6 ký tự</li>
                    <li>Nên bao gồm chữ hoa, chữ thường, số và ký tự đặc biệt</li>
                </ul>
            </div>

            <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">

            <div class="form-group">
                <label for="new_password">
                    <i class="fas fa-lock"></i> Mật khẩu mới cho tài khoản <?php echo htmlspecialchars($token_username); ?>:
                </label>
                <input type="password" id="new_password" name="new_password" required 
                       placeholder="Nhập mật khẩu mới..." minlength="6">
            </div>

            <div class="form-group">
                <label for="confirm_password">
                    <i class="fas fa-check-circle"></i> Xác nhận mật khẩu:
                </label>
                <input type="password" id="confirm_password" name="confirm_password" required 
                       placeholder="Nhập lại mật khẩu mới...">
            </div>

            <button type="submit" name="reset_with_token" class="btn">
                <i class="fas fa-save"></i> Đặt lại mật khẩu
            </button>
        </form>
        <?php endif; ?>

        <div class="links">
            <a href="<?php echo BASE_URL; ?>login.php">
                <i class="fas fa-sign-in-alt"></i> Đăng nhập
            </a>
            <a href="<?php echo BASE_URL; ?>register.php">
                <i class="fas fa-user-plus"></i> Đăng ký
            </a>
        </div>
    </div>

    <script>
        const tokenInput = document.querySelector('input[name="token"]');
        if (tokenInput) {
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            function validatePasswords() {
                if (newPassword.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Mật khẩu không khớp');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }
            newPassword.addEventListener('change', validatePasswords);
            confirmPassword.addEventListener('keyup', validatePasswords);
        }
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>
