<?php
// File: booking_success.php
session_start();

// Check if booking was completed
if (!isset($_SESSION['booking_completed'])) {
    header("Location: venue.php");
    exit();
}

$bookingRef = $_SESSION['booking_ref'] ?? '';
unset($_SESSION['booking_completed']);
unset($_SESSION['booking_ref']);
unset($_SESSION['booking_details']);

// Get booking details from database
require_once __DIR__ . '/includes/db_connect.php';

try {
    $stmt = $pdo->prepare("
        SELECT b.*, v.name as venue_name, v.address as venue_address
        FROM bookings b
        JOIN venues v ON b.venue_id = v.id
        WHERE b.booking_reference = ?
    ");
    $stmt->execute([$bookingRef]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        throw new Exception("Booking not found");
    }
    
    // Get payment details
    $stmt = $pdo->prepare("SELECT * FROM payment_transactions WHERE booking_id = ?");
    $stmt->execute([$booking['id']]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking Confirmed | Dream Venue</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet>
    <style>
        .success-icon {
            font-size: 5rem;
            color: #28a745;
        }
        .booking-card {
            border-left: 5px solid #8d0751;
        }
        .payment-card {
            border-left: 5px solid #28a745;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <i class="bi bi-check-circle-fill success-icon"></i>
                <h1 class="mt-4">Booking Confirmed!</h1>
                <p class="lead">Thank you for your booking. Here are your details:</p>
                
                <div class="row mt-5 text-start">
                    <div class="col-md-6">
                        <div class="card booking-card mb-4">
                            <div class="card-body">
                                <h5 class="card-title">Booking Details</h5>
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item">
                                        <strong>Reference:</strong> <?= htmlspecialchars($booking['booking_reference']) ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Venue:</strong> <?= htmlspecialchars($booking['venue_name']) ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Date:</strong> <?= date('F j, Y', strtotime($booking['event_date'])) ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Guests:</strong> <?= $booking['guest_count'] ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Package:</strong> <?= ucfirst($booking['package_type']) ?>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card payment-card mb-4">
                            <div class="card-body">
                                <h5 class="card-title">Payment Details</h5>
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item">
                                        <strong>Amount Paid:</strong> ₹<?= number_format($booking['final_price']) ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Payment Method:</strong> <?= ucfirst(str_replace('_', ' ', $booking['payment_method'])) ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Transaction ID:</strong> <?= htmlspecialchars($payment['transaction_id']) ?>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Status:</strong> 
                                        <span class="badge bg-success"><?= ucfirst($payment['status']) ?></span>
                                    </li>
                                    <li class="list-group-item">
                                        <strong>Date:</strong> <?= date('F j, Y H:i', strtotime($payment['created_at'])) ?>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Venue Address</h5>
                        <p class="card-text">
                            <i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($booking['venue_address']) ?>
                        </p>
                        <div class="ratio ratio-16x9">
                            <iframe src="https://www.google.com/maps/embed/v1/place?key=YOUR_API_KEY&q=<?= urlencode($booking['venue_address']) ?>" allowfullscreen></iframe>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                    <a href="venue.php" class="btn btn-primary px-4">
                        <i class="bi bi-house-door"></i> Return Home
                    </a>
                    <a href="#" class="btn btn-outline-secondary px-4">
                        <i class="bi bi-printer"></i> Print Details
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>