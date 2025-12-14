<?php
class Auth
{
  private $db;

  function __construct($DB_con)
  {
    $this->db = $DB_con;
  }


  function login($email, $password, $role)
  {
    if ($role == "admin") {
      try {
        $stmt = $this->db->prepare("SELECT * FROM `admin` WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $result = $stmt->fetch();

        if ($result) {
          if ($password === $result['password']) {
            session_start();
            $_SESSION['email'] = $result['email'];
            $_SESSION['role'] = "admin";

            echo "<script>window.location.href = '../modules/dashboard/index.php';</script>";
          } else {
            echo "<script>alert('Password does not match');</script>";
          }
        } else {
          echo "<script>alert('Email not found');</script>";
        }

      } catch (Exception $e) {
        echo "Error: " . $e->getMessage();
      }
    } elseif ($role == "staff") {
      try {
        $stmt = $this->db->prepare("SELECT * FROM `staff` WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $result = $stmt->fetch();

        if ($result) {
          if ($password === $result['password']) {
            if (strtolower($result['Status']) === "active") {
              session_start();
              $_SESSION['Semail'] = $result['email'];
              $_SESSION['Srole'] = $result['role'];
              if ($result['role'] == 'Cashier') {
                echo "<script>window.location.href = '../modules/sale/sales.php';</script>";
              } else {
                echo "<script>window.location.href = '../modules/dashboard/index.php';</script>";
              }
            } else {
              echo "<script>alert('Your Account is Inactive ...');</script>";
            }
          } else {
            echo "<script>alert('Password does not match');</script>";
          }
        } else {
          echo "<script>alert('Email not found');</script>";
        }

      } catch (Exception $e) {
        echo "Error: " . $e->getMessage();
      }
    }
  }
  function logout()
  {
    session_start();

    // Kill session
    $_SESSION = [];
    session_destroy();

    header("Location: ../modules/dashboard/index.php#");
    exit;
  }
  function create_user($name, $email, $phone, $role, $password)
  {
    try {
      $stmt = $this->db->prepare("INSERT INTO `staff`(`username`, `email`, `phone`, `role`, `password`) VALUES (:username, :email, :phone, :role, :password)");
        $stmt->bindParam(":username", $name);
      $stmt->bindparam(":email", $email);
      $stmt->bindparam(":phone", $phone);
      $stmt->bindparam(":role", $role);
      $stmt->bindparam(":password", $password);

      if ($stmt->execute()) {
        echo "<script>alert('User created successfully')</script>";
      }
    } catch (PDOException $e) {
      echo $e->getMessage();
      return false;
    }
  }
  function display_staff()
  {
    try {
      $stmt = $this->db->prepare("SELECT * FROM `staff`");
      $stmt->execute();
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { ?>
        <tr>
          <td><?php print ($row['id']) ?></td>
          <td><?php print ($row['username']) ?></td>
          <td><?php print ($row['email']) ?></td>
          <td><?php print ($row['phone']) ?></td>
          <td><?php print ($row['role']) ?></td>
          <td><span class="badge <?php if ($row['Status'] == "Active") {
            print (" badge-success");
          } else {
            print (" badge-danger");
          } ?>"><?php print ($row['Status']) ?></span></td>
          <td><?php print ($row['created_at']) ?></td>
            <td>
              <a href="edit_user.php?id=<?php echo $row['id'] ?>" class="btn btn-primary">Edit </a>
              <a href="delete_user.php?id=<?php echo $row['id'] ?>" class="btn btn-danger">Delete </a>
            </td>
        </tr>
        <?php
      }
    } catch (PDOException $e) {
    }
  }
  public function edit_staff($id)
  {


    try {
      $stmt = $this->db->prepare("SELECT * FROM `staff` WHERE id = ?");
      $stmt->execute([$id]);
      $row = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($row) {
        ?>
        <form action="" method="POST">


          <div class="form-row">
            <div class="form-group col-md-6">
              <label>User Name</label>
              <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($row['username']) ?>"
                required>
            </div>
            <div class="form-group col-md-6">
              <label>Email</label>
              <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($row['email']) ?>" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-4">
              <label>Phone</label>
              <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($row['phone']) ?>" required>
            </div>
            <div class="form-group col-md-4">
              <label>Role</label>
              <input type="text" class="form-control" name="role" value="<?= htmlspecialchars($row['role']) ?>" required>
            </div>
            <div class="form-group col-md-4">
              <label>Status</label>
              <select class="form-control" name="status" required>
                <option value="Active" <?= $row['Status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= $row['Status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
              </select>
            </div>
          </div>

          <button type="button" class="btn btn-warning mt-3" data-toggle="modal" data-target="#changePasswordModal">
            Change Password
          </button>
          <input type="submit" name="Btnsubmit" class="btn btn-primary mt-3" value="Submit">
        </form>

        <!-- Password Change Modal -->
        <!-- <div class="modal fade" id="changePasswordModal" tabindex="-1" role="dialog" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <form action="update_password.php" method="POST">
          <input type="hidden" name="id" value="<?= $row['id'] ?>">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="changePasswordModalLabel">Change Password</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
            <div class="modal-body">
              <div class="form-group">
                <label>Old Password</label>
                <input type="password" class="form-control" name="old_password" required>
              </div>
              <div class="form-group">
                <label>New Password</label>
                <input type="password" class="form-control" name="new_password" required>
              </div>
              <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" class="form-control" name="confirm_password" required>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-primary">Update Password</button>
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            </div>
          </div>
        </form>
      </div>
    </div> -->
        <?php
        if (isset($_POST['Btnsubmit'])) {
          $username = $_POST['username'];
          $email = $_POST['email'];
          $phone = $_POST['phone'];
          $role = $_POST['role'];
          $status = $_POST['status'];
          try {
            $stmt = $this->db->prepare('UPDATE staff SET `username`=:username,`email`=:email,`phone`=:phone,`role`=:role,`Status`=:status WHERE id =:id');
            $stmt->bindparam(":username", $username);
            $stmt->bindparam(":email", $email);
            $stmt->bindparam(":phone", $phone);
            $stmt->bindparam(":role", $role);
            $stmt->bindparam(":status", $status);
            $stmt->bindparam(":id", $id);
            $stmt->execute();
            if ($stmt) {
              echo "<script>alert('Staff Updated')</script>";
            } else {
              echo "<script>alert('Staff not  Updated')</script>";
            }
          } catch (PDOException $e) {

          }
        }
      } else {
        echo "<div class='alert alert-danger'>User not found.</div>";
      }
    } catch (PDOException $e) {
      echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
    }
  }
  function Update_pass($id, $oldPassword, $newPassword)
  {
    try {
      // 1. Get current password from DB
      $stmt = $this->db->prepare("SELECT `password` FROM `staff` WHERE `id` = :id");
      $stmt->bindParam(":id", $id);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($row) {
        $storedPassword = $row['password'];

        // 2. Compare old password with stored password
        if ($storedPassword == $oldPassword) {

          // 3. Update new password
          $updateStmt = $this->db->prepare("UPDATE `staff` SET `password` = :password WHERE `id` = :id");
          $updateStmt->bindParam(":password", $newPassword);
          $updateStmt->bindParam(":id", $id);
          $updateStmt->execute();

          echo "<script>alert('Password updated successfully');</script>";
        } else {
          echo "<script>alert('Old password does not match');</script>";
        }
      } else {
        echo "<script>alert('User not found');</script>";
      }
    } catch (PDOException $e) {
      echo "Error: " . $e->getMessage();
    }
  }

  // Product CRUD Working Start from  here
  function add_product($productname, $category, $brand, $stock, $unit, $status, $purchaseprice, $sellprice, $profit, $expirydate, $supplier, $warrenty)
  {
    try {
      // Ensure numeric values are properly set
      $stock = is_numeric($stock) ? (int) $stock : 0;
      $purchaseprice = is_numeric($purchaseprice) ? (float) $purchaseprice : 0;
      $sellprice = is_numeric($sellprice) ? (float) $sellprice : 0;
      $profit = is_numeric($profit) ? (float) $profit : 0;

      $stmt = $this->db->prepare("INSERT INTO `products`(`name`, `category`, `brand`, `stock`, `unit`, `cost_price`, `sell_price`, `profit`, `status`, `supplier`, `expiry_date`, `warranty`) VALUES (:name, :category, :brand, :stock, :unit, :cost_price, :sell_price, :profit, :status, :supplier, :expiry_date, :warranty)");
      $stmt->bindParam(":name", $productname);
      $stmt->bindParam(":category", $category);
      $stmt->bindParam(":brand", $brand);
      $stmt->bindParam(":stock", $stock, PDO::PARAM_INT);
      $stmt->bindParam(":unit", $unit);
      $stmt->bindParam(":cost_price", $purchaseprice);
      $stmt->bindParam(":sell_price", $sellprice);
      $stmt->bindParam(":profit", $profit);
      $stmt->bindParam(":status", $status);
      $stmt->bindParam(":supplier", $supplier);
      $stmt->bindParam(":expiry_date", $expirydate);
      $stmt->bindParam(":warranty", $warrenty);
      $result = $stmt->execute();
      if ($result) {
        return array('success' => true, 'message' => 'Product added successfully');
      } else {
        $errorInfo = $stmt->errorInfo();
        return array('success' => false, 'message' => 'SQL Error: ' . (isset($errorInfo[2]) ? $errorInfo[2] : 'Unknown error'));
      }
    } catch (PDOException $e) {
      return array('success' => false, 'message' => 'Database Error: ' . $e->getMessage());
    }
  }
  function display_products($mode = 'full')
  {
    try {
      $stmt = $this->db->prepare("SELECT * FROM `products`");
      $stmt->execute();
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        ?>
        <tr>
          <td>P-<?php echo $row['id']; ?></td>
          <td><?php echo $row['name']; ?></td>
          <td><?php echo $row['brand']; ?></td>
          <?php if ($mode == 'full') { ?>
            <td><?php echo $row['category']; ?></td>
          <?php } ?>

          <td><?php echo $row['stock']; ?></td>
          <td><?php echo $row['unit']; ?></td>

          <?php if ($mode == 'full') { ?>
            <td><?php echo $row['cost_price']; ?></td>
            <td><?php echo $row['sell_price']; ?></td>
            <td><?php echo $row['profit']; ?></td>
            <td><?php echo $row['warranty'] ? htmlspecialchars($row['warranty']) : 'NA'; ?></td>
          <?php } ?>
          <td>
            <span class="badge <?php echo ($row['status'] == "Active") ? "badge-success" : "badge-danger"; ?>">
              <?php echo $row['status']; ?>
            </span>
          </td>
          <td><?php if ($row['expiry_date'] != null) {
            echo $row['expiry_date'];
          } else {
            echo "NA";
          } ?></td>

          <?php if ($mode == 'full' || $mode == 'stock') { ?>
            <td><?php if ($row['supplier'] != null) { ?> SUP-<?php echo $row['supplier'];
            } else {
              echo "NA";
            }
            ; ?></td>
            <td>
              <div style="width: 100px;">
                <div class="row">
                  <a href="edit_products.php?id=<?php echo $row['id'] ?>" class="btn btn-info btn-sm edit-btn col-md-5">Edit</a>
                  <div style="width: 5px;"></div>
                  <a href="delete_product.php?id=<?php echo $row['id'] ?>" class="col-md-6 btn btn-danger btn-sm">Delete</a>
                </div>
              </div>
            </td>

          <?php } ?>
        </tr>
        <?php
      }
    } catch (PDOException $e) {
      echo "<div>" . $e->getMessage() . "</div>";
    }
  }
// lis Valid Working
function Check_vl()
{
  try {
    // Fetch only 1 value
    $stmt = $this->db->prepare("SELECT V_L FROM prohibted LIMIT 1");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

      if (!$row || empty($row['V_L'])) {
      // Missing license date — treat as expired
      $msg = "License missing or invalid (V_L empty).";
      $logdir = __DIR__ . '/logs';
      if (!is_dir($logdir)) @mkdir($logdir, 0755, true);
      @file_put_contents($logdir . '/license_check.log', date('c') . " - " . $msg . "\n", FILE_APPEND);
      $redirect = '/modules/L/lisence.php';
      if (!headers_sent()) {
        header('Location: ' . $redirect);
        exit;
      } else {
        echo "<script>
        alert('Your Software License has Expired. Please Contact Support.');
        window.location.href = '{$redirect}';
        </script>";
        exit;
      }
    }

    $vl_raw = trim($row['V_L']);
    $vl_dt = false;

    // Try common date formats
    $formats = ['Y-m-d', 'Y-m-d H:i:s', 'd-m-Y', 'm/d/Y', 'Y/m/d'];
    foreach ($formats as $fmt) {
      $d = DateTime::createFromFormat($fmt, $vl_raw);
      if ($d !== false) {
        $vl_dt = $d;
        break;
      }
    }

    // Fallback to strtotime if no strict parse matched
    if (!$vl_dt) {
      $ts = strtotime($vl_raw);
      if ($ts !== false) {
        $vl_dt = (new DateTime())->setTimestamp($ts);
      }
    }

      if (!$vl_dt) {
      $msg = "Unable to parse V_L value: '" . $vl_raw . "'";
      $logdir = __DIR__ . '/logs';
      if (!is_dir($logdir)) @mkdir($logdir, 0755, true);
      @file_put_contents($logdir . '/license_check.log', date('c') . " - " . $msg . "\n", FILE_APPEND);
      $redirect = '/modules/L/lisence.php';
      if (!headers_sent()) {
        header('Location: ' . $redirect);
        exit;
      } else {
        echo "<script>
        alert('Your Software License has Expired. Please Contact Support.');
        window.location.href = '{$redirect}';
        </script>";
        exit;
      }
    }

    // Compare using DateTime (only date part)
    $today = new DateTime('today');
    $vl_date_only = new DateTime($vl_dt->format('Y-m-d'));

      if ($today <= $vl_date_only) {
      // License valid
      return true;
    } else {
      $msg = "License expired. V_L='" . $vl_raw . "', today='" . $today->format('Y-m-d') . "'";
      $logdir = __DIR__ . '/logs';
      if (!is_dir($logdir)) @mkdir($logdir, 0755, true);
      @file_put_contents($logdir . '/license_check.log', date('c') . " - " . $msg . "\n", FILE_APPEND);
      $redirect = '/modules/L/lisence.php';
      if (!headers_sent()) {
        header('Location: ' . $redirect);
        exit;
      } else {
        echo "<script>
        alert('Your Software License has Expired. Please Contact Support.');
        window.location.href = '{$redirect}';
        </script>";
        exit;
      }
    }

  } catch (PDOException $e) {
    return false;
    }
}

  // lis Vaid Working
  function low_stock_display()
  {
    try {
      $stmt = $this->db->prepare("SELECT * FROM `products` WHERE `stock` < 3");
      $stmt->execute();
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        ?>
        <tr>
          <td>P-<?php print ($row['id']) ?></td>
          <td><?php print ($row['name']) ?></td>
          <td><?php print ($row['stock']) ?></td>
          <td><?php print ($row['unit']) ?></td>
          <td><span class="badge badge-success"><?php print ($row['status']) ?></span></td>
          <td><?php print ($row['expiry_date']) ?></td>
          <td>SUP-<?php print ($row['supplier']) ?></td>

        </tr>
      <?php }
    } catch (PDOException $e) {
    }
  }

  /**
   * Display recent sales that have a payment_due_date set.
   * Rendered as table rows to be used in dashboard index.
   */
  function display_sales_with_due_dates($limit = 10, $from_date = null, $to_date = null)
  {
    try {
      $sql = "SELECT id, customer_id, customer_name, grand_total, paid_amount, payment_due_date FROM sales WHERE payment_due_date IS NOT NULL";
      $params = [];
      if ($from_date !== null && $to_date !== null) {
        $sql .= " AND payment_due_date BETWEEN :from_date AND :to_date";
        $params[':from_date'] = $from_date;
        $params[':to_date'] = $to_date;
      } elseif ($from_date !== null) {
        $sql .= " AND payment_due_date >= :from_date";
        $params[':from_date'] = $from_date;
      } elseif ($to_date !== null) {
        $sql .= " AND payment_due_date <= :to_date";
        $params[':to_date'] = $to_date;
      }
      $sql .= " ORDER BY payment_due_date ASC LIMIT :lim";

      $stmt = $this->db->prepare($sql);
      foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
      }
      $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
      $stmt->execute();
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $balance = number_format((float)$row['grand_total'] - (float)$row['paid_amount'], 2);
        $id = (int)$row['id'];
        $printUrl = "../sale/sale_print_format.php?id={$id}";
        $editUrl = "../sale/edit_sale.php?id={$id}";
        ?>
        <tr>
          <td>S-<?= htmlspecialchars($row['id']) ?></td>
          <td><?= htmlspecialchars($row['customer_name']) ?></td>
          <td><?= number_format((float)$row['grand_total'], 2) ?></td>
          <td><?= number_format((float)$row['paid_amount'], 2) ?></td>
          <td><?= $balance ?></td>
          <td><?= htmlspecialchars($row['payment_due_date']) ?></td>
          <td>
            <a href="<?= htmlspecialchars($printUrl) ?>" class="btn btn-sm btn-primary" target="_blank">Details</a>
            <a href="<?= htmlspecialchars($editUrl) ?>" class="btn btn-sm btn-info">Edit</a>
          </td>
        </tr>
      <?php }
    } catch (PDOException $e) {
      // fail silently on dashboard display
    }
  }

  function product_count()
  {
    try {
      $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM `products`");
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      $total = $row['total'];
      ?>
      <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row">
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15">Total Products</h5>
                    <h2 class="mb-3 font-18"><?php echo $total; ?></h2>
                    <p class="mb-0"><span class="col-green">10%</span> Increase</p>
                  </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                  <div class="banner-img">
                    <img src="../../assets/img/banner/1.png" alt="">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
    } catch (PDOException $e) {

    }
  }
  function product_count_Stocked()
  {
    try {
      $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM `products` WHERE `stock` < 1");
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      $total = $row['total'];
      ?>
      <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row">
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15">Out of Stock Products</h5>
                    <h2 class="mb-3 font-18"><?php echo $total; ?></h2>
                    <p class="mb-0"><span class="col-green"></span> Updated</p>
                  </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                  <div class="banner-img">
                    <img src="../../assets/img/banner/2.png" alt="">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
    } catch (PDOException $e) {

    }
  }
  function product_count_damaged()
  {
    try {
      $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM `returns` WHERE `reason` = 'DP'");
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      $total = $row['total'];
      ?>
      <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row">
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15">Damaged Products</h5>
                    <h2 class="mb-3 font-18"><?php echo $total; ?></h2>
                    <p class="mb-0"><span class="col-green"></span> Updated</p>
                  </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                  <div class="banner-img">
                    <img src="../../assets/img/banner/3.png" alt="">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
    } catch (PDOException $e) {

    }
  }

  public function delete_product($product_id)
  {
    try {
      // Check if product exists
      $stmt = $this->db->prepare("SELECT id FROM products WHERE id = :id");
      $stmt->execute([':id' => $product_id]);
      if (!$stmt->fetch()) {
        echo "<script>alert('Product not found.');</script>";
        return false;
      }

      // Check for references in sale_items or purchase_items
      $stmtCheck = $this->db->prepare("SELECT COUNT(*) FROM sale_items WHERE product_id = :id");
      $stmtCheck->execute([':id' => $product_id]);
      $inSales = $stmtCheck->fetchColumn();

      $stmtCheck = $this->db->prepare("SELECT COUNT(*) FROM purchase_items WHERE product_id = :id");
      $stmtCheck->execute([':id' => $product_id]);
      $inPurchases = $stmtCheck->fetchColumn();

      if ($inSales > 0 || $inPurchases > 0) {
        echo "<script>alert('Cannot delete: Product is referenced in sales or purchases.');</script>";
        return false;
      }

      // Delete the product
      $stmt = $this->db->prepare("DELETE FROM products WHERE id = :id");
      $stmt->execute([':id' => $product_id]);
      echo "<script>alert('Product deleted successfully.');</script>";
      return true;
    } catch (PDOException $e) {
      echo "<script>alert('Error deleting product: " . addslashes($e->getMessage()) . "');</script>";
      return false;
    }
  }
  public function edit_product($id)
  {


    try {
      $stmt = $this->db->prepare("SELECT * FROM `products` WHERE id = ?");
      $stmt->execute([$id]);
      $row = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($row) {
        ?>
        <?php
        // $suppliers = $this->fetch_supplier_id_name(); 
        $categorys = $this->fetch_category_names();
        ?>
        <form action="" method="POST">


          <div class="form-row">
            <div class="form-group col-md-6">
              <label>Product Name</label>
              <input type="text" class="form-control" name="productname" value="<?= htmlspecialchars($row['name']) ?>" required>
            </div>
            <div class="form-group col-md-6">
              <label>Category</label>
              <select class="form-control" name="category" required>
                <option value="" disabled>Select Category</option>
                <?php foreach ($categorys as $category): ?>
                  <option value="<?php echo $category['name']; ?>" <?php if ($category['name'] === $row['category'])
                       echo 'selected'; ?>>
                    <?php echo $category['name']; ?>
                  </option>
                <?php endforeach; ?>
              </select>

            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-4">
              <label>Stock</label>
              <input type="text" class="form-control" name="stock" value="<?= htmlspecialchars($row['stock']) ?>" required>
            </div>
            <div class="form-group col-md-4">
              <label>unit</label>
              <input type="text" class="form-control" name="unit" value="<?= htmlspecialchars($row['unit']) ?>" required>
            </div>
            <div class="form-group col-md-4">
              <label>Status</label>
              <select class="form-control" name="status" required>
                <option value="Active" <?= $row['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= $row['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label>Brand</label>
              <input type="text" class="form-control" name="brand" value="<?= htmlspecialchars($row['brand'] ?? '') ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label>Purchase Price</label>
              <input type="number" step="0.01"
                value="<?= $row['cost_price'] == 0 ? '' : htmlspecialchars($row['cost_price']) ?>" class="form-control"
                name="purchase_price" id="edit_purchase_price" required>
            </div>
            <div class="form-group col-md-6">
              <label>Sell Price</label>
              <input type="number" step="0.01" class="form-control"
                value="<?= $row['cost_price'] == 0 ? '' : htmlspecialchars($row['sell_price']) ?>" name="sell_price"
                id="edit_sell_price" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-6">
              <label>Profit</label>
              <input type="number" step="0.01" class="form-control" value="<?= htmlspecialchars($row['profit']) ?>"
                name="profit" id="edit_profit" readonly>
            </div>
            <div class="form-group col-md-6">
              <label>Expiry Date</label>
              <input type="date" class="form-control" value="<?= htmlspecialchars($row['expiry_date']) ?>" name="expiry_date"
                id="edit_expiry_date">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group col-md-12">
              <label>Warranty</label>
              <textarea class="form-control" name="warranty" placeholder="Add Warranty if Applicable"
                rows="3"><?= htmlspecialchars($row['warranty'] ?? '') ?></textarea>
            </div>
          </div>
          <input type="submit" name="Btnsubmit" class="btn btn-primary mt-3" value="Submit">
          <a href="./products.php" class="btn btn-info mt-3">Back</a>
        </form>
        <script>
          // Auto-calculate profit in Edit Form
          const purchase = document.querySelector('input[name="purchase_price"]');
          const sell = document.querySelector('input[name="sell_price"]');
          const profit = document.querySelector('input[name="profit"]');

          if (purchase && sell && profit) {
            function updateProfit() {
              const p = parseFloat(purchase.value) || 0;
              const s = parseFloat(sell.value) || 0;
              profit.value = (s - p).toFixed(2);
            }

            purchase.addEventListener('input', updateProfit);
            sell.addEventListener('input', updateProfit);
          }
        </script>


        <?php
        if (isset($_POST['Btnsubmit'])) {
          $productname = $_POST['productname'];
          $category = $_POST['category'];
          $brand = trim($_POST['brand'] ?? '');
          $stock = $_POST['stock'];
          $unit = $_POST['unit'];
          $status = $_POST['status'];
          $purchase_price = $_POST['purchase_price'];
          $sell_price = $_POST['sell_price'];
          $profit = $_POST['profit'];
          $expiry_date = isset($_POST['expiry_date']) && $_POST['expiry_date'] !== '' ? $_POST['expiry_date'] : null;
          $warranty = $_POST['warranty'];
          // $supplier = $_POST['supplier'];
          try {
            $stmt = $this->db->prepare('UPDATE `products` SET `name`=:name,`category`=:category,`brand`=:brand,`stock`=:stock,`unit`=:unit,`cost_price`=:cost_price,`sell_price`=:sell_price,`profit`=:profit,`status`=:status,`expiry_date`=:expiry_date,`warranty`=:warranty WHERE `id`=:id');
            $stmt->bindparam(":name", $productname);
            $stmt->bindparam(":category", $category);
            $stmt->bindparam(":brand", $brand);
            $stmt->bindparam(":stock", $stock);
            $stmt->bindparam(":unit", $unit);
            $stmt->bindparam(":cost_price", $purchase_price);
            $stmt->bindparam(":sell_price", $sell_price);
            $stmt->bindparam(":profit", $profit);
            $stmt->bindparam(":status", $status);
            // $stmt->bindparam(":supplier",$supplier);
            if ($expiry_date === null) {
              $stmt->bindValue(":expiry_date", null, PDO::PARAM_NULL);
            } else {
              $stmt->bindValue(":expiry_date", $expiry_date);
            }
            $stmt->bindparam(":warranty", $warranty);
            $stmt->bindparam(":id", $id);
            $stmt->execute();
            if ($stmt->rowCount() > 0) {
              echo "<script>alert('Product Updated Successfully'); window.location.assign('products.php')</script>";
            } else {
              echo "<script>alert('Product Update Failed - No changes made or Product not found')</script>";
            }
          } catch (PDOException $e) {
            echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
          }
        }
      } else {
        echo "<div class='alert alert-danger'>Product not found.</div>";
      }
    } catch (PDOException $e) {
      echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
    }
  }
  function stock_cost_price()
  {
    try {
      $stmt = $this->db->prepare("SELECT cost_price, stock FROM products WHERE status = :status");
      $status = "Active";
      $stmt->bindParam(":status", $status);
      $stmt->execute();

      $totalWorth = 0;

      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $cost = floatval($row['cost_price']);
        $qty = intval($row['stock']);
        $totalWorth += $cost * $qty;
      }

      // Display in a card
      ?>
      <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row ">
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15">Total Stock Worth</h5>
                    <h2 class="mb-3 font-18">Rs. <?php echo number_format($totalWorth, 2); ?></h2>
                    <p class="mb-0"><span class="col-green">Updated</span></p>
                  </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                  <div class="banner-img">
                    <img src="../../assets/img/banner/2.png" alt="">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
    } catch (PDOException $e) {
      echo "<div>Error: " . $e->getMessage() . "</div>";
    }
  }
  function stock_retail_price()
  {
    try {
      $stmt = $this->db->prepare("SELECT sell_price, stock FROM products WHERE status = :status");
      $status = "Active";
      $stmt->bindParam(":status", $status);
      $stmt->execute();

      $totalWorth = 0;

      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $cost = floatval($row['sell_price']);
        $qty = intval($row['stock']);
        $totalWorth += $cost * $qty;
      }

      // Display in a card
      ?>
      <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row ">
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15">Stock Retail Value</h5>
                    <h2 class="mb-3 font-18">Rs. <?php echo number_format($totalWorth, 2); ?></h2>
                    <p class="mb-0"><span class="col-green">Updated</span></p>
                  </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                  <div class="banner-img">
                    <img src="../../assets/img/banner/1.png" alt="">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
    } catch (PDOException $e) {
      echo "<div>Error: " . $e->getMessage() . "</div>";
    }
  }
  // Product CRUD work Compeleted here.......................

  // Category CRUD work Starts From here.........................
  public function delete_category($id)
  {
    try {
      $query = "DELETE FROM category WHERE id = :id";
      $stmt = $this->db->prepare($query);
      $stmt->bindParam(':id', $id, PDO::PARAM_INT);

      if ($stmt->execute()) {
        return true;
      } else {
        echo "<script>alert('Failed to delete category. Please try again.');</script>";
        return false;
      }
    } catch (PDOException $e) {
      // If the category is linked to other tables (e.g., products), show a clear message
      if ($e->getCode() == '23000') { // Foreign key constraint
        echo "<script>alert('Cannot delete category because it is linked to existing products.');</script>";
      } else {
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
      }
      return false;
    }
  }

  function add_category($name)
  {
    try {
      $stmt = $this->db->prepare("INSERT INTO `category`(`name`) VALUES (:name)");
      $stmt->bindParam(":name", $name);
      $stmt->execute();
      if ($stmt) {
        echo "<script>alert('Category Addes Successfully')</script>";
      } else {
        echo "<script>alert('Error while adding')</script>";
      }
    } catch (PDOException $e) {
      // Check for duplicate entry (error code 1062)
      if ($e->getCode() == 23000) {
        echo "<script>alert('Category already exists!')</script>";
      } else {
        echo "<script>alert('Error: " . $e->getMessage() . "')</script>";
      }
    }
  }
  function display_category()
  {
    try {
      $stmt = $this->db->prepare("SELECT * FROM `category`");
      $stmt->execute();
      while ($row = $stmt->Fetch(PDO::FETCH_ASSOC)) { ?>
        <tr>
          <td>Ca-<?php print ($row['id']) ?></td>
          <td><?php print ($row['name']) ?></td>
          <td>
            <?php print ($row['created_at']) ?>
          </td>
          <td>

            <a href="delete_category.php?id=<?php echo $row['id'] ?>" class="btn btn-sm btn-danger">Delete</a>

          </td>
        </tr>
        <?php
      }

    } catch (PDOException $e) {
      echo "" . $e->getMessage() . "</div>";
    }
  }
  function fetch_category_names()
  {
    try {
      $stmt = $this->db->prepare("SELECT`name` FROM `category`");
      $stmt->execute();
      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
      echo "<script>alert('Error fetching suppliers')</script>";
      return []; // Optional: return empty array on error
    }
  }
  // end of Category CRUD working ................................

  // Start of Supplier CRUD Working .................................
  public function edit_Account($id)
  {
    try {
      // Fetch supplier by ID
      $stmt = $this->db->prepare("SELECT * FROM `suppliers` WHERE id = ?");
      $stmt->execute([$id]);
      $row = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($row) {
        // Display the edit form
        ?>
        <form action="" method="POST">
          <div class="form-row">
            <div class="form-group col-md-6">
              <label>Account Name</label>
              <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($row['name']) ?>" required>
            </div>
            <div class="form-group col-md-6">
              <label>Email</label>
              <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($row['email']) ?>" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group col-md-4">
              <label>Phone</label>
              <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($row['contact_no']) ?>" required>
            </div>
            <div class="form-group col-md-4">
              <label>Address</label>
              <textarea name="address" class="form-control" required><?= htmlspecialchars($row['address']) ?></textarea>
            </div>
            <div class="form-group col-md-4">
              <label>Status</label>
              <select class="form-control" name="status" required>
                <option value="Active" <?= strtolower($row['status']) === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= strtolower($row['status']) === 'inactive' ? 'selected' : '' ?>>Inactive</option>
              </select>
            </div>
          </div>

          <input type="submit" name="Btnsubmit" class="btn btn-primary mt-3" value="Update Account">
          <a href="javascript:history.back()" class="btn btn-secondary mt-3 ml-2">â† Back</a>
        </form>
        <?php

        // Process update request
        if (isset($_POST['Btnsubmit'])) {
          $name = $_POST['name'];
          $email = $_POST['email'];
          $phone = $_POST['phone'];
          $address = $_POST['address'];
          $status = $_POST['status'];

          try {
            $update = $this->db->prepare("
                        UPDATE suppliers 
                        SET 
                            `name` = :name,
                            `email` = :email,
                            `contact_no` = :phone,
                            `address` = :address,
                            `status` = :status
                        WHERE id = :id
                    ");

            $update->bindParam(":name", $name);
            $update->bindParam(":email", $email);
            $update->bindParam(":phone", $phone);
            $update->bindParam(":address", $address);
            $update->bindParam(":status", $status);
            $update->bindParam(":id", $id);

            if ($update->execute()) {
              echo "<script>alert('âœ… Account updated successfully.'); window.location='suppliers.php';</script>";
            } else {
              echo "<script>alert('âŒ Failed to update account.');</script>";
            }
          } catch (PDOException $e) {
            echo "<script>alert('Database Error: " . addslashes($e->getMessage()) . "');</script>";
          }
        }

      } else {
        echo "<div class='alert alert-danger'>Account not found.</div>";
      }

    } catch (PDOException $e) {
      echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
    }
  }

  function add_supplier($name, $phone, $email, $address, $type, $status)
  {
    try {
      $stmt = $this->db->prepare("INSERT INTO `suppliers`(`name`, `contact_no`, `email`, `type`, `status`, `address`) 
                                VALUES (:name, :contactno, :email, :type, :status, :address)");

      $stmt->bindParam(":name", $name);
      $stmt->bindParam(":contactno", $phone); // âœ… Fixed
      $stmt->bindParam(":email", $email);
      $stmt->bindParam(":address", $address);
      $stmt->bindParam(":type", $type);
      $stmt->bindParam(":status", $status);

      $stmt->execute();

      echo "<script>alert('Supplier Added Successfully')</script>";
    } catch (PDOException $e) {
      echo "<script>alert('Error: " . $e->getMessage() . "')</script>";
    }
  }
  function dispaly_supplier()
  {
    try {
      $stmt = $this->db->prepare("SELECT * FROM `suppliers`");
      $stmt->execute();
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { ?>
        <tr>
          <td>AC-<?php print ($row['id']) ?></td>
          <td><?php print ($row['name']) ?></td>
          <td><?php print ($row['contact_no']) ?></td>
          <td><?php print ($row['email']) ?></td>
          <td><?php print ($row['address']) ?></td>

          <td><?php print ($row['type']) ?></td>
          <td><span class="badge <?php echo ($row['status'] == "Active") ? "badge-success" : "badge-danger"; ?>">
              <?php echo $row['status']; ?>
            </span></td>
          <td>
            <div style="width: 100px;">
              <div class="row">
                <a href="edit_supplier.php?id=<?php echo $row['id'] ?>" class="btn btn-info btn-sm edit-btn col-md-5">

                  Edit
                </a>
              </div>
            </div>

          </td>
          <td>
            <a href="Users_ledgre.php?supplier_id=<?= $row['id'] ?>" class="btn btn-primary">Check Ledger</a>

          </td>
        </tr>
        <?php
      }
    } catch (PDOException $e) {

    }
  }
  function fetch_supplier_id_name()
  {
    try {
      $stmt = $this->db->prepare("SELECT id, name, type 
FROM suppliers 
WHERE status = 'Active' 
  AND type IN ('supplier', 'company', 'distributer');
");
      $stmt->execute();
      return $stmt->fetchAll(PDO::FETCH_ASSOC);  // âœ… RETURN the result
    } catch (PDOException $e) {
      echo "<script>alert('Error fetching suppliers')</script>";
      return []; // Optional: return empty array on error
    }
  }
  // purchase CRUD working start from here.....................
//  display purchase for details.............
  public function display_purchase_details($purchase_id)
  {
    try {
      // Fetch purchase + supplier info
      $stmt = $this->db->prepare("
      SELECT p.id, s.name AS supplier_name, s.id AS supplier_id,
             p.purchase_date, p.total_amount, p.paid_amount, p.balance,
             p.delivery_status, p.delivery_date, p.created_at
      FROM purchases p
      JOIN suppliers s ON p.supplier_id = s.id
      WHERE p.id = ?
    ");
      $stmt->execute([$purchase_id]);
      $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

      if (!$purchase) {
        echo "<div class='alert alert-danger'>Purchase not found.</div>";
        return;
      }
      // Fetch purchased items
      $stmt = $this->db->prepare("
  SELECT i.id, 
         COALESCE(pr.name, i.product_name) AS product_name, 
         i.quantity, i.unit_price, i.total_price
  FROM purchase_items i
  LEFT JOIN products pr ON i.product_id = pr.id
  WHERE i.purchase_id = ?
");
      $stmt->execute([$purchase_id]);
      $items = $stmt->fetchAll(PDO::FETCH_ASSOC);


      // Render purchase details
      ?>
      <div class="card mb-4">
        <div class="card-header bg-primary text-white">
          <h5 class="mb-0">Purchase Details - PUR-<?= $purchase['id'] ?></h5>
        </div>
        <div class="card-body">
          <p><strong>Supplier:</strong> <?= $purchase['supplier_name'] ?> (ID: <?= $purchase['supplier_id'] ?>)</p>
          <p><strong>Purchase Date:</strong> <?= $purchase['purchase_date'] ?></p>
          <p>
            <strong>Total:</strong> <?= number_format($purchase['total_amount'], 2) ?> |
            <strong>Paid:</strong> <?= number_format($purchase['paid_amount'], 2) ?> |
            <strong>Balance:</strong> <?= number_format($purchase['balance'], 2) ?> |
            <strong>Payment Status:</strong> <?php if ($purchase['balance'] == 0.00) {
              echo "Paid";
            } else {
              echo "Unpaid";
            } ?>
          </p>
          <p>
            <strong>Delivery Status:</strong>
            <span class="badge <?= $purchase['delivery_status'] == "Received" ? "badge-info" : "badge-warning" ?>">
              <?= $purchase['delivery_status'] ?>
            </span> |
            <strong>Delivery Date:</strong> <?= $purchase['delivery_date'] ?? '-' ?>
          </p>
          <p><strong>Created At:</strong> <?= $purchase['created_at'] ?></p>
        </div>
      </div>

      <div class="card">
        <div class="card-header bg-dark text-white">
          <h6 class="mb-0">Purchased Items</h6>
        </div>
        <div class="card-body p-0">
          <table class="table table-bordered mb-0">
            <thead class="thead-light">
              <tr>
                <th>#</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Total Price</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $index => $item): ?>
                <tr>
                  <td><?= $index + 1 ?></td>
                  <td><?= htmlspecialchars($item['product_name']) ?></td>
                  <td><?= $item['quantity'] ?></td>
                  <td><?= number_format($item['unit_price'], 2) ?></td>
                  <td><?= number_format($item['total_price'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php

    } catch (PDOException $e) {
      echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
    }
  }

  // add Purchase method ..............................
  function add_purchase(
    $supplier_id,
    $supplier_type,
    $purchase_date,
    $product_ids,
    $product_names,
    $brands,
    $quantities,
    $unit_prices,
    $paid_amount,
    $payment_method,
    $delivery_status,
    $delivery_date,
    $selling_prices
  ) {
    try {
      $this->db->beginTransaction();

      // 1) Insert purchase header with placeholder totals (we'll update totals later)
      // payment_method column should exist in purchases table (migration provided)
      $stmt = $this->db->prepare("\n            INSERT INTO purchases (supplier_id, purchase_date, total_amount, paid_amount, payment_method, delivery_status, delivery_date, created_at)\n            VALUES (:supplier_id, :purchase_date, 0, :paid_amount, :payment_method, :delivery_status, :delivery_date, NOW())\n        ");
      $stmt->execute([
        ':supplier_id' => $supplier_id,
        ':purchase_date' => $purchase_date,
        ':paid_amount' => $paid_amount,
        ':payment_method' => $payment_method,
        ':delivery_status' => $delivery_status,
        ':delivery_date' => ($delivery_status === "Received" ? $delivery_date : null)
      ]);

      $purchase_id = $this->db->lastInsertId();

      // 2) Prepare insert purchase_items
      $stmtItem = $this->db->prepare("\n            INSERT INTO purchase_items (\n                purchase_id, product_id, product_name, brand, quantity, unit_price, total_price, delivery_status\n            ) VALUES (\n                :purchase_id, :product_id, :product_name, :brand, :quantity, :unit_price, :total_price, :delivery_status\n            )\n        ");

      $grand_total = 0;

      $count = max(
        count($product_names),
        count($brands),
        count($quantities),
        count($unit_prices)
      );

      for ($i = 0; $i < $count; $i++) {
        $name = trim($product_names[$i] ?? '');
        $brand = trim($brands[$i] ?? '');
        $qty = (float) ($quantities[$i] ?? 0);
        $price = (float) ($unit_prices[$i] ?? 0);
        $sell_price = isset($selling_prices[$i]) && $selling_prices[$i] !== ""
          ? (float) $selling_prices[$i]
          : 0;

        if ($name === '' || $qty <= 0 || $price <= 0) {
          continue;
        }

        $line_total = $qty * $price;
        $grand_total += $line_total;

        // === 3) Ensure product exists in products table ===
        $stmtCheck = $this->db->prepare("
                SELECT id, stock FROM products WHERE name = :name AND brand = :brand LIMIT 1
            ");
        $stmtCheck->execute([":name" => $name, ":brand" => $brand]);
        $existingProduct = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if ($existingProduct) {
          // Update existing product
          $newStock = $existingProduct['stock'] + $qty;
          $profit = $sell_price - $price;

          $stmtUpdate = $this->db->prepare("
                    UPDATE products
                    SET stock = :stock, cost_price = :cost_price, sell_price = :sell_price, profit = :profit
                    WHERE id = :id
                ");
          $stmtUpdate->execute([
            ":stock" => $newStock,
            ":cost_price" => $price,
            ":sell_price" => $sell_price,
            ":profit" => $profit,
            ":id" => $existingProduct['id']
          ]);

          $productId = $existingProduct['id'];
        } else {
          // Insert new product
          $profit = $sell_price - $price;

          $stmtInsert = $this->db->prepare("
                    INSERT INTO products (
                        name, brand, category, stock, unit, cost_price, sell_price, profit, status, supplier, expiry_date, created_at
                    ) VALUES (
                        :name, :brand, '', :stock, '', :cost_price, :sell_price, :profit, 'Inactive', :supplier, NULL, NOW()
                    )
                ");
          $stmtInsert->execute([
            ":name" => $name,
            ":brand" => $brand,
            ":stock" => $qty,
            ":cost_price" => $price,
            ":sell_price" => $sell_price,
            ":profit" => $profit,
            ":supplier" => $supplier_id
          ]);

          $productId = $this->db->lastInsertId();
        }

        // === 4) Insert purchase_items ===
        $stmtItem->execute([
          ':purchase_id' => $purchase_id,
          ':product_id' => $productId,
          ':product_name' => $name,
          ':brand' => $brand,
          ':quantity' => $qty,
          ':unit_price' => $price,
          ':total_price' => $line_total,
          ':delivery_status' => $delivery_status
        ]);
      }

      // 5) Update purchase totals
      $this->db->prepare("
            UPDATE purchases
            SET total_amount = :total
            WHERE id = :id
        ")->execute([':total' => $grand_total, ':id' => $purchase_id]);

      // 6) Ledger entry for purchase
      $stmtLedger = $this->db->prepare("
    INSERT INTO ledger (
        account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at
    ) VALUES (
        :account_id, :account_type, 'purchase', :debit, 0, :description, :related_id, 'active', NOW()
    )
");
      $stmtLedger->execute([
        ':account_id' => $supplier_id,
        ':account_type' => $supplier_type,  // ðŸ‘ˆ dynamic now
        ':debit' => $grand_total,
        ':description' => "Purchase #{$purchase_id} from Supplier ID {$supplier_id}",
        ':related_id' => $purchase_id
      ]);
      // 7) Insert payment if provided
      if (!empty($paid_amount) && $paid_amount > 0) {
        $stmtPay = $this->db->prepare("
                INSERT INTO purchase_payments (purchase_id, payment_date, amount, payment_method)
                VALUES (:purchase_id, CURDATE(), :amount, :payment_method)
            ");
        $stmtPay->execute([
          ':purchase_id' => $purchase_id,
          ':amount' => $paid_amount,
          ':payment_method' => $payment_method
        ]);


        // Ledger entry for payment
        $stmtLedger2 = $this->db->prepare("
    INSERT INTO ledger (
        account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at
    ) VALUES (
        :account_id, :account_type, 'payment', 0, :credit, :description, :related_id, 'active', NOW()
    )
");
        $stmtLedger2->execute([
          ':account_id' => $supplier_id,
          ':account_type' => $supplier_type, // ðŸ‘ˆ dynamic now
          ':credit' => $paid_amount,
          ':description' => "Payment for Purchase #{$purchase_id}",
          ':related_id' => $purchase_id
        ]);
      }

      // 8) Update purchases with paid + balance
      $this->db->prepare("
            UPDATE purchases
            SET
                paid_amount = (SELECT IFNULL(SUM(amount),0) FROM purchase_payments WHERE purchase_id = :pid),
                balance = total_amount - (SELECT IFNULL(SUM(amount),0) FROM purchase_payments WHERE purchase_id = :pid)
            WHERE id = :pid
        ")->execute([':pid' => $purchase_id]);
        

      // commit transaction so changes persist
      if ($this->db->inTransaction()) {
        $this->db->commit();
      }

      echo "<script>alert('âœ… Purchase & Products Added/Updated Successfully'); window.location.assign('purchase_details.php?id={$purchase_id}');</script>";
    } catch (PDOException $e) {
      // roll back if an error occurred
      if ($this->db->inTransaction()) {
        $this->db->rollBack();
      }
      echo "<script>alert('âŒ Database Error: " . addslashes($e->getMessage()) . "');</script>";
    }
  }

  function display_purchases()
  {
    try {
      $stmt = $this->db->prepare("
      SELECT 
        p.id,
        p.supplier_id,
        s.name AS supplier_name,
        p.purchase_date,
        p.total_amount,
        p.paid_amount,
        p.balance,
        (CASE 
          WHEN p.paid_amount >= p.total_amount THEN 'Paid'
          WHEN p.paid_amount > 0 THEN 'Partial'
          ELSE 'Unpaid'
        END) AS payment_status,
        (SELECT payment_method 
           FROM purchase_payments 
           WHERE purchase_id = p.id 
           ORDER BY id DESC LIMIT 1) AS payment_method,
        p.delivery_status,
        p.delivery_date,
        p.created_at
      FROM purchases p
      JOIN suppliers s ON p.supplier_id = s.id
      ORDER BY p.id DESC
    ");
      $stmt->execute();

      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        ?>
        <tr>
          <td>PUR-<?= htmlspecialchars($row['id']) ?></td>
          <td><?= htmlspecialchars($row['supplier_name']) ?></td>
          <td>SUP-<?= htmlspecialchars($row['supplier_id']) ?></td>
          <td><?= htmlspecialchars($row['purchase_date']) ?></td>
          <td><?= number_format($row['total_amount'], 2) ?></td>
          <td><?= number_format($row['paid_amount'], 2) ?></td>
          <td><?= number_format($row['balance'], 2) ?></td>

          <td>
            <span class="badge <?= $row['delivery_status'] == "Received" ? "badge-info" : "badge-danger" ?>">
              <?= $row['delivery_status'] ?>
            </span>
          </td>
          <td>
            <span class="badge <?= $row['balance'] == 0.00 ? "badge-info" : "badge-danger" ?>">
              <?php

              if ($row['balance'] == 0.00) {
                echo "Paid";
              } else {
                echo "Unpaid";
              }
              ?>
            </span>
          </td>
          <td><?= $row['delivery_date'] ?></td>
          <td><?= $row['created_at'] ?></td>
          <td>
            <div class="row" style="width: 180px;">
              <a <?php if ($row['balance'] == 0.00 and $row['delivery_status'] == "Received") {
                echo "hidden";
              } ?>
                href="edit_purchases.php?id=<?= $row['id'] ?>" class="btn btn-info btn-sm col-md-5">Edit</a>
              <div style="width: 5px;"></div>
              <a href="purchase_details.php?id=<?= $row['id'] ?>" class="btn btn-primary btn-sm col-md-6">Details</a>
            </div>
          </td>
        </tr>
        <?php
      }
    } catch (PDOException $e) {
      echo "<tr><td colspan='13'>Error: " . $e->getMessage() . "</td></tr>";
    }
  }
  // --- main method that handles both form + edit purchase ---
  public function edit_purchase_page($purchase_id)
  {
    // --- fetch purchase ---
    $stmt = $this->db->prepare("
        SELECT p.*, s.type as supplier_type,
               i.product_id, i.quantity, i.unit_price, i.total_price,
               (CASE 
                  WHEN p.paid_amount >= p.total_amount THEN 'Paid'
                  WHEN p.paid_amount > 0 THEN 'Partial'
                  ELSE 'Unpaid'
                END) as payment_status,
               (SELECT payment_method FROM purchase_payments WHERE purchase_id = p.id LIMIT 1) as payment_method
        FROM purchases p
        JOIN purchase_items i ON p.id = i.purchase_id
        JOIN suppliers s ON p.supplier_id = s.id
        WHERE p.id = :id
        LIMIT 1
    ");
    $stmt->execute([":id" => $purchase_id]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$purchase) {
      echo "<div class='alert alert-danger'>Purchase not found</div>";
      return;
    }

    // --- if POST -> update ---
    if (isset($_POST['btnsubmit'])) {
      $delivery_status = $_POST['delivery_status'];
      $delivery_date = $_POST['delivery_date'];
      $clear_balance = isset($_POST['paid_amount']) ? (float) $_POST['paid_amount'] : 0;

      if ($clear_balance > $purchase['balance']) {
        $clear_balance = $purchase['balance'];
      }

      $new_paid = $purchase['paid_amount'] + $clear_balance;
      $new_balance = $purchase['balance'] - $clear_balance;

      try {
        $this->db->beginTransaction();

        // update purchases
        $stmt = $this->db->prepare("
                UPDATE purchases 
                SET delivery_status = :delivery_status, 
                    delivery_date   = :delivery_date,
                    paid_amount     = :paid_amount,
                    balance         = :balance
                WHERE id = :id
            ");
        $stmt->execute([
          ":delivery_status" => $delivery_status,
          ":delivery_date" => ($delivery_status === "Received" ? $delivery_date : null),
          ":paid_amount" => $new_paid,
          ":balance" => $new_balance,
          ":id" => $purchase_id
        ]);

        // --- If goods are received ---
        if ($delivery_status === "Received") {
          // fetch all purchase_items
          $stmtItems = $this->db->prepare("SELECT product_id, quantity FROM purchase_items WHERE purchase_id = :pid");
          $stmtItems->execute([":pid" => $purchase_id]);
          $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

          foreach ($items as $item) {
            // update product stock
            $stmtUpd = $this->db->prepare("
                        UPDATE products 
                        SET stock = stock + :qty 
                        WHERE id = :pid
                    ");
            $stmtUpd->execute([
              ":qty" => $item['quantity'],
              ":pid" => $item['product_id']
            ]);
          }

          // mark all items received
          $this->db->prepare("UPDATE purchase_items SET delivery_status = 'Received' WHERE purchase_id = :pid")
            ->execute([":pid" => $purchase_id]);
        }

        // --- If payment is made ---
        if ($clear_balance > 0) {
          $stmt = $this->db->prepare(" 
                SELECT s.*, c.name AS supplier_name, c.contact_no AS supplier_contact, c.address AS supplier_address
                FROM sales s
                LEFT JOIN suppliers c ON s.customer_id = c.id
                WHERE s.id = :id
                LIMIT 1
              ");
          $stmt->execute([":id" => $purchase_id]);
          // ledger entry: supplier debit, cash credit
          $stmtLedger = $this->db->prepare("
                    INSERT INTO ledger (
                        account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at
                    ) VALUES (
                        :account_id, :account_type, 'payment', 0, :credit, :description, :related_id, 'active', NOW()
                    )
                ");
          $stmtLedger->execute([
            ":account_id" => $purchase['supplier_id'],
            ":account_type" => $purchase['supplier_type'],
            ":credit" => $clear_balance,
            ":description" => "Payment towards Purchase #{$purchase_id}",
            ":related_id" => $purchase_id
          ]);
        }

        $this->db->commit();
        echo "<script>
    alert('Purchase updated successfully');
    window.location.assign('purchase_details.php?id={$purchase_id}');
</script>";


      } catch (PDOException $e) {
        $this->db->rollBack();
        echo "<div class='alert alert-danger'>Error updating purchase: " . $e->getMessage() . "</div>";
      }
    }

    // --- render form ---
    ?>
    <form method="POST">
      <div class="form-group">
        <label>Supplier ID</label>
        <input type="text" readonly value="<?= $purchase['supplier_id'] ?>" class="form-control">
      </div>
      <input type="hidden" name="purchase_id" value="<?= $purchase['id'] ?>">

      <div class="form-group">
        <label>Purchase Date</label>
        <input type="date" readonly value="<?= $purchase['purchase_date'] ?>" class="form-control">
      </div>

      <div class="row">
        <div class="form-group col-md-6">
          <label>Payment Method</label>
          <input type="text" value="<?= $purchase['payment_method'] ?>" class="form-control" readonly>
        </div>
        <div class="form-group col-md-6">
          <label>Balance</label>
          <input type="text" value="<?= $purchase['balance'] ?>" class="form-control" readonly>
        </div>
      </div>

      <?php if ($purchase['balance'] != 0) { ?>
        <div class="form-group col-md-6">
          <label>Clear Balance</label>
          <input type="number" step="0.01" name="paid_amount" class="form-control">
        </div>
      <?php } ?>

      <div class="form-group">
        <label>Delivery Status</label>
        <select name="delivery_status" class="form-control">
          <option <?= $purchase['delivery_status'] == "Pending" ? "selected" : "" ?>>Pending</option>
          <option <?= $purchase['delivery_status'] == "Received" ? "selected" : "" ?>>Received</option>
        </select>
      </div>

      <div class="form-group">
        <label>Delivery Date</label>
        <input type="date" name="delivery_date" value="<?= $purchase['delivery_date'] ?>" class="form-control">
      </div>

      <input name="btnsubmit" type="submit" class="btn btn-primary" value="Update Purchase">
      <a href="./purchaces.php" class="btn btn-info">Back</a>
    </form>
    <?php
  }



  // --- your existing backend update logic ---
  private function update_purchase($purchase_id, $supplier_id, $purchase_date, $product_id, $quantity, $unit_price, $total_amount, $payment_method, $payment_status, $delivery_status, $delivery_date)
  {
    try {
      // purchases
      $stmt = $this->db->prepare("
                UPDATE purchases 
                SET supplier_id = :supplier_id, 
                    purchase_date = :purchase_date, 
                    total_amount = :total_amount, 
                    delivery_status = :delivery_status, 
                    delivery_date = :delivery_date 
                WHERE id = :id
            ");
      $stmt->execute([
        ":supplier_id" => $supplier_id,
        ":purchase_date" => $purchase_date,
        ":total_amount" => $total_amount,
        ":delivery_status" => $delivery_status,
        ":delivery_date" => ($delivery_status === "Received" ? $delivery_date : null),
        ":id" => $purchase_id
      ]);

      // purchase_items
        $stmt2 = $this->db->prepare(" 
            UPDATE purchase_items
            SET product_id = :product_id,
              quantity   = :quantity,
              unit_price = :unit_price,
              total_price= :total_price
            WHERE purchase_id = :purchase_id
          ");
      $stmt2->execute([
        ":product_id" => $product_id,
        ":quantity" => $quantity,
        ":unit_price" => $unit_price,
        ":total_price" => $quantity * $unit_price,
        ":purchase_id" => $purchase_id
      ]);

      // payments
      if ($payment_status !== "Unpaid") {
        $paid_amount = ($payment_status === "Paid") ? $total_amount : ($total_amount / 2);

        $this->db->prepare("DELETE FROM purchase_payments WHERE purchase_id = :id")
          ->execute([":id" => $purchase_id]);

        $stmt = $this->db->prepare(" 
          SELECT s.*, c.name AS supplier_name, c.contact_no AS supplier_contact, c.address AS supplier_address
          FROM sales s
          LEFT JOIN suppliers c ON s.customer_id = c.id
          WHERE s.id = :id
          LIMIT 1
              ");
        $stmt->execute([":id" => $purchase_id]);

        $this->db->prepare("UPDATE purchases SET paid_amount = :paid, balance = :balance WHERE id = :id")
          ->execute([
            ":paid" => $paid_amount,
            ":balance" => $total_amount - $paid_amount,
            ":id" => $purchase_id
          ]);
      } else {
        $this->db->prepare("UPDATE purchases SET paid_amount = 0, balance = :balance WHERE id = :id")
          ->execute([
            ":balance" => $total_amount,
            ":id" => $purchase_id
          ]);
        $this->db->prepare("DELETE FROM purchase_payments WHERE purchase_id = :id")
          ->execute([":id" => $purchase_id]);
      }

    } catch (PDOException $e) {
      echo "<div class='alert alert-danger'>Error updating purchase: " . $e->getMessage() . "</div>";
    }
  }

  // sales CRUD start....................
// function add_sale($customername, $phone, $payment_method, $grandtotal) {
//   try {
//       // Start transaction
//       $this->db->beginTransaction();

  //       // Step 1: Insert into sales table
//       $stmt = $this->db->prepare("INSERT INTO sales (customer_name, phone_no, payment_method, grand_total)
//                                   VALUES (:customer_name, :phone, :payment_method, :grand_total)");
//       $stmt->bindParam(":customer_name", $customername);
//       $stmt->bindParam(":phone", $phone);
//       $stmt->bindParam(":payment_method", $payment_method);
//       $stmt->bindParam(":grand_total", $grandtotal);
//       $stmt->execute();

  //       // Get the sale ID
//       $sale_id = $this->db->lastInsertId();

  //       // Step 2: Insert into sale_items and update stock
//       foreach ($_POST['products'] as $product) {
//           $product_id = $product['id'];
//           $product_name = $product['product_name'];
//           $price = $product['price'];
//           $quantity = $product['quantity'];
//           $total_price = $price * $quantity;
//           $sale_id = $this->db->lastInsertId();
//           // Insert into sale_items table
//           $itemStmt = $this->db->prepare("INSERT INTO sale_items (sale_id, product_id, product_name, price, quantity, total_price)
//                                           VALUES (:sale_id, :product_id, :product_name, :price, :quantity, :total_price)");
//           $itemStmt->bindParam(":sale_id", $sale_id);
//           $itemStmt->bindParam(":product_id", $product_id);
//           $itemStmt->bindParam(":product_name", $product_name);
//           $itemStmt->bindParam(":price", $price);
//           $itemStmt->bindParam(":quantity", $quantity);
//           $itemStmt->bindParam(":total_price", $total_price);
//           $itemStmt->execute();

  //           // Update product stock
//           $stockUpdateStmt = $this->db->prepare("UPDATE products SET stock = stock - :qty WHERE id = :pid");
//           $stockUpdateStmt->bindParam(":qty", $quantity);
//           $stockUpdateStmt->bindParam(":pid", $product_id);
//           $stockUpdateStmt->execute();
//       }

  //       // Step 3: Commit transaction
//       $this->db->commit();

  //       echo "<script>alert('Sale recorded and stock updated successfully!')</script>";
//       echo "<script>window.location.assign('../sale/sale_print_format.php?id={$sale_id}')</script>";

  //   } catch (Exception $e) {
//       $this->db->rollBack();
//       echo "Error: " . $e->getMessage();
//   }
// }
  public function add_sale(array $post)
  {
    try {
      // Build and sanitize
      $payment_method = trim($post['payment_method'] ?? 'Cash');
      $customer_id = isset($post['customer_id']) ? (int) $post['customer_id'] : 0;
      $customer_name = trim($post['customer_name'] ?? 'Walk-in');
      $phone = trim($post['phone'] ?? '-');
      $discount_input = (float) ($post['discount'] ?? 0.0);
      $paid_input = (float) ($post['paid_amount'] ?? 0.0);
      $products = $post['products'] ?? [];

      // Compute subtotal from posted products (server side trusted)
      $subtotal = 0.0;
      foreach ($products as $row) {
        $price = isset($row['price']) ? (float) $row['price'] : 0.0;
        $qty = isset($row['quantity']) ? (float) $row['quantity'] : 0.0;
        if ($qty <= 0 || $price < 0)
          continue;
        $subtotal += round($price * $qty, 2);
      }

      // Discount cannot exceed subtotal
      if ($discount_input < 0)
        $discount_input = 0;
      if ($discount_input > $subtotal)
        $discount_input = $subtotal;
      $discount = round($discount_input, 2);

      // Grand total (before scrape adjustments)
      $grand_total = round($subtotal - $discount, 2);
      if ($grand_total < 0) $grand_total = 0;

      // Apply scrape adjustment if provided
      $scrape_enabled = isset($post['scrape_enabled']) ? (bool) $post['scrape_enabled'] : false;
      $scrape_items = $post['scrape_items'] ?? [];
      $grand_scrape_total = 0.0;
      if ($scrape_enabled && is_array($scrape_items) && count($scrape_items) > 0) {
        foreach ($scrape_items as $srow) {
          $sprice = isset($srow['price']) ? (float) $srow['price'] : 0.0;
          $sqty = isset($srow['quantity']) ? (float) $srow['quantity'] : 0.0;
          if ($sqty <= 0 || $sprice < 0) continue;
          $grand_scrape_total += round($sprice * $sqty, 2);
        }
      }

      // Subtract scrape total from grand total
      if ($grand_scrape_total > 0) {
        $grand_total = round(max(0, $grand_total - $grand_scrape_total), 2);
      }

      // If walk-in, they pay full amount automatically
      if ($customer_id === 0) {
        $paid_amount = $grand_total;
        $balance = 0.0;
      } else {
        $paid_amount = max(0.0, $paid_input);
        // Balance for this sale record (how much remains from this sale)
        $balance = max(0.0, $grand_total - $paid_amount);
      }

      if ($grand_total <= 0 || count($products) === 0) {
        return ['success' => false, 'message' => 'Please add at least one product and a non-zero total.', 'sale_id' => null];
      }

      // Insert transaction
      $this->db->beginTransaction();

      // Accept an optional payment due date (Y-m-d). If sales table has the column, persist it.
      $payment_due_date_str = trim($post['payment_due_date'] ?? '');
      $payment_due_date = null;
      if ($payment_due_date_str !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $payment_due_date_str);
        if ($dt) {
          $payment_due_date = $dt->format('Y-m-d');
        } else {
          $ts = strtotime($payment_due_date_str);
          if ($ts !== false) $payment_due_date = date('Y-m-d', $ts);
        }
      }

      // Check if sales table has optional columns (payment_due_date, balance)
      $hasPaymentDueCol = false;
      $hasBalanceCol = false;
      try {
        $colChk = $this->db->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales' AND COLUMN_NAME IN ('payment_due_date','balance')");
        $colChk->execute();
        $colsFound = $colChk->fetchAll(PDO::FETCH_COLUMN);
        if (is_array($colsFound)) {
          $hasPaymentDueCol = in_array('payment_due_date', $colsFound);
          $hasBalanceCol = in_array('balance', $colsFound);
        }
      } catch (PDOException $e) {
        $hasPaymentDueCol = false;
        $hasBalanceCol = false;
      }

      // Build insert SQL dynamically including optional columns only when present
      $baseCols = ['customer_id','customer_name','phone_no','total_amount','discount','paid_amount','payment_method','grand_total','created_at'];
      $placeholdersParts = [':customer_id',':customer_name',':phone_no',':total_amount',':discount',':paid_amount',':payment_method',':grand_total','NOW()'];
      $params = [
        ':customer_id' => ($customer_id > 0 ? $customer_id : null),
        ':customer_name' => $customer_name,
        ':phone_no' => $phone,
        ':total_amount' => $subtotal,
        ':discount' => $discount,
        ':paid_amount' => $paid_amount,
        ':payment_method' => $payment_method,
        ':grand_total' => $grand_total
      ];

      // We intentionally do not persist `balance` column here. Balance is
      // derived (grand_total - paid_amount) and should not be required in DB.

      if ($hasPaymentDueCol) {
        // insert payment_due_date before created_at
        array_splice($baseCols, count($baseCols)-1, 0, 'payment_due_date');
        array_splice($placeholdersParts, count($placeholdersParts)-1, 0, ':payment_due_date');
        $params[':payment_due_date'] = ($payment_due_date !== null ? $payment_due_date : null);
      }

      $cols = implode(', ', $baseCols);
      $placeholders = implode(', ', $placeholdersParts);
      $sql = "INSERT INTO sales ({$cols}) VALUES ({$placeholders})";

      // DEBUG: log incoming post and insert details to help diagnose why
      // payment_due_date may not be saved. This is temporary and can be removed later.
      try {
        $logDir = __DIR__ . '/logs';
        if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
        $logFile = $logDir . '/payment_due_debug.log';
        $log = "\n---\nTimestamp: " . date('c') . "\nPOST payment_due_date raw: " . var_export($post['payment_due_date'] ?? null, true) . "\nNormalized payment_due_date: " . var_export($payment_due_date, true) . "\nHasPaymentDueCol: " . var_export($hasPaymentDueCol, true) . "\nSQL: {$sql}\nParams: " . var_export($params, true) . "\n";
        @file_put_contents($logFile, $log, FILE_APPEND | LOCK_EX);
      } catch (Exception $e) {
        // ignore logging errors
      }

      // Try executing the insert. If it fails due to a missing column (possible
      // if information_schema checks were unreliable), retry without
      // `payment_due_date` to remain compatible.
      try {
        $stmtSale = $this->db->prepare($sql);
        $stmtSale->execute($params);
      } catch (PDOException $e) {
        // If error indicates unknown column and we attempted to include
        // payment_due_date, try again without that column.
        $err = $e->getMessage();
        if (stripos($err, 'Unknown column') !== false && isset($params[':payment_due_date'])) {
          // remove payment_due_date from baseCols/placeholders/params and retry
          $idx = array_search('payment_due_date', $baseCols, true);
          if ($idx !== false) {
            array_splice($baseCols, $idx, 1);
            array_splice($placeholdersParts, $idx, 1);
            unset($params[':payment_due_date']);
            $cols = implode(', ', $baseCols);
            $placeholders = implode(', ', $placeholdersParts);
            $sql = "INSERT INTO sales ({$cols}) VALUES ({$placeholders})";
            $stmtSale = $this->db->prepare($sql);
            $stmtSale->execute($params);
          } else {
            throw $e; // rethrow if not handling
          }
        } else {
          throw $e; // rethrow other DB errors
        }
      }
      $sale_id = $this->db->lastInsertId();

      // Insert sale items and update stock
      $stmtItem = $this->db->prepare("\n                INSERT INTO sale_items (sale_id, product_id, product_name, brand, quantity, price, total_price)\n                VALUES (:sale_id, :product_id, :product_name, :brand, :quantity, :price, :total_price)\n            ");
      $stmtUpdate = $this->db->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id");

      foreach ($products as $row) {
        $pid = (isset($row['id']) && $row['id'] !== '') ? (int) $row['id'] : null;
        $pname = trim($row['product_name'] ?? '');
        $brand = trim($row['brand'] ?? '');
        $price = (float) ($row['price'] ?? 0);
        $qty = (int) ($row['quantity'] ?? 0);
        $total_price = round($price * $qty, 2);

        if ($pname === '' || $qty <= 0)
          continue;

        $stmtItem->execute([
          ':sale_id' => $sale_id,
          ':product_id' => $pid,
          ':product_name' => $pname,
          ':brand' => $brand,
          ':quantity' => $qty,
          ':price' => $price,
          ':total_price' => $total_price
        ]);

        // Capture the inserted sale_items id immediately
        $sale_item_id = (int) $this->db->lastInsertId();

        if ($pid) {
          $stmtUpdate->execute([':qty' => $qty, ':id' => $pid]);
        }

        // Save per-unit codes (if any) into `sale_item_codes` table.
        // Create table if it does not exist (safe to run every time).
        if (!empty($row['codes']) && is_array($row['codes']) && $sale_item_id > 0) {
          try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS sale_item_codes (
                  id INT AUTO_INCREMENT PRIMARY KEY,
                  sale_item_id INT NOT NULL,
                  sale_id INT NOT NULL,
                  product_id INT NULL,
                  code VARCHAR(255) NOT NULL,
                  INDEX(sale_item_id), INDEX(sale_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
          } catch (PDOException $e) {
            // ignore creation errors; continue without saving codes
          }
          $insertCodeStmt = $this->db->prepare("INSERT INTO sale_item_codes (sale_item_id, sale_id, product_id, code) VALUES (:sale_item_id, :sale_id, :product_id, :code)");
          if ($sale_item_id > 0) {
            $insertCodeStmt = $this->db->prepare("INSERT INTO sale_item_codes (sale_item_id, sale_id, product_id, code) VALUES (:sale_item_id, :sale_id, :product_id, :code)");
            foreach ($row['codes'] as $code) {
              $c = trim((string) $code);
              if ($c === '') continue;
              try {
                $insertCodeStmt->execute([
                  ':sale_item_id' => $sale_item_id,
                  ':sale_id' => $sale_id,
                  ':product_id' => $pid,
                  ':code' => $c
                ]);
              } catch (PDOException $e) {
                // skip problematic code entries
              }
            }
          }
        }
      }

      // Verify that at least one sale_items row was created for this sale
      $verifyStmt = $this->db->prepare("SELECT COUNT(*) FROM sale_items WHERE sale_id = :sale_id");
      $verifyStmt->execute([':sale_id' => $sale_id]);
      $itemsInserted = (int) $verifyStmt->fetchColumn();
      if ($itemsInserted === 0) {
        // No items were saved - rollback and return error for debugging
        $this->db->rollBack();
        return ['success' => false, 'message' => 'No sale items were inserted. Possible database schema mismatch or invalid data.', 'sale_id' => null];
      }

      // If scrape adjustment present, record into scraped_purchases and update scraped_products
      if (!empty($scrape_enabled) && $grand_scrape_total > 0) {
        try {
          $supplier_name = $customer_name ?: 'Scrape from Sale';
          // Insert into scraped_purchases. If the table has a `sale_id` column, include it in the INSERT
          $hasSaleId = false;
          try {
            $colChk = $this->db->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'scraped_purchases' AND COLUMN_NAME = 'sale_id' LIMIT 1");
            $colChk->execute();
            if ($colChk->fetch()) $hasSaleId = true;
          } catch (PDOException $e) {
            $hasSaleId = false;
          }

          if ($hasSaleId) {
            $stmtSP = $this->db->prepare("INSERT INTO scraped_purchases (sale_id, supplier_name, purchase_date, total_amount, created_at) VALUES (:sale_id, :supplier_name, NOW(), :total_amount, NOW())");
            $stmtSP->execute([':sale_id' => $sale_id, ':supplier_name' => $supplier_name, ':total_amount' => $grand_scrape_total]);
          } else {
            $stmtSP = $this->db->prepare("INSERT INTO scraped_purchases (supplier_name, purchase_date, total_amount, created_at) VALUES (:supplier_name, NOW(), :total_amount, NOW())");
            $stmtSP->execute([':supplier_name' => $supplier_name, ':total_amount' => $grand_scrape_total]);
          }
          $purchase_id = $this->db->lastInsertId();

          $stmtInsertItem = $this->db->prepare("INSERT INTO scraped_purchase_items (purchase_id, product_name, quantity, weight, price, total) VALUES (:purchase_id, :product_name, :quantity, :weight, :price, :total)");
          $stmtCheck = $this->db->prepare("SELECT id, stock, weight FROM scraped_products WHERE name = :name AND brand = :brand LIMIT 1");
          $stmtUpdate = $this->db->prepare("UPDATE scraped_products SET stock = :stock, weight = :weight WHERE id = :id");
          $stmtInsertSP = $this->db->prepare("INSERT INTO scraped_products (name, brand, stock, weight, cost_price) VALUES (:name, :brand, :stock, :weight, :cost_price)");

          foreach ($scrape_items as $srow) {
            $sname = trim($srow['product_name'] ?? '');
            if ($sname === '') continue;
            $sbrand = trim($srow['brand'] ?? '');
            $sqty = (int) ($srow['quantity'] ?? 0);
            $swt = (float) ($srow['weight'] ?? 0); // per-unit weight
            $sprice = (float) ($srow['price'] ?? 0);
            $stotal = round($sqty * $sprice, 2);

            // Save per-unit weight in purchase items (so it is not multiplied there)
            $stmtInsertItem->execute([
              ':purchase_id' => $purchase_id,
              ':product_name' => $sname,
              ':quantity' => $sqty,
              ':weight' => $swt,
              ':price' => $sprice,
              ':total' => $stotal
            ]);

            // Update or insert scraped_products
            try {
              $stmtCheck->execute([':name' => $sname, ':brand' => $sbrand]);
              $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);
              if ($existing) {
                $newStock = $existing['stock'] + $sqty;
                // Add total weight (per-unit * qty) to product's stored weight
                $newWeight = $existing['weight'] + ($swt * $sqty);
                $stmtUpdate->execute([':stock' => $newStock, ':weight' => $newWeight, ':id' => $existing['id']]);
              } else {
                // When inserting, store total weight = per-unit * qty
                $stmtInsertSP->execute([':name' => $sname, ':brand' => $sbrand, ':stock' => $sqty, ':weight' => ($swt * $sqty), ':cost_price' => $sprice]);
              }
            } catch (PDOException $e) {
              // ignore individual product failures
            }
          }
        } catch (Exception $e) {
          // swallow and continue; the main sale should not fail because of scrape recording
        }
      }

      // Ledger entries only for registered customers (customer_id > 0)
      if ($customer_id > 0) {
        // Sale debit (customer owes)
        $stmtLedger = $this->db->prepare("
                    INSERT INTO ledger (
                        account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at
                    ) VALUES (
                        :account_id, 'Customer', 'sale', :debit, 0, :description, :related_id, 'active', NOW()
                    )
                ");
        $stmtLedger->execute([
          ':account_id' => $customer_id,
          ':debit' => $grand_total,
          ':description' => "Sale #{$sale_id} to {$customer_name}",
          ':related_id' => $sale_id
        ]);

        // Payment credit (if any)
        if ($paid_amount > 0) {
          $stmtLedgerPay = $this->db->prepare("
                        INSERT INTO ledger (
                            account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at
                        ) VALUES (
                            :account_id, 'Customer', 'payment', 0, :credit, :description, :related_id, 'active', NOW()
                        )
                    ");
          $stmtLedgerPay->execute([
            ':account_id' => $customer_id,
            ':credit' => $paid_amount,
            ':description' => "Payment against Sale #{$sale_id}",
            ':related_id' => $sale_id
          ]);
        }
      }

      $this->db->commit();
      echo "<script>window.location.href='sale_print_format.php?id={$sale_id}';</script>";
      return true;
    } catch (Exception $e) {
      $this->db->rollBack();
      return ['success' => false, 'message' => 'Error: ' . $e->getMessage(), 'sale_id' => null];
    }
  }

  // Add a quotation: similar to add_sale but does NOT modify product stock or ledger.
  public function add_quotation(array $post)
  {
    try {
      $payment_method = trim($post['payment_method'] ?? 'Quotation');
      $customer_id = isset($post['customer_id']) ? (int) $post['customer_id'] : 0;
      $customer_name = trim($post['customer_name'] ?? 'Walk-in');
      $phone = trim($post['phone'] ?? '-');
      $discount_input = (float) ($post['discount'] ?? 0.0);
      $paid_input = (float) ($post['paid_amount'] ?? 0.0);
      $products = $post['products'] ?? [];

      // Compute subtotal
      $subtotal = 0.0;
      foreach ($products as $row) {
        $price = isset($row['price']) ? (float) $row['price'] : 0.0;
        $qty = isset($row['quantity']) ? (float) $row['quantity'] : 0.0;
        if ($qty <= 0 || $price < 0) continue;
        $subtotal += round($price * $qty, 2);
      }

      if ($discount_input < 0) $discount_input = 0;
      if ($discount_input > $subtotal) $discount_input = $subtotal;
      $discount = round($discount_input, 2);

      $grand_total = round($subtotal - $discount, 2);
      if ($grand_total < 0) $grand_total = 0;

      // For quotations we generally don't treat paid/balance but preserve posted values
      if ($customer_id === 0) {
        $paid_amount = $grand_total;
        $balance = 0.0;
      } else {
        $paid_amount = max(0.0, $paid_input);
        $balance = max(0.0, $grand_total - $paid_amount);
      }

      if ($grand_total <= 0 || count($products) === 0) {
        return ['success' => false, 'message' => 'Please add at least one product and a non-zero total.', 'quotation_id' => null];
      }

      $this->db->beginTransaction();

      // Insert into quotations table (create this table if not exists)
      $stmtQ = $this->db->prepare("INSERT INTO quotations (customer_id, customer_name, phone_no, total_amount, discount, paid_amount, balance, payment_method, grand_total, created_at) VALUES (:customer_id, :customer_name, :phone_no, :total_amount, :discount, :paid_amount, :balance, :payment_method, :grand_total, NOW())");
      $stmtQ->execute([
        ':customer_id' => ($customer_id > 0 ? $customer_id : null),
        ':customer_name' => $customer_name,
        ':phone_no' => $phone,
        ':total_amount' => $subtotal,
        ':discount' => $discount,
        ':paid_amount' => $paid_amount,
        ':balance' => $balance,
        ':payment_method' => $payment_method,
        ':grand_total' => $grand_total
      ]);
      $quote_id = $this->db->lastInsertId();

      $stmtItem = $this->db->prepare("INSERT INTO quotation_items (quotation_id, product_id, product_name, brand, quantity, price, total_price) VALUES (:quotation_id, :product_id, :product_name, :brand, :quantity, :price, :total_price)");

      foreach ($products as $row) {
        $pid = (isset($row['id']) && $row['id'] !== '') ? (int) $row['id'] : null;
        $pname = trim($row['product_name'] ?? '');
        $brand = trim($row['brand'] ?? '');
        $price = (float) ($row['price'] ?? 0);
        $qty = (int) ($row['quantity'] ?? 0);
        $total_price = round($price * $qty, 2);

        if ($pname === '' || $qty <= 0) continue;

        $stmtItem->execute([
          ':quotation_id' => $quote_id,
          ':product_id' => $pid,
          ':product_name' => $pname,
          ':brand' => $brand,
          ':quantity' => $qty,
          ':price' => $price,
          ':total_price' => $total_price
        ]);
      }

      $this->db->commit();
      // Redirect to quotation print page within the module
      echo "<script>window.location.href='quotation_print_format.php?id={$quote_id}';</script>";
      return true;
    } catch (Exception $e) {
      $this->db->rollBack();
      return ['success' => false, 'message' => 'Error: ' . $e->getMessage(), 'quotation_id' => null];
    }
  }

  public function fetch_product_for_sales()
  {
    try {
      $stmt = $this->db->prepare("SELECT `id`, `name`, `stock`,`brand`, `sell_price` FROM `products` WHERE `status` = 'Active' and `stock` > 0 ORDER BY `name` ASC");
      $stmt->execute();
      $i = 1;
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $safeJson = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
        $price = number_format((float) $row['sell_price'], 2, '.', '');
        echo "<tr>
                        <td class='text-center'>{$i}</td>
                        <td>" . htmlspecialchars($row['name']) . "</td>
                        <td>" . htmlspecialchars($row['brand']) . "</td>
                        <td class='text-center'>{$row['stock']}</td>
                        <td class='text-right'>{$price}</td>
                        <td class='text-center'>
                          <button type='button' class='btn btn-success btn-sm' onclick='addProductRowFromButton({$safeJson})'>Add</button>
                        </td>
                      </tr>";
        $i++;
      }
    } catch (PDOException $e) {
      // In production log error
    }
  }
  // Return ledger balance for a customer (float)
  public function get_customer_balance($customer_id)
  {
    $stmt = $this->db->prepare("SELECT (IFNULL(SUM(debit),0) - IFNULL(SUM(credit),0)) AS balance FROM ledger WHERE account_id = :cid AND account_type='Customer'");
    $stmt->execute([':cid' => $customer_id]);
    $bal = (float) $stmt->fetchColumn();
    return $bal;
  }

  // Return customer details (name, contact) for fill-in
  public function get_customer_info($customer_id)
  {
    $stmt = $this->db->prepare("SELECT id, name, contact_no FROM suppliers WHERE id = :id AND type='Customer' AND status='Active' LIMIT 1");
    $stmt->execute([':id' => $customer_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
  }
  public function fetch_sale_record_for_print($id)
  {
    // Fetch sale, customer, and items
    $stmt = $this->db->prepare("SELECT s.*, c.name AS supplier_name, c.contact_no AS supplier_contact, c.address AS supplier_address FROM sales s LEFT JOIN suppliers c ON s.customer_id = c.id WHERE s.id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
      echo "<div class='alert alert-danger'>Sale not found.</div>";
      return;
    }

    // Prepare display values: prefer supplier details when available, otherwise use recorded sale fields (useful for walk-ins)
    $display_customer_name = !empty($sale['supplier_name']) ? $sale['supplier_name'] : ($sale['customer_name'] ?? 'Walk-in');
    $display_contact_no = !empty($sale['supplier_contact']) ? $sale['supplier_contact'] : ($sale['phone_no'] ?? '');
    $display_address = !empty($sale['supplier_address']) ? $sale['supplier_address'] : ($sale['address'] ?? '');

    // Fetch sale items
    $stmt = $this->db->prepare("
        SELECT si.*, p.name AS product_name
        FROM sale_items si
        LEFT JOIN products p ON si.product_id = p.id
        WHERE si.sale_id = :id
    ");
    $stmt->execute([':id' => $id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // Fetch per-item codes (if any) from sale_item_codes table
    try {
      $codeStmt = $this->db->prepare("SELECT code FROM sale_item_codes WHERE sale_item_id = :siid ORDER BY id ASC");
      foreach ($items as &$it) {
        $it['codes'] = [];
        if (!empty($it['id'])) {
          $codeStmt->execute([':siid' => $it['id']]);
          $codes = $codeStmt->fetchAll(PDO::FETCH_COLUMN);
          if ($codes) $it['codes'] = array_values($codes);
        }
      }
      unset($it);
    } catch (PDOException $e) {
      // If table doesn't exist or error occurs, simply leave codes empty
    }
    // Calculate previous balance (fetch from ledger or set to 0 if not available)
    $previous_balance = 0;
    if ($sale['customer_id']) {
      $stmt = $this->db->prepare("SELECT SUM(debit-credit) as balance FROM ledger WHERE account_id = :cid AND account_type = 'Customer' AND related_id < :saleid");
      $stmt->execute([':cid' => $sale['customer_id'], ':saleid' => $id]);
      $previous_balance = $stmt->fetchColumn() ?: 0;
    }

    // Amounts
    $total_amount = $sale['grand_total'] + $sale['discount'];
    $discount = $sale['discount'];
    $paid_amount = $sale['paid_amount'];
    $final_amount = $total_amount + $previous_balance - $discount;

    // Date/time formatting
    $date = date('d M Y', strtotime($sale['sale_date']));
    $time = date('h:i:s A', strtotime($sale['sale_date']));

    // Amount in words (simple version, no intl)
    function numberToWords($num)
    {
      $ones = [
        '',
        'one',
        'two',
        'three',
        'four',
        'five',
        'six',
        'seven',
        'eight',
        'nine',
        'ten',
        'eleven',
        'twelve',
        'thirteen',
        'fourteen',
        'fifteen',
        'sixteen',
        'seventeen',
        'eighteen',
        'nineteen'
      ];
      $tens = [
        '',
        '',
        'twenty',
        'thirty',
        'forty',
        'fifty',
        'sixty',
        'seventy',
        'eighty',
        'ninety'
      ];
      if ($num < 20)
        return ucfirst($ones[$num]);
      if ($num < 100)
        return ucfirst($tens[intval($num / 10)] . ($num % 10 ? ' ' . $ones[$num % 10] : ''));
      if ($num < 1000)
        return ucfirst($ones[intval($num / 100)] . ' hundred' . ($num % 100 ? ' ' . numberToWords($num % 100) : ''));
      if ($num < 1000000)
        return ucfirst(numberToWords(intval($num / 1000)) . ' thousand' . ($num % 1000 ? ' ' . numberToWords($num % 1000) : ''));
      return $num; // fallback for very large numbers
    }
    $amount_in_words = numberToWords($final_amount);

    ?>
    <?php
    $settings = $this->get_business_settings();
    $business_name = $settings['business_name'] ?? '';
    $logo = $settings['logo'] ?? '';
    $address = $settings['address'] ?? '';
    $contact = $settings['contact_number'] ?? '';
    ?>
    <div class="header">
      <?php if (!empty($logo)): ?>
        <img src="../../assets/img/<?= htmlspecialchars($logo) ?>" alt="Logo">
      <?php endif; ?>
      <h2><?= htmlspecialchars($business_name) ?></h2>
      <p>Address : <?= htmlspecialchars($address) ?></p>
      <p>contact : <?= htmlspecialchars($contact) ?></p>
    </div>

    <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
      <div>
        <strong>INVOICE TO :</strong><br>
        <?php
        // If supplier data exists, show supplier. Otherwise treat as walk-in and show stored walk-in name and contact
        if (!empty($sale['supplier_name'])) {
          // Registered customer / supplier
          echo htmlspecialchars($sale['supplier_name']) . "<br>";
          if (!empty($sale['supplier_contact']))
            echo htmlspecialchars($sale['supplier_contact']) . "<br>";
          if (!empty($sale['supplier_address']))
            echo htmlspecialchars($sale['supplier_address']);
        } else {
          // Walk-in label
          echo 'Walk-in' . "<br>";
          // Show stored sales.customer_name if provided (and not the literal default 'Walk-in')
          if (!empty($display_customer_name) && strcasecmp(trim($display_customer_name), 'Walk-in') !== 0) {
            echo htmlspecialchars($display_customer_name) . "<br>";
          }
          // Show phone/address from the sale record if present
          if (!empty($display_contact_no))
            echo htmlspecialchars($display_contact_no) . "<br>";
          if (!empty($display_address))
            echo htmlspecialchars($display_address);
        }
        ?>
      </div>
      <div>
        <strong>PAYMENT</strong><br>
        Method : <?= htmlspecialchars($sale['payment_method'] ?? 'cash') ?><br>
        bank : <?= htmlspecialchars($sale['bank'] ?? '') ?><br>
        Transaction No. : <?= htmlspecialchars($sale['transaction_no'] ?? '') ?>
      </div>
      <div>
        <strong>INVNO# Inv-<?= $sale['id'] ?></strong><br>
        <?= $time ?>     <?= $date ?>
      </div>
    </div>


    <?php
    // Fetch scrape adjustment items for this sale (preferred via scraped_purchases.sale_id)
    $scrapeItems = [];
    try {
      $spStmt = $this->db->prepare("SELECT pi.* FROM scraped_purchase_items pi JOIN scraped_purchases p ON pi.purchase_id = p.id WHERE p.sale_id = :sale_id");
      $spStmt->execute([':sale_id' => $sale['id']]);
      $scrapeItems = $spStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
      $scrapeItems = [];
    }

    // Fallback: try to locate scrape purchase near sale time or by supplier name
    if (empty($scrapeItems)) {
      try {
        $created = $sale['created_at'] ?? $sale['sale_date'] ?? null;
        if ($created) {
          $fallbackStmt = $this->db->prepare("SELECT pi.* FROM scraped_purchase_items pi JOIN scraped_purchases p ON pi.purchase_id = p.id WHERE p.created_at BETWEEN DATE_SUB(:created, INTERVAL 2 MINUTE) AND DATE_ADD(:created, INTERVAL 2 MINUTE) AND (p.supplier_name = :sname OR p.supplier_name LIKE '%Scrape%')");
          $fallbackStmt->execute([':created' => $created, ':sname' => $display_customer_name]);
          $scrapeItems = $fallbackStmt->fetchAll(PDO::FETCH_ASSOC);
        }
      } catch (PDOException $e) {
        $scrapeItems = [];
      }
    }

    // Compute aggregated scrape totals (sum of item totals and total weight = sum(quantity * per-unit-weight))
    $scrapeGrandTotal = 0.0;
    $scrapeWeightTotal = 0.0;
    if (!empty($scrapeItems)) {
      foreach ($scrapeItems as $si) {
        $scrapeGrandTotal += (float) ($si['total'] ?? 0);
        $qty = (float) ($si['quantity'] ?? 0);
        // define weight safely (not shown on bill). default to 0 if missing.
        $wt = isset($si['weight']) ? (float) $si['weight'] : 0.0;
        $scrapeWeightTotal += $qty * $wt;
      }
    }

    ?>
    <table>
      <thead>
        <tr>
          <th>Sno</th>
          <th>Description</th>
          <th>Codes</th>
          <th>Qty</th>
          <th>Unit price</th>
          <th>scrape adj</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $sno = 1;
        $firstRow = true;
        foreach ($items as $item):
          ?>
          <tr>
            <td><?= $sno ?></td>
            <?php $sno++; ?>
            <td>
              <?php
              $nameBrand = htmlspecialchars($item['product_name']) . '  ' . htmlspecialchars($item['brand']);
              if (isset($item['product_id']) && $item['product_id'] !== null && $item['product_id'] !== '') {
                echo $nameBrand . '  ( P-' . htmlspecialchars($item['product_id']) . ')';
              } else {
                echo $nameBrand;
              }
              // Show warranty below product name if available
              if (!empty($item['product_id'])) {
                // Fetch warranty from products table
                $warrantyStmt = $this->db->prepare("SELECT warranty FROM products WHERE id = ? LIMIT 1");
                $warrantyStmt->execute([$item['product_id']]);
                $warranty = $warrantyStmt->fetchColumn();
                if ($warranty) {
                  echo '<br><span style="font-size:11px;color:#555;">Warranty: ' . htmlspecialchars($warranty) . '</span>';
                }
                
              }
              ?>
            </td>
            <td>
              <?php
              if (!empty($item['codes']) && is_array($item['codes'])) {
                $safeCodes = array_map(function($c){ return htmlspecialchars($c); }, $item['codes']);
                echo implode('<br>', $safeCodes);
              } else {
                echo '';
              }
              ?>
            </td>
            <td><?= $item['quantity'] ?></td>
            <td><?= number_format($item['price'], 0) ?></td>
            <td>
              <?php if ($firstRow && $scrapeGrandTotal > 0): ?>
                <?= number_format($scrapeGrandTotal, 2) ?><br>
              <?php else: ?>
                &nbsp;
              <?php endif; ?>
            </td>
            <td><?= number_format($item['total_price'], 0) ?></td>
          </tr>
        <?php $firstRow = false; endforeach; ?>
      </tbody>
    </table>

    <table class="summary" align="right">
      <tr>
        <td>Total Amount</td>
        <td><?= number_format($total_amount, 0) ?></td>
      </tr>
      <tr>
        <td>Previous Balance</td>
        <td><?= number_format($previous_balance, 0) ?></td>
      </tr>
      <tr>
        <td>Discount</td>
        <td><?= number_format($discount, 0) ?></td>
      </tr>
      <tr>
        <td>Paid Amount</td>
        <td><?= number_format($paid_amount, 0) ?></td>
      </tr>
      <tr>
        <td>Final Amount</td>
        <td><?= number_format($final_amount, 0) ?></td>
      </tr>
    </table>

    <!-- Amount in words right after summary table -->
    <div style="display:flex; justify-content:flex-end; margin-top:140px; margin-right:20px; font-weight:bold;">
      <?= $amount_in_words ?> only
    </div>


    <div class="footer" style="display:flex; justify-content:space-between; margin-top:10px;">
      <div>
        <span>Stamp & Signature</span>
        <div style="margin-top:6px; font-weight:bold; font-size:14px">نوٹ: وارنٹی کمپنی کی پالیسی کے مطابق ہوگی، کمپنی سے ریجکٹ ہونے پر ہماری کوئی ذمہ داری نہیں ہوگی، ڈسچارج بیٹری اور کلیم میں ملنے والی بیٹری کی تیزاب/چارجنگ کے چارجز گاہک کو ادا کرنے ہوں گے۔</div>
      </div>
      <span>Thank You</span>
    </div>
    <!-- Non-printable Back & Print Buttons -->
    <div style="margin-top:30px; display:flex; gap:8px;">
      <button onclick="window.history.back();"
        style="padding:8px 24px; font-size:16px; background:#007bff; color:#fff; border:none; border-radius:4px; cursor:pointer;"
        class="no-print">
        Back
      </button>
      <button onclick="window.print();"
        style="padding:8px 24px; font-size:16px; background:#28a745; color:#fff; border:none; border-radius:4px; cursor:pointer;"
        class="no-print">
        Print
      </button>
    </div>
    <style>
      @media print {
        .no-print {
          display: none !important;
        }
      }
    </style>
    <?php
  }

  // Fetch and render a quotation print (mirror of sale print, but for quotations)
  public function fetch_quotation_record_for_print($id)
  {
    // Fetch quotation, customer, and items
    $stmt = $this->db->prepare("SELECT q.*, c.name AS supplier_name, c.contact_no AS supplier_contact, c.address AS supplier_address FROM quotations q LEFT JOIN suppliers c ON q.customer_id = c.id WHERE q.id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $quote = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$quote) {
      echo "<div class='alert alert-danger'>Quotation not found.</div>";
      return;
    }

    // Prepare display values
    $display_customer_name = !empty($quote['supplier_name']) ? $quote['supplier_name'] : ($quote['customer_name'] ?? 'Walk-in');
    $display_contact_no = !empty($quote['supplier_contact']) ? $quote['supplier_contact'] : ($quote['phone_no'] ?? '');
    $display_address = !empty($quote['supplier_address']) ? $quote['supplier_address'] : ($quote['address'] ?? '');

    $stmt = $this->db->prepare("SELECT qi.*, p.name AS product_name FROM quotation_items qi LEFT JOIN products p ON qi.product_id = p.id WHERE qi.quotation_id = :id");
    $stmt->execute([':id' => $id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Totals
    $total_amount = (float) ($quote['total_amount'] ?? 0);
    $previous_balance = 0; // quotations don't use previous ledger by default
    $discount = (float) ($quote['discount'] ?? 0);
    $paid_amount = (float) ($quote['paid_amount'] ?? 0);
    $final_amount = (float) ($quote['grand_total'] ?? 0);

    // Load settings (logo, business name) if available — fail gracefully if table absent
    $settings = $this->get_business_settings();
    $business_name = $settings['business_name'];
    $logo = $settings['logo'];
    $address = $settings['address'] ?? '';
    $contact = $settings['contact_number'] ?? '';
    // Amount in words helper (reuse existing helper if available)
    $amount_in_words = '';
    if (function_exists('num_to_words')) {
      $amount_in_words = num_to_words($final_amount);
    }

    $time = date('H:i:s', strtotime($quote['created_at']));
    $date = date('d-m-Y', strtotime($quote['created_at']));

    ?>
    <div class="header">
      <?php if (!empty($logo)): ?>
        <img src="../../assets/img/<?= htmlspecialchars($logo) ?>" alt="Logo">
      <?php endif; ?>
      <h2><?= htmlspecialchars($business_name) ?></h2>
      <p><?= htmlspecialchars($address)  ?></p>
      <p>CONTACT NO <?= htmlspecialchars($contact) ?></p>
    </div>

    <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
      <div>
        <strong>QUOTATION TO :</strong><br>
        <?php
        if (!empty($quote['supplier_name'])) {
          echo htmlspecialchars($quote['supplier_name']) . "<br>";
          if (!empty($quote['supplier_contact'])) echo htmlspecialchars($quote['supplier_contact']) . "<br>";
          if (!empty($quote['supplier_address'])) echo htmlspecialchars($quote['supplier_address']);
        } else {
          echo 'Walk-in' . "<br>";
          if (!empty($display_customer_name) && strcasecmp(trim($display_customer_name), 'Walk-in') !== 0) echo htmlspecialchars($display_customer_name) . "<br>";
          if (!empty($display_contact_no)) echo htmlspecialchars($display_contact_no) . "<br>";
          if (!empty($display_address)) echo htmlspecialchars($display_address);
        }
        ?>
      </div>
      <div>
        <strong>PAYMENT</strong><br>
        Method : <?= htmlspecialchars($quote['payment_method'] ?? 'Quotation') ?><br>
      </div>
      <div>
        <strong>QUOTE# Q-<?= $quote['id'] ?></strong><br>
        <?= $time ?> &nbsp; <?= $date ?>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th>Sno</th>
          <th>Description</th>
          <th>Qty</th>
          <th>Unit price</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $sno = 1;
        foreach ($items as $item):
          ?>
          <tr>
            <td><?= $sno++ ?></td>
            <td><?= htmlspecialchars($item['product_name']) . ' ' . htmlspecialchars($item['brand']) ?><?php if (!empty($item['product_id'])) echo ' (P-' . htmlspecialchars($item['product_id']) . ')'; ?></td>
            <td><?= $item['quantity'] ?></td>
            <td><?= number_format($item['price'], 0) ?></td>
            <td><?= number_format($item['total_price'], 0) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <table class="summary" align="right">
      <tr>
        <td>Total Amount</td>
        <td><?= number_format($total_amount, 0) ?></td>
      </tr>
      <tr>
        <td>Discount</td>
        <td><?= number_format($discount, 0) ?></td>
      </tr>
      <tr>
        <td>Final Amount</td>
        <td><?= number_format($final_amount, 0) ?></td>
      </tr>
    </table>

    <div style="display:flex; justify-content:flex-end; margin-top:140px; margin-right:20px; font-weight:bold;">
      <?= $amount_in_words ?> only
    </div>

    <div class="footer" style="display:flex; justify-content:space-between; margin-top:10px;">
      <div>
        <span>Stamp & Signature</span>
        <div style="margin-top:6px; font-weight:bold;">نوٹ: وارنٹی کمپنی کی پالیسی کے مطابق ہوگی، کمپنی سے ریجکٹ ہونے پر ہماری کوئی ذمہ داری نہیں ہوگی، ڈسچارج بیٹری اور کلیم میں ملنے والی بیٹری کی تیزاب/چارجنگ کے چارجز گاہک کو ادا کرنے ہوں گے۔</div>
      </div>
      <span>Thank You</span>
    </div>
    <div style="margin-top:30px; display:flex; gap:8px;">
      <button onclick="window.history.back();" class="no-print" style="padding:8px 24px; font-size:16px; background:#007bff; color:#fff; border:none; border-radius:4px; cursor:pointer;">← Back</button>
      <button onclick="window.print();" class="no-print" style="padding:8px 24px; font-size:16px; background:#28a745; color:#fff; border:none; border-radius:4px; cursor:pointer;">Print</button>
    </div>
    <style>@media print { .no-print { display: none !important; } }</style>
    <?php
  }

  // --- main method that handles both form + edit sale ---
  public function edit_sale_page($sale_id)
  {
    // 1. Fetch sale and customer info
    $stmt = $this->db->prepare("
        SELECT s.*, c.name AS customer_name
        FROM sales s
        LEFT JOIN suppliers c ON s.customer_id = c.id
        WHERE s.id = :id
        LIMIT 1
    ");
    $stmt->execute([":id" => $sale_id]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
      echo "<div class='alert alert-danger'>Sale not found</div>";
      return;
    }

    // 2. If POST, update sale (no discount update)
    if (isset($_POST['btnsubmit'])) {
      $paid_amount = isset($_POST['paid_amount']) ? (float) $_POST['paid_amount'] : 0;
      $new_paid = (float)($sale['paid_amount'] ?? 0) + $paid_amount;
      $new_balance = (float)($sale['grand_total'] ?? 0) - $new_paid;

      try {
        $this->db->beginTransaction();

        // Update sales table: only update paid_amount. We do not persist balance
        // as it is derived (grand_total - paid_amount).
        $stmt = $this->db->prepare("UPDATE sales SET paid_amount = :paid_amount WHERE id = :id");
        $stmt->execute([
          ":paid_amount" => $new_paid,
          ":id" => $sale_id
        ]);

        // Insert payment in ledger if paid_amount > 0 and customer is registered
        if ($paid_amount > 0 && $sale['customer_id'] > 0) {
          $stmtLedger = $this->db->prepare("
                    INSERT INTO ledger (
                        account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at
                    ) VALUES (
                        :account_id, 'Customer', 'payment', 0, :credit, :description, :related_id, 'active', NOW()
                    )
                ");
          $stmtLedger->execute([
            ":account_id" => $sale['customer_id'],
            ":credit" => $paid_amount,
            ":description" => "Payment against Sale #{$sale_id}",
            ":related_id" => $sale_id
          ]);
        }

        $this->db->commit();
        echo "<script>alert('Sale updated successfully'); window.location.assign('sale_print_format.php?id={$sale_id}');</script>";
      } catch (PDOException $e) {
        $this->db->rollBack();
        echo "<div class='alert alert-danger'>Error updating sale: " . $e->getMessage() . "</div>";
      }
    }

    // 3. Render form (no discount field)
    ?>
    <form method="POST">
      <div class="form-group">
        <label>Customer</label>
        <input type="text" readonly value="<?= htmlspecialchars($sale['customer_name'] ?? $sale['customer_name']) ?>"
          class="form-control">
      </div>
      <div class="form-group">
        <label>Sale Date</label>
        <input type="text" readonly value="<?= htmlspecialchars($sale['sale_date']) ?>" class="form-control">
      </div>
      <div class="form-group">
        <label>Grand Total</label>
        <input type="text" readonly value="<?= number_format((float)($sale['grand_total'] ?? 0), 2) ?>" class="form-control">
      </div>
      <div class="form-group">
        <label>Paid Amount</label>
        <input type="text" readonly value="<?= number_format((float)($sale['paid_amount'] ?? 0), 2) ?>" class="form-control">
      </div>
      <div class="form-group">
        <label>Balance</label>
        <input type="text" readonly value="<?= number_format((float)(($sale['grand_total'] ?? 0) - ($sale['paid_amount'] ?? 0)), 2) ?>" class="form-control">
      </div>
      <div class="form-group">
        <label>Add Payment</label>
        <input type="number" step="0.01" name="paid_amount" class="form-control" placeholder="Enter payment to add">
      </div>
      <input name="btnsubmit" type="submit" class="btn btn-primary" value="Update Sale">
      <button class="btn btn-info" onclick="history.back()">Back</button>
    </form>
    <?php
  }
  function display_sale()
  {
    try {
      // Fetch sale info
      $stmt = $this->db->prepare("SELECT * FROM `sales`");
      $stmt->execute();
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        ?>
        <tr>
          <td>Inv-<?php print ($row['id']) ?></td>
          <td><?php print ($row['customer_name']) ?></td>
          <td><?php print ($row['phone_no']) ?></td>
          <td><?php print ($row['sale_date']) ?></td>
          <td><?php print ($row['payment_method']) ?></td>
          <td><?php echo number_format((float)($row['grand_total'] ?? 0), 2); ?></td>
          <td><?php echo number_format((float)($row['paid_amount'] ?? 0), 2); ?></td>
          <td><?php echo number_format((float)(($row['grand_total'] ?? 0) - ($row['paid_amount'] ?? 0)), 2); ?></td>
          <td><span class="badge badge-<?php if (floatval((($row['grand_total'] ?? 0) - ($row['paid_amount'] ?? 0))) == 0) {
            echo "success";
          } else {
            echo "danger";
          } ?>"><?php if (((($row['grand_total'] ?? 0) - ($row['paid_amount'] ?? 0)) == 0)) {
             echo "Paid";
           } else {
             echo "Unpaid";
           } ?></span>
          </td>
          <td class="text-center">
            <div class="d-flex justify-content-center gap-2">
              <a href="../sale/sale_print_format.php?id=<?php echo $row['id']; ?>" class="btn btn-info btn-sm">Details</a>

              <?php if (($row['grand_total'] - $row['paid_amount'] ?? 0) != 0) { ?>
                <a href="../sale/edit_sale.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">Update</a>
              <?php } ?>
            </div>
          </td>

        </tr>
        <?php
      }
    } catch (Exception $e) {
      echo "Error displaying sales: " . $e->getMessage();
    }
  }
  function count_sales_today()
  {
    try {
      $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM `sales` WHERE `sale_date` >= NOW() - INTERVAL 1 DAY");
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      $total = $row['total'];
      ?>
      <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row">
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15"> Today's Sales</h5>
                    <h2 class="mb-3 font-18"><?php echo $total; ?></h2>
                    <p class="mb-0"><span class="col-orange">Last 24 Hours</span></p>
                  </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                  <div class="banner-img">
                    <img src="../../assets/img/banner/3.png" alt="">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
    } catch (Exception $e) {
      echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
    }
  }
  function count_monthly_sales()
  {
    try {
      $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM `sales` WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())");
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      $total = $row['total'];
      ?>
      <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row">
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15">This Month's Sales</h5>
                    <h2 class="mb-3 font-18"><?php echo $total; ?></h2>
                    <p class="mb-0"><span class="col-orange">Updated</span></p>
                  </div>
                </div>
                <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                  <div class="banner-img">
                    <img src="../../assets/img/banner/2.png" alt="">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
    } catch (Exception $e) {
      echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
    }
  }
  function count_monthly_sales_graph()
  {
    try {
      $monthlySales = array_fill(1, 12, 0); // Jan to Dec = 0

      $stmt = $this->db->prepare("
            SELECT MONTH(sale_date) as month, COUNT(*) AS total
            FROM sales
            WHERE YEAR(sale_date) = YEAR(CURDATE())
            GROUP BY MONTH(sale_date)
        ");
      $stmt->execute();

      $totalSales = 0;

      // First pass: build month => count map, and total count
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $month = (int) $row['month'];
        $count = (int) $row['total'];
        $monthlySales[$month] = $count;
        $totalSales += $count;
      }

      // Convert to percentages
      foreach ($monthlySales as $month => $count) {
        $monthlySales[$month] = $totalSales > 0 ? round(($count / $totalSales) * 100, 1) : 0;
      }

      echo json_encode(array_values($monthlySales)); // Indexed 0â€“11 (Janâ€“Dec)
    } catch (Exception $e) {
      echo json_encode([]);
    }
  }
  // return CRUD................................
  function add_return($INV_id, $P_id, $price, $quantity, $total_amount, $reason)
  {
    try {
      $this->db->beginTransaction(); // ðŸ” Start transaction

      // Step 1: Validate against sold quantity and compute server-side returned total
      $stmtCheck = $this->db->prepare("SELECT id, quantity, price FROM sale_items WHERE sale_id = :sale_id AND product_id = :product_id LIMIT 1");
      $stmtCheck->bindParam(":sale_id", $INV_id);
      $stmtCheck->bindParam(":product_id", $P_id);
      $stmtCheck->execute();
      $saleItem = $stmtCheck->fetch(PDO::FETCH_ASSOC);

      if (!$saleItem) {
        // No such product in the sale
        $this->db->rollBack();
        echo "Return failed: Product not found in the specified invoice.";
        return false;
      }

      $soldQty = (int) $saleItem['quantity'];
      $unitPrice = (float) $saleItem['price'];

      // If requested return quantity is greater than sold, reject and rollback
      if ((int) $quantity > $soldQty) {
        $this->db->rollBack();
        echo "Return failed: Return quantity ({$quantity}) exceeds sold quantity ({$soldQty}).";
        return false;
      }

      // Compute server-side total amount for returned items
      $computed_total = $unitPrice * (int) $quantity;

      // Step 1b: Insert into returns using computed total and canonical price
      $stmt = $this->db->prepare('INSERT INTO `returns`(`product_id`, `sales_id`, `quantity`, `price`, `total_amount`, `reason`)
                VALUES (:product_id, :sales_id, :quantity, :price, :total_amount, :reason)');
      $stmt->bindParam(":product_id", $P_id);
      $stmt->bindParam(":sales_id", $INV_id);
      $stmt->bindParam(":quantity", $quantity);
      $stmt->bindParam(":price", $unitPrice);
      $stmt->bindParam(":total_amount", $computed_total);
      $stmt->bindParam(":reason", $reason);
      $stmt->execute();

      // Step 2: If reason is COM / Change of Mind, update stock and sale data
      if (strtolower(trim($reason)) === 'com' || strtolower(trim($reason)) === 'change of mind') {

        // 2.1 Update product stock (restock returned items)
        $updateStock = $this->db->prepare("UPDATE products SET stock = stock + :quantity WHERE id = :product_id");
        $updateStock->bindParam(":quantity", $quantity);
        $updateStock->bindParam(":product_id", $P_id);
        $updateStock->execute();

        // 2.2 Update sale_items quantity and total_price
        $stmtItem = $this->db->prepare("SELECT id, quantity, price FROM sale_items WHERE sale_id = :sale_id AND product_id = :product_id");
        $stmtItem->bindParam(":sale_id", $INV_id);
        $stmtItem->bindParam(":product_id", $P_id);
        $stmtItem->execute();
        $item = $stmtItem->fetch(PDO::FETCH_ASSOC);

        if ($item) {
          $newQty = $item['quantity'] - $quantity;
          if ($newQty < 0)
            $newQty = 0;

          $newTotal = $newQty * $item['price'];

          if ($newQty == 0) {
            // remove the line from sale_items when qty becomes 0
            $deleteItem = $this->db->prepare("DELETE FROM sale_items WHERE id = :id");
            $deleteItem->bindParam(':id', $item['id']);
            $deleteItem->execute();
          } else {
            $updateItem = $this->db->prepare("UPDATE sale_items SET quantity = :newQty, total_price = :newTotal WHERE id = :id");
            $updateItem->bindParam(":newQty", $newQty);
            $updateItem->bindParam(":newTotal", $newTotal);
            $updateItem->bindParam(":id", $item['id']);
            $updateItem->execute();
          }
        }

        // 2.3 Update sales table grand_total (subtract the returned computed_total)
        $updateSale = $this->db->prepare("UPDATE sales SET grand_total = grand_total - :total_amount WHERE id = :sales_id");
        $updateSale->bindParam(":total_amount", $computed_total);
        $updateSale->bindParam(":sales_id", $INV_id);
        $updateSale->execute();

        // 2.4 Recalculate and update balance and paid_amount (refund if applicable)
        $stmtSale = $this->db->prepare("SELECT grand_total, paid_amount, customer_id FROM sales WHERE id = :id LIMIT 1");
        $stmtSale->bindParam(":id", $INV_id);
        $stmtSale->execute();
        $saleRow = $stmtSale->fetch(PDO::FETCH_ASSOC);
        if ($saleRow) {
          $currentPaid = (float) $saleRow['paid_amount'];
          // Refund only up to what was paid
          $refundAmount = min((float) $computed_total, $currentPaid);
          $newPaid = $currentPaid - $refundAmount;

          // Update paid_amount if any refund
          if ($refundAmount > 0) {
            $updPaid = $this->db->prepare("UPDATE sales SET paid_amount = :paid WHERE id = :id");
            $updPaid->bindParam(":paid", $newPaid);
            $updPaid->bindParam(":id", $INV_id);
            $updPaid->execute();

            // For registered customer, record refund (ledger reversal)
            $customerId = isset($saleRow['customer_id']) ? (int) $saleRow['customer_id'] : 0;
            if ($customerId > 0 && $refundAmount > 0) {
              $stmtLedgerRefund = $this->db->prepare("INSERT INTO ledger (account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at) VALUES (:account_id, 'Customer', 'refund', :debit, 0, :description, :related_id, 'active', NOW())");
              $desc = "Refund against Return on Sale #{$INV_id}";
              $stmtLedgerRefund->bindParam(':account_id', $customerId);
              $stmtLedgerRefund->bindParam(':debit', $refundAmount);
              $stmtLedgerRefund->bindParam(':description', $desc);
              $stmtLedgerRefund->bindParam(':related_id', $INV_id);
              $stmtLedgerRefund->execute();
            }
          }

          // Now recompute balance using possibly-updated paid_amount
          $stmtBal = $this->db->prepare("SELECT grand_total, paid_amount FROM sales WHERE id = :id LIMIT 1");
          $stmtBal->bindParam(":id", $INV_id);
          $stmtBal->execute();
          $rowBal = $stmtBal->fetch(PDO::FETCH_ASSOC);
          $newBalance = (float) $rowBal['grand_total'] - (float) $rowBal['paid_amount'];
          // allow negative balance if desired, otherwise clamp
          if ($newBalance < 0)
            $newBalance = 0;
          // Only attempt to update `balance` column if it exists in the sales table
          try {
            $colChk = $this->db->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sales' AND COLUMN_NAME = 'balance' LIMIT 1");
            $colChk->execute();
            if ($colChk->fetch()) {
              $updBal = $this->db->prepare("UPDATE sales SET balance = :balance WHERE id = :id");
              $updBal->bindParam(":balance", $newBalance);
              $updBal->bindParam(":id", $INV_id);
              $updBal->execute();
            }
          } catch (PDOException $e) {
            // If column doesn't exist or check fails, skip updating balance to avoid errors
          }
        }
      }

      $this->db->commit(); // âœ… Commit transaction
      return true;

    } catch (Exception $e) {
      $this->db->rollBack(); // âŒ Rollback on failure
      echo "Return Insert Failed: " . $e->getMessage();
      return false;
    }
  }

  function display_returns()
  {
    try {
      $stmt = $this->db->prepare("SELECT * FROM `returns`");
      $stmt->execute();
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { ?>
        <tr>
          <td>Ret-<?php print ($row['id']) ?></td>
          <td><?php print ($row['sales_id']) ?></td>
          <td><?php print ($row['product_id']) ?></td>
          <td><?php print ($row['price']) ?></td>
          <td><?php print ($row['quantity']) ?></td>
          <td><?php print ($row['total_amount']) ?></td>
          <td>
            <?php if ($row['reason'] == "COM") {
              print ("Change of Mind");
            } elseif ($row['reason'] == "DP") {
              print ("Defaulted Peice");
            } ?>
          </td>
          <td><?php print ($row['return_date']) ?></td>
        </tr>
        <?php
      }
    } catch (Exception $e) {

    }
  }
  function count_monthly_returns_graph()
  {
    try {
      $monthlyReturns = array_fill(1, 12, 0); // Jan to Dec = 0

      // âœ… Corrected date column: use return_date for WHERE and GROUP BY
      $stmt = $this->db->prepare("SELECT MONTH(return_date) as month, COUNT(*) AS total 
                                    FROM returns 
                                    WHERE YEAR(return_date) = YEAR(CURDATE()) 
                                    GROUP BY MONTH(return_date)");
      $stmt->execute();

      $totalReturns = 0;

      // First pass: collect count per month and total count
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $month = (int) $row['month'];
        $count = (int) $row['total'];
        $monthlyReturns[$month] = $count;
        $totalReturns += $count;
      }

      // Second pass: convert to percentage
      foreach ($monthlyReturns as $month => $count) {
        $monthlyReturns[$month] = $totalReturns > 0 ? round(($count / $totalReturns) * 100, 1) : 0;
      }

      echo json_encode(array_values($monthlyReturns)); // returns 12 values (Janâ€“Dec)
    } catch (Exception $e) {
      echo json_encode([]);
    }
  }
  public function getCurrentMonthRevenue()
  {
    $sql = "
        SELECT SUM(grand_total) AS total
        FROM sales
        WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute();
    $total = $stmt->fetchColumn();

    // Format in Indian number system and keep decimals
    if ($total > 0) {
      $parts = explode('.', number_format((float) $total, 2, '.', '')); // separate decimal
      $integer = $parts[0];
      $decimal = isset($parts[1]) ? '.' . $parts[1] : '';

      // Indian comma formatting for integer part
      $lastThree = substr($integer, -3);
      $restUnits = substr($integer, 0, -3);
      if ($restUnits != '') {
        $lastThree = ',' . $lastThree;
      }
      $restUnits = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $restUnits);
      $formattedTotal = $restUnits . $lastThree . $decimal;
    } else {
      $formattedTotal = '0.00';
    }
    ?>
    <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
      <div class="card">
        <div class="card-statistic-4">
          <div class="align-items-center justify-content-between">
            <div class="row">
              <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                <div class="card-content">
                  <h5 class="font-15">Revenue</h5>
                  <h2 class="mb-3 font-18">Rs. <?= $formattedTotal ?></h2>
                  <p class="mb-0"><span class="col-green">Updated</span></p>
                </div>
              </div>
              <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                <div class="banner-img">
                  <img src="../../assets/img/banner/4.png" alt="">
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php
  }


  public function getCurrentMonthExpences()
  {
    $sql = "
        SELECT SUM(grand_total) AS total
        FROM sales
        WHERE MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())
    ";
    $stmt = $this->db->prepare($sql);
    $stmt->execute();
    $total = $stmt->fetchColumn();
    ?>
    <div class="col-xl-3 col-lg-6 col-md-6 col-sm-6 col-xs-12">
      <div class="card">
        <div class="card-statistic-4">
          <div class="align-items-center justify-content-between">
            <div class="row ">
              <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pr-0 pt-3">
                <div class="card-content">
                  <h5 class="font-15">Revenue</h5>
                  <h2 class="mb-3 font-18">Rs. <?php echo $total ?></h2>
                  <p class="mb-0"><span class="col-green">Updated</span></p>
                </div>
              </div>
              <div class="col-lg-6 col-md-6 col-sm-6 col-xs-6 pl-0">
                <div class="banner-img">
                  <img src="../../assets/img/banner/4.png" alt="">
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php

  }
  // Ledgre Managment Start here XxxxxxxxxxXXXXXXXXXXXXXXXX-----------------XXXXXXXXXXXXXXXxxxxxxxxxxXXXXXXXXXXXX

  // Supplier Ledger Managment Start
  function add_supplier_ledger($supplier_id, $transaction_type, $debit, $credit, $description, $related_id = null)
  {
    try {
      $stmt = $this->db->prepare("INSERT INTO ledger 
            (account_id, account_type, transaction_type, debit, credit, description, related_id) 
            VALUES (:account_id, 'supplier', :transaction_type, :debit, :credit, :description, :related_id)");

      $stmt->bindParam(":account_id", $supplier_id);
      $stmt->bindParam(":transaction_type", $transaction_type);
      $stmt->bindParam(":debit", $debit);
      $stmt->bindParam(":credit", $credit);
      $stmt->bindParam(":description", $description);
      $stmt->bindParam(":related_id", $related_id);

      $stmt->execute();
    } catch (PDOException $e) {
      echo "Error Ledger: " . $e->getMessage();
    }
  }
  // getting ledgre for Accounts display 
  public function get_supplier_ledger($supplier_id, $start_date = null, $end_date = null, $transaction_type = '', $related_id = '')
  {
    $query = "SELECT * FROM ledger WHERE account_id = :id";
    $params = [":id" => $supplier_id];

    // Date filters
    if (!empty($start_date) && !empty($end_date)) {
      $query .= " AND DATE(created_at) BETWEEN :start_date AND :end_date";
      $params[":start_date"] = $start_date;
      $params[":end_date"] = $end_date;
    } elseif (!empty($start_date)) {
      $query .= " AND DATE(created_at) >= :start_date";
      $params[":start_date"] = $start_date;
    } elseif (!empty($end_date)) {
      $query .= " AND DATE(created_at) <= :end_date";
      $params[":end_date"] = $end_date;
    }

    // Transaction type filter
    if (!empty($transaction_type)) {
      $query .= " AND transaction_type = :transaction_type";
      $params[":transaction_type"] = $transaction_type;
    }

    // Related ID filter
    if (!empty($related_id)) {
      $query .= " AND related_id = :related_id";
      $params[":related_id"] = $related_id;
    }

    $query .= " ORDER BY created_at ASC";

    $stmt = $this->db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  public function get_general_ledger($account_id = null, $start_date = null, $end_date = null, $transaction_type = '', $related_id = '')
  {
    $query = "SELECT l.*, s.name as supplier_name, s.type as supplier_type
              FROM ledger l
              LEFT JOIN suppliers s ON l.account_id = s.id
              WHERE 1=1";
    $params = [];

    if ($account_id) {
      $query .= " AND l.account_id = :account_id";
      $params[':account_id'] = $account_id;
    }
    if ($start_date) {
      $query .= " AND DATE(l.created_at) >= :start_date";
      $params[':start_date'] = $start_date;
    }
    if ($end_date) {
      $query .= " AND DATE(l.created_at) <= :end_date";
      $params[':end_date'] = $end_date;
    }
    if ($transaction_type) {
      $query .= " AND l.transaction_type = :transaction_type";
      $params[':transaction_type'] = $transaction_type;
    }
    if ($related_id) {
      $query .= " AND l.related_id = :related_id";
      $params[':related_id'] = $related_id;
    }

    $query .= " ORDER BY l.created_at ASC";
    $stmt = $this->db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  //  customer work start 

  // display Customer 
  function dispaly_customer()
  {
    try {
      $stmt = $this->db->prepare("SELECT * FROM `suppliers` where `type` = 'Customer'; ");
      $stmt->execute();
      while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { ?>
        <tr>
          <td>AC-<?php print ($row['id']) ?></td>
          <td><?php print ($row['name']) ?></td>
          <td><?php print ($row['contact_no']) ?></td>
          <td><?php print ($row['email']) ?></td>
          <td><?php print ($row['address']) ?></td>

          <td><?php print ($row['type']) ?></td>
          <td><span class="badge <?php echo ($row['status'] == "Active") ? "badge-success" : "badge-danger"; ?>">
              <?php echo $row['status']; ?>
            </span></td>
          <td>
            <div style="width: 100px;">
              <div class="row">
                <a href="../supplies/edit_supplier.php?id=<?php echo $row['id'] ?>"
                  class="btn btn-info btn-sm edit-btn col-md-5">

                  Edit
                </a>
              </div>
            </div>

          </td>
          <td>
            <a href="customer_ledger.php?id=<?= $row['id'] ?>" class="btn btn-primary">Check Ledger</a>

          </td>
        </tr>
        <?php
      }
    } catch (PDOException $e) {

    }
  }
  public function get_customer_ledger(
    $customer_id,
    $start_date = null,
    $end_date = null,
    $transaction_type = '',
    $related_id = ''
  ) {
    $query = "SELECT l.*, s.name AS customer_name
FROM ledger l
LEFT JOIN suppliers s ON l.account_id = s.id
WHERE s.type = 'Customer' AND s.id = :id";

    $params = [":id" => $customer_id];

    if ($start_date) {
      $query .= " AND DATE(l.created_at) >= :start_date";
      $params[":start_date"] = $start_date;
    }
    if ($end_date) {
      $query .= " AND DATE(l.created_at) <= :end_date";
      $params[":end_date"] = $end_date;
    }
    if ($transaction_type) {
      $query
        .= " AND l.transaction_type = :transaction_type";
      $params[":transaction_type"] = $transaction_type;
    }
    if ($related_id) {
      $query .= " AND l.related_id = :related_id";
      $params[":related_id"] = $related_id;
    }
    $query
      .= " ORDER BY l.created_at ASC";
    $stmt = $this->db->prepare($query);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // Get business settings (name, logo)
  function get_business_settings()
  {
    try {
      $stmt = $this->db->prepare("SELECT business_name, logo, contact_number, address FROM admin LIMIT 1");
      $stmt->execute();
      $result = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($result) {
        return [
          'business_name' => $result['business_name'] ?? 'Inventory hub',
          'logo' => $result['logo'] ?? 'logo.png',
          'contact_number' => $result['contact_number'] ?? '',
          'address' => $result['address'] ?? ''
        ];
      }

      return [
        'business_name' => 'Inventory Hub',
        'logo' => 'logo.png',
        'contact_number' => '',
        'address' => ''
      ];
    } catch (PDOException $e) {
      return [
        'business_name' => 'Inventory Hub',
        'logo' => 'logo.png',
        'contact_number' => '',
        'address' => ''
      ];
    }
  }

  /**
   * Generate a simple Profit & Loss summary based on sales.
   * Uses sale_items joined with sales and products to compute:
   *  - revenue = SUM(quantity * unit_price)
   *  - cogs    = SUM(quantity * product.cost_price)
   *  - gross profit = revenue - cogs
   * Accepts optional $start_date and $end_date (YYYY-MM-DD). If omitted, defaults to first day of current month -> today.
   */
  public function profit_and_loss_summary($start_date = null, $end_date = null)
  {
    try {
      if (!$start_date) {
        $start_date = date('Y-m-01');
      }
      if (!$end_date) {
        $end_date = date('Y-m-d');
      }

      // Use fields that exist in the schema: sale_items stores `price`/`total_price` and `quantity`.
      // revenue: sum of sale item total_price (server-calculated)
      // cogs: sum(quantity * product.cost_price) as a simple proxy
      $query = "SELECT
        IFNULL(SUM(si.total_price), 0) AS revenue,
        IFNULL(SUM(si.quantity * COALESCE(p.cost_price, 0)), 0) AS cogs
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        LEFT JOIN products p ON si.product_id = p.id
        WHERE DATE(COALESCE(s.sale_date, s.created_at)) BETWEEN :start_date AND :end_date";

      $stmt = $this->db->prepare($query);
      $stmt->execute([':start_date' => $start_date, ':end_date' => $end_date]);
      $row = $stmt->fetch(PDO::FETCH_ASSOC);

      $revenue = isset($row['revenue']) ? (float) $row['revenue'] : 0.00;
      $cogs = isset($row['cogs']) ? (float) $row['cogs'] : 0.00;
      $gross = $revenue - $cogs;

      // Render three cards in a single row (3-per-row) with consistent styling
      ?>
      <div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row">
                <div class="col-12 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15">Revenue</h5>
                    <small class="text-muted"><?php echo htmlspecialchars($start_date); ?> - <?php echo htmlspecialchars($end_date); ?></small>
                    <h2 class="mb-3 font-18">Rs. <?php echo number_format($revenue, 2); ?></h2>
                    <p class="mb-0"><span class="col-green">Sales Revenue</span></p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row">
                <div class="col-12 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15">Cost of Goods Sold</h5>
                    <small class="text-muted"><?php echo htmlspecialchars($start_date); ?> - <?php echo htmlspecialchars($end_date); ?></small>
                    <h2 class="mb-3 font-18">Rs. <?php echo number_format($cogs, 2); ?></h2>
                    <p class="mb-0"><span class="col-red">COGS</span></p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 col-xs-12">
        <div class="card">
          <div class="card-statistic-4">
            <div class="align-items-center justify-content-between">
              <div class="row">
                <div class="col-12 pr-0 pt-3">
                  <div class="card-content">
                    <h5 class="font-15">Gross Profit</h5>
                    <small class="text-muted"><?php echo htmlspecialchars($start_date); ?> - <?php echo htmlspecialchars($end_date); ?></small>
                    <h2 class="mb-3 font-18">Rs. <?php echo number_format($gross, 2); ?></h2>
                    <p class="mb-0"><span class="col-green">Revenue - COGS</span></p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php

    } catch (PDOException $e) {
      // Show a simple error card so the page doesn't break silently
      ?>
      <div class="col-12">
        <div class="alert alert-danger">Error generating Profit & Loss report: <?php echo htmlspecialchars($e->getMessage()); ?></div>
      </div>
      <?php
    }
  }

}
