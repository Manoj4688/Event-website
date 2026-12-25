<?php
// Start output buffering to prevent "headers already sent" issues
ob_start();

// Database connection
require_once __DIR__ . '/includes/db_connect.php';

// Get form data
$venueId = $_POST['venue_id'] ?? 0;
$eventDate = $_POST['event_date'] ?? '';
$guestCount = $_POST['guest_count'] ?? 1;
$packageType = $_POST['package_type'] ?? 'basic';
$basePrice = $_POST['base_price'] ?? 0;
$venueName = $_POST['venue_name'] ?? 'Unknown Venue'; // Handle undefined key

// Calculate final price
$multiplier = 1;
if ($packageType === 'standard') $multiplier = 1.5;
if ($packageType === 'premium') $multiplier = 2;

$totalPrice = $basePrice * $multiplier;
if ($guestCount > 50) {
    $totalPrice += ($guestCount - 50) * ($basePrice * 0.02);
}

// Check availability (in a real app, this would query actual bookings)
$isAvailable = true; // For demo purposes, always available
// In production: $isAvailable = checkIfDateIsAvailable($venueId, $eventDate);

if ($isAvailable) {
    // Store booking details in session
    session_start(); // Start the session
    $_SESSION['booking_details'] = [
        'venue_id' => $venueId,
        'venue_name' => $venueName,
        'event_date' => $eventDate,
        'guest_count' => $guestCount,
        'package_type' => $packageType,
        'total_price' => $totalPrice
    ];
    
    header("Location: booking.php");
    exit();
} else {
    header("Location: venue_details.php?id=$venueId&error=not_available");
    exit();
}

// In a real application, you would have a function like this:
/*
function checkIfDateIsAvailable($venueId, $date) {
    global $db;
    $stmt = $db->prepare("SELECT COUNT(*) FROM bookings WHERE venue_id = ? AND event_date = ?");
    $stmt->execute([$venueId, $date]);
    $count = $stmt->fetchColumn();
    return $count == 0;
}
*/
?>