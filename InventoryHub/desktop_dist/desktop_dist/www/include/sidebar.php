<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$inventoryPages = ['products.php', 'sales.php', 'stock.php', 'returns.php', 'scrape.php'];
$isInventoryActive = in_array($currentPage, $inventoryPages);

// Fetch business settings
$settings = $auth->get_business_settings();
$business_name = $settings['business_name'];
$logo = $settings['logo'];
?>

<div class="sidebar-brand">
  <a href="../dashboard/index.php">
    <img alt="image" src="../../assets/img/<?= htmlspecialchars($logo) ?>" class="header-logo" />
    <span class="logo-name"><?= htmlspecialchars($business_name) ?></span>
  </a>
</div>

<ul class="sidebar-menu">
  <li class="menu-header">Main</li>

  <!-- Dashboard -->
  <li class="dropdown <?= ($currentPage == 'index.php') ? 'active' : '' ?>">
    <a href="../dashboard/" class="nav-link"><i data-feather="monitor"></i><span>Dashboard</span></a>
  </li>

  <!-- Inventory Dropdown -->
  <li class="dropdown <?= $isInventoryActive ? 'active show' : '' ?>">
    <a href="#" class="menu-toggle nav-link has-dropdown">
      <i data-feather="box"></i><span>Inventory</span>
    </a>
    <ul class="dropdown-menu" style="<?= $isInventoryActive ? 'display:block;' : '' ?>">
      <li><a class="nav-link <?= ($currentPage == 'products.php') ? 'active' : '' ?>"
          href="../products/products.php">Products</a></li>
      <li><a class="nav-link <?= ($currentPage == 'scrape.php') ? 'active' : '' ?>"
          href="../scrape/scrape.php">Scrape</a></li>
      <li><a class="nav-link <?= ($currentPage == 'sales.php') ? 'active' : '' ?>" href="../sale/sales.php">Sales</a>
      </li>
      <li><a class="nav-link <?= ($currentPage == 'stock.php') ? 'active' : '' ?>"
          href="../products/stock.php">Stock</a></li>
      <li><a class="nav-link <?= ($currentPage == 'returns.php') ? 'active' : '' ?>"
          href="../sale/returns.php">Returns</a></li>
    </ul>
  </li>

  <!-- Claim -->
  <li class="dropdown <?= ($currentPage == 'claim.php') ? 'active' : '' ?>">
    <a href="../claim/claim.php" class="nav-link">
      <i data-feather="file-text"></i><span>Claim</span>
    </a>
  </li>
  <!-- expenses -->
  <li class="dropdown <?= ($currentPage == 'expenses.php') ? 'active' : '' ?>">
    <a href="../Expenses/expenses.php" class="nav-link">
      <i data-feather="file-text"></i><span>Expenses</span>
    </a>
  </li>
  <!-- Qoutation -->
  <li class="dropdown <?= ($currentPage == 'display_qoutation.php') ? 'active' : '' ?>">
    <a href="../qoutation/display_qoutation.php" class="nav-link">
      <i data-feather="file"></i><span>Qoutation</span>
    </a>
  </li>
  <!-- Categories -->
  <li class="dropdown <?= ($currentPage == 'Add_categories.php') ? 'active' : '' ?>">
    <a href="../categories/Add_categories.php" class="nav-link">
      <i data-feather="tag"></i><span>Categories</span>
    </a>
  </li>

  <!-- Accounts -->
  <li class="dropdown <?= ($currentPage == 'suppliers.php') ? 'active' : '' ?>">
    <a href="../supplies/suppliers.php" class="nav-link">
      <i data-feather="user"></i><span>Accounts</span>
    </a>
  </li>

  <!-- Purchases -->
  <li class="dropdown <?= ($currentPage == 'purchaces.php') ? 'active' : '' ?>">
    <a href="../purchaces/purchaces.php" class="nav-link">
      <i data-feather="shopping-bag"></i><span>Purchases</span>
    </a>
  </li>
  <!-- Customers -->
  <li class="dropdown <?= ($currentPage == 'customer.php') ? 'active' : '' ?>">
    <a href="../Customers/customer.php" class="nav-link">
      <i data-feather="users"></i><span>Customers</span>
    </a>
  </li>
  <!-- Users -->
  <li class="dropdown <?= ($currentPage == 'Add_users.php') ? 'active' : '' ?>">
    <a href="../users/Add_users.php" class="nav-link">
      <i data-feather="user"></i><span>Users</span>
    </a>
  </li>
 <!-- General Reports -->
  <li class="dropdown <?= ($currentPage == 'report.php') ? 'active' : '' ?>">
    <a href="../report/report.php" class="nav-link">
      <i data-feather="file-text"></i><span>Generat Reports</span>
    </a>
  </li>
 <!-- Sale Purchase Reports -->
  <li class="dropdown <?= ($currentPage == 'sale_purchase_report.php') ? 'active' : '' ?>">
    <a href="../report/sale_purchase_report.php" class="nav-link">
      <i data-feather="file-text"></i><span>Sale / Purchase Reports</span>
    </a>
  </li>
  <!-- Ledger -->
  <li class="dropdown <?= ($currentPage == 'ledger.php') ? 'active' : '' ?>">
    <a href="../ledger/ledger.php" class="nav-link">
      <i data-feather="dollar-sign"></i><span>General Ledger</span>
    </a>
  </li>

  <!-- Database Manager -->
  <li class="dropdown <?= ($currentPage == 'db_manager.php') ? 'active' : '' ?>">
    <a href="../../db_manager.php" class="nav-link" target="_blank">
      <i data-feather="database"></i><span>Database Manager</span>
    </a>
  </li>
</ul>