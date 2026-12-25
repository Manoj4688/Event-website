<?php
// Database connection (adjust credentials as needed)
$dbFile = 'includes/venues.db'; // SQLite database file path
try {
    $pdo = new PDO("sqlite:$dbFile");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Corrected line
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
// Get and sanitize the type parameter
$type = isset($_GET['type']) ? trim($_GET['type']) : '';

// Map URL parameters to display names
$typeDisplayNames = [
    'wedding' => 'Wedding Venues',
    'wedding garden' => 'Destination Wedding Venues',
    'banquet' => 'Banquet Halls',
    'kalyana mantapa' => 'Kalyana Mantapa',
    'party hall' => 'Party Halls',
    'restaurant' => 'Restaurants',
    'roof top' => 'Rooftop Venues',
    'resort' => 'Resorts',
    'hotel' => 'Hotels',
    'get together' => 'Get Together Venues',
    'dinner party' => 'Dinner Party Venues',
    'corporate party' => 'Corporate Party Venues'
];

// Set page title
$pageTitle = isset($typeDisplayNames[$type]) ? $typeDisplayNames[$type] : 'All Venues';

// Prepare SQL query
if ($type) {
    $stmt = $pdo->prepare("SELECT * FROM venues WHERE type = :type ORDER BY name");
    $stmt->bindValue(':type', $type, PDO::PARAM_STR);
} else {
    $stmt = $pdo->prepare("SELECT * FROM venues ORDER BY type, name");
}
$stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($pageTitle); ?> - Event Venues</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f7f9fc;
    }
    .header-section {
      background-color: #8d0751;
      color: white;
      padding: 2rem 0;
      margin-bottom: 2rem;
    }
    .venue-card {
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      border-radius: 10px;
      overflow: hidden;
      margin-bottom: 20px;
      background-color: white;
    }
    .venue-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    .venue-img {
      height: 200px;
      object-fit: cover;
    }
    .btn-primary {
      background-color: #8d0751;
      border-color: #8d0751;
    }
    .btn-primary:hover {
      background-color: #6a0540;
      border-color: #6a0540;
    }
    .back-btn {
      color: white;
      text-decoration: none;
    }
    .back-btn:hover {
      color: #f0f0f0;
    }
    .no-venues {
      min-height: 300px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .venue-type-badge {
      background-color: #e9ecef;
      color: #495057;
      font-size: 0.8rem;
    }
  </style>
</head>
<body>
  <!-- Header Section -->
  <div class="header-section">
    <div class="container">
      <a href="venue.html" class="back-btn mb-3 d-inline-flex align-items-center">
        <i class="bi bi-arrow-left me-2"></i> Back to Categories
      </a>
      <h1 class="text-center"><?php echo htmlspecialchars($pageTitle); ?></h1>
    </div>
  </div>

  <!-- Venues Listing -->
  <div class="container py-4">
    <div class="row">
      <?php if ($stmt->rowCount() > 0): ?>
        <?php while ($venue = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
          <div class="col-md-4 mb-4">
            <div class="card venue-card h-100">
              <img src="<?php echo htmlspecialchars($venue['image_url'] ?? 'images/default-venue.jpg'); ?>" 
                   class="card-img-top venue-img" 
                   alt="<?php echo htmlspecialchars($venue['name']); ?>">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <h5 class="card-title mb-0"><?php echo htmlspecialchars($venue['name']); ?></h5>
                  <span class="badge venue-type-badge"><?php echo htmlspecialchars($venue['type']); ?></span>
                </div>
                <p class="card-text text-muted">
                  <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($venue['location']); ?>
                </p>
                <div class="d-flex justify-content-between mb-3">
                  <span><i class="bi bi-people"></i> <?php echo htmlspecialchars($venue['capacity']); ?> guests</span>
                  <span class="fw-bold">₹<?php echo htmlspecialchars($venue['price']); ?>/day</span>
                </div>
                <div class="d-grid">
                  <a href="venue_details.php?id=<?php echo $venue['id']; ?>" class="btn btn-primary">
                    View Details
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="col-12">
          <div class="card no-venues">
            <div class="card-body text-center py-5">
              <h3 class="text-muted mb-4">No venues found in this category</h3>
              <a href="venue.html" class="btn btn-primary btn-lg">
                <i class="bi bi-arrow-left me-2"></i> Browse All Categories
              </a>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>