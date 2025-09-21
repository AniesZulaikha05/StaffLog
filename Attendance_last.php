<?php
session_start();
include("connect.php");

if (!isset($_SESSION['email'])) {
  header("Location: login.php");
  exit();
}

$email = $_SESSION['email'];
$queryUser = mysqli_query($conn, "SELECT * FROM user WHERE email = '$email'");
$userData = mysqli_fetch_assoc($queryUser);

$currentMonth = date('m');
$currentYear  = date('Y');

$lastMonth = $currentMonth - 1;
$lastYear  = $currentYear;
if ($lastMonth == 0) {
    $lastMonth = 12;
    $lastYear = $currentYear - 1;
}

// --- tarik data attendance semua staff bulan lepas ---
$queryAttendance = mysqli_query($conn, "
    SELECT a.*, u.nickname, u.email
    FROM attendance a
    JOIN user u ON a.user_id = u.user_id
    WHERE MONTH(a.attendance_date) = '$lastMonth'
      AND YEAR(a.attendance_date) = '$lastYear'
    ORDER BY a.attendance_date ASC, u.nickname ASC
");

// --- group ikut tarikh ---
$attendanceByDate = [];
while ($row = mysqli_fetch_assoc($queryAttendance)) {
    $attendanceByDate[$row['attendance_date']][] = $row;
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Attendance Principal</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      margin: 0;
      font-family: Abyssinica SIL; 
      background-color: #111;
      color: #fff;
    }

    .header {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      background-color: #000;
      color: white;
      padding: 15px 30px;
      border-bottom: 2px solid red;
      display: flex;
      justify-content: space-between;
      align-items: center;
      z-index: 999;
      box-sizing: border-box;
    }

    .header-left {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .header-left img {
      height: 80px;
    }

    .header-left h1 {
      margin: 0;
      font-size: 28px;
      padding-left: 350px;
      font-family:'Times New Roman', Times, serif;
    }

    .header-left h1 span {
      color: red;
    }

    .header h2{
      position:center;
    }

    .user {
      cursor: pointer;
      position: relative;
      background-color: #c0392b;
      padding: 8px 14px;
      border-radius: 50px;
      font-weight: bold;
      white-space: nowrap;
      max-width: 200px;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .user-menu {
      position: absolute;
      top: 70px;
      right: 30px;
      background-color: white;
      color: black;
      padding: 8px;
      border: 1px solid #ccc;
      z-index: 1000;
      display: none;
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
      border-radius: 5px;
      width: 100px;
    }

    .user-menu a {
      font-size: 13px;
      text-decoration: none;
      color: black;
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 4px 8px;
    }

    .user-menu a:hover {
      background-color: #eee;
      border-radius: 5px;
    }

    .h3{
      align-items:left;
    }

.sidebar {
  background-color: #000;
  color: white;
  width: 220px;
  position: fixed;
  top: 100px;
  bottom: 0;
  left: 0;
  padding: 30px 0;
  box-sizing: border-box;
  border-right: 2px solid black;
  overflow-y: auto;
  font-family: Arial, sans-serif;
}

.sidebar ul {
  list-style: none;
  margin: 0;
  padding: 0;
}

.sidebar ul li {
  position: relative;
}

.sidebar ul li a, 
.sidebar ul li .dropdown-btn {
  display: flex;
  gap: 20px;
  align-items: center;
  justify-content: flex-start;  
  gap: 12px;
  padding: 12px 15px;
  margin-left:20px;
  margin-right:10px;
  border-left: 4px solid transparent;
  color: white;
  text-decoration: none;
  transition: 0.3s;
  font-size: 15px;
}

.sidebar ul li a:hover,
.sidebar ul li .dropdown-btn:hover {
  background-color: #333;
  border-left: 4px solid red;
}

.sidebar ul .dropdown-container {
  display: none;
  list-style: none;
  padding-left: 15px;
  background-color: #111;
}

.sidebar ul .dropdown-container li a {
  font-size: 14px;
  padding: 10px 15px;
  border-left: 4px solid transparent;
  display: block;
}

.sidebar ul .dropdown-container li a:hover {
  background-color: #222;
  border-left: 4px solid red;
}

.dropdown-btn i.fas.fa-caret-down {
  margin-left: auto;
  transition: transform 0.3s;
}

.dropdown-btn i.fas.fa-caret-down {
  margin-left: auto;
  transition: transform 0.3s;
}

    .main {
  margin-left: 220px;
  padding: 200px 30px 30px;  /* ubah 200px supaya turun */
  box-sizing: border-box;
}


    table {
      border-collapse: collapse;
      background-color: white;
      box-shadow: 0 0 10px rgba(0,0,0,0.2);
    }

    th, td {
      padding: 12px;
      text-align: left;
      border: 1px solid #ddd;
      color: black;
    }

    th {
      background-color: #000;
      color: white;
      font-weight: bold;
      font-size: 16px;
    }

.attendance-header {
  text-align: center;
  margin-top: 20px;
}

.attendance-header h2 {
  margin: 0 0 5px 0;
  text-decoration: underline;
}

.container {
  display: flex;
}

.sidebar {
  width: 220px;
  flex-shrink: 0;
}

input[type="text"] {
      padding: 10px;
      width: 90%;
      margin-bottom: 20px;
      border: 2px solid #999;
      border-radius: 5px;
      background-color: #fff;
      color: #000;
      box-shadow: 0 0 5px rgba(255,0,0,0.3);
      box-sizing: border-box;
    }

#searchInput {
  margin-top: 10px;  
  margin-bottom: 20px;
  padding: 10px;
}

.date-box {
  margin: 30px 0;
}

.date-title {
  text-align: left;
  font-size: 16px;
  margin-left:230px;
  margin-bottom: 5px;

}

.table-wrapper {
  display: flex;
  justify-content: center;
}

.table-wrapper table {
 margin-left: 150px;
 width: 80%; 
}

.table {
  margin-top: 150px; 
  margin-left: 80px;
}

  </style>
 </head>
<body>
 
<div class="header">
  <div class="header-left">
    <img src="SyarikatMSarizalLogo.png" alt="Logo">
    <h1>
      <?php if ($userData['role'] == 'principal') { ?>
        Principal Dashboard <span>[Last Month Attendance]</span>
      <?php } elseif ($userData['role'] == 'staff') { ?>
        Staff Dashboard <span>[Last Month Attendance]</span>
      <?php } ?>
    </h1>
  </div>

  <div class="user" onclick="toggleMenu()">
    <i class="fas fa-user"></i> <?php echo htmlspecialchars($userData['nickname']); ?>
  </div>
  <div class="user-menu" id="userMenu">
    <a href="edit_MyProfile.php"><i class="fas fa-pencil-alt"></i> Edit Profile</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
 </div>

<div class="sidebar">
  <ul>
    <li><a href="MyProfile.php"><i class="fas fa-user"></i> My Profile</a></li>
    <li><a href="staff_overview.php"><i class="fas fa-users"></i> Staff Overview</a></li>
    <li class="dropdown">
      <a href="javascript:void(0)" class="dropdown-btn"><i class="fas fa-clock"></i> Attendance <i class="fas fa-caret-down"></i></a>
      <ul class="dropdown-container">
        <li><a href="Attendance_current.php"><i class="fas fa-calendar-check"></i> Current Month Attendance</a></li>
        <li><a href="Attendance_last.php"><i class="fas fa-calendar-alt"></i> Last Month Attendance</a></li>
      </ul>
    </li>
    <li><a href="Leave_request.php"><i class="fas fa-envelope-open-text"></i> Leave Request</a></li>
    <?php if ($userData['role'] === 'principal'): ?>
    <li><a href="Pending_staff.php"><i class="fas fa-hourglass-half"></i> Pending Staff</a></li>
    <?php endif; ?>
    <li><a href="office_project.php"><i class="fas fa-building"></i> Office Project</a></li>
  </ul>
</div>

<div class="table">
<h2 style="text-align:center;">Attendance for <?php echo date("F Y", mktime(0,0,0,$lastMonth,1,$lastYear)); ?></h2>

  <?php foreach ($attendanceByDate as $date => $records) { ?>
    <div class="date-box">
      <div class="date-title">
        <?php echo date("l, d F Y", strtotime($date)); ?>
      </div>
      <div class="table-wrapper">
        <table>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Check In</th>
            <th>Check Out</th>
            <th>Record Type</th>
            <th>Remarks</th>
          </tr>
          <?php foreach ($records as $row) { ?>
            <tr>
              <td><?php echo htmlspecialchars($row['nickname']); ?></td>
              <td><?php echo htmlspecialchars($row['email']); ?></td>
              <td><?php echo $row['checkin_time']; ?></td>
              <td><?php echo $row['checkout_time']; ?></td>
              <td><?php echo $row['record_type']; ?></td>
              <td><?php echo $row['remarks']; ?></td>
            </tr>
          <?php } ?>
        </table>
      </div>
    </div>
  <?php } ?>

<script>
  function toggleMenu() {
    const menu = document.getElementById('userMenu');
    menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
  }

  window.onclick = function(event) {
    if (!event.target.closest('.user')) {
      document.getElementById('userMenu').style.display = 'none';
    }
  }

  document.querySelectorAll(".dropdown-btn").forEach(btn => {
  btn.addEventListener("click", function () {
    const dropdown = this.nextElementSibling;
    dropdown.style.display = dropdown.style.display === "block" ? "none" : "block";
  });
});
</script>

</body>
</html>
