<?php
// saleentry.php
require_once "../../db/DB.php";
session_start();

if (
    (!isset($_SESSION['email']) || $_SESSION['role'] != 'admin') &&
    (!isset($_SESSION['Semail']) || $_SESSION['Srole'] != 'Cashier')
) {
    header("Location: ../../auth/login.php");
    exit;
}

/**
 * AJAX: fetch customer balance from ledger
 */
if (isset($_GET['fetch_balance']) && isset($_GET['customer_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    $cid = (int)$_GET['customer_id'];
    if ($cid > 0) {
        $stmt = $DB_con->prepare("
            SELECT (IFNULL(SUM(debit),0) - IFNULL(SUM(credit),0)) AS balance
            FROM ledger
            WHERE account_id = :cid AND account_type = 'Customer'
        ");
        $stmt->execute([':cid' => $cid]);
        $bal = (float)$stmt->fetchColumn();
        echo json_encode(['balance' => $bal, 'formatted' => number_format($bal,2,'.','')]);
    } else {
        echo json_encode(['balance' => 0.0, 'formatted' => '0.00']);
    }
    exit;
}

/**
 * Handle form POST
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['Btnsave'])) {
    $payment_method = trim($_POST['payment_method'] ?? 'Cash');
    $discount_input = (float)($_POST['discount'] ?? 0);
    $paid_amount_input = (float)($_POST['paid_amount'] ?? 0);
    $products = $_POST['products'] ?? [];

    // subtotal
    $subtotal = 0.0;
    foreach ($products as $row) {
        $price = (float)($row['price'] ?? 0);
        $qty   = (float)($row['quantity'] ?? 0);
        $subtotal += $price * $qty;
    }

    // discount
    $discount = max(0.0, min($discount_input, $subtotal));
    $grand_total = round($subtotal - $discount, 2);

    $customer_id   = (int)($_POST['customer_id'] ?? 0);
    $customer_name = "Walk-in";
    $phone         = "-";

    if ($customer_id > 0) {
        $stmt = $DB_con->prepare("SELECT name, contact_no FROM suppliers WHERE id = :id AND type='Customer' AND status='Active' LIMIT 1");
        $stmt->execute([':id' => $customer_id]);
        $cust = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($cust) {
            $customer_name = $cust['name'];
            $phone = $cust['contact_no'];
        }
    }

    if ($grand_total <= 0 || empty($products)) {
        echo "<script>alert('Please add products and ensure totals > 0');</script>";
    } else {
        try {
            $DB_con->beginTransaction();

            if ($customer_id === 0) {
                $paid_amount = $grand_total;
                $balance = 0.0;
            } else {
                $paid_amount = max(0.0, $paid_amount_input);
                $balance = max(0.0, $grand_total - $paid_amount);
            }

            $stmtSale = $DB_con->prepare("
                INSERT INTO sales (
                    customer_id, customer_name, phone_no,
                    total_amount, discount, paid_amount, balance,
                    payment_method, grand_total, created_at
                ) VALUES (
                    :customer_id, :customer_name, :phone_no,
                    :total_amount, :discount, :paid_amount, :balance,
                    :payment_method, :grand_total, NOW()
                )
            ");
            $stmtSale->execute([
                ':customer_id'   => ($customer_id > 0 ? $customer_id : null),
                ':customer_name' => $customer_name,
                ':phone_no'      => $phone,
                ':total_amount'  => $subtotal,
                ':discount'      => $discount,
                ':paid_amount'   => $paid_amount,
                ':balance'       => $balance,
                ':payment_method'=> $payment_method,
                ':grand_total'   => $grand_total
            ]);
            $sale_id = $DB_con->lastInsertId();

            $stmtItem = $DB_con->prepare("
                INSERT INTO sale_items (sale_id, product_id, product_name, quantity, price, total_price)
                VALUES (:sale_id, :product_id, :product_name, :quantity, :price, :total_price)
            ");
            $stmtUpdateStock = $DB_con->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id");

            foreach ($products as $row) {
                $pid   = (isset($row['id']) && $row['id'] !== '') ? (int)$row['id'] : null;
                $pname = trim($row['product_name'] ?? '');
                $price = (float)($row['price'] ?? 0);
                $qty   = (int)($row['quantity'] ?? 0);
                $total = round($price * $qty, 2);

                if ($pname === '' || $qty <= 0) continue;

                $stmtItem->execute([
                    ':sale_id'     => $sale_id,
                    ':product_id'  => $pid,
                    ':product_name'=> $pname,
                    ':quantity'    => $qty,
                    ':price'       => $price,
                    ':total_price' => $total
                ]);

                if ($pid) {
                    $stmtUpdateStock->execute([':qty' => $qty, ':id' => $pid]);
                }
            }

            if ($customer_id > 0) {
                $stmtLedger = $DB_con->prepare("
                    INSERT INTO ledger (
                        account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at
                    ) VALUES (
                        :account_id, 'Customer', 'sale', :debit, 0, :description, :related_id, 'active', NOW()
                    )
                ");
                $stmtLedger->execute([
                    ':account_id' => $customer_id,
                    ':debit'      => $grand_total,
                    ':description'=> "Sale #{$sale_id} to {$customer_name}",
                    ':related_id' => $sale_id
                ]);

                if ($paid_amount > 0) {
                    $stmtLedgerPay = $DB_con->prepare("
                        INSERT INTO ledger (
                            account_id, account_type, transaction_type, debit, credit, description, related_id, status, created_at
                        ) VALUES (
                            :account_id, 'Customer', 'payment', 0, :credit, :description, :related_id, 'active', NOW()
                        )
                    ");
                    $stmtLedgerPay->execute([
                        ':account_id' => $customer_id,
                        ':credit'     => $paid_amount,
                        ':description'=> "Payment against Sale #{$sale_id}",
                        ':related_id' => $sale_id
                    ]);
                }
            }

            $DB_con->commit();
            echo "<script>alert('✅ Sale saved successfully.'); window.location.href='sales.php';</script>";
            exit;
        } catch (Exception $e) {
            $DB_con->rollBack();
            echo "<script>alert('❌ Error: ".addslashes($e->getMessage())."');</script>";
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<title>Sale Entry</title>
<link rel="stylesheet" href="../../assets/css/app.min.css">
<link rel="stylesheet" href="../../assets/css/style.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet"/>
</head>
<body>
<div class="app">
  <div class="main-wrapper main-wrapper-1">
    <section class="section">
      <div class="section-body">
        <div class="row">
          <div class="col-md-6">
            <div class="card">
              <div class="card-header bg-primary text-white">
                <h4>Sale Entry</h4>
              </div>
              <div class="card-body">
                <form method="POST" id="saleForm">
                  <div class="mb-2">
                    <label>Payment Method</label>
                    <select name="payment_method" id="payment_method" class="form-control">
                      <option value="Cash">Cash</option>
                      <option value="Card">Card</option>
                      <option value="Online">Online</option>
                      <option value="Credit">Credit</option>
                    </select>
                  </div>

                  <div class="mb-3">
                    <label>Select Customer</label>
                    <select name="customer_id" id="customer_id" class="form-control js-customer-select">
                      <option value="0">Walk-in</option>
                      <?php
                      $custStmt = $DB_con->query("SELECT id, name, contact_no FROM suppliers WHERE type='Customer' AND status='Active' ORDER BY name ASC");
                      while ($c = $custStmt->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='{$c['id']}'>".htmlspecialchars($c['name'])." ({$c['contact_no']})</option>";
                      }
                      ?>
                    </select>
                  </div>

                  <div class="table-responsive">
                    <table class="table receipt-table" id="productTable">
                      <thead>
                        <tr>
                          <th>Product</th>
                          <th>Price</th>
                          <th>Qty</th>
                          <th>Total</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody id="productTableBody"></tbody>
                    </table>
                  </div>

                  <div class="summary-box">
                    <label>Previous Balance</label>
                    <input type="hidden" id="previous_balance_raw" value="0" />
                    <input type="text" id="previous_balance" class="form-control" readonly value="0.00" />

                    <div id="paidWrapper" style="margin-top:10px;">
                      <label>Paid Amount (now)</label>
                      <input type="number" name="paid_amount" id="paid_amount" class="form-control" value="0.00" min="0" step="0.01" />
                    </div>

                    <label style="margin-top:10px;">Discount</label>
                    <input type="number" name="discount" id="discount" class="form-control" value="0.00" min="0" step="0.01" />

                    <label style="margin-top:10px;">Grand Total (subtotal - discount)</label>
                    <input type="text" id="grandTotal" class="form-control" readonly value="0.00" />

                    <label style="margin-top:10px;">Total Due (prev + current - paid)</label>
                    <input type="text" id="totalDue" class="form-control" readonly value="0.00" />
                  </div>

                  <button type="submit" name="Btnsave" class="btn btn-primary mt-3">Save</button>
                </form>
              </div>
            </div>
          </div>

          <div class="col-md-6">
            <div class="card">
              <div class="card-header"><h4>Products</h4></div>
              <div class="card-body">
                <table class="table table-striped">
                  <thead><tr><th>#</th><th>Name</th><th>Stock</th><th>Price</th><th>Action</th></tr></thead>
                  <tbody>
                  <?php
                  $stmt = $DB_con->query("SELECT id,name,stock,sell_price FROM products WHERE status='Active' ORDER BY name ASC");
                  $i=1;
                  while ($p=$stmt->fetch(PDO::FETCH_ASSOC)) {
                    $pname = htmlspecialchars($p['name'],ENT_QUOTES);
                    $price = number_format((float)$p['sell_price'],2,'.','');
                    echo "<tr>
                      <td>{$i}</td>
                      <td>".htmlspecialchars($p['name'])."</td>
                      <td>{$p['stock']}</td>
                      <td>{$price}</td>
                      <td><button type='button' class='btn btn-success btn-sm' onclick='addProductRow({$p['id']},\"{$pname}\",{$price})'>Add</button></td>
                    </tr>";
                    $i++;
                  }
                  ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

        </div>
      </div>
    </section>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script>
$(function(){
  $('.js-customer-select').select2({ width: '100%' });

  function onCustomerChange(){
    const cid = parseInt($('#customer_id').val() || 0, 10);
    if (cid === 0) {
      $('#previous_balance_raw').val(0);
      $('#previous_balance').val('0.00');
      $('#paidWrapper').hide();
      const grand = parseFloat($('#grandTotal').val() || 0);
      $('#paid_amount').val(grand.toFixed(2));
      calcTotal();
    } else {
      $('#paidWrapper').show();
      $.get(window.location.pathname, { fetch_balance: 1, customer_id: cid }, function(resp){
        if (resp && typeof resp.balance !== 'undefined') {
          $('#previous_balance_raw').val(parseFloat(resp.balance));
          $('#previous_balance').val(resp.formatted);
        } else {
          $('#previous_balance_raw').val(0);
          $('#previous_balance').val('0.00');
        }
        calcTotal();
      }, 'json').fail(function(){
        $('#previous_balance_raw').val(0);
        $('#previous_balance').val('0.00');
        calcTotal();
      });
    }
  }

  $('#customer_id').on('change', onCustomerChange);
  $('#paid_amount, #discount').on('input change', calcTotal);
  onCustomerChange();
});

let rowIndex = 0;
function addProductRow(id,name,price){
  const tbody=document.getElementById('productTableBody');
  const idx=rowIndex++;
  const tr=document.createElement('tr');
  tr.innerHTML=`
    <td>
      <input type="hidden" name="products[${idx}][id]" value="${id}">
      <input type="hidden" name="products[${idx}][product_name]" value="${escapeHtml(name)}">
      <input type="text" class="form-control" value="${escapeHtml(name)}" readonly>
    </td>
    <td><input type="number" name="products[${idx}][price]" id="price-${idx}" value="${Number(price).toFixed(2)}" class="form-control" readonly></td>
    <td><input type="number" name="products[${idx}][quantity]" id="qty-${idx}" value="1" min="1" class="form-control" onchange="updateRow(${idx})"></td>
    <td><input type="text" name="products[${idx}][total]" id="total-${idx}" class="form-control" readonly></td>
    <td><button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this);">Delete</button></td>
  `;
  tbody.appendChild(tr);
  updateRow(idx);
}

function removeRow(btn){ btn.closest('tr').remove(); calcTotal(); }

function updateRow(i){
  const price=parseFloat($('#price-'+i).val()||0);
  const qty=parseFloat($('#qty-'+i).val()||0);
  $('#total-'+i).val((price*qty).toFixed(2));
  calcTotal();
}

function calcTotal(){
  let subtotal=0;
  $("[id^='total-']").each(function(){ subtotal+=parseFloat($(this).val()||0); });

  let discount=parseFloat($('#discount').val()||0);
  if(discount<0) discount=0;
  if(discount>subtotal) discount=subtotal;
  $('#discount').val(discount.toFixed(2));

  let grand=subtotal-discount;
  if(grand<0) grand=0;
  $('#grandTotal').val(grand.toFixed(2));

  const cid=parseInt($('#customer_id').val()||0,10);
  if(cid===0){ $('#paid_amount').val(grand.toFixed(2)); }

  const prev=parseFloat($('#previous_balance_raw').val()||0);
  const paid=parseFloat($('#paid_amount').val()||0);
  const totalDue=prev+grand-paid;
  $('#totalDue').val(totalDue.toFixed(2));
}

function escapeHtml(str){
  if(!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}
</script>
</body>
</html>
