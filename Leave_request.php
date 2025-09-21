<?php
session_start();
include("connect.php");

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

/* =======================
   1) DAPATKAN USER LOGIN
   ======================= */
$loginEmail = $_SESSION['email'];
$qUser = $conn->prepare("SELECT * FROM user WHERE email = ?");
$qUser->bind_param("s", $loginEmail);
$qUser->execute();
$loginUser = $qUser->get_result()->fetch_assoc();
if (!$loginUser) { die("User not found."); }

$user_id     = (int)$loginUser['user_id'];
$user_role   = $loginUser['role'];        // 'principal' / 'staff'
$annual_left = (float)$loginUser['annual_leave']; // pastikan DECIMAL dalam DB

$success = $error = "";

/* =======================
   2) STAFF SUBMIT PERMOHONAN
   ======================= */
if (isset($_POST['do']) && $_POST['do'] === 'apply') {
    $reason    = $_POST['reason'];        // 'Annual','MC','EL','HDam','HDpm'
    $startDate = $_POST['start_date'];
    $endDate   = $_POST['end_date'];

    // Kira total hari
    $start = new DateTime($startDate);
    $end   = new DateTime($endDate);
    $total_days = $end->diff($start)->days + 1;
    if ($total_days <= 0) $total_days = 1;

    // Upload MC (optional)
    $mc_path = null;
    if (!empty($_FILES['medical_certificate']['name'])) {
        $allowed = ['jpg','jpeg','png','pdf'];
        $ext = strtolower(pathinfo($_FILES['medical_certificate']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $dir = __DIR__ . "/uploads/medical/";
            if (!is_dir($dir)) { mkdir($dir, 0755, true); }
            $newName = $user_id . "_" . time() . "." . $ext;
            $dest = $dir . $newName;
            if (move_uploaded_file($_FILES['medical_certificate']['tmp_name'], $dest)) {
                $mc_path = "uploads/medical/" . $newName;
            } else {
                $error = "Gagal upload MC letter.";
            }
        } else {
            $error = "MC letter hanya benarkan JPG, PNG atau PDF.";
        }
    }

    if (empty($error)) {
        $remaining_annual = $annual_left;
        if ($reason === 'Annual'|| $reason === 'EL') {
            $remaining_annual = $annual_left - $total_days; 
        }

        $status = 'pending'; 
        $sql = "INSERT INTO leave_application
                (user_id, start_date, end_date, total_days, reason, remaining_annual, status, medical_certificate)
                VALUES (?,?,?,?,?,?,?,?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ississss",
            $user_id, $startDate, $endDate, $total_days, $reason, $remaining_annual, $status, $mc_path
        );
        if ($stmt->execute()) {
            $success = "Permohonan cuti berjaya dihantar.";
        } else {
            $error = "Ralat simpan permohonan: " . $conn->error;
        }
    }
}

/* =======================
   3) PRINCIPAL APPROVE/REJECT
   ======================= */
if (isset($_POST['action']) && isset($_POST['leave_id']) && $user_role === 'principal') {
    $leave_id = (int)$_POST['leave_id'];
    $action   = $_POST['action']; 

    $qs = $conn->prepare("SELECT user_id, reason, total_days FROM leave_application WHERE leave_id = ?");
    $qs->bind_param("i", $leave_id);
    $qs->execute();
    $leave = $qs->get_result()->fetch_assoc();

    if ($leave) {
        if ($action === 'accept') {
            // Update leave_application status
            $up = $conn->prepare("UPDATE leave_application SET status='approved' WHERE leave_id=?");
            $up->bind_param("i", $leave_id);
            $up->execute();

            // === POTONG ANNUAL LEAVE ===
            $reason = strtolower($leave['reason']);
            $deduct = 0;

            if ($reason === 'annual' || $reason === 'el') {
                $deduct = floatval($leave['total_days']);
            } elseif ($reason === 'hdam' || $reason === 'hdpm') {
                $deduct = 0.5;
            }

            if ($deduct > 0) {
                $ud = $conn->prepare("UPDATE user 
                    SET annual_leave = GREATEST(annual_leave - ?, 0) 
                    WHERE user_id=?");
                $ud->bind_param("di", $deduct, $leave['user_id']);
                if(!$ud->execute()){
                   die("Error update annual leave: ".$ud->error);
                }
            }
            $success = "Permohonan #$leave_id telah APPROVED.";
        } else {
            // Reject
            $up = $conn->prepare("UPDATE leave_application SET status='rejected' WHERE leave_id=?");
            $up->bind_param("i", $leave_id);
            $up->execute();
            $success = "Permohonan #$leave_id telah REJECTED.";
        }
    }
}

/* =======================
   4) DATA TABLE
   - Principal: semua orang
   - Staff: permohonan sendiri
   ======================= */
if ($user_role === 'principal') {
    $sqlList = "
      SELECT la.leave_id, la.user_id, u.name,
             la.start_date, la.end_date, la.total_days, la.reason,
             la.medical_certificate, la.status
      FROM leave_application la
      JOIN user u ON la.user_id = u.user_id
      ORDER BY 
        CASE la.status 
          WHEN 'pending' THEN 0 
          WHEN 'approved' THEN 1 
          ELSE 2 
        END,
        la.applied_at DESC, la.leave_id DESC";
    $resList = $conn->query($sqlList);
} else {
    $sqlList = "
      SELECT la.leave_id, u.name,
             la.start_date, la.end_date, la.total_days, la.reason,
             la.medical_certificate, la.status
      FROM leave_application la
      JOIN user u ON la.user_id = u.user_id
      WHERE la.user_id = ?
      ORDER BY 
        CASE la.status 
          WHEN 'pending' THEN 0 
          WHEN 'approved' THEN 1 
          ELSE 2 
        END,
        la.applied_at DESC, la.leave_id DESC";
    $st = $conn->prepare($sqlList);
    $st->bind_param("i", $user_id);
    $st->execute();
    $resList = $st->get_result();
}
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
  padding: 30px 30px 30px; /* dulu 130px, kurangkan */
  box-sizing: border-box;
  margin-top: 100px;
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
      border: 1px solid #ffffffff;
      margin-buttom: 400px;
    }

table {
    width:100%; border-collapse:collapse; background:#fff; color:#000;
    max-width:1200px; margin: 20px auto; box-shadow:0 2px 8px rgba(0,0,0,.35); margin-top:50px;
  }
  th, td { border:1px solid #ddd; padding:10px; text-align:center; }
  th { background:#000; color:#fff; }
  tr:nth-child(even) td { background:#f7f7f7; }
  .badge { padding:4px 8px; border-radius:10px; font-weight:700; }
  .pending  { background:#fff3cd; color:#8a6d3b; }
  .approved { background:#d4edda; color:#155724; }
  .rejected { background:#f8d7da; color:#721c24; }
  .btn-acc { background:#2e7d32; }
  .btn-rej { background:#b71c1c; }
  .mc-link { text-decoration:none; font-weight:700; }



  </style>
</head>
<body>

<div class="header">
  <div class="header-left">
    <img src="SyarikatMSarizalLogo.png" alt="Logo">
    <h1>
      <?php if ($loginUser['role'] == 'principal') { ?>
        Principal Dashboard <span>[Leave Request]</span>
      <?php } elseif ($loginUser['role'] == 'staff') { ?>
        Staff Dashboard <span>[Leave Request]</span>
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
    <?php if ($loginUser['role'] === 'principal'): ?>
    <li><a href="Pending_staff.php"><i class="fas fa-hourglass-half"></i> Pending Staff</a></li>
    <?php endif; ?>
    <li><a href="office_project.php"><i class="fas fa-building"></i> Office Project</a></li>
  </ul>
</div>

<div class="main">

  <?php if(!empty($success)) echo "<div class='msg ok'>$success</div>"; ?>
  <?php if(!empty($error))   echo "<div class='msg bad'>$error</div>"; ?>

  <?php if ($user_role !== 'principal'): ?>
  <!-- STAFF FORM -->
<div class="form-box">

  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="do" value="apply">

    <table>
      <tr>
        <th colspan="2">Submit Leave Request</th>
      </tr>
      <tr>
        <td>Record Type</td>
        <td>
          <select name="reason" required>
            <option value="">-- Select --</option>
            <option value="Annual">Annual Leave</option>
            <option value="MC">Medical Leave (MC)</option>
            <option value="EL">Emergency Leave</option>
            <option value="HDam">Half Day (AM)</option>
            <option value="HDpm">Half Day (PM)</option>
          </select>
        </td>
      </tr>
      <tr>
        <td>Medical Certificate (optional)</td>
        <td><input type="file" name="medical_certificate" accept=".jpg,.jpeg,.png,.pdf"></td>
      </tr>
      <tr>
        <td>Start Date</td>
        <td><input type="date" name="start_date" required></td>
      </tr>
      <tr>
        <td>End Date</td>
        <td><input type="date" name="end_date" required></td>
      </tr>
      <tr>
        <td>Reason Details</td>
        <td><textarea name="detail" placeholder="(optional) sebab ringkas..." style="width:100%; height:70px;"></textarea></td>
      </tr>
      <tr>
        <td colspan="2" style="text-align:center;">
          <button type="submit" style="background:#e74c3c; color:white; border:none; padding:10px 20px; font-weight:bold; cursor:pointer; border-radius:8px; box-shadow:0 2px 4px rgba(0,0,0,0.2); transition: background 0.3s ease;">
           Submit Request
          </button>
        </td>
      </tr>
      <tr>
        <td colspan="2" style="text-align:center;font-size:13px;">
          Baki Annual (semasa): <b><?php echo (int)$annual_left; ?></b> hari
        </td>
      </tr>
    </table>
  </form>
</div>

  <?php endif; ?>

  <!-- TABLE SEMUA PERMOHONAN -->
  <table>
    <tr>
      <th>No.</th>
      <th>Name</th>
      <th>Start Date</th>
      <th>End Date</th>
      <th>Total Days</th>
      <th>Reason</th>
      <th>MC Letter</th>
      <th>Status</th>
      <th>Action</th>
    </tr>
    <?php
      $no = 1;
      if ($resList && $resList->num_rows > 0):
        while($row = $resList->fetch_assoc()):
          $statusClass = strtolower($row['status']); // pending/approved/rejected
    ?>
      <tr>
        <td><?php echo $no++; ?></td>
        <td><?php echo htmlspecialchars($row['name']); ?></td>
        <td><?php echo htmlspecialchars($row['start_date']); ?></td>
        <td><?php echo htmlspecialchars($row['end_date']); ?></td>
        <td><?php echo (int)$row['total_days']; ?></td>
        <td><?php echo htmlspecialchars($row['reason']); ?></td>
        <td>
          <?php if(!empty($row['medical_certificate'])): ?>
            <a class="mc-link" href="<?php echo htmlspecialchars($row['medical_certificate']); ?>" target="_blank">view</a>
          <?php else: ?>
            -
          <?php endif; ?>
        </td>
        <td><span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($row['status']); ?></span></td>
        <td>
          <?php if ($user_role === 'principal' && $row['status'] === 'pending'): ?>
            <form method="post" style="display:inline;">
              <input type="hidden" name="leave_id" value="<?php echo (int)$row['leave_id']; ?>">
              <button class="btn-acc" name="action" value="accept" type="submit">Accept</button>
            </form>
            <form method="post" style="display:inline;">
              <input type="hidden" name="leave_id" value="<?php echo (int)$row['leave_id']; ?>">
              <button class="btn-rej" name="action" value="reject" type="submit">Reject</button>
            </form>
          <?php else: ?>
            -
          <?php endif; ?>
        </td>
      </tr>
    <?php
        endwhile;
      else:
        echo "<tr><td colspan='9'>No Application.</td></tr>";
      endif;
    ?>
  </table>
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
