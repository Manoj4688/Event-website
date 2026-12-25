
<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Database connection
require_once __DIR__ . '/includes/db_connect.php';

// Process deletion if requested
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $db->prepare("DELETE FROM contact_inquiries WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $successMessage = "Consultation deleted successfully.";
    } catch (PDOException $e) {
        $errorMessage = "Error deleting consultation: " . $e->getMessage();
    }
}

// Handle status update (e.g., marking as contacted)
if (isset($_POST['update_status']) && isset($_POST['consultation_id'])) {
    try {
        // In a real application, you would have a status field to update
        // For this example, we'll just redirect with a success message
        $successMessage = "Status updated successfully.";
    } catch (PDOException $e) {
        $errorMessage = "Error updating status: " . $e->getMessage();
    }
}

// Get consultation details if ID is specified
$consultation = null;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    try {
        $stmt = $db->prepare("SELECT * FROM contact_inquiries WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $consultation = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $errorMessage = "Error fetching consultation details: " . $e->getMessage();
    }
}

// Pagination and Search
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$searchQuery = $_GET['query'] ?? '';
$whereClause = '';
$params = [];

if (!empty($searchQuery)) {
    $whereClause = " WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR partner_name LIKE ? OR query_type LIKE ? OR details LIKE ?";
    $params = array_fill(0, 6, '%' . $searchQuery . '%'); // Bind to all searchable text fields
}

try {
    // Get total count for pagination
    $countSql = "SELECT COUNT(*) FROM contact_inquiries" . $whereClause;
    $countStmt = $db->prepare($countSql);
    $countStmt->execute($params);
    $totalConsultations = $countStmt->fetchColumn();
    $totalPages = ceil($totalConsultations / $limit);

    // Get consultations for the current page
    $baseSql = "SELECT * FROM contact_inquiries";
    $sql = $baseSql . $whereClause . " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($sql);

    // Bind search parameters
    for ($i = 0; $i < count($params); $i++) {
        $stmt->bindValue(($i + 1), $params[$i], PDO::PARAM_STR);
    }

    // Bind limit and offset
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();
    $consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Error fetching consultations: " . $e->getMessage();
    $consultations = []; // Ensure consultations is an empty array on error
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultations | Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fc; }
        .wrapper { display: flex; }
        #sidebar { min-width: 250px; max-width: 250px; background: #343a40; color: #fff; transition: all 0.3s; }
        #sidebar.active { margin-left: -250px; }
        #sidebar .sidebar-header { padding: 20px; background: #343a40; }
        #sidebar ul.components { padding: 20px 0; border-bottom: 1px solid #47748b; }
        #sidebar ul p { color: #fff; padding: 10px; }
        #sidebar ul li a { padding: 10px; font-size: 1.1em; display: block; color: #fff; text-decoration: none; }
        #sidebar ul li a:hover { color:rgb(64, 52, 59); background: #fff; }
        #content { width: 100%; padding: 20px; min-height: 100vh; transition: all 0.3s; }
        .navbar { padding: 15px 10px; background: #fff; border: none; border-radius: 0; margin-bottom: 40px; box-shadow: 1px 1px 3px rgba(0, 0, 0, 0.1); }
        .navbar-btn { box-shadow: none; outline: none; }
        .line { width: 100%; height: 1px; border-bottom: 1px dashed #ddd; margin: 40px 0; }
        .table-responsive { overflow-x: auto; }
        .table thead th { background-color: #e9ecef; }
    </style>
</head>
<body>
    <div class="wrapper">
        <nav id="sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
            </div>
            <ul class="list-unstyled components">
                <li><a href="index_admin.php"><i class="fas fa-fw fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="bookings.php"><i class="fas fa-fw fa-calendar-check"></i> Bookings</a></li>
                <li class="active"><a href="consultations.php"><i class="fas fa-fw fa-comments"></i> Consultations</a></li>
                <li><a href="venues.php"><i class="fas fa-fw fa-building"></i> Venues</a></li>
                <li><a href="logout.php"><i class="fas fa-fw fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>

        <div id="content">
            <nav class="navbar navbar-expand-lg navbar-light bg-light">
                <div class="container-fluid">
                    <button type="button" id="sidebarCollapse" class="btn btn-info">
                        <i class="fas fa-align-left"></i>
                        <span>Toggle Sidebar</span>
                    </button>
                    <form class="d-flex ms-auto" method="GET">
                        <input class="form-control me-2" type="search" placeholder="Search consultations" aria-label="Search" name="query" value="<?= htmlspecialchars($searchQuery) ?>">
                        <button class="btn btn-outline-success" type="submit">Search</button>
                    </form>
                </div>
            </nav>

            <main class="container-fluid">
                <h1 class="h3 mb-4 text-gray-800">Consultations</h1>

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

                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">All Consultations</h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($consultations)): ?>
                            <p>No consultations found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>First Name</th>
                                            <th>Last Name</th>
                                            <th>Email</th>
                                            <th>Partner Name</th>
                                            <th>Query Type</th>
                                            <th>Guest Amount</th>
                                            <th>Details</th>
                                            <th>About You</th>
                                            <th>How Heard</th>
                                            <th>Created At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($consultations as $consult): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($consult['id']) ?></td>
                                                <td><?= htmlspecialchars($consult['first_name']) ?></td>
                                                <td><?= htmlspecialchars($consult['last_name']) ?></td>
                                                <td><?= htmlspecialchars($consult['email']) ?></td>
                                                <td><?= htmlspecialchars($consult['partner_name']) ?></td>
                                                <td><?= htmlspecialchars($consult['query_type']) ?></td>
                                                <td><?= htmlspecialchars($consult['guest_amount']) ?></td>
                                                <td><?= htmlspecialchars($consult['details']) ?></td>
                                                <td><?= htmlspecialchars($consult['about_you']) ?></td>
                                                <td><?= htmlspecialchars($consult['how_heard']) ?></td>
                                                <td><?= htmlspecialchars($consult['created_at']) ?></td>
                                                <td>
                                                    <a href="?delete=<?= $consult['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this consultation?');">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <?php if ($totalPages > 1): ?>
                                <nav aria-label="Page navigation example">
                                    <ul class="pagination justify-content-center">
                                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page - 1 ?><?= isset($_GET['query']) ? '&query=' . htmlspecialchars($_GET['query']) : '' ?>">Previous</a>
                                        </li>
                                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                            <li class="page-item <?= ($page === $i) ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?><?= isset($_GET['query']) ? '&query=' . htmlspecialchars($_GET['query']) : '' ?>">
                                                    <?= $i ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page + 1 ?><?= isset($_GET['query']) ? '&query=' . htmlspecialchars($_GET['query']) : '' ?>">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarCollapse').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>