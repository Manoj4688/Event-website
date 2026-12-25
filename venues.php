<?php
session_start();
// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Database connection
require_once __DIR__ . '/includes/db_connect.php';

// Process deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $stmt = $db->prepare("DELETE FROM venues WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $successMessage = "Venue deleted successfully.";
    } catch (PDOException $e) {
        $errorMessage = "Error deleting venue: " . $e->getMessage();
    }
}

// Handle form submission for adding/editing venue
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_venue'])) {
    try {
        // Validate required fields
        $requiredFields = ['name', 'subcategory_id', 'description', 'address', 'price', 'capacity', 'image_url', 'phone', 'email'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Field $field is required.");
            }
        }
        
        // Prepare data
        $data = [
            'subcategory_id' => $_POST['subcategory_id'],
            'name' => $_POST['name'],
            'description' => $_POST['description'],
            'address' => $_POST['address'],
            'price' => $_POST['price'],
            'capacity' => $_POST['capacity'],
            'rating' => $_POST['rating'] ?? 0,
            'image_url' => $_POST['image_url'],
            'phone' => $_POST['phone'],
            'email' => $_POST['email'],
            'website' => $_POST['website'] ?? null,
            'amenities' => $_POST['amenities'] ?? null
        ];
        
        // Update or insert
        if (isset($_POST['venue_id']) && is_numeric($_POST['venue_id'])) {
            // Update existing venue
            $sql = "UPDATE venues SET 
                subcategory_id = :subcategory_id,
                name = :name,
                description = :description,
                address = :address,
                price = :price,
                capacity = :capacity,
                rating = :rating,
                image_url = :image_url,
                phone = :phone,
                email = :email,
                website = :website,
                amenities = :amenities
                WHERE id = :id";
            $data['id'] = $_POST['venue_id'];
            
            $stmt = $db->prepare($sql);
            $stmt->execute($data);
            
            $successMessage = "Venue updated successfully.";
        } else {
            // Insert new venue
            $sql = "INSERT INTO venues (
                subcategory_id, name, description, address, price, capacity, rating, image_url, phone, email, website, amenities
            ) VALUES (
                :subcategory_id, :name, :description, :address, :price, :capacity, :rating, :image_url, :phone, :email, :website, :amenities
            )";
            
            $stmt = $db->prepare($sql);
            $stmt->execute($data);
            
            $successMessage = "Venue added successfully.";
        }
    } catch (Exception $e) {
        $errorMessage = "Error: " . $e->getMessage();
    }
}

// Handle edit venue request
$editVenue = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    try {
        $stmt = $db->prepare("SELECT * FROM venues WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $editVenue = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$editVenue) {
            $errorMessage = "Venue not found.";
        }
    } catch (PDOException $e) {
        $errorMessage = "Error fetching venue: " . $e->getMessage();
    }
}

// Get all subcategories for the dropdown
try {
    $subcategoriesStmt = $db->query("
        SELECT s.*, c.name as category_name 
        FROM venue_subcategories s
        JOIN venue_categories c ON s.category_id = c.id
        ORDER BY c.name, s.name
    ");
    $subcategories = $subcategoriesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Error fetching subcategories: " . $e->getMessage();
    $subcategories = [];
}

// Get venue details if ID is specified
$venue = null;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    try {
        $stmt = $db->prepare("
            SELECT v.*, s.name as subcategory_name, c.name as category_name
            FROM venues v
            JOIN venue_subcategories s ON v.subcategory_id = s.id
            JOIN venue_categories c ON s.category_id = c.id
            WHERE v.id = ?
        ");
        $stmt->execute([$_GET['id']]);
        $venue = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$venue) {
            $errorMessage = "Venue not found.";
        }
    } catch (PDOException $e) {
        $errorMessage = "Error fetching venue: " . $e->getMessage();
    }
}

// Get all venues for listing with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

