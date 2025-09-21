<?php
ob_start();
session_start();
include 'connect.php';

$loginError = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $role = $_POST['role'];
    $email = $_POST['email'];
    if (substr($email, -9) !== "@msariza.com") {
    $loginError = "Email must end with @msarizal.com";
}
    $password = $_POST['password'];

    $sql = "SELECT * FROM user WHERE email = ? AND role = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {

                if ($role === "Staff") {
                    if ($user['status'] === "pending") {
                        $loginError = "⚠️ Your account is still awaiting Principal approval.";
                    } elseif ($user['status'] === "rejected") {
                        $loginError = "❌ You have been rejected.";
                    } elseif ($user['status'] === "approved") {
                        $_SESSION['username'] = $user['name'];
                        $_SESSION['email'] = $email;
                        $_SESSION['role'] = $role;

                        $updateLogin = $conn->prepare("UPDATE user SET last_login = NOW() WHERE email = ?");
                        $updateLogin->bind_param("s", $email);
                        $updateLogin->execute();

                        header("Location: MyProfile.php");
                        exit();
                    }
                }

                if ($role === "Principal") {
                    $_SESSION['username'] = $user['name'];
                    $_SESSION['email'] = $email;
                    $_SESSION['role'] = $role;

                    $updateLogin = $conn->prepare("UPDATE user SET last_login = NOW() WHERE email = ?");
                    $updateLogin->bind_param("s", $email);
                    $updateLogin->execute();

                    header("Location: MyProfile.php");
                    exit();
                }

            } else {
                $loginError = "Incorrect email or password. Please try again.";
            }
        } else {
            $loginError = "Incorrect email or password. Please try again.";
        }
    }

?>

<!DOCTYPE html>
<html>
<head>
    <title>StaffLogPortal_LogIn</title>
    <link rel="stylesheet" type="text/css" href="login.css">
    <script>
        function togglePassword() {
            var pwd = document.getElementById("password");
            pwd.type = (pwd.type === "password") ? "text" : "password";
        }

        function showError(message) {
            alert(message);
        }
    </script>
</head>
<body>

<div class="header-bar">
    <div class="header-top">
        <img src="SyarikatMSarizalLogo.png" alt="Logo" class="logo">
    </div>
    <div class="header-title">
        <span class="welcome">Welcome to</span>
        <span class="portal">StaffLog Portal</span>
    </div>
</div>

<div class="login-container">
    <form method="POST" autocomplete="off">

    <label>Login As:</label>
    <div class="role-options">
    <input type="radio" id="Principal" name="role" value="Principal" required>
    <label for="Principal">Principal</label>
    <input type="radio" id="staff" name="role" value="Staff">
    <label for="staff">Staff</label>
</div>

<label for="email">Email:</label>
<input type="text" name="email" placeholder="yourname@msarizal.com" required>

<label for="password">Password:</label>
<input type="password" name="password" id="password" autocomplete="off" required>

<div class="checkbox-container">
    <input type="checkbox" onclick="togglePassword()">Show password
</div>


        <button type="submit" class="login-btn">Log In</button>

        <div class="forgot-password">
        <a href="reset_password.php">Forgot your password?</a>
    </div>
    </form>
</div>

<div style="text-align:center; margin-top:20px;">
    Don’t have an account? Sign up as
    <a href="register_principal.php" style="color:#d43f3f; font-weight:bold;">Principal</a> |
    <a href="register_staff.php" style="color:#d43f3f; font-weight:bold;">Staff</a>
</div>


<div class="footer-bar"></div>

<?php
if (!empty($loginError)) {
    echo "<script>showError(" . json_encode($loginError) . ");</script>";
}
ob_end_flush();
?>

</body>
</html>
