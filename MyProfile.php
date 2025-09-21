<?php
session_start();
include("connect.php");

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$viewEmail = $_SESSION['email']; 
if (isset($_GET['email'])) {
    $viewEmail = $_GET['email'];
}

$queryUser = mysqli_query($conn, "SELECT * FROM user WHERE email = '" . mysqli_real_escape_string($conn, $viewEmail) . "'");
$userData = mysqli_fetch_assoc($queryUser);

if (!$userData) {
    echo "<p style='color:red;'>User data not found for email: $viewEmail</p>";
    exit();
}

$user_id = $userData['user_id'];

// Ambil data user lengkap
$sql_user = "SELECT user_id, name, nickname, email, age, gender, position, classification, role, annual_leave, profile_picture
             FROM user
             WHERE user_id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();

// ====== KIRAAN CUTI UNTUK DIPAPARKAN DALAM MYPROFILE ======
$leaveTotals = [
  'Annual' => 0,
  'MC'     => 0,
  'EL'     => 0,
  'HDam'   => 0,
  'HDpm'   => 0
];

$sqlSummary = "SELECT reason, SUM(total_days) AS total_used
               FROM leave_application
               WHERE user_id = ? AND status='approved'
               GROUP BY reason";
$stmtSummary = $conn->prepare($sqlSummary);
$stmtSummary->bind_param("i", $user_id);
$stmtSummary->execute();
$resSummary = $stmtSummary->get_result();
while ($r = $resSummary->fetch_assoc()) {
    $reason = $r['reason'];
    $leaveTotals[$reason] = $r['total_used'];
}

// --- KIRAAN ANNUAL + HALFDAY + EMERGENCY ---
$totalAnnualEntitled = (float)$user['annual_leave'] + (float)$leaveTotals['Annual'];

// Annual leave used
$annualUsed = (float)$leaveTotals['Annual'];

// HalfDay gabungkan dua reason (HDam, HDpm)
$halfDayUsed = ((float)$leaveTotals['HDam'] * 0.5) + ((float)$leaveTotals['HDpm'] * 0.5);

// Emergency Leave
$emergencyUsed = (float)$leaveTotals['EL'];

// Campur Annual + HalfDay + Emergency
$annualUsedWithHalfDayAndEL = $annualUsed + $halfDayUsed + $emergencyUsed;

// Annual left kena tolak semua
$annualLeft = $totalAnnualEntitled - $annualUsedWithHalfDayAndEL;


// Ambil kiraan MC, EL, HalfDay dari attendance table (optional)
$sql_attendance = "SELECT 
    SUM(CASE WHEN record_type = 'MC' THEN 1 ELSE 0 END) AS mc_taken,
    SUM(CASE WHEN record_type = 'EL' THEN 1 ELSE 0 END) AS el_taken,
    SUM(CASE WHEN record_type = 'HalfDay AM' OR record_type = 'HalfDay PM' THEN 0.5 ELSE 0 END) AS halfday_taken
    FROM attendance
    WHERE user_id = ?";
$stmt_att = $conn->prepare($sql_attendance);
$stmt_att->bind_param("i", $user_id);
$stmt_att->execute();
$result_att = $stmt_att->get_result();
$att = $result_att->fetch_assoc();

echo "<h2>Profile: {$user['name']}</h2>";
echo "<p>Email: {$user['email']}</p>";
echo "<p>Role: {$user['role']}</p>";

$loginEmail = $_SESSION['email']; 
$queryLoginUser = mysqli_query($conn, "SELECT * FROM user WHERE email = '" . mysqli_real_escape_string($conn, $loginEmail) . "'");
$loginUser = mysqli_fetch_assoc($queryLoginUser);
?>



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Profile</title>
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
      font-family:'Times New Roman', Times, serif
    }

    .header-left h1 span {
      color: red;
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
      display: block;
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 4px 8px;
    }

    .user-menu a:hover {
      background-color: #eee;
      border-radius: 5px;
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
  padding: 30px 30px 30px; /* dulu 130px, kurangkan */
  box-sizing: border-box;
}

    .profile-container {
      text-align: center;
      margin-bottom: 10px;
    }

    .profile-container img {
      width: 200px;
      height: 200px;
      object-fit: cover;
      border-radius: 50%;
      border: 1px solid #fbf2f2ff;
      margin-buttom: 400px;
    }

    .info, .leave-summary {
      background: #fff;
      padding: 15px;
      border-radius: 8px;
      margin-top: 20px;
      box-shadow: 0px 2px 5px rgba(0,0,0,0.1);
      color: black;
      max-width: 600px;   
      margin-left: auto;
      margin-right: auto;
    }

    .info p, .leave-summary p {
      margin: 8px 0;
    }

    .leave-summary {
  background: #f9f9f9;
  border: 1px solid #ddd;
  border-radius: 10px;
  padding: 15px 20px;
  margin: 20px 0;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  max-width: 600px;  
  margin-left: auto;
  margin-right: auto;
}

