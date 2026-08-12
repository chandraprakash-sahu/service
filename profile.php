<?php
$page_title = 'My Profile';
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to view your profile';
    redirect('login.php?redirect=profile.php');
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

if (!$user) {
    redirect('logout.php');
}

// ============ HANDLE PROFILE INFO UPDATE ============
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    $city = sanitize($_POST['city']);

    if (empty($name)) {
        $_SESSION['error'] = 'Name cannot be empty';
    } else {
        $update_query = "UPDATE users SET name = ?, phone = ?, city = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "sssi", $name, $phone, $city, $user_id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['user_name'] = $name;
            $_SESSION['user_phone'] = $phone;
            $_SESSION['success'] = 'Profile updated successfully!';
        } else {
            $_SESSION['error'] = 'Failed to update profile. Please try again.';
        }
    }
    redirect('profile.php');
}

// ============ HANDLE AVATAR UPLOAD ============
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_avatar']) && isset($_FILES['avatar'])) {
    $file = $_FILES['avatar'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed_types)) {
            $_SESSION['error'] = 'Only JPG, PNG or WEBP images are allowed.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $_SESSION['error'] = 'Image must be smaller than 2MB.';
        } else {
            $upload_dir = 'assets/images/avatars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . $user_id . '_' . time() . '.' . strtolower($ext);
            $target_path = $upload_dir . $filename;

            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                // Remove old avatar file if it was a local upload
                if (!empty($user['avatar']) && strpos($user['avatar'], 'assets/images/avatars/') === 0 && file_exists($user['avatar'])) {
                    @unlink($user['avatar']);
                }

                $stmt = mysqli_prepare($conn, "UPDATE users SET avatar = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $target_path, $user_id);
                mysqli_stmt_execute($stmt);

                $_SESSION['user_avatar'] = $target_path;
                $_SESSION['success'] = 'Profile photo updated!';
            } else {
                $_SESSION['error'] = 'Could not upload photo. Please try again.';
            }
        }
    } else {
        $_SESSION['error'] = 'Please choose a photo to upload.';
    }
    redirect('profile.php');
}

