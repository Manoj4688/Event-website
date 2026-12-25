<?php
// Database connection
require_once __DIR__ . '/includes/db_connect.php';

// Get venue ID from URL
$venueId = $_GET['id'] ?? 0;

// Get venue details with category information
$venue = $db->prepare("
    SELECT v.*, s.name AS subcategory_name, s.slug AS subcategory_slug, 
           c.name AS category_name, c.icon AS category_icon
    FROM venues v
    JOIN subcategories s ON v.subcategory_id = s.id
    JOIN categories c ON s.category_id = c.id
    WHERE v.id = ?
");
$venue->execute([$venueId]);
$venue = $venue->fetch(PDO::FETCH_ASSOC);

if (!$venue) {
    header("Location: venue.php");
    exit();
}

// Get similar venues (from same subcategory)
$similarVenues = $db->prepare("
    SELECT id, name, image_url, price, rating 
    FROM venues 
    WHERE subcategory_id = ? AND id != ?
    ORDER BY rating DESC 
    LIMIT 3
");
$similarVenues->execute([$venue['subcategory_id'], $venueId]);
$similarVenues = $similarVenues->fetchAll(PDO::FETCH_ASSOC);

// Get all photos for gallery (in real app this would come from a separate table)
$galleryPhotos = [
    $venue['image_url'],
    'images/venue-gallery1.jpg',
    'images/venue-gallery2.jpg',
    'images/venue-gallery3.jpg'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($venue['name']) ?> | Dream Venue</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #8d0751;
            --secondary: #ff6b9d;
            --light-bg: #f9f0f5;
        }
        .venue-hero {
            height: 60vh;
            object-fit: cover;
            width: 100%;
        }
        .amenity-icon {
            font-size: 1.5rem;
            color: var(--primary);
        }
        .gallery-img {
            height: 200px;
            object-fit: cover;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .gallery-img:hover {
            transform: scale(1.03);
        }
        .sticky-booking {
            position: sticky;
            top: 20px;
        }
        .nav-pills .nav-link.active {
            background-color: var(--primary);
        }
        .nav-pills .nav-link {
            color: var(--primary);
        }
        .similar-venue-card {
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .similar-venue-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <!-- Venue Hero Image -->
    <div class="position-relative">
        <img src="<?= htmlspecialchars($venue['image_url']) ?>" 
             class="venue-hero w-100" 
             alt="<?= htmlspecialchars($venue['name']) ?>">
        <div class="position-absolute bottom-0 start-0 p-4 bg-dark bg-opacity-50 w-100">
            <div class="container">
                <h1 class="text-white display-4 fw-bold"><?= htmlspecialchars($venue['name']) ?></h1>
                <div class="d-flex align-items-center">
                    <div class="text-warning me-3">
                        <?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$venue['rating']) ?>
                    </div>
                    <span class="badge bg-primary me-2">
                        <i class="bi <?= $venue['category_icon'] ?> me-1"></i>
                        <?= htmlspecialchars($venue['subcategory_name']) ?>
                    </span>
                    <span class="text-white">
                        <i class="bi bi-people-fill me-1"></i>
                        Up to <?= $venue['capacity'] ?> guests
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container py-5">
        <div class="row">
            <!-- Left Column - Venue Details -->
            <div class="col-lg-8">
                <!-- Breadcrumb -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="venue.php" class="text-decoration-none">Categories</a></li>
                        <li class="breadcrumb-item"><a href="package.php?type=<?= $venue['subcategory_slug'] ?>" class="text-decoration-none"><?= htmlspecialchars($venue['subcategory_name']) ?></a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($venue['name']) ?></li>
                    </ol>
                </nav>

                <!-- Navigation Tabs -->
                <ul class="nav nav-pills mb-4" id="venueTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="overview-tab" data-bs-toggle="pill" data-bs-target="#overview" type="button" role="tab">Overview</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="amenities-tab" data-bs-toggle="pill" data-bs-target="#amenities" type="button" role="tab">Amenities</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="gallery-tab" data-bs-toggle="pill" data-bs-target="#gallery" type="button" role="tab">Gallery</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="reviews-tab" data-bs-toggle="pill" data-bs-target="#reviews" type="button" role="tab">Reviews</button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="venueTabsContent">
                    <!-- Overview Tab -->
                    <div class="tab-pane fade show active" id="overview" role="tabpanel">
                        <h2 class="mb-4">About This Venue</h2>
                        <p class="lead"><?= htmlspecialchars($venue['description']) ?></p>
                        
                        <div class="row mt-5">
                            <div class="col-md-6">
                                <h4 class="mb-3"><i class="bi bi-geo-alt-fill text-primary me-2"></i> Location</h4>
                                <p><?= htmlspecialchars($venue['address']) ?></p>
                                <div class="ratio ratio-16x9 mt-3">
                                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3888.123456789012!2d77.5945663153046!3d12.97234567890123!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMTPCsDU4JzIwLjQiTiA3N8KwMzUnNDAuMyJF!5e0!3m2!1sen!2sin!4v1234567890123!5m2!1sen!2sin" 
                                            allowfullscreen="" 
                                            loading="lazy" 
                                            referrerpolicy="no-referrer-when-downgrade"></iframe>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h4 class="mb-3"><i class="bi bi-info-circle-fill text-primary me-2"></i> Venue Details</h4>
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span><i class="bi bi-people-fill text-primary me-2"></i> Capacity</span>
                                        <span class="badge bg-primary rounded-pill"><?= $venue['capacity'] ?> guests</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span><i class="bi bi-currency-rupee text-primary me-2"></i> Starting Price</span>
                                        <span class="badge bg-primary rounded-pill">₹<?= number_format($venue['price']) ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span><i class="bi bi-telephone-fill text-primary me-2"></i> Contact</span>
                                        <span><?= htmlspecialchars($venue['phone']) ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <span><i class="bi bi-envelope-fill text-primary me-2"></i> Email</span>
                                        <span><?= htmlspecialchars($venue['email']) ?></span>
                                    </li>
                                    <?php if ($venue['website']): ?>
                                    <li class="list-group-item">
                                        <a href="<?= htmlspecialchars($venue['website']) ?>" target="_blank" class="text-decoration-none">
                                            <i class="bi bi-globe text-primary me-2"></i> Visit Website
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Amenities Tab -->
                    <div class="tab-pane fade" id="amenities" role="tabpanel">
                        <h2 class="mb-4">Amenities & Services</h2>
                        
                        <div class="row">
                            <?php if ($venue['amenities']): ?>
                                <?php foreach (explode(',', $venue['amenities']) as $amenity): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="d-flex align-items-center p-3 bg-light rounded">
                                            <i class="bi bi-check-circle-fill amenity-icon me-3"></i>
                                            <h5 class="mb-0"><?= trim($amenity) ?></h5>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12">
                                    <div class="alert alert-info">
                                        No amenities information available for this venue.
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Gallery Tab -->
                    <div class="tab-pane fade" id="gallery" role="tabpanel">
                        <h2 class="mb-4">Photo Gallery</h2>
                        
                        <div class="row g-3">
                            <?php foreach ($galleryPhotos as $index => $photo): ?>
                                <div class="col-md-4">
                                    <img src="<?= htmlspecialchars($photo) ?>" 
                                         class="gallery-img w-100 rounded" 
                                         alt="Venue photo <?= $index + 1 ?>"
                                         data-bs-toggle="modal" 
                                         data-bs-target="#galleryModal"
                                         data-bs-img="<?= htmlspecialchars($photo) ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Reviews Tab -->
                    <div class="tab-pane fade" id="reviews" role="tabpanel">
                        <h2 class="mb-4">Customer Reviews</h2>
                        
                        <div class="card mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="mb-0">Overall Rating</h5>
                                    <div>
                                        <span class="display-4 fw-bold text-primary"><?= $venue['rating'] ?></span>
                                        <span class="text-muted">/5</span>
                                    </div>
                                </div>
                                <div class="progress mb-1" style="height: 10px;">
                                    <div class="progress-bar bg-warning" role="progressbar" style="width: 80%;"></div>
                                </div>
                                <small class="text-muted">Based on 24 reviews</small>
                            </div>
                        </div>
                        
                        <!-- Sample Reviews -->
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2">
                                    <h5 class="mb-0">Rahul Sharma</h5>
                                    <div class="text-warning">
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                    </div>
                                </div>
                                <p class="text-muted"><small>Reviewed on 15 June 2023</small></p>
                                <p>The venue was perfect for our wedding reception. Beautiful decor and excellent service!</p>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2">
                                    <h5 class="mb-0">Priya Patel</h5>
                                    <div class="text-warning">
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star"></i>
                                    </div>
                                </div>
                                <p class="text-muted"><small>Reviewed on 2 May 2023</small></p>
                                <p>Great venue overall, though the parking could be better organized.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Similar Venues -->
                <?php if (!empty($similarVenues)): ?>
                <div class="mt-5 pt-4 border-top">
                    <h2 class="mb-4">Similar Venues</h2>
                    <div class="row g-4">
                        <?php foreach ($similarVenues as $similar): ?>
                        <div class="col-md-4">
                            <a href="venue_details.php?id=<?= $similar['id'] ?>" class="text-decoration-none text-dark">
                                <div class="card similar-venue-card h-100">
                                    <img src="<?= htmlspecialchars($similar['image_url']) ?>" class="card-img-top" alt="<?= htmlspecialchars($similar['name']) ?>">
                                    <div class="card-body">
                                        <h5 class="card-title"><?= htmlspecialchars($similar['name']) ?></h5>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-warning">
                                                <?= str_repeat('<i class="bi bi-star-fill"></i>', (int)$similar['rating']) ?>
                                            </span>
                                            <span class="text-primary fw-bold">₹<?= number_format($similar['price']) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

           <!-- In venue_details.php, modify the booking form section -->
<div class="col-lg-4">
    <div class="card sticky-booking">
        <div class="card-body">
            <h3 class="card-title mb-4">Book This Venue</h3>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <span class="price-tag fs-3">₹<?= number_format($venue['price']) ?></span>
                <span class="text-muted">base price</span>
            </div>
            
            <form id="checkAvailabilityForm" action="check_availability.php" method="post">
                <input type="hidden" name="venue_id" value="<?= $venue['id'] ?>">
                <input type="hidden" name="venue_name" value="<?= htmlspecialchars($venue['name']) ?>">
                <input type="hidden" name="base_price" value="<?= $venue['price'] ?>">
                
                <div class="mb-3">
                    <label class="form-label">Event Date</label>
                    <input type="date" name="event_date" class="form-control" required min="<?= date('Y-m-d') ?>">
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Guest Count</label>
                    <input type="number" name="guest_count" class="form-control" min="1" max="<?= $venue['capacity'] ?>" 
                           value="1" id="guestCount" required>
                    <small class="text-muted">Max capacity: <?= $venue['capacity'] ?> guests</small>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Package Type</label>
                    <select name="package_type" class="form-select" id="packageType">
                        <option value="basic">Basic (Venue Only)</option>
                        <option value="standard">Standard (+ Catering)</option>
                        <option value="premium">Premium (All Inclusive)</option>
                    </select>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold">Estimated Total:</span>
                    <span class="price-tag fs-5" id="estimatedTotal">₹<?= number_format($venue['price']) ?></span>
                </div>
                
                <button type="submit" class="btn btn-primary w-100">
                    Check Availability & Book
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Dynamic pricing calculation
document.addEventListener('DOMContentLoaded', function() {
    const basePrice = <?= $venue['price'] ?>;
    const guestCount = document.getElementById('guestCount');
    const packageType = document.getElementById('packageType');
    const estimatedTotal = document.getElementById('estimatedTotal');
    
    function calculateTotal() {
        let multiplier = 1;
        const guests = parseInt(guestCount.value) || 1;
        
        // Package multipliers
        if (packageType.value === 'standard') multiplier = 1.5;
        if (packageType.value === 'premium') multiplier = 2;
        
        // Calculate total (base price + (per guest charge after first 50 guests))
        let total = basePrice * multiplier;
        if (guests > 50) {
            total += (guests - 50) * (basePrice * 0.02);
        }
        
        estimatedTotal.textContent = '₹' + total.toLocaleString();
    }
    
    guestCount.addEventListener('change', calculateTotal);
    packageType.addEventListener('change', calculateTotal);
    
    // Initialize calculation
    calculateTotal();
});
</script>
</body>
</html>