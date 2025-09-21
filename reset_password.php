<?php
$conn = new mysqli("localhost:3301", "root", "", "stafflog");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    if ($new_password !== $confirm_password) {
        $message = "Password does not match.";
    } else {
        $result = $conn->query("SELECT * FROM user WHERE email = '$email'");
        if ($result->num_rows > 0) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $conn->query("UPDATE user SET password = '$hashed' WHERE email = '$email'");
            $message = "Password has been reset successfully.";
        } else {
            $message = "Email not found.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <style>
        body {
            background-color: #000;
            font-family: 'Times New Roman', Arial, sans-serif;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .container {
            width: 320px;
            background-color: #222;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 0 10px #ff0000;
            text-align: center;
        }

        h2 {
            color: #ff0000;
            margin-bottom: 20px;
        }

        label {
            display: block;
            text-align: left;
            margin-bottom: 6px;
            margin-top: 10px;
        }

        input[type="email"], input[type="password"] {
            width: 100%;
            padding: 8px;
            border: none;
            border-radius: 5px;
            background-color: #333;
            color: white;
            margin-bottom: 10px;
        }

        button {
            background-color: #ff0000;
            color: white;
            padding: 10px;
            width: 100%;
            border: none;
            border-radius: 5px;
            margin-top: 10px;
            cursor: pointer;
        }

        button:hover {
            background-color: #cc0000;
        }

        .message {
            margin-top: 15px;
            color: yellow;
        }

        .back-link {
            display: inline-block;
            margin-top: 15px;
            color: #ff0000;
            text-decoration: none;
        }

        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Reset Password</h2>
    <form method="POST">
        <label>Email</label>
        <input type="email" name="email" required>

        <label>New Password</label>
        <input type="password" name="new_password" required>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required>

        <button type="submit">Reset Password</button>
    </form>

    <a href="login.php" class="back-link">← Back to Login</a>

    <?php if (!empty($message)) { echo "<p class='message'>$message</p>"; } ?>
</div>

</body>
</html>
