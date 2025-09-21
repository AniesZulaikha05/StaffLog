<?php
session_start();
include("connect.php");

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['staff_Id'])) {
    $staffId = $_POST['staff_Id'];

    // Hapus staff berdasarkan ID
    $query = "DELETE FROM user WHERE Id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $staffId);
    
    if ($stmt->execute()) {
        header("Location: staff_overview.php?message=deleted");
        exit();
    } else {
        echo "Failed to delete staff.";
    }
} else {
    echo "Invalid request.";
}
?>
