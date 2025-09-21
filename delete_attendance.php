<?php
session_start();
include("connect.php");

// Kalau bukan principal, jangan bagi delete
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Principle'){
    echo "<script>alert('Access denied. Only principal can delete.'); window.location.href='Attendance.php';</script>";
    exit();
}

// Dapatkan ID dari URL
if (isset($_GET['id'])) {
    $attendance_id = intval($_GET['id']); // sanitize

    // Delete query
    $delete = mysqli_query($conn, "DELETE FROM attendance WHERE attendance_id = '$attendance_id'");

    if ($delete) {
        echo "<script>alert('Attendance record deleted successfully.'); window.location.href='Attendance.php';</script>";
    } else {
        echo "<script>alert('Failed to delete attendance record.'); window.location.href='Attendance.php';</script>";
    }
} else {
    echo "<script>alert('No record selected to delete.'); window.location.href='Attendance.php';</script>";
}
?>
