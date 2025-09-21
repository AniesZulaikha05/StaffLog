<?php
include 'connect.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name           = $_POST["name"];
    $nickname       = $_POST["nickname"];
    $email          = $_POST["email"];
    $password       = password_hash($_POST["password"], PASSWORD_DEFAULT);
    $age            = $_POST["age"];
    $gender         = $_POST["gender"];
    $position       = $_POST["position"];
    $classification = $_POST["classification"];
    $annual_leave   = $_POST["annual_leave"];

    // Email validation first
    if (!str_ends_with($email, "@msarizal.com")) {
        $error = "Email must end with @msarizal.com";
    } else {
        // Only one principal allowed
        $check = $conn->query("SELECT * FROM user WHERE role = 'principal'");
        if ($check->num_rows > 0) {
            $error = "Only one Principal can be registered.";
        } else {
            $stmt = $conn->prepare("INSERT INTO user 
                (name, nickname, email, password, role, age, gender, position, classification, annual_leave, registered_on) 
                VALUES (?, ?, ?, ?, 'principal', ?, ?, ?, ?, ?, NOW())");

            $stmt->bind_param("ssssisssi", 
                $name, 
                $nickname, 
                $email, 
                $password, 
                $age, 
                $gender, 
                $position, 
                $classification, 
                $annual_leave
            );

            if ($stmt->execute()) {
                $success = "Principal registered successfully!";
            } else {
                $error = "Error registering Principal: " . $stmt->error;
            }
        }
    }
}
?>



<!DOCTYPE html>
<html>
<head>
    <title>Register Principal</title>
    <link rel="stylesheet" href="register.css"> 
</head>
<body>
    <div class="login-container">
        <h2>Register as <span class="red-word">Principal</span></h2>

        <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>

        <form method="post" action="">

            <label for="name">Full Name:</label>
            <input type="text" name="name" id="name" required>

            <label for="nickname">Nickname:</label>
            <input type="text" name="nickname" id="nickname" required>

            <label for="email">Email:</label>
            <input type="text" name="email" placeholder="e.g. yourname@msarizal.com" required>

            <label for="password">Password:</label>
            <input type="password" name="password" id="password" required>

            <label for="age">Age:</label>
            <input type="text" name="age" id="age" required>

            <label for="gender">Gender:</label>
            <select name="gender" id="gender" required>
                <option value="">-- Select Gender --</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>

            <label for="position">Position:</label>
            <input type="text" name="position" id="position" required>

            <label for="classification">Classification:</label>
            <select name="classification" id="classification" required>
                <option value="">-- Select Classification --</option>
                <option value="Permanent">Permanent</option>
                <option value="Contract">Contract</option>
                <option value="Intern">Intern</option>
            </select>

            <label for="annual_leave">Annual Leave:</label>
            <input type="text" name="annual_leave" id="annual_leave" required>

            <button class="login-btn" type="submit">Register</button>
        </form>

        <p style="margin-top:15px;">Already have an account? <a href="login.php" class="red-word">Login here</a></p>
    </div>
</body>
</html>