// ============ HANDLE REMOVE AVATAR ============
if (isset($_GET['remove_avatar'])) {
    if (!empty($user['avatar']) && strpos($user['avatar'], 'assets/images/avatars/') === 0 && file_exists($user['avatar'])) {
        @unlink($user['avatar']);
    }
    $stmt = mysqli_prepare($conn, "UPDATE users SET avatar = NULL WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    unset($_SESSION['user_avatar']);
    $_SESSION['success'] = 'Profile photo removed.';
    redirect('profile.php');
}

// Refresh user data after any updates above
$user = getUserById($user_id);

// ============ ACCOUNT STATS ============
$stats = ['total' => 0, 'completed' => 0, 'pending' => 0, 'cancelled' => 0, 'total_spent' => 0];
$stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN b.status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN b.status IN ('pending','confirmed') THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN b.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                    COALESCE(SUM(CASE WHEN b.status = 'completed' THEN s.price ELSE 0 END), 0) as total_spent
                FROM bookings b
                JOIN services s ON b.service_id = s.id
                WHERE b.user_id = ?";
$stmt = mysqli_prepare($conn, $stats_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$stats_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if ($stats_row) {
    $stats = $stats_row;
}

// Address count
$addr_count_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM addresses WHERE user_id = ?");
mysqli_stmt_bind_param($addr_count_stmt, "i", $user_id);
mysqli_stmt_execute($addr_count_stmt);
$address_count = mysqli_fetch_assoc(mysqli_stmt_get_result($addr_count_stmt))['cnt'];

// Wishlist count (guard in case table doesn't exist yet on an old DB)
$wishlist_count = 0;
$wishlist_check = mysqli_query($conn, "SHOW TABLES LIKE 'wishlist'");
if ($wishlist_check && mysqli_num_rows($wishlist_check) > 0) {
    $wl_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM wishlist WHERE user_id = ?");
    mysqli_stmt_bind_param($wl_stmt, "i", $user_id);
    mysqli_stmt_execute($wl_stmt);
    $wishlist_count = mysqli_fetch_assoc(mysqli_stmt_get_result($wl_stmt))['cnt'];
}

$login_method = getLoginMethod();

require_once 'includes/header.php';
?>

<style>
.profile-hero {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 60px 0 100px;
    position: relative;
    overflow: hidden;
}
.profile-hero::before {
    content: '';
    position: absolute;
    top: -50%; right: -20%;
    width: 500px; height: 500px;
    background: rgba(255,255,255,0.08);
    border-radius: 50%;
}
.profile-hero-content {
    position: relative;
    z-index: 2;
    text-align: center;
    color: #fff;
}
.profile-hero h1 { font-size: 30px; font-weight: 700; margin-bottom: 6px; }
.profile-hero p { opacity: 0.9; }

.profile-wrapper {
    max-width: 1100px;
    margin: -70px auto 60px;
    padding: 0 20px;
    position: relative;
    z-index: 3;
}

.profile-card {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.1);
    padding: 35px;
    margin-bottom: 25px;
}

.avatar-block {
    display: flex;
    align-items: center;
    gap: 25px;
    flex-wrap: wrap;
}

.avatar-preview {
    width: 110px;
    height: 110px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 42px;
    font-weight: 700;
    flex-shrink: 0;
    overflow: hidden;
    border: 4px solid #fff;
    box-shadow: 0 5px 20px rgba(102,126,234,0.3);
}
.avatar-preview img { width: 100%; height: 100%; object-fit: cover; }

.avatar-info h2 { font-size: 22px; margin-bottom: 4px; color: #1e1e2c; }
.avatar-info .member-since { color: #6c757d; font-size: 14px; margin-bottom: 10px; }
.avatar-actions { display: flex; gap: 10px; flex-wrap: wrap; }

.badge-login-method {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 14px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 600;
    background: rgba(67,97,238,0.1);
    color: #4361ee;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}
.stat-box {
    background: #fff;
    border-radius: 16px;
    padding: 22px;
    text-align: center;
    box-shadow: 0 5px 20px rgba(0,0,0,0.06);
    transition: transform 0.3s;
}
.stat-box:hover { transform: translateY(-4px); }
.stat-box i { font-size: 26px; color: #667eea; margin-bottom: 10px; }
.stat-box .stat-number { font-size: 26px; font-weight: 700; color: #1e1e2c; }
.stat-box .stat-label { font-size: 13px; color: #6c757d; }

.profile-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}
.profile-tab-btn {
    padding: 12px 22px;
    border: none;
    border-radius: 50px;
    background: #f1f3f9;
    color: #495057;
    font-weight: 600;
    cursor: pointer;
    font-family: 'Poppins', sans-serif;
    font-size: 14px;
    transition: all 0.3s;
}
.profile-tab-btn.active, .profile-tab-btn:hover {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
}
.profile-tab-content { display: none; }
.profile-tab-content.active { display: block; }

.pform-group { margin-bottom: 20px; }
.pform-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #2c3e50; font-size: 14px; }
.pform-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    font-size: 15px;
    font-family: 'Poppins', sans-serif;
    transition: all 0.3s;
}
.pform-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
.pform-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

.pbtn {
    padding: 13px 28px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    font-family: 'Poppins', sans-serif;
    font-size: 15px;
}
.pbtn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(102,126,234,0.3); }
.pbtn-outline {
    background: transparent;
    color: #667eea;
    border: 2px solid #667eea;
}
.pbtn-outline:hover { background: #667eea; color: #fff; }
.pbtn-danger-outline {
    background: transparent;
    color: #f72585;
    border: 2px solid #f72585;
    padding: 10px 20px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.pbtn-danger-outline:hover { background: #f72585; color: #fff; }

.quick-links { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
.quick-link-card {
    background: #f8f9fc;
    border-radius: 14px;
    padding: 22px;
    text-decoration: none;
    color: #1e1e2c;
    display: flex;
    align-items: center;
    gap: 15px;
    transition: all 0.3s;
    border: 1px solid transparent;
}
.quick-link-card:hover { border-color: #667eea; background: #fff; box-shadow: 0 8px 20px rgba(102,126,234,0.12); color: #1e1e2c; }
.quick-link-card i { font-size: 22px; color: #667eea; width: 45px; height: 45px; background: rgba(102,126,234,0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; }
.quick-link-card .qtitle { font-weight: 600; font-size: 15px; }
.quick-link-card .qsub { font-size: 12px; color: #6c757d; }

.google-notice {
    background: #fff3cd;
    border: 1px solid #ffe58f;
    color: #856404;
    padding: 15px 20px;
    border-radius: 10px;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 10px;
}

@media (max-width: 768px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .pform-row { grid-template-columns: 1fr; }
    .quick-links { grid-template-columns: 1fr; }
    .avatar-block { justify-content: center; text-align: center; flex-direction: column; }
}
</style>

<section class="profile-hero">
    <div class="container profile-hero-content">
        <h1><i class="fas fa-user-circle"></i> My Profile</h1>
        <p>Manage your personal information, security and preferences</p>
    </div>
</section>

<div class="profile-wrapper">
    <?php displayFlashMessage(); ?>

    <!-- Avatar + Identity Card -->
    <div class="profile-card">
        <div class="avatar-block">
            <form id="avatarForm" method="POST" action="" enctype="multipart/form-data" style="display:flex; align-items:center; gap:20px; flex-wrap:wrap;">
                <label for="avatarInput" style="cursor:pointer;">
                    <div class="avatar-preview">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar">
                        <?php else: ?>
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                </label>
                <input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/webp" style="display:none;" onchange="document.getElementById('avatarSubmitBtn').style.display='inline-flex'; document.getElementById('avatarFileName').textContent = this.files[0]?.name || '';">

                <div class="avatar-info">
                    <h2><?php echo htmlspecialchars($user['name']); ?></h2>
                    <p class="member-since"><i class="fas fa-calendar-alt"></i> Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                    <span class="badge-login-method">
                        <i class="fa<?php echo $login_method == 'google' ? 'b fa-google' : 's fa-envelope'; ?>"></i>
                        <?php echo $login_method == 'google' ? 'Google Account' : ($login_method == 'both' ? 'Email & Google' : 'Email Account'); ?>
                    </span>
                    <div class="avatar-actions" style="margin-top:12px;">
                        <label for="avatarInput" class="pbtn pbtn-outline" style="padding:8px 18px; font-size:13px; cursor:pointer;">
                            <i class="fas fa-camera"></i> Change Photo
                        </label>
                        <button type="submit" name="update_avatar" value="1" id="avatarSubmitBtn" class="pbtn" style="display:none; padding:8px 18px; font-size:13px;">
                            <i class="fas fa-upload"></i> Save Photo
                        </button>
                        <?php if (!empty($user['avatar'])): ?>
                        <a href="?remove_avatar=1" onclick="return confirm('Remove your profile photo?')" class="pbtn-danger-outline">
                            <i class="fas fa-trash"></i> Remove
                        </a>
                        <?php endif; ?>
                    </div>
                    <small id="avatarFileName" style="color:#6c757d;"></small>
                </div>
            </form>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-box">
            <i class="fas fa-calendar-check"></i>
            <div class="stat-number"><?php echo (int)$stats['total']; ?></div>
            <div class="stat-label">Total Bookings</div>
        </div>
        <div class="stat-box">
            <i class="fas fa-check-circle"></i>
            <div class="stat-number"><?php echo (int)$stats['completed']; ?></div>
            <div class="stat-label">Completed</div>
        </div>
        <div class="stat-box">
            <i class="fas fa-rupee-sign"></i>
            <div class="stat-number">₹<?php echo number_format($stats['total_spent'], 0); ?></div>
            <div class="stat-label">Total Spent</div>
        </div>
        <div class="stat-box">
            <i class="fas fa-heart"></i>
            <div class="stat-number"><?php echo (int)$wishlist_count; ?></div>
            <div class="stat-label">Wishlist Items</div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="profile-card">
        <h3 style="margin-bottom:18px;">Quick Access</h3>
        <div class="quick-links">
            <a href="bookings.php" class="quick-link-card">
                <i class="fas fa-calendar-check"></i>
                <div>
                    <div class="qtitle">My Bookings</div>
                    <div class="qsub"><?php echo (int)$stats['total']; ?> bookings</div>
                </div>
            </a>
            <a href="wishlist.php" class="quick-link-card">
                <i class="fas fa-heart"></i>
                <div>
                    <div class="qtitle">Wishlist</div>
                    <div class="qsub"><?php echo (int)$wishlist_count; ?> saved services</div>
                </div>
            </a>
            <a href="dashboard.php?tab=addresses" class="quick-link-card">
                <i class="fas fa-map-marker-alt"></i>
                <div>
                    <div class="qtitle">My Addresses</div>
                    <div class="qsub"><?php echo (int)$address_count; ?> saved</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Tabs: Personal Info / Security -->
    <div class="profile-card">
        <div class="profile-tabs">
            <button class="profile-tab-btn active" onclick="showProfileTab('personal', this)">
                <i class="fas fa-id-card"></i> Personal Information
            </button>
            <button class="profile-tab-btn" onclick="showProfileTab('security', this)">
                <i class="fas fa-shield-alt"></i> Security
            </button>
        </div>

        <!-- Personal Info -->
        <div id="personal-tab" class="profile-tab-content active">
            <form method="POST" action="" data-validate>
                <div class="pform-row">
                    <div class="pform-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="name" class="pform-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                    <div class="pform-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" class="pform-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly disabled style="background:#f8f9fa; color:#6c757d;">
                    </div>
                </div>
                <div class="pform-row">
                    <div class="pform-group">
                        <label><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="tel" name="phone" class="pform-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" pattern="[0-9]{10}" placeholder="10-digit mobile number">
                    </div>
                    <div class="pform-group">
                        <label><i class="fas fa-city"></i> City</label>
                        <input type="text" name="city" class="pform-control" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" placeholder="Your city">
                    </div>
                </div>
                <button type="submit" name="update_profile" class="pbtn">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>

        <!-- Security -->
        <div id="security-tab" class="profile-tab-content">
            <?php if (empty($user['password'])): ?>
                <div class="google-notice">
                    <i class="fab fa-google"></i>
                    Your account uses Google Sign-In, so there's no password to change here.
                </div>
            <?php else: ?>
                <form method="POST" action="change-password.php" style="max-width:450px;" data-validate>
                    <input type="hidden" name="return_to" value="profile.php">
                    <div class="pform-group">
                        <label><i class="fas fa-lock"></i> Current Password</label>
                        <input type="password" name="current_password" class="pform-control" required>
                    </div>
                    <div class="pform-group">
                        <label><i class="fas fa-key"></i> New Password</label>
                        <input type="password" name="new_password" class="pform-control" minlength="6" required>
                    </div>
                    <div class="pform-group">
                        <label><i class="fas fa-key"></i> Confirm New Password</label>
                        <input type="password" name="confirm_password" class="pform-control" minlength="6" required>
                    </div>
                    <button type="submit" class="pbtn">
                        <i class="fas fa-shield-alt"></i> Update Password
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showProfileTab(tab, btn) {
    document.querySelectorAll('.profile-tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.profile-tab-content').forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(tab + '-tab').classList.add('active');
}
</script>

<?php require_once 'includes/footer.php'; ?>
