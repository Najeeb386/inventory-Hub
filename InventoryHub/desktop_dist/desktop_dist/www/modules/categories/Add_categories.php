<?php
include("../../db/DB.php");
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') {
  header("Location: ../../auth/login.php");
  exit;
}

if (isset($_POST["Btnsubmit"])) {
  $name = $_POST["Cname"];
  try {
      // Check for duplicate
      $check = $DB_con->prepare("SELECT id FROM category WHERE name = :name");
      $check->bindParam(":name", $name);
      $check->execute();
      
      if ($check->rowCount() > 0) {
          echo "<script>alert('Category already exists!');</script>";
      } else {
          // Insert
          $stmt = $DB_con->prepare("INSERT INTO category (name) VALUES (:name)");
          $stmt->bindParam(":name", $name);
          
          if ($stmt->execute()) {
             echo "<script>alert('Category Added Successfully'); window.location.href='Add_categories.php';</script>";
          } else {
             echo "<script>alert('Failed to add category');</script>";
          }
      }
  } catch (PDOException $e) {
      $msg = json_encode($e->getMessage());
      echo "<script>alert('Error: ' + $msg);</script>";
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>categories</title>
  <!-- General CSS Files -->
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <!-- Template CSS -->
  <link rel="stylesheet" href="../../assets/bundles/datatables/datatables.min.css">
  <link rel="stylesheet" href="../../assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css">

  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/components.css">
  <!-- Custom style CSS -->
  <link rel="stylesheet" href="/assets/css/custom.css">
  <link rel='shortcut icon' type='image/x-icon' href='../../assets/img/favicon.ico' />
</head>

<body>
  <div class="loader"></div>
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

            <div class="row">

              <div class="col-12 col-md-12 col-lg-12">
                <div class="card">
                  <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Available Categories</h4>
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#exampleModal">
                      Add Category
                    </button>
                  </div>

                  <div class="card-body p-0">
                    <div class="table-responsive">
                      <table class="table table-striped table-md">
                        <tr>
                          <th>#</th>
                          <th>Name</th>
                          <th>Created At</th>
                          <th>Action</th>
                        </tr>

                        <?php $auth->display_category() ?>

                      </table>
                    </div>
                  </div>
                  <div class="card-footer text-right">
                    <nav class="d-inline-block">
                      <ul class="pagination mb-0">
                        <li class="page-item disabled">
                          <a class="page-link" href="#" tabindex="-1"><i class="fas fa-chevron-left"></i></a>
                        </li>
                        <li class="page-item active"><a class="page-link" href="#">1 <span
                              class="sr-only">(current)</span></a></li>
                        <li class="page-item">
                          <a class="page-link" href="#">2</a>
                        </li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                        <li class="page-item">
                          <a class="page-link" href="#"><i class="fas fa-chevron-right"></i></a>
                        </li>
                      </ul>
                    </nav>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Modal with form -->
        <div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="formModal"
          aria-hidden="true">
          <div class="modal-dialog" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="formModal">Create New Category</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
              <div class="modal-body">
                <form method="POST">
                  <div class="form-group">
                    <label>Category Name</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <div class="input-group-text">
                          <i class="fas fa-user"></i>
                        </div>
                      </div>
                      <input type="text" required class="form-control" placeholder="Enter Category Name" name="Cname">
                    </div>
                  </div>
                  <button type="submit" name="Btnsubmit" class="btn btn-primary">Add Category</button>
                </form>
              </div>
            </div>
          </div>
        </div>

      </div>
      <footer class="main-footer">
        <div class="footer-left">powered by : Inventory Hub &copy; 2025 < <a href="templateshub.net"></a></a>
        </div>
        <div class="footer-right">
          <a href="">For Contact : +92327-2352752</a>
        </div>
      </footer>
    </div>
  </div>
  <!-- General JS Scripts -->
  <script src="../../assets/js/app.min.js"></script>
  <!-- JS Libraies -->
  <script src="../../assets/bundles/apexcharts/apexcharts.min.js"></script>
  <!-- Page Specific JS File -->
  <!-- <script src="../../assets/js/page/index.js"></script> -->
  <script src="../../assets/bundles/datatables/datatables.min.js"></script>
  <script src="../../assets/bundles/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/dataTables.buttons.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/buttons.flash.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/jszip.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/pdfmake.min.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/vfs_fonts.js"></script>
  <script src="../../assets/bundles/datatables/export-tables/buttons.print.min.js"></script>
  <script src="../../assets/js/page/datatables.js"></script>
  <!-- Template JS File -->
  <script src="../../assets/js/scripts.js"></script>
  <!-- Custom JS File -->
  <script src="../../assets/js/custom.js"></script>
</body>

</html>