<?php
// Database connection
require_once __DIR__ . '/includes/db_connect.php';

// Get the subcategory slug from URL
$subcategorySlug = $_GET['type'] ?? '';

if (empty($subcategorySlug)) {
    header("HTTP/1.0 400 Bad Request");
    die("Invalid subcategory type.");
}

// Get subcategory details
try {
    $subcategoryStmt = $db->prepare("
        SELECT vs.*, vc.name AS category_name, vc.icon AS category_icon
        FROM venue_subcategories vs
        JOIN venue_categories vc ON vs.category_id = vc.id
        WHERE vs.slug = ?
    ");
    $subcategoryStmt->execute([$subcategorySlug]);
    $subcategory = $subcategoryStmt->fetch(PDO::FETCH_ASSOC);

    if (!$subcategory) {
        header("HTTP/1.0 404 Not Found");
        die("Subcategory not found");
    }
} catch (PDOException $e) {
    die("Error fetching subcategory details: " . $e->getMessage());
}

// Get venues for this subcategory
try {
    $venuesStmt = $db->prepare("
        SELECT * FROM venues 
        WHERE subcategory_id = ?
        ORDER BY rating DESC, price ASC
    ");
    $venuesStmt->execute([$subcategory['id']]);
    $venues = $venuesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching venues: " . $e->getMessage());
}

// Ensure $venues is an array
if ($venues === null) {
    $venues = [];
}

// Get related subcategories (for sidebar)
try {
    $relatedSubcategoriesStmt = $db->prepare("
        SELECT * FROM venue_subcategories
        WHERE category_id = ? AND id != ?
        LIMIT 3
    ");
    $relatedSubcategoriesStmt->execute([$subcategory['category_id'], $subcategory['id']]);
    $relatedSubcategories = $relatedSubcategoriesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching related subcategories: " . $e->getMessage());
}

// Ensure $relatedSubcategories is an array
if ($relatedSubcategories === null) {
    $relatedSubcategories = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($subcategory['name']) ?> Venues | Dream Venue</title>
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
        }
        .hero-section {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 4rem 0;
            margin-bottom: 2rem;
        }
        .venue-card {
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: none;
            box-shadow: 0 4px 8px rgba(0,0,0,0.08);
        }
        .venue-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 20px rgba(0,0,0,0.15);
        }
        .venue-img {
            height: 200px;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .venue-card:hover .venue-img {
            transform: scale(1.03);
        }
        .price-tag {
            font-size: 1.2rem;
            color: var(--primary);
            font-weight: bold;
        }
        .amenity-badge {
            background-color: var(--light-bg);
            color: var(--primary);
            font-size: 0.8rem;
        }
        .sidebar-card {
            border-radius: 10px;
            background-color: var(--light-bg);
            border-left: 4px solid var(--secondary);
        }
        .sticky-sidebar {
            position: sticky;
            top: 20px;
        }
        .rating-stars {
            color: #ffc107;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb bg-transparent p-0">
                            <li class="breadcrumb-item"><a href="venue.php" class="text-white">Categories</a></li>
                            <li class="breadcrumb-item"><a href="#" class="text-white"><?= htmlspecialchars($subcategory['category_name']) ?></a></li>
                            <li class="breadcrumb-item active text-white" aria-current="page"><?= htmlspecialchars($subcategory['name']) ?></li>
                        </ol>
                    </nav>
                    <h1 class="display-5 fw-bold mb-3"><?= htmlspecialchars($subcategory['name']) ?> Venues</h1>
                    <p class="lead mb-0"><?= count($venues) ?> venues available</p>
                </div>
                <div class="col-md-4 text-end">
                    <i class="bi <?= $subcategory['category_icon'] ?>" style="font-size: 4rem; opacity: 0.2;"></i>
                </div>
            </div>
        </div>
    </section>

    <div class="container mb-5">
        <div class="row g-4">
            <!-- Main Content -->
            <div class="col-lg-9">
                <!-- Sorting Options -->
                <div class="card mb-4">
                    <div class="card-body py-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="me-3">Sort by:</span>
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-outline-primary active">Rating</button>
                                    <button type="button" class="btn btn-outline-primary">Price (Low to High)</button>
                                    <button type="button" class="btn btn-outline-primary">Capacity</button>
                                </div>
                            </div>
                            <div>
                                <span class="me-2">View:</span>
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-outline-primary"><i class="bi bi-grid"></i></button>
                                    <button type="button" class="btn btn-outline-primary"><i class="bi bi-list-ul"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Venues List -->
                <div class="row g-4">
                    <?php if (empty($venues)): ?>
                        <div class="col-12">
                            <div class="card text-center py-5">
                                <i class="bi bi-building-x text-muted" style="font-size: 3rem;"></i>
                                <h3 class="mt-3">No venues found</h3>
                                <p class="text-muted">We don't have any venues in this category yet</p>
                                <a href="venue.php" class="btn btn-primary">Browse Other Categories</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($venues as $venue): ?>
                        <div class="col-md-6">
                            <div class="card venue-card h-100">
                                <div class="position-relative">
                                    <img src="<?= htmlspecialchars($venue['image_url']) ?>" 
                                         class="card-img-top venue-img" 
                                         alt="<?= htmlspecialchars($venue['name']) ?>">
                                    <div class="position-absolute top-0 end-0 m-2">
                                        <span class="badge bg-success">
                                            <i class="bi bi-star-fill"></i> <?= $venue['rating'] ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title mb-0"><?= htmlspecialchars($venue['name']) ?></h5>
                                        <span class="price-tag">₹<?= number_format($venue['price']) ?></span>
                                    </div>
                                    <p class="card-text text-muted">
                                        <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($venue['address']) ?>
                                    </p>
                                    
                                    <div class="d-flex flex-wrap gap-1 mb-3">
                                        <span class="badge amenity-badge">
                                            <i class="bi bi-people"></i> <?= $venue['capacity'] ?> guests
                                        </span>
                                        <?php if ($venue['amenities']): ?>
                                            <?php foreach (explode(',', $venue['amenities']) as $amenity): ?>
                                                <span class="badge amenity-badge"><?= trim($amenity) ?></span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <p class="card-text"><?= htmlspecialchars(substr($venue['description'], 0, 100)) ?>...</p>
                                    
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="venue_details.php?id=<?= $venue['id'] ?>" 
                                           class="btn btn-outline-primary me-md-2">
                                            <i class="bi bi-eye"></i> View Details
                                        </a>
                                        <button class="btn btn-primary" data-bs-toggle="modal" 
                                                data-bs-target="#inquiryModal" data-venue-id="<?= $venue['id'] ?>"
                                                data-venue-name="<?= htmlspecialchars($venue['name']) ?>">
                                            <i class="bi bi-envelope"></i> Enquire
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Pagination -->
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <li class="page-item disabled">
                            <a class="page-link" href="#" tabindex="-1">Previous</a>
                        </li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                        <li class="page-item">
                            <a class="page-link" href="#">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="sticky-sidebar">
                    <!-- Related Categories -->
                    <div class="card sidebar-card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">More <?= htmlspecialchars($subcategory['category_name']) ?> Venues</h5>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($relatedSubcategories as $related): ?>
                                <li class="list-group-item bg-transparent px-0 py-2">
                                    <a href="package.php?type=<?= $related['slug'] ?>" class="text-decoration-none">
                                        <i class="bi bi-arrow-right-short text-primary"></i> <?= htmlspecialchars($related['name']) ?>
                                    </a>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Quick Filters -->
                    <div class="card sidebar-card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Filter Venues</h5>
                            <div class="mb-3">
                                <label class="form-label">Price Range</label>
                                <input type="range" class="form-range" min="0" max="1000000" step="10000" 
                                       id="priceRange" value="500000">
                                <div class="d-flex justify-content-between">
                                    <small>₹0</small>
                                    <small>₹<span id="priceRangeValue">5,00,000</span>+</small>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Capacity</label>
                                <select class="form-select">
                                    <option>Any</option>
                                    <option>1-50</option>
                                    <option>50-100</option>
                                    <option>100-200</option>
                                    <option>200+</option>
                                </select>
                            </div>
                            <button class="btn btn-primary w-100">Apply Filters</button>
                        </div>
                    </div>
                    
                    <!-- Why Book With Us -->
                    <div class="card sidebar-card">
                        <div class="card-body">
                            <h5 class="card-title">Why Book With Us?</h5>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i> Best Price Guarantee</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i> Verified Venues</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-primary me-2"></i> 24/7 Support</li>
                                <li><i class="bi bi-check-circle-fill text-primary me-2"></i> Easy Cancellation</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Inquiry Modal -->
    <div class="modal fade" id="inquiryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Enquire About <span id="modalVenueName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="inquiryForm">
                        <div class="mb-3">
                            <label class="form-label">Your Name</label>
                            <input type="text" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Event Date</label>
                            <input type="date" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" form="inquiryForm" class="btn btn-primary">Send Enquiry</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Price range display
        document.getElementById('priceRange').addEventListener('input', function() {
            document.getElementById('priceRangeValue').textContent = 
                new Intl.NumberFormat().format(this.value);
        });

        // Inquiry modal
        const inquiryModal = document.getElementById('inquiryModal');
        if (inquiryModal) {
            inquiryModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const venueName = button.getAttribute('data-venue-name');
                document.getElementById('modalVenueName').textContent = venueName;
            });
        }

        // Simulate filtering
        document.querySelectorAll('.btn-outline-primary').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelector('.btn-outline-primary.active').classList.remove('active');
                this.classList.add('active');
                // In real implementation, this would filter the venues
            });
        });
    </script>
</body>
</html>