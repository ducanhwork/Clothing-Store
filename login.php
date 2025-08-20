<?php
session_start();
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/project_thuc_tap/');
$conn = mysqli_connect("localhost", "root", "", "clothing_store");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}
// Đảm bảo có cột đánh dấu xác minh email
@mysqli_query($conn, "ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0");

$error_message = '';

// Xử lý đăng nhập
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {
            if (isset($user['email_verified']) && (int)$user['email_verified'] !== 1) {
                $error_message = "<div class='error-message'><i class='error-icon'>📧</i><span>Tài khoản chưa được xác minh email. Vui lòng kiểm tra hộp thư để xác nhận.</span></div>";
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = ($user['role'] === 'admin') ? 1 : 0;

                // Admin đi thẳng tới trang quản lý; user về trang trước đó hoặc trang chủ
                if ((int)$_SESSION['is_admin'] === 1) {
                    header("Location: " . BASE_URL . "admin.php");
                } else {
                    $redirect_url = isset($_GET['redirect']) ? $_GET['redirect'] : BASE_URL . "index.php";
                    header("Location: " . $redirect_url);
                }
                exit;
            }
        } else {
            $error_message = "<div class='error-message'><i class='error-icon'>⚠️</i><span>Mật khẩu không chính xác. Vui lòng thử lại!</span></div>";
        }
    } else {
        $error_message = "<div class='error-message'><i class='error-icon'>❌</i><span>Tài khoản không tồn tại trong hệ thống!</span></div>";
    }
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
     body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin: 0;
    padding: 0;
    background: linear-gradient(120deg, #6a11cb, #2575fc); /* gradient match header */
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

/* Container */
.container {
    width: 100%;
    max-width: 400px;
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

/* Updated error message with subtle, elegant styling that matches the purple theme */
.error-message {
    background: linear-gradient(135deg, rgba(255, 99, 132, 0.1), rgba(255, 159, 64, 0.1));
    color: #d63384;
    padding: 12px 16px;
    border-radius: 10px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    border: 1px solid rgba(214, 51, 132, 0.2);
    box-shadow: 0 2px 8px rgba(214, 51, 132, 0.1);
    animation: slideIn 0.4s ease-out;
    font-size: 14px;
}

.error-message .error-icon {
    font-size: 16px;
    flex-shrink: 0;
    opacity: 0.8;
}

.error-message span {
    font-weight: 500;
    line-height: 1.4;
}

@keyframes slideIn {
    from { 
        opacity: 0; 
        transform: translateY(-10px);
    }
    to { 
        opacity: 1; 
        transform: translateY(0);
    }
}

/* Title */
h2 {
    text-align: center;
    margin-bottom: 25px;
    color: #2d3436;
    font-weight: bold;
}

/* Label + input */
.login label {
    display: block;
    margin: 10px 0 5px;
    font-weight: 600;
    color: #2d3436;
}

.login input {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #ccc;
    border-radius: 10px;
    margin-bottom: 18px;
    transition: 0.3s;
    font-size: 15px;
}

.login input:focus {
    border-color: #6a11cb;
    outline: none;
    box-shadow: 0 0 8px rgba(106, 17, 203, 0.4);
}

/* Button */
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

/* Link */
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

    </style>
</head>
<body>
    <div class="container">
        <h2>🔐 Đăng nhập</h2>
        
        <!-- Display error message inside the container, after the title -->
        <?php if (!empty($error_message)) echo $error_message; ?>
        
        <form method="post" class="login">
            <label for="username">Tên đăng nhập:</label>
            <input type="text" id="username" name="username" required>

            <label for="password">Mật khẩu:</label>
            <input type="password" id="password" name="password" required>

            <button type="submit" name="login" class="btn">Đăng nhập</button>
        </form>
        <p>Chưa có tài khoản? <a href="<?php echo BASE_URL; ?>register.php">Đăng ký ngay</a></p>
        <p style="margin-top: 10px;"><a href="<?php echo BASE_URL; ?>simple_forgot_password.php">🔑 Quên mật khẩu?</a></p>
    </div>
</body>
</html>

<?php
mysqli_close($conn);
?>
