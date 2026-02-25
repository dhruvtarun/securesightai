<nav class="navbar navbar-expand-lg bg-body-tertiary borderbottom">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php"> <img src="assets/images/logo.png" height="100px" width="100px"></a>
        <a class="navbar-brand" href="index.php"> Secure Sight AI </a>
        <div class="collapse navbar-collapse" id="navbarTop">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link active" aria-current="page" href="#"></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#"></a>
                </li>
            </ul>
            <img src="assets/images/staysafe.png" height="100px" width="380px">
            <!-- <img src="images/digital.svg" height="80px" width="250px"> -->
        </div>
    </div>
</nav>

<nav class="navbar navbar-expand-lg bg-body-tertiary sticky-top second-navbar">
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php"><i class="fa-solid fa-house"></i> Home</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link active" aria-current="page" href="url_scan.php"><b> <i class="fa-brands fa-nfc-directional"></i> Scan URLs</b></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="bank_scan.php"><b><i class="fa-solid fa-building-columns"></i> Bank Account Scan </b> </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="new_cves.php"><b><i class="fa-solid fa-bug"></i> New CVEs</b></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="fake_news.php"><b><i class="fa-solid fa-newspaper"></i> News Scan</b></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="notices.php"><b>Notice</b></a>
                </li>

            </ul>
            <form class="d-flex" role="search">
                <!-- If user is logged in, show profile dropdown -->
                <?php if(session_status() === PHP_SESSION_NONE) session_start(); ?>
                <?php if(!empty(
                    
                    
                    
                    
                    
                    $_SESSION['user'] ?? null
                )): ?>
                    <?php $u = $_SESSION['user']; ?>
                    <div class="dropdown">
                        <button class="btn btn-secondary dropdown-toggle" type="button" id="profileMenu" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($u['name'] ?? $u['email']); ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileMenu">
                            <li class="dropdown-item-text"><strong><?php echo htmlspecialchars($u['name'] ?? ''); ?></strong></li>
                            <li class="dropdown-item-text small text-muted"><?php echo htmlspecialchars($u['email'] ?? ''); ?></li>
                            <li class="dropdown-item-text small text-muted">Mobile: <?php echo htmlspecialchars($u['mobile'] ?? '-'); ?></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fa-solid fa-ban"></i> Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a class="btn btn-success me-2" href="register.php"><i class="fa-solid fa-user-plus"></i> Register</a>
                    <a class="btn btn-primary" href="login.php"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login</a>
                <?php endif; ?>
            </form>

        </div>
    </div>
</nav>