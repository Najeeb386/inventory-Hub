<script src="/assets/bundles/sweetalert/sweetalert.min.js"></script>
<nav class="navbar navbar-expand-lg main-navbar sticky">
  <div class="form-inline mr-auto">
    <ul class="navbar-nav mr-3">
      <li><a href="#" data-toggle="sidebar" class="nav-link nav-link-lg
                  collapse-btn"> <i data-feather="align-justify"></i></a></li>
      <li><a href="#" class="nav-link nav-link-lg fullscreen-btn">
          <i data-feather="maximize"></i>
        </a></li>
      <li>
      </li>
    </ul>
  </div>
  <ul class="navbar-nav navbar-right">

    <li class="dropdown dropdown-list-toggle"><a href="#" data-toggle="dropdown"
        class="nav-link notification-toggle nav-link-lg"><i data-feather="bell" class="bell"></i>
      </a>
    </li>
    <li class="nav-link"><a href="#" id="swal-6" class="nav-link text-danger">Logout</a>

    </li>
    <li class="nav-link"><a href="../../auth/profile.php" class="nav-link text-success">Profile</a>

    </li>
    <?php
    if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
      echo '
  <li class="nav-link">
    <a href="../../include/backup.php" class="nav-link text-info">Backup</a>
  </li>';
    }

    ?>
  </ul>
</nav>
<script>
  document.getElementById("swal-6").addEventListener("click", function (e) {
    e.preventDefault(); // stop default <a href="#"> behavior

    swal({
      title: 'Are you sure you want to logout?',
      text: 'You will be logged out from the session.',
      icon: 'warning',
      buttons: true,
      dangerMode: true,
    }).then((willLogout) => {
      if (willLogout) {
        // Redirect to your logout page (update the path as needed)
        window.location.href = "../../auth/logout.php";
      }
    });
  });
</script>