<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
    <div class="position-sticky pt-3">
        <div class="sidebar-heading d-flex justify-content-center py-3">
            <span class="me-2"><i class="bi bi-moon-stars-fill"></i></span>
            <span>Twilight Events</span>
        </div>
        
        <div class="user-profile text-center p-3">
            <img src="flower.jpg" alt="Admin" class="mb-2">
            <div>Welcome, <strong><?= $_SESSION['admin_username'] ?? 'Admin' ?></strong></div>
            <small class="text-muted">Administrator</small>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index_admin.php' ? 'active' : '' ?>" href="index_admin.php">
                    <i class="bi bi-speedometer2"></i>
                    Dashboard
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'consultations.php' ? 'active' : '' ?>" href="consultations.php">
                    <i class="bi bi-chat-dots"></i>
                    Consultations
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'bookings.php' ? 'active' : '' ?>" href="bookings.php">
                    <i class="bi bi-calendar-check"></i>
                    Bookings
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'venues.php' ? 'active' : '' ?>" href="venues.php">
                    <i class="bi bi-geo-alt"></i>
                    Venues
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link" href="consultations.php">
                    <i class="bi bi-people"></i>
                    Customers
                </a>
            </li>
            
            
            <li class="nav-item mt-4">
                <a class="nav-link" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </li>
        </ul>
        
        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Reports</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link" href="#">
                    <i class="bi bi-file-earmark-text"></i>
                    Booking Report
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#">
                    <i class="bi bi-graph-up"></i>
                    Revenue Report
                </a>
            </li>
        </ul>
    </div>
</nav>