<?php
include("../../db/DB.php");

session_start();
$id = $_GET["id"];

if (
  (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') &&
  (!isset($_SESSION['Semail']) || $_SESSION['Srole'] != 'Cashier')
) {
  header("Location: ../../auth/login.php");
  exit;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>Edit Purchase</title>
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/components.css">
</head>

<body>
  <div id="app">
    <div class="main-wrapper main-wrapper-1">
      <div class="navbar-bg"></div>
      <?php include("../../include/navbar.php") ?>
      <div class="main-sidebar sidebar-style-2">
        <aside id="sidebar-wrapper">

          <?php include("../../include/sidebar.php") ?>
        </aside>
      </div>

      <div class="main-content">
        <section class="section">
          <div class="section-body">
            <h3 class="mb-4">Update Sale </h3>
            <?php $auth->edit_sale_page($id); ?>
          </div>
        </section>
      </div>

      <footer class="main-footer">
        <div class="footer-left">Inventory Hub</div>
        <div class="footer-right"></div>
      </footer>
    </div>
  </div>
  <script src="../../assets/js/app.min.js"></script>
  <script src="../../assets/js/scripts.js"></script>
</body>

</html>