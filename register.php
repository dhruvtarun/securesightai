<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Secure SightAi — Hybrid Threat Detection</title>
  <link rel="stylesheet" href="assets/styles.css">
  <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
  <meta name="description" content="Secure SightAi — URL and page threat detection">
  <?php include 'parts/css.php'; ?>
</head>

<body>
  <?php include 'parts/navbar.php'; ?>

  <div id="particles-js" aria-hidden="true"></div>

  <main class="wrap">
    <header>
      <span class="register-heading">Register | Secure SightAi</span>
      <p class="tag">Hybrid Threat Detection System — fake URL & content analysis</p>
    </header>
    <?php
      if(session_status() === PHP_SESSION_NONE) session_start();
      if(!empty($_SESSION['flash'])){
        $f = $_SESSION['flash'];
        echo '<div class="alert alert-' . htmlspecialchars($f['type']) . ' mt-3">' . htmlspecialchars($f['msg']) . '</div>';
        unset($_SESSION['flash']);
      }
    ?>



    <div class="container border border-warning border-3 rounded-4 p-4">
      <div class="row align-items-center">
        <div class="col ">
          <form class="row g-3" method="post" action="register_submit.php">
            <div class="col-md-6">
              <label for="name" class="form-label">Full Name</label>
              <input type="text" name="name" class="form-control" id="name" placeholder="Full Name Here" required>
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label">Email :</label>
              <input type="email" name="email" class="form-control" id="email" placeholder="Email Here" required>
            </div>
            <div class="col-12">
              <label for="mobile" class="form-label">Mobile No.</label>
              <input type="text" name="mobile" class="form-control" id="mobile" placeholder="Mobile No. Here">
            </div>
            <div class="col-12">
              <label for="password" class="form-label">Password</label>
              <input type="password" name="password" class="form-control" id="password" placeholder="Password Here" required>
            </div>

            <div class="col-12">
              <button type="submit" class="btn btn-primary"><i class="fa-solid fa-user-plus" style="color: rgb(255, 255, 255);"></i> Register</button>
            </div>
          </form>
        </div>
      </div>
    </div>








  </main>

  <?php include 'parts/footer.php'; ?>
  <script src="assets/app.js"></script>
  <?php include 'parts/js.php'; ?>
</body>

</html>