<?php
include("../db/DB.php");
session_start();

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$message = "";

// Fetch current admin data
// Ensure admin table has contact_number and address columns
$colCheck = $DB_con->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin' AND COLUMN_NAME IN ('contact_number','address')");
$colCheck->execute();
$existingCols = $colCheck->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('contact_number', $existingCols)) {
    $DB_con->exec("ALTER TABLE admin ADD COLUMN contact_number VARCHAR(50) DEFAULT NULL");
}
if (!in_array('address', $existingCols)) {
    $DB_con->exec("ALTER TABLE admin ADD COLUMN address TEXT DEFAULT NULL");
}

// Fetch current admin data
$stmt = $DB_con->prepare("SELECT * FROM admin LIMIT 1");
$stmt->execute();
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $business_name = $_POST['business_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $contact_number = $_POST['contact_number'] ?? null;
    $address = $_POST['address'] ?? null;

    // Handle Logo Upload
    $logo = $admin['logo']; // Default to existing logo
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $target_dir = "../assets/img/";
        $target_file = $target_dir . basename($_FILES["logo"]["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Check if image file is a actual image or fake image
        $check = getimagesize($_FILES["logo"]["tmp_name"]);
        if ($check !== false) {
            if (move_uploaded_file($_FILES["logo"]["tmp_name"], $target_file)) {
                $logo = basename($_FILES["logo"]["name"]); // Store only filename
            } else {
                $message = "Sorry, there was an error uploading your file.";
            }
        } else {
            $message = "File is not an image.";
        }
    }

    // Update Database
    try {
        $sql = "UPDATE admin SET business_name = ?, username = ?, email = ?, password = ?, logo = ?, contact_number = ?, address = ? WHERE id = ?";
        $stmt = $DB_con->prepare($sql);
        $stmt->execute([$business_name, $username, $email, $password, $logo, $contact_number, $address, $admin['id']]);
        $message = "Profile updated successfully!";

        // Refresh data
        $stmt = $DB_con->prepare("SELECT * FROM admin LIMIT 1");
        $stmt->execute();
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $message = "Error updating profile: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
    <title>Profile Settings</title>
    <!-- General CSS Files -->
    <link rel="stylesheet" href="../../assets/css/app.min.css">
    <!-- Template CSS -->
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/components.css">
    <!-- Custom style CSS -->
    <link rel="stylesheet" href="/assets/css/custom.css">
    <link rel='shortcut icon' type='image/x-icon' href='../../assets/img/favicon.ico' />
</head>

<body>
    <div class="loader"></div>
    <div id="app">
        <div class="section-body">

            <div class="row">

                <div class="col-12 col-md-6 col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h4>Edit Profile</h4>
                        </div>
                        <div class="card-body">
                            <?php if ($message): ?>
                                <div class="alert alert-info">
                                    <?php echo $message; ?>
                                </div>
                            <?php endif; ?>
                            <form method="POST" enctype="multipart/form-data">
                                <div class="form-group">
                                    <label>Business Name</label>
                                    <input type="text" class="form-control" name="business_name"
                                        value="<?php echo htmlspecialchars($admin['business_name'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Username</label>
                                    <input type="text" class="form-control" name="username"
                                        value="<?php echo htmlspecialchars($admin['username']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" class="form-control" name="email"
                                        value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Contact Number</label>
                                    <input type="text" class="form-control" name="contact_number"
                                        value="<?php echo htmlspecialchars($admin['contact_number'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Address</label>
                                    <textarea class="form-control" name="address"><?php echo htmlspecialchars($admin['address'] ?? ''); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Password</label>
                                    <input type="text" class="form-control" name="password"
                                        value="<?php echo htmlspecialchars($admin['password']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Logo</label>
                                    <input type="file" class="form-control" name="logo">
                                    <?php if (!empty($admin['logo'])): ?>
                                        <div class="mt-2">
                                            <img src="../../assets/img/<?php echo htmlspecialchars($admin['logo']); ?>"
                                                alt="Current Logo" style="max-height: 50px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer text-right">
                                    <button type="button" class="btn btn-secondary"
                                        onclick="history.back()">Back</button>
                                    <button class="btn btn-primary">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </section>
    </div>
    <footer class="main-footer">
        <div class="footer-left">
            <a href="#">Powered By : Inventory Hub </a>
        </div>
    </footer>
    </div>
    </div>
    <!-- General JS Scripts -->
    <script src="../../assets/js/app.min.js"></script>
    <script src="../../assets/js/scripts.js"></script>
    <script src="../../assets/js/custom.js"></script>
</body>

</html>