.leave-summary h3 {
  margin-bottom: 10px;
  font-size: 20px;
  font-weight: bold;
  color: #333;
  border-bottom: 1px solid #e74c3c; 
  display: inline-block;
  padding-bottom: 5px;
}

.profile-container {
  display: flex;
  justify-content: center;
  align-items: center;
}

.profile-pic-preview {
  width: 180px;
  height: 180px;
  object-fit: cover;
  border-radius: 50%;
  border: 2px solid #a3a3a3ff;
}

.default-icon-wrapper {
  width: 180px;
  height: 180px;
  border-radius: 50%;
  background: #eee;
  display: flex;
  justify-content: center;
  align-items: center;
  font-size: 60px;
  color: #aaa;
  border: 2px solid #ccc;
}

  </style>
</head>
<body>

<div class="header">
  <div class="header-left">
    <img src="SyarikatMSarizalLogo.png" alt="Logo">
    <h1>
      <?php if ($loginUser['role'] == 'principal') { ?>
        Principal Dashboard <span>[My Profile]</span>
      <?php } elseif ($loginUser['role'] == 'staff') { ?>
        Staff Dashboard <span>[My Profile]</span>
      <?php } ?>
    </h1>
  </div>

  <div class="user" onclick="toggleMenu()">
    <i class="fas fa-user"></i> <?php echo htmlspecialchars($loginUser['nickname']); ?>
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
  <div class="profile-container">
    <?php if (!empty($user['profile_picture'])): ?>
      <img src="<?= htmlspecialchars($user['profile_picture']) ?>" 
           alt="Profile Picture" 
           class="profile-pic-preview">
    <?php else: ?>
      <div class="default-icon-wrapper">
        <i class="fas fa-user"></i>
      </div>
    <?php endif; ?>
  </div>


  <div class="info">
    <p><strong>Name:</strong> <?= htmlspecialchars($user['name']) ?></p>
    <p><strong>Nickname:</strong> <?= htmlspecialchars($user['nickname']) ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
    <p><strong>Age:</strong> <?= htmlspecialchars($user['age']) ?></p>
    <p><strong>Gender:</strong> <?= htmlspecialchars($user['gender']) ?></p>
    <p><strong>Position:</strong> <?= htmlspecialchars($user['position']) ?></p>
    <p><strong>Classification:</strong> <?= htmlspecialchars($user['classification']) ?></p>
  </div>

  <?php if (
    // staff tengok profile sendiri
    ($loginUser['role'] === 'staff' && $loginUser['user_id'] == $user_id)
): ?>
  <div class="leave-summary">
  <h3>Leave Summary</h3>
  <p><strong>Annual Leave:</strong> <?= $annualLeft ?>/<?= $totalAnnualEntitled ?> days</p>
  <p><strong>Annual Leave Taken:</strong> <?= $annualUsed ?> days</p>
  <p><strong>MC Taken:</strong> <?= (int)$leaveTotals['MC'] ?> days</p>
  <p><strong>Emergency Leave Taken:</strong> <?= (int)$leaveTotals['EL'] ?> days</p>
  <p><strong>Half Day Taken:</strong> <?= $halfDayUsed ?> days</p>
</div>

<?php endif; ?>

<?php if ($loginUser['role'] === 'principal' && $loginUser['user_id'] != $user_id): ?>
    <div class="leave-summary">
  <h3>Leave Summary</h3>
  <p><strong>Annual Leave:</strong> <?= $annualLeft ?>/<?= $totalAnnualEntitled ?> days</p>
  <p><strong>Annual Leave Taken:</strong> <?= $annualUsed ?> days</p>
  <p><strong>MC Taken:</strong> <?= (int)$leaveTotals['MC'] ?> days</p>
  <p><strong>Emergency Leave Taken:</strong> <?= (int)$leaveTotals['EL'] ?> days</p>
  <p><strong>Half Day Taken:</strong> <?= $halfDayUsed ?> days</p>
</div>
<?php endif; ?>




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