try {
    // Get total count for pagination
    $countStmt = $db->query("SELECT COUNT(*) FROM venues");
    $totalVenues = $countStmt->fetchColumn();
    $totalPages = ceil($totalVenues / $perPage);
    
    // Apply filters if any
    $whereClause = "";
    $params = [];
    
    if (isset($_GET['subcategory']) && !empty($_GET['subcategory'])) {
        $whereClause = "WHERE v.subcategory_id = ?";
        $params[] = $_GET['subcategory'];
    }
    
    if (isset($_GET['query']) && !empty($_GET['query'])) {
        if (empty($whereClause)) {
            $whereClause = "WHERE";
        } else {
            $whereClause .= " AND";
        }
        $whereClause .= " (v.name LIKE ? OR v.address LIKE ?)";
        $searchTerm = '%' . $_GET['query'] . '%';
        $params = array_merge($params, [$searchTerm, $searchTerm]);
    }
    
    // Get venues with pagination
    $sql = "
        SELECT v.*, s.name as subcategory_name, c.name as category_name
        FROM venues v
        JOIN venue_subcategories s ON v.subcategory_id = s.id
        JOIN venue_categories c ON s.category_id = c.id
        $whereClause
        ORDER BY v.name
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
    $venues = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $errorMessage = "Error fetching venues: " . $e->getMessage();
    $venues = [];
    $totalPages = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Venues | Twilight Events</title>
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
                    <h1 class="h2">Manage Venues</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">Export</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary">Print</button>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addVenueModal">
                            <i class="bi bi-plus-circle"></i> Add New Venue
                        </button>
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
                
                <?php if ($venue): ?>
                    <!-- Venue Detail View -->
                    <div class="card shadow mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">Venue Details</h6>
                            <div>
                                <a href="venues.php?edit=<?= $venue['id'] ?>" class="btn btn-sm btn-primary me-2">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="venues.php" class="btn btn-sm btn-secondary">Back to List</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <img src="<?= htmlspecialchars($venue['image_url']) ?>" class="img-fluid rounded mb-3" alt="<?= htmlspecialchars($venue['name']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <h4><?= htmlspecialchars($venue['name']) ?></h4>
                                    <p class="text-muted">
                                        <span class="badge bg-primary"><?= htmlspecialchars($venue['category_name']) ?></span>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($venue['subcategory_name']) ?></span>
                                    </p>
                                    
                                    <h5 class="mt-4">Details</h5>
                                    <dl class="row">
                                        <dt class="col-sm-4">Address</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($venue['address']) ?></dd>
                                        
                                        <dt class="col-sm-4">Price</dt>
                                        <dd class="col-sm-8">₹<?= number_format($venue['price']) ?></dd>
                                        
                                        <dt class="col-sm-4">Capacity</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($venue['capacity']) ?> guests</dd>
                                        
                                        <dt class="col-sm-4">Rating</dt>
                                        <dd class="col-sm-8">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= $venue['rating']): ?>
                                                    <i class="bi bi-star-fill text-warning"></i>
                                                <?php elseif ($i - 0.5 <= $venue['rating']): ?>
                                                    <i class="bi bi-star-half text-warning"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-star text-warning"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                            (<?= $venue['rating'] ?>)
                                        </dd>
                                    </dl>
                                    
                                    <h5 class="mt-4">Contact</h5>
                                    <dl class="row">
                                        <dt class="col-sm-4">Phone</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($venue['phone']) ?></dd>
                                        
                                        <dt class="col-sm-4">Email</dt>
                                        <dd class="col-sm-8"><?= htmlspecialchars($venue['email']) ?></dd>
                                        
                                        <dt class="col-sm-4">Website</dt>
                                        <dd class="col-sm-8">
                                            <?php if (!empty($venue['website'])): ?>
                                                <a href="<?= htmlspecialchars($venue['website']) ?>" target="_blank"><?= htmlspecialchars($venue['website']) ?></a>
                                            <?php else: ?>
                                                Not specified
                                            <?php endif; ?>
                                        </dd>
                                    </dl>
                                </div>
                            </div>
                            
                            <div class="row mt-4">
                                <div class="col-12">
                                    <h5>Description</h5>
                                    <p><?= nl2br(htmlspecialchars($venue['description'])) ?></p>
                                    
                                    <h5 class="mt-3">Amenities</h5>
                                    <?php if (!empty($venue['amenities'])): ?>
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php foreach (explode(',', $venue['amenities']) as $amenity): ?>
                                                <span class="badge bg-light text-dark"><?= trim(htmlspecialchars($amenity)) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p>No amenities listed.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="mt-4 d-flex">
                                <a href="venues.php?edit=<?= $venue['id'] ?>" class="btn btn-primary me-2">
                                    <i class="bi bi-pencil"></i> Edit Venue
                                </a>
                                <a href="venues.php?delete=<?= $venue['id'] ?>" class="btn btn-danger" 
                                   onclick="return confirm('Are you sure you want to delete this venue?')">
                                    <i class="bi bi-trash"></i> Delete Venue
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Venues List View -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <form class="row g-3" method="get">
                                <div class="col-md-5">
                                    <div class="input-group">
                                        <input type="text" class="form-control" placeholder="Search venues" name="query" value="<?= htmlspecialchars($_GET['query'] ?? '') ?>">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="bi bi-search"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" name="subcategory">
                                        <option value="">All Categories</option>
                                        <?php foreach ($subcategories as $subcategory): ?>
                                            <option value="<?= $subcategory['id'] ?>" <?= (isset($_GET['subcategory']) && $_GET['subcategory'] == $subcategory['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($subcategory['category_name'] . ' - ' . $subcategory['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                                </div>
                                <div class="col-md-2">
                                    <a href="venues.php" class="btn btn-secondary w-100">Reset</a>
                                </div>
                            </form>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Category</th>
                                            <th>Location</th>
                                            <th>Capacity</th>
                                            <th>Price</th>
                                            <th>Rating</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($venues)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center">No venues found.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($venues as $item): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                                    <td>
                                                        <span class="badge bg-primary"><?= htmlspecialchars($item['category_name']) ?></span>
                                                        <span class="badge bg-secondary"><?= htmlspecialchars($item['subcategory_name']) ?></span>
                                                    </td>
                                                    <td><?= htmlspecialchars($item['address']) ?></td>
                                                    <td><?= htmlspecialchars($item['capacity']) ?> guests</td>
                                                    <td>₹<?= number_format($item['price']) ?></td>
                                                    <td>
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <?php if ($i <= $item['rating']): ?>
                                                                <i class="bi bi-star-fill text-warning"></i>
                                                            <?php elseif ($i - 0.5 <= $item['rating']): ?>
                                                                <i class="bi bi-star-half text-warning"></i>
                                                            <?php else: ?>
                                                                <i class="bi bi-star text-warning"></i>
                                                            <?php endif; ?>
                                                        <?php endfor; ?>
                                                    </td>
                                                    <td>
                                                        <a href="venues.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-info">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <a href="venues.php?edit=<?= $item['id'] ?>" class="btn btn-sm btn-primary">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <a href="venues.php?delete=<?= $item['id'] ?>" class="btn btn-sm btn-danger"
                                                           onclick="return confirm('Are you sure you want to delete this venue?')">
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
                                            <a class="page-link" href="?page=<?= $page - 1 ?><?= isset($_GET['subcategory']) ? '&subcategory=' . htmlspecialchars($_GET['subcategory']) : '' ?><?= isset($_GET['query']) ? '&query=' . htmlspecialchars($_GET['query']) : '' ?>" tabindex="-1">Previous</a>
                                        </li>
                                        
                                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                            <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?><?= isset($_GET['subcategory']) ? '&subcategory=' . htmlspecialchars($_GET['subcategory']) : '' ?><?= isset($_GET['query']) ? '&query=' . htmlspecialchars($_GET['query']) : '' ?>">
                                                    <?= $i ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                            <a class="page-link" href="?page=<?= $page + 1 ?><?= isset($_GET['subcategory']) ? '&subcategory=' . htmlspecialchars($_GET['subcategory']) : '' ?><?= isset($_GET['query']) ? '&query=' . htmlspecialchars($_GET['query']) : '' ?>">Next</a>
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
    
    <!-- Add/Edit Venue Modal -->
    <div class="modal fade" id="addVenueModal" tabindex="-1" aria-labelledby="addVenueModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addVenueModalLabel"><?= isset($editVenue) ? 'Edit Venue' : 'Add New Venue' ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <?php if (isset($editVenue)): ?>
                            <input type="hidden" name="venue_id" value="<?= $editVenue['id'] ?>">
                        <?php endif; ?>
                        
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label for="name" class="form-label">Venue Name</label>
                                <input type="text" class="form-control" id="name" name="name" required 
                                       value="<?= isset($editVenue) ? htmlspecialchars($editVenue['name']) : '' ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="subcategory_id" class="form-label">Category</label>
                                <select class="form-select" id="subcategory_id" name="subcategory_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($subcategories as $subcategory): ?>
                                        <option value="<?= $subcategory['id'] ?>" <?= (isset($editVenue) && $editVenue['subcategory_id'] == $subcategory['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($subcategory['category_name'] . ' - ' . $subcategory['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required><?= isset($editVenue) ? htmlspecialchars($editVenue['description']) : '' ?></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" class="form-control" id="address" name="address" required
                                       value="<?= isset($editVenue) ? htmlspecialchars($editVenue['address']) : '' ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="capacity" class="form-label">Capacity (guests)</label>
                                <input type="number" class="form-control" id="capacity" name="capacity" required min="1"
                                       value="<?= isset($editVenue) ? htmlspecialchars($editVenue['capacity']) : '' ?>">
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="price" class="form-label">Price (₹)</label>
                                <input type="number" class="form-control" id="price" name="price" required min="0"
                                       value="<?= isset($editVenue) ? htmlspecialchars($editVenue['price']) : '' ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="rating" class="form-label">Rating (0-5)</label>
                                <input type="number" class="form-control" id="rating" name="rating" min="0" max="5" step="0.1"
                                       value="<?= isset($editVenue) ? htmlspecialchars($editVenue['rating']) : '0' ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="image_url" class="form-label">Image URL</label>
                            <input type="text" class="form-control" id="image_url" name="image_url" required
                                   value="<?= isset($editVenue) ? htmlspecialchars($editVenue['image_url']) : '' ?>">
                            <div class="form-text">Enter a valid URL for the venue image.</div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="text" class="form-control" id="phone" name="phone" required
                                       value="<?= isset($editVenue) ? htmlspecialchars($editVenue['phone']) : '' ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required
                                       value="<?= isset($editVenue) ? htmlspecialchars($editVenue['email']) : '' ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="website" class="form-label">Website (optional)</label>
                            <input type="url" class="form-control" id="website" name="website"
                                   value="<?= isset($editVenue) ? htmlspecialchars($editVenue['website']) : '' ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="amenities" class="form-label">Amenities (comma separated)</label>
                            <textarea class="form-control" id="amenities" name="amenities" rows="2"><?= isset($editVenue) ? htmlspecialchars($editVenue['amenities']) : '' ?></textarea>
                            <div class="form-text">E.g., "Free WiFi, Parking, Catering, Sound System"</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="save_venue" class="btn btn-primary">Save Venue</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-load the edit modal if edit parameter exists
        <?php if (isset($editVenue)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            var venueModal = new bootstrap.Modal(document.getElementById('addVenueModal'));
            venueModal.show();
        });
        <?php endif; ?>
    </script>
</body>
</html>