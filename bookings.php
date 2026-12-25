
<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Database connection
require_once __DIR__ . '/includes/db_connect.php';

// Process status update
if (isset($_POST['update_status']) && isset($_POST['booking_id']) && isset($_POST['status'])) {
    try {
        $stmt = $db->prepare("UPDATE bookings SET payment_status = ? WHERE id = ?");
        $stmt->execute([$_POST['status'], $_POST['booking_id']]);
        $successMessage = "Booking status updated successfully.";
    } catch (PDOException $e) {
        $errorMessage = "Error updating booking status: " . $e->getMessage();
    }
}

// Process deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $db->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $successMessage = "Booking deleted successfully.";
    } catch (PDOException $e) {
        $errorMessage = "Error deleting booking: " . $e->getMessage();
    }
}

// Get booking details if ID is specified
$booking = null;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    try {
        $stmt = $db->prepare("
            SELECT b.*, c.first_name, c.last_name, c.email, c.phone, v.name as venue_name
            FROM bookings b
            JOIN customers c ON b.customer_id = c.id
            LEFT JOIN venues v ON b.venue_id = v.id
            WHERE b.id = ?
        ");
        $stmt->execute([$_GET['id']]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$booking) {
            $errorMessage = "Booking not found.";
        }
    } catch (PDOException $e) {
        $errorMessage = "Error fetching booking: " . $e->getMessage();
    }
}

// Get all bookings for listing with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    // Get total count for pagination
    $countStmt = $db->query("SELECT COUNT(*) FROM bookings");
    $totalBookings = $countStmt->fetchColumn();
    $totalPages = ceil($totalBookings / $perPage);
    
    // Apply filters if any
    $whereClause = "";
    $params = [];
    
    if (isset($_GET['status']) && !empty($_GET['status'])) {
        $whereClause = "WHERE b.payment_status = ?";
        $params[] = $_GET['status'];
    }
    
    if (isset($_GET['query']) && !empty($_GET['query'])) {
        if (empty($whereClause)) {
            $whereClause = "WHERE";
        } else {
            $whereClause .= " AND";
        }
        $whereClause .= " (c.first_name LIKE ? OR c.last_name LIKE ? OR c.email LIKE ? OR b.reference LIKE ?)";
        $searchTerm = '%' . $_GET['query'] . '%';
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    // Get bookings with pagination
    $sql = "
        SELECT b.*, c.first_name, c.last_name, c.email, c.phone, v.name as venue_name
        FROM bookings b
        JOIN customers c ON b.customer_id = c.id
        LEFT JOIN venues v ON b.venue_id = v.id
        $whereClause
        ORDER BY b.created_at DESC
        LIMIT ? OFFSET ?
    ";
    $stmt = $db->prepare($sql);
    
    // Bind parameters
    if (!empty($params)) {
        foreach ($params as $i => $param) {
            $stmt->bindValue($i + 1, $param);
        }
    }
    $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $errorMessage = "Error fetching bookings: " . $e->getMessage();
    $bookings = [];
    $totalPages = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings | Twilight Events</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>
            
            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Manage Bookings</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary">Print</button>
                        </div>
                    </div>
                </div>
                
                <?php if (isset($successMessage)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $successMessage ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($errorMessage)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $errorMessage ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($booking): ?>
                    <!-- Booking Detail View -->
                    <div class="card shadow mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">Booking Details</h6>
                            <a href="bookings.php" class="btn btn-sm btn-secondary">Back to List</a>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="border-bottom pb-2">Booking Information</h5>
                                    <dl class="row">
                                        <dt class="col-sm-4">Reference</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($booking['reference']) ?></dd>
                                        
                                        <dt class="col-sm-4">Status</dt>
                                        <dd class="col-sm-8">
                                            <?php if ($booking['payment_status'] === 'confirmed'): ?>
                                                <span class="badge bg-success">Confirmed</span>
                                            <?php elseif ($booking['payment_status'] === 'pending'): ?>
                                                <span class="badge bg-warning">Pending</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?= ucfirst($booking['payment_status']) ?></span>
                                            <?php endif; ?>
                                        </dd>
                                        
                                        <dt class="col-sm-4">Created</dt>
                                        <dd class="col-sm-8"><?= date('F j, Y g:i A', strtotime($booking['created_at'])) ?></dd>
                                        
                                        <dt class="col-sm-4">Event Date</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($booking['event_date'] ?? 'Not set') ?></dd>
                                        
                                        <dt class="col-sm-4">Venue</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($booking['venue_name'] ?? 'Not specified') ?></dd>
                                        
                                        <dt class="col-sm-4">Package</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($booking['package_type'] ?? 'Not specified') ?></dd>
                                        
                                        <dt class="col-sm-4">Guests</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($booking['guest_count'] ?? 'Not specified') ?></dd>
                                    </dl>
                                </div>
                                <div class="col-md-6">
                                    <h5 class="border-bottom pb-2">Customer Information</h5>
                                    <dl class="row">
                                        <dt class="col-sm-4">Name</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?></dd>
                                        
                                        <dt class="col-sm-4">Email</dt>
                                        <dd class="col-sm-8">
                                            <a href="mailto:<?= htmlspecialchars($booking['email']) ?>">
                                                <?= htmlspecialchars($booking['email']) ?>
                                            </a>
                                        </dd>
                                        
                                        <dt class="col-sm-4">Phone</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($booking['phone']) ?></dd>
                                        
                                        <dt class="col-sm-4">Payment Method</dt>
                                        <dd class="col-sm-8"><?= ucfirst(htmlspecialchars($booking['payment_method'])) ?></dd>
                                        
                                        <dt class="col-sm-4">Total Price</dt>
                                        <dd class="col-sm-8">₹<?= number_format(is_numeric($booking['total_price']) ? $booking['total_price'] : 0) ?></dd>
                                        
                                        <dt class="col-sm-4">Special Requests</dt>
                                        <dd class="col-sm-8"><?= nl2br(htmlspecialchars($booking['special_requests'] ?? 'None')) ?></dd>
                                    </dl>
                                </div>
                            </div>
                            
                            <div class="mt-4 border-top pt-3">
                                <h5>Update Booking Status</h5>
                                <form method="post" class="row g-3">
                                    <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                                    <div class="col-md-4">
                                        <select name="status" class="form-select">
                                            <option value="pending" <?= $booking['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="confirmed" <?= $booking['payment_status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                            <option value="cancelled" <?= $booking['payment_status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            <option value="refunded" <?= $booking['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                                    </div>
                                </form>
                            </div>
                            
                            <div class="mt-4 d-flex">
                                <a href="mailto:<?= htmlspecialchars($booking['email']) ?>" class="btn btn-primary me-2">
                                    <i class="bi bi-envelope"></i> Email Client
                                </a>
                                <a href="bookings.php?delete=<?= $booking['id'] ?>" class="btn btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this booking?')">
                                    <i class="bi bi-trash"></i> Delete Booking
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Bookings List View -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <form class="row g-3" method="get">
                                <div class="col-md-5">
                                    <div class="input-group">
                                        <input type="text" class="form-control" placeholder="Search by name, email or reference" name="query" value="<?= htmlspecialchars($_GET['query'] ?? '') ?>">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="bi bi-search"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" name="status">
                                        <option value="">All Statuses</option>
                                        <option value="pending" <?= (isset($_GET['status']) && $_GET['status'] === 'pending') ? 'selected' : '' ?>>Pending</option>
                                        <option value="confirmed" <?= (isset($_GET['status']) && $_GET['status'] === 'confirmed') ? 'selected' : '' ?>>Confirmed</option>
                                        <option value="cancelled" <?= (isset($_GET['status']) && $_GET['status'] === 'cancelled') ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                                </div>
                                <div class="col-md-2">
                                    <a href="bookings.php" class="btn btn-secondary w-100">Reset</a>
                                </div>
                            </form>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Reference</th>
                                            <th>Customer</th>
                                            <th>Event Date</th>
                                            <th>Venue</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($bookings)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center">No bookings found.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($bookings as $item): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($item['reference']) ?></td>
                                                    <td>
                                                        <?= htmlspecialchars($item['first_name'] . ' ' . $item['last_name']) ?><br>
                                                        <small class="text-muted"><?= htmlspecialchars($item['email']) ?></small>
                                                    </td>
                                                    <td><?= htmlspecialchars($item['event_date'] ?? 'Not set') ?></td>
                                                    <td><?= htmlspecialchars($item['venue_name'] ?? 'Not specified') ?></td>
                                                    <td>₹<?= number_format(is_numeric($item['total_price']) ? $item['total_price'] : 0) ?></td>
                                                    <td>
                                                        <?php if ($item['payment_status'] === 'confirmed'): ?>
                                                            <span class="badge bg-success">Confirmed</span>
                                                        <?php elseif ($item['payment_status'] === 'pending'): ?>
                                                            <span class="badge bg-warning">Pending</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary"><?= ucfirst($item['payment_status']) ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <a href="bookings.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-info">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="mailto:<?= htmlspecialchars($item['email']) ?>" class="btn btn-sm btn-primary">
                                                            <i class="bi bi-envelope"></i>
                                                        </a>
                                                        <a href="bookings.php?delete=<?= $item['id'] ?>" class="btn btn-sm btn-danger"
                                                           onclick="return confirm('Are you sure you want to delete this booking?')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                                <nav aria-label="Page navigation">
                                    <ul class="pagination justify-content-center">
                                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page - 1 ?><?= isset($_GET['status']) ? '&status=' . htmlspecialchars($_GET['status']) : '' ?><?= isset($_GET['query']) ? '&query=' . htmlspecialchars($_GET['query']) : '' ?>" tabindex="-1">Previous</a>
                                        </li>
                                        
                                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                            <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?><?= isset($_GET['status']) ? '&status=' . htmlspecialchars($_GET['status']) : '' ?><?= isset($_GET['query']) ? '&query=' . htmlspecialchars($_GET['query']) : '' ?>">
                                                    <?= $i ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page + 1 ?><?= isset($_GET['status']) ? '&status=' . htmlspecialchars($_GET['status']) : '' ?><?= isset($_GET['query']) ? '&query=' . htmlspecialchars($_GET['query']) : '' ?>">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Footer -->
                <footer class="bg-white sticky-footer">
                    <div class="container my-auto">
                        <div class="copyright text-center my-auto">
                            <span>Copyright &copy; Twilight Events 2025</span>
                        </div>
                    </div>
                </footer>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>