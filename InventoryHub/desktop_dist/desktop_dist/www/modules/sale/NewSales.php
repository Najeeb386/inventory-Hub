<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Printable Sale Receipt</title>

  <!-- Styles -->
  <link rel="stylesheet" href="../../assets/css/app.min.css">
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/components.css">
  <link rel="stylesheet" href="/assets/css/custom.css">
  <link rel='shortcut icon' type='image/x-icon' href='../../assets/img/favicon.ico' />

  <style>
    
  @media print {
    body * {
      visibility: hidden;
    }
    #printable, #printable * {
      visibility: visible;
    }
    #printable {
      position: absolute;
      top: 0;
      left: 0;
      width: 58mm; /* Typical receipt width */
      padding: 10px;
      font-family: monospace;
      font-size: 12px;
      line-height: 1.2;
      color: #000;
    }

    /* Hide buttons and non-receipt content */
    .btn, .no-print, .card-header, .card-footer {
      display: none !important;
    }

    /* Receipt table style */
    .receipt-table {
      border-collapse: collapse;
      width: 100%;
    }

    .receipt-table th,
    .receipt-table td {
      border: none;
      padding: 2px 0;
      text-align: left;
    }

    .receipt-table thead {
      border-bottom: 1px dashed #000;
    }

    .receipt-table tfoot {
      border-top: 1px dashed #000;
      font-weight: bold;
    }

    h4, label, input, select {
      font-size: 12px;
    }

    input, select {
      border: none;
      background: none;
      padding: 0;
    }

    input:read-only {
      pointer-events: none;
    }
  }


  </style>
</head>
<body>
  <div class="loader"></div>

  <div class="app">
    <div class="main-wrapper main-wrapper-1">
      <div class="">
        <section class="section">
          <div class="section-body">
            <div class="row">
              <div class="col-md-12">
                <section class="section">
                  <div class="section-header">
                    <h1>Make New Sale</h1>
                   
                  </div>

                  <div class="section-body">
                    <form id="addSaleForm" action="add_sale_process.php" method="POST">
                      <div class="card" id="printable">
                        <div class="card-header bg-primary text-white">
                          <h4>Sale Information</h4>
                          <a href="" class="btn btn-primary">back</a>
                        </div>

                        <div class="card-body">
                          <div class="form-row">
                            <div class="form-group col-md-6">
                              <label>Customer Name</label>
                              <input type="text" name="customer_name" id="customerName" class="form-control" required>
                            </div>
                            <div class="form-group col-md-3">
                              <label>Sale Date</label>
                              <input type="date" name="sale_date" id="saleDate" class="form-control" required>
                            </div>
                            <div class="form-group col-md-3">
                              <label>Sale Time</label>
                              <input type="time" name="sale_time" id="saleTime" class="form-control" required>
                            </div>
                          </div>

                          <div class="table-responsive">
                            <table class="table receipt-table" id="productTable">
                              <thead class="thead-light text-center">
                                <tr>
                                  <th>Product</th>
                                  <th>Price</th>
                                  <th>Quantity</th>
                                  <th>Total</th>
                                  <th class="no-print">
                                    <button type="button" class="btn btn-success btn-sm" onclick="addProductRow()">+</button>
                                  </th>
                                </tr>
                              </thead>
                              <tbody id="productTableBody">
                                <!-- Dynamic rows -->
                              </tbody>
                              <tfoot>
                                <tr>
                                  <td colspan="3" class="text-right"><strong>Grand Total:</strong></td>
                                  <td colspan="2"><input type="text" name="grand_total" id="grandTotal" class="form-control" readonly></td>
                                </tr>
                              </tfoot>
                            </table>
                          </div>

                          <div class="form-row mt-4">
                            <div class="form-group col-md-6">
                              <label>Payment Method</label>
                              <select name="payment_method" class="form-control" required>
                                <option value="Cash">Cash</option>
                                <option value="Card">Card</option>
                                <option value="Online">Online</option>
                              </select>
                            </div>
                            <div class="form-group col-md-6">
                              <label>Payment Status</label>
                              <select name="payment_status" class="form-control" required>
                                <option value="Paid">Paid</option>
                                <option value="Unpaid">Unpaid</option>
                              </select>
                            </div>
                          </div>
                        </div>

                        <div class="card-footer text-right no-print">
                          <button type="button" class="btn btn-primary" onclick="printAndSubmit()">Print & Save</button>
                        </div>
                      </div>
                    </form>
                  </div>
                </section>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>
  </div>

  <!-- Dummy Product List for Demo -->


  <!-- Scripts -->
  <script src="../../assets/js/app.min.js"></script>
  <script src="../../assets/js/scripts.js"></script>
</body>
</html>
