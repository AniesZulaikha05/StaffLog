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

$loginEmail = $_SESSION['email'];
$queryLoginUser = mysqli_query($conn, "SELECT * FROM user WHERE email = '" . mysqli_real_escape_string($conn, $loginEmail) . "'");
$loginUser = mysqli_fetch_assoc($queryLoginUser);
$user_id = $loginUser['user_id'];

$errors = [];
$success = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $nickname = $_POST['nickname'];
    $age = $_POST['age'];
    $gender = $_POST['gender'];
    $position = $_POST['position'];
    $classification = $_POST['classification'];

    // Handle profile picture upload
    $profile_picture_path = $loginUser['profile_picture']; // default existing
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profile_picture']['tmp_name'];
        $fileName = $_FILES['profile_picture']['name'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));

        $allowedfileExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($fileExtension, $allowedfileExtensions)) {
            $newFileName = $user_id . "_" . time() . "." . $fileExtension;
            $uploadFileDir = 'uploads/';
            if (!is_dir($uploadFileDir)) mkdir($uploadFileDir, 0755, true);
            $dest_path = $uploadFileDir . $newFileName;
            if(move_uploaded_file($fileTmpPath, $dest_path)) {
                $profile_picture_path = $dest_path;
            } else {
                $errors[] = "Error uploading profile picture.";
            }
        } else {
            $errors[] = "Only JPG, PNG, GIF files allowed.";
        }
    }

    if(empty($errors)){
    $stmt = $conn->prepare("UPDATE user 
        SET name=?, nickname=?, age=?, gender=?, position=?, classification=?, profile_picture=? 
        WHERE user_id=?");
    $stmt->bind_param("sssissssi", 
        $name, 
        $nickname,  
        $age, 
        $gender, 
        $position, 
        $classification, 
        $profile_picture_path, 
        $user_id
    );
    $stmt->execute();
    header("Location: edit_MyProfile.php?success=1");
    exit();
}
}

$sql_user = "SELECT name, nickname, email, age, gender, position, classification, profile_picture 
             FROM user WHERE user_id=?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();
?>

<?php if(isset($_GET['success'])): ?>
<div id="toast">Profile updated successfully!</div>
<style>
#toast {
  position: fixed;
  top: 20px;
  left: 50%;
  transform: translateX(-50%);
  background: #ae2727; /* merah tema kau */
  color: #fff;
  padding: 12px 20px;
  border-radius: 8px;
  font-weight: bold;
  box-shadow: 0 4px 8px rgba(0,0,0,0.3);
  opacity: 0;
  transition: opacity 0.5s;
  z-index: 1000;
}
#toast.show { opacity: 1; }
</style>
<script>
let toast = document.getElementById('toast');
toast.classList.add('show');
setTimeout(() => { toast.classList.remove('show'); }, 2500);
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
<title>Edit Profile</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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

    table {width: 100%;border-collapse: collapse;background-color: white;box-shadow: 0 0 10px rgba(0,0,0,0.2);}
    th, td {padding: 12px;text-align: left;border: 1px solid #ddd;color: black;}
    th {background-color: #000;color: white;font-weight: bold;font-size: 16px;}
.attendance-header {text-align: center;margin-top: 20px;}
.attendance-header h2 {margin: 0 0 5px 0;text-decoration: underline;}
.container {display: flex;}
.sidebar {width: 220px;flex-shrink: 0;}
.main{margin-top:120px;margin-left:220px; padding:30px; box-sizing:border-box;}
.form-container {
  background:#fff; 
  color:#000; 
  padding:25px; 
  border-radius:8px; 
  max-width:900px;
  margin:20px auto; 
  box-shadow:0 2px 5px rgba(0,0,0,0.1);

  display: flex; 
  gap: 50px;        
  align-items: flex-start;
}

.profile-left {
  flex: 1;
  text-align: center;
}

.profile-right {
  flex: 2;
  display: flex;
  flex-direction: column;
  gap: 18px;  
}

.profile-right label {
  display: flex;
  flex-direction: column;
  font-weight: bold;
  color: #000;
}

.profile-right input,
.profile-right select {
  padding: 8px;
  border: 1px solid #b1a2a2ff;
  border-radius: 5px;
}

.profile-pic-preview {
  width: 200px;
  height: 200px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #ccc;
  transition: 0.3s;
}

.profile-pic-wrapper {
  width: 180px;
  height: 180px;
  border-radius: 50%;
  overflow: hidden;
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #ccc;  /* warna background bila tiada gambar */
  color: #c2bdbdff;
  font-size: 60px;   /* besar icon user */
}

.profile-pic-wrapper img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.default-icon {
  color: #8d8d8dff;   /* warna icon user */
}

.overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.6);
  color: #ffffffff;
  font-size: 14px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s;
}

.overlay i {
  font-size: 20px;
  margin-bottom: 2px;
}

.profile-pic-wrapper:hover .overlay {
  opacity: 0.8;
}


button {
  background:red; 
  color:#fff; 
  padding:8px 14px; 
  border:none; 
  border-radius:5px; 
  cursor:pointer;
  font-weight: bold;
  margin-top: 10px;
  display: inline-block; /* pastikan dia rapat ikut text, bukan full line */
  width: 130px;
  margin-left:200px;
}
button:hover{background:#c0392b;}

</style>
</head>
<body>

<div class="header">
  <div class="header-left">
    <img src="SyarikatMSarizalLogo.png" alt="Logo">
    <h1>
      <?php if ($userData['role'] == 'principal') { ?>
        Principal Dashboard <span>[Edit Profile]</span>
      <?php } elseif ($userData['role'] == 'staff') { ?>
        Staff Dashboard <span>[Edit Profile]</span>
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
  <?php
    if(!empty($errors)){
        foreach($errors as $err) echo "<p style='color:red;'>$err</p>";
    }
    if($success) echo "<p style='color:green;'>$success</p>";
  ?>


  <form class="form-container" method="POST" enctype="multipart/form-data">
  <!-- KIRI: Profile picture -->
  <label for="profilePicInput" class="profile-pic-label">
  <div class="profile-pic-wrapper">
    <?php if (!empty($user['profile_picture'])): ?>
      <img src="<?= htmlspecialchars($user['profile_picture']) ?>" 
           class="profile-pic-preview" 
           alt="Profile Picture">
    <?php else: ?>
      <i class="fas fa-user default-icon"></i>
    <?php endif; ?>

    <div class="overlay">
      <i class="fas fa-camera"></i> Change Profile
    </div>
  </div>
</label>

<input type="file" id="profilePicInput" name="profile_picture" accept="image/*" style="display: none;">





  <!-- KANAN: Input fields -->
  <div class="profile-right">
    <label>Name:
      <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
    </label>
    <label>Nickname:
      <input type="text" name="nickname" value="<?= htmlspecialchars($user['nickname']) ?>" required>
    </label>
    <label>Age:
      <input type="number" name="age" value="<?= htmlspecialchars($user['age']) ?>" required>
    </label>
    <label>Gender:
      <select name="gender" required>
        <option value="Male" <?= $user['gender']=='Male'?'selected':'' ?>>Male</option>
        <option value="Female" <?= $user['gender']=='Female'?'selected':'' ?>>Female</option>
      </select>
    </label>
    <label>Position:
      <input type="text" name="position" value="<?= htmlspecialchars($user['position']) ?>">
    </label>
    <label>Classification:
      <input type="text" name="classification" value="<?= htmlspecialchars($user['classification']) ?>">
    </label>
    <button type="submit">Save Changes</button>
  </div>
</form>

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
