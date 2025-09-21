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

// ====== AUTO CHECKIN ======
if (isset($_POST['checkin'])) {
    $user_id = $userData['user_id'];
    $date    = date("Y-m-d");
    $time = date("H:i:s", strtotime($userData['last_login']));

    $check = mysqli_query($conn, "SELECT 1 FROM attendance WHERE user_id='$user_id' AND attendance_date='$date'");
    if (mysqli_num_rows($check) == 0) {
        $cutoff = "09:00:00";
        $autoStatus = (strtotime($time) > strtotime($cutoff)) ? "Late" : "Present";

        mysqli_query($conn, "INSERT INTO attendance 
            (user_id, attendance_date, checkin_time, record_type) 
            VALUES ('$user_id', '$date', '$time', '$autoStatus')");
    } else {
        echo "<script>alert('You already checked in today!');</script>";
    }
}

// ====== SUBMIT / UPDATE ATTENDANCE (1 STAFF 1 ROW PER DAY) ======
if (isset($_POST['submit_attendance'])) {
    $user_id = (int)$userData['user_id'];
    $date    = date("Y-m-d");

    $checkin_time  = !empty($_POST['checkin_time']) ? $_POST['checkin_time'] : null;
    $checkout_time = !empty($_POST['checkout_time']) ? $_POST['checkout_time'] : null;
    $status        = $_POST['status'];
    $remarks       = mysqli_real_escape_string($conn, $_POST['remarks'] ?? '');

    // Cari record hari ni
    $rs  = mysqli_query($conn, "SELECT attendance_id, checkin_time FROM attendance 
                                WHERE user_id=$user_id AND attendance_date='$date' LIMIT 1");
    $row = mysqli_fetch_assoc($rs);

    if ($row) {
        // Update row sedia ada
        $sql = "UPDATE attendance SET 
                    checkout_time = " . ($checkout_time ? "'$checkout_time'" : "checkout_time") . ",
                    record_type   = '$status',
                    remarks       = '$remarks'
                WHERE attendance_id = {$row['attendance_id']}";
    } else {
        // Insert baru
        $sql = "INSERT INTO attendance (user_id, attendance_date, checkin_time, checkout_time, record_type, remarks)
                VALUES ($user_id, '$date', " . ($checkin_time ? "'$checkin_time'" : "NULL") . ", " . 
                     ($checkout_time ? "'$checkout_time'" : "NULL") . ", '$status', '$remarks')";
    }

    if (mysqli_query($conn, $sql)) {
        header("Location: Attendance_current.php?success=1");
        exit();
    } else {
        die('DB Error: ' . mysqli_error($conn));
    }
}

// ====== AUTO MARK LEAVE ATTENDANCE (kalau ada cuti approved) ======
$user_id = $userData['user_id'];
$today   = date("Y-m-d");

$sqlLeave = $conn->prepare("
    SELECT reason 
    FROM leave_application 
    WHERE user_id=? 
      AND status='approved' 
      AND ? BETWEEN start_date AND end_date
");
$sqlLeave->bind_param("is", $user_id, $today);
$sqlLeave->execute();
$resLeave = $sqlLeave->get_result();

if ($resLeave->num_rows > 0) {
    $leave = $resLeave->fetch_assoc();

    // Mapping reason -> record_type
    $reasonMap = [
        "Annual" => "Annual Leave",
        "MC"     => "Medical Leave",
        "EL"     => "Emergency Leave",
        "HalfDay AM"   => "HalfDay AM",
        "HalfDay PM"   => "HalfDay PM"
    ];
    $record_type = isset($reasonMap[$leave['reason']]) ? $reasonMap[$leave['reason']] : "Leave";

    // Check kalau attendance untuk hari ni dah ada
    $chk = $conn->prepare("SELECT 1 FROM attendance WHERE user_id=? AND attendance_date=?");
    $chk->bind_param("is", $user_id, $today);
    $chk->execute();
    $exists = $chk->get_result()->num_rows;

    if ($exists == 0) {
        $remarks = "Leave auto-generated (".$leave['reason'].")";
        $ins = $conn->prepare("INSERT INTO attendance (user_id, attendance_date, record_type, remarks) VALUES (?,?,?,?)");
        $ins->bind_param("isss", $user_id, $today, $record_type, $remarks);
        $ins->execute();
    }
}

?>

<?php if(isset($_GET['success'])): ?>
<div id="toast">Attendance saved!</div>
<style>
#toast {
  position: fixed;
  top: 20px;
  left: 50%;
  transform: translateX(-50%);
  background: #ae2727ff;
  color: white;
  padding: 10px 20px;
  border-radius: 5px;
  box-shadow: 0 0 5px rgba(0, 0, 0, 1);
  opacity: 0;
  transition: opacity 0.5s;
  z-index: 1000;
}
#toast.show { opacity: 1; }
</style>
<script>
let toast = document.getElementById('toast');
toast.classList.add('show');
setTimeout(() => { toast.classList.remove('show'); }, 2000);
if (window.history.replaceState) {
  const url = new URL(window.location);
  url.searchParams.delete('success');
  window.history.replaceState({}, document.title, url.pathname);
}
</script>
<?php endif; ?>


<?php if(isset($_GET['success'])): ?>
<div id="toast">Attendance saved!</div>
<style>
#toast {
  position: fixed;
  top: 20px;
  left: 50%;
  transform: translateX(-50%);
  background: #ae2727ff;
  color: white;
  padding: 10px 20px;
  border-radius: 5px;
  box-shadow: 0 0 5px rgba(0, 0, 0, 1);
  opacity: 0;
  transition: opacity 0.5s;
  z-index: 1000;
}

#toast.show {
  opacity: 1;
}
</style>
<script>
let toast = document.getElementById('toast');
toast.classList.add('show');
setTimeout(() => {
  toast.classList.remove('show');
}, 2000); // hilang lepas 2 saat

// buang ?success=1 dari URL lepas toast keluar
if (window.history.replaceState) {
  const url = new URL(window.location);
  url.searchParams.delete('success');
  window.history.replaceState({}, document.title, url.pathname);
}
</script>
<?php endif; ?>






<!DOCTYPE html>
<html lang="en">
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
  padding: 30px 0; /* buang padding dalam, bagi kemas */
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

/* Dropdown container */
.sidebar ul .dropdown-container {
  display: none;
  list-style: none;
  padding-left: 15px; /* bagi masuk sikit */
  background-color: #111; /* beza background sikit */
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

/* Icon caret (optional, kalau nak pusing bila buka dropdown) */
.dropdown-btn i.fas.fa-caret-down {
  margin-left: auto;
  transition: transform 0.3s;
}

.dropdown-btn i.fas.fa-caret-down {
  margin-left: auto; /* biar caret (▼) je pergi kanan */
  transition: transform 0.3s;
}

    .main {
      margin-left: 220px;
      padding: 130px 30px 30px; 
      box-sizing: border-box;
    }

    table {
      width: 100%;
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

.main {
  flex: 1;
  padding: 100px 20px 20px 20px; /* atas 100px, kanan 20px, bawah 20px, kiri 20px */
  margin-top: 20px;
}


.attendance-sub {
  display: flex;
  justify-content: space-between; 
  align-items: center;
}

.attendance-sub .date-left {
  font-size: 16px;
  font-weight: bold;
}

.attendance-sub .btn-last-month {
  text-decoration: none;
  padding: 6px 12px;
  background: #c0392b; 
  color: white;
  border-radius: 5px;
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

.attendance-title {
    text-align: center;        /* Tengah */
    font-size: 22px;
    font-weight: bold;
    margin: 20px 0 40px 0;     /* Jarak atas 20px, bawah 40px */
    padding-bottom: 10px;
}

.Table-Submit {
  margin-bottom:100px;
}

  </style>
 </head>
<body>
 
<div class="header">
  <div class="header-left">
    <img src="SyarikatMSarizalLogo.png" alt="Logo">
    <h1>
      <?php if ($userData['role'] == 'principal') { ?>
        Principal Dashboard <span>[Attendance]</span>
      <?php } elseif ($userData['role'] == 'staff') { ?>
        Staff Dashboard <span>[Attendance]</span>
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




<div class="main"> 
  <?php if ($userData['role'] === 'staff'): ?>
   <div class="Table-Submit"> 
    <h2 class="attendance-title">Submit Attendance</h2>
   <form method="POST" action="">
     <table> 
      <tr> 
        <th>Check In</th> 
        <th>Check Out</th>   
        <th>Status</th> 
        <th>Remark</th> 
        <th>Action</th> 
      </tr> 
      <?php
$existingAttendance = null;

$user_id = $userData['user_id'];
$today = date("Y-m-d");

$result = mysqli_query($conn, "SELECT * FROM attendance WHERE user_id='$user_id' AND attendance_date='$today' LIMIT 1");
if (mysqli_num_rows($result) > 0) {
    $existingAttendance = mysqli_fetch_assoc($result);
}
?>

      <tr> 
    <td>
  <input type="time" name="checkin_time" 
         value="<?php 
           echo $existingAttendance['checkin_time'] 
             ?? date('H:i', strtotime($userData['last_login'])); 
         ?>" 
         readonly>
</td>

    <td>
        <input type="time" name="checkout_time" 
               value="<?php echo $existingAttendance['checkout_time'] ?? ''; ?>">
    </td> 
    <td> 
        <select name="status" required>
            <option value="Present" <?php echo (isset($existingAttendance['record_type']) && $existingAttendance['record_type'] == 'Present') ? 'selected' : ''; ?>>Present</option>
            <option value="Late" <?php echo (isset($existingAttendance['record_type']) && $existingAttendance['record_type'] == 'Late') ? 'selected' : ''; ?>>Late</option>
            <option value="Half Day AM" <?php echo (isset($existingAttendance['record_type']) && $existingAttendance['record_type'] == 'HalfDay AM') ? 'selected' : ''; ?>>HalfDay AM</option>
            <option value="Half Day PM" <?php echo (isset($existingAttendance['record_type']) && $existingAttendance['record_type'] == 'HalfDay PM') ? 'selected' : ''; ?>>HalfDay PM</option>
        </select> 
    </td> 
    <td>
        <input type="text" name="remarks" placeholder="Reason..." value="<?php echo $existingAttendance['remarks'] ?? ''; ?>">
    </td> 
    <td> 
        <button type="submit" name="submit_attendance" style="background:#c0392b; color:white; padding:6px 12px; border:none; border-radius:4px; cursor:pointer;"> Submit </button> 
    </td>
</tr>
    </table> 
  </form> 
</div><?php endif; ?>
 


<div class="table2">
  <div class="attendance-header">
    <h2><?php echo date("F Y"); ?></h2>
    <div class="attendance-sub">
      <?php
$latestDateQuery = mysqli_query($conn, "
  SELECT MAX(attendance_date) AS latest_date 
  FROM attendance
  WHERE MONTH(attendance_date) = '$currentMonth' 
  AND YEAR(attendance_date) = '$currentYear'
");
$latestDateRow = mysqli_fetch_assoc($latestDateQuery);
$latestDate = $latestDateRow['latest_date'] ? date("j/n/Y", strtotime($latestDateRow['latest_date'])) : date("j/n/Y");
?>
    </div>
  </div>

  <?php 
$queryDates = mysqli_query($conn, "
  SELECT DISTINCT attendance_date 
  FROM attendance
  WHERE MONTH(attendance_date) = '$currentMonth' 
  AND YEAR(attendance_date) = '$currentYear'
  ORDER BY attendance_date DESC
");

while ($dateRow = mysqli_fetch_assoc($queryDates)) {
    $attDate = $dateRow['attendance_date'];
$dayName = date("l", strtotime($attDate)); 

echo "<div class='attendance-header' style='margin-top:30px;'>";
echo "<span style='font-size:17px; font-weight:bol; margin-right:1000px;'>" . date("l, d F Y", strtotime($attDate)) . "</span>";
echo "</div>";

    echo "<table>
  <tr>
    <th>No.</th>
    <th>Staff Name</th>
    <th>Check In</th>
    <th>Check Out</th>
    <th>Status</th>
    <th>Remarks</th>";
echo "</tr>";


$queryAttendance = mysqli_query($conn, "
  SELECT a.*, u.nickname
  FROM attendance a
  JOIN user u ON a.user_id = u.user_id
  WHERE a.attendance_date = '$attDate'
  ORDER BY a.checkin_time ASC
");

$i = 1;
while ($att = mysqli_fetch_assoc($queryAttendance)) {
    echo "<tr>";
echo "<td>" . $i . "</td>";
echo "<td>" . htmlspecialchars($att['nickname']) . "</td>";
echo "<td>" . $att['checkin_time'] . "</td>";
echo "<td>" . $att['checkout_time'] . "</td>";
echo "<td>" . $att['record_type'] . "</td>";
echo "<td>" . $att['remarks'] . "</td>";
echo "</tr>";

    $i++;
}

echo "</table>";

}
?>
</div>
</div>
</div>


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
