<?php
require_once __DIR__ . '/includes/db_connect.php';
// Get all categories with their subcategories
try {
    $categories = $db->query("
        SELECT vc.id, vc.name, vc.icon, 
               GROUP_CONCAT(vs.id || '|' || vs.name || '|' || vs.slug, '||') AS subcategories
        FROM venue_categories vc
        LEFT JOIN venue_subcategories vs ON vc.id = vs.category_id
        GROUP BY vc.id
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching categories: " . $e->getMessage());
}

// Ensure $categories is an array
if ($categories === null || empty($categories)) {
    $categories = [];
}

// Process subcategories
foreach ($categories as &$category) {
    $category['subcategories'] = array_map(function($item) {
        list($id, $name, $slug) = explode('|', $item);
        return ['id' => $id, 'name' => $name, 'slug' => $slug];
    }, explode('||', $category['subcategories'] ?? ''));
}
unset($category); // Break the reference
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Venue Categories | Dream Venue</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #8d0751;
            --secondary: #ff6b9d;
            --light-bg: #f9f0f5;
        }
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
        }
        .hero-section {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 5rem 0;
            margin-bottom: 3rem;
        }
        .category-card {
            border-radius: 12px;
            transition: all 0.3s ease;
            background-color: white;
            overflow: hidden;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0,0,0,0.15);
        }
        .category-icon {
            font-size: 2.5rem;
            color: var(--primary);
        }
        .subcategory-card {
            border-radius: 8px;
            transition: all 0.2s ease;
            background-color: var(--light-bg);
            border-left: 4px solid var(--secondary);
        }
        .subcategory-card:hover {
            background-color: white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary);
        }
        .nav-pills .nav-link.active {
            background-color: var(--primary);
        }
        .nav-pills .nav-link {
            color: var(--primary);
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 fw-bold mb-3">Find Your Perfect Venue</h1>
            <p class="lead mb-4">Discover amazing venues for your special occasions</p>
            <a href="#categories" class="btn btn-light btn-lg px-4">
                <i class="bi bi-arrow-down me-2"></i> Browse Categories
            </a>
        </div>
    </section>
<!-- Add this inside your <body> before or after your hero section as needed -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">Dream Venue</a>
    <div class="ms-auto">
      <a href="index.php" class="btn btn-outline-primary">
        <i class="bi bi-house-door"></i> Back to Home
      </a>
    </div>
  </div>
</nav>
    <!-- Categories Section -->
    <div class="container mb-5" id="categories">
        <div class="row g-4">
            <?php foreach ($categories as $category): ?>
            <div class="col-md-4">
                <div class="category-card h-100 p-4 text-center">
                    <i class="bi <?= $category['icon'] ?> category-icon mb-3"></i>
                    <h3><?= htmlspecialchars($category['name']) ?></h3>
                    <p class="text-muted">Explore our <?= strtolower($category['name']) ?> venues</p>
                    
                    <div class="mt-4">
                        <?php foreach ($category['subcategories'] as $subcat): ?>
                            <a href="package.php?type=<?= $subcat['slug'] ?>" 
                               class="d-block subcategory-card p-3 mb-2 text-decoration-none text-dark">
                                <h6 class="mb-0"><?= htmlspecialchars($subcat['name']) ?></h6>
                                <small class="text-muted">View venues</small>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Why Choose Us Section -->
    <div class="bg-light py-5">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose Dream Venue?</h2>
            <div class="row g-4">
                <div class="col-md-4 text-center">
                    <i class="bi bi-stars text-primary" style="font-size: 2rem;"></i>
                    <h4 class="mt-3">Curated Selection</h4>
                    <p>Only the best venues that meet our quality standards</p>
                </div>
                <div class="col-md-4 text-center">
                    <i class="bi bi-currency-rupee text-primary" style="font-size: 2rem;"></i>
                    <h4 class="mt-3">Best Prices</h4>
                    <p>Competitive pricing with no hidden fees</p>
                </div>
                <div class="col-md-4 text-center">
                    <i class="bi bi-headset text-primary" style="font-size: 2rem;"></i>
                    <h4 class="mt-3">24/7 Support</h4>
                    <p>Dedicated team to assist you anytime</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>