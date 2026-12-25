<?php
session_start();

// Database connection
require_once __DIR__ . '/includes/db_connect.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Validate required fields
    $required = ['first_name', 'last_name', 'email', 'phone', 'payment_method'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(['success' => false, 'message' => "Please fill in $field"]);
            exit();
        }
    }
    
    try {
        $db->beginTransaction();
        
        // Insert or get customer
        $stmt = $db->prepare("
            INSERT INTO customers (first_name, last_name, email, phone)
            VALUES (?, ?, ?, ?)
            ON CONFLICT(email) DO UPDATE SET 
                first_name = excluded.first_name,
                last_name = excluded.last_name,
                phone = excluded.phone
            RETURNING id
        ");
        $stmt->execute([
            $_POST['first_name'],
            $_POST['last_name'],
            $_POST['email'],
            $_POST['phone']
        ]);
        $customerId = $stmt->fetchColumn();
        
        // Generate booking reference
        $reference = 'BK-' . strtoupper(substr(md5(uniqid()), 0, 8));
        
        // Insert booking
        $stmt = $db->prepare("
            INSERT INTO bookings (
                reference,
                customer_id,
                venue_id,
                event_date,
                guest_count,
                package_type,
                total_price,
                payment_method,
                special_requests
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $reference,
            $customerId,
            $_POST['venue_id'] ?? null,
            $_POST['event_date'] ?? null,
            $_POST['guest_count'] ?? null,
            $_POST['package_type'] ?? null,
            $_POST['total_price'] ?? 0,
            $_POST['payment_method'],
            $_POST['special_requests'] ?? null
        ]);
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'booking_reference' => $reference,
            'payment_method' => $_POST['payment_method']
        ]);
        exit();
        
    } catch (PDOException $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary: #8d0751; --secondary: #ff6b9d; }
        .booking-header { background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; }
        .required-field::after { content: " *"; color: red; }
        #paymentProcessing { display: none; }
    </style>
</head>
<body>
    <div class="booking-header py-4">
        <div class="container">
            <h1 class="mb-0">Complete Your Booking</h1>
        </div>
    </div>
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
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <form id="bookingForm">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h3 class="card-title mb-4">Contact Information</h3>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label required-field">First Name</label>
                                    <input type="text" name="first_name" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label required-field">Last Name</label>
                                    <input type="text" name="last_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required-field">Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required-field">Phone</label>
                                <input type="tel" name="phone" class="form-control" required>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body">
                            <h3 class="card-title mb-4">Payment Method</h3>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="creditCard" value="credit_card" checked required>
                                <label class="form-check-label" for="creditCard">
                                    <i class="bi bi-credit-card"></i> Credit/Debit Card
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="offline" value="offline" required>
                                <label class="form-check-label" for="offline">
                                    <i class="bi bi-cash"></i> Pay at Office
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="termsCheck" required>
                        <label class="form-check-label" for="termsCheck">
        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">terms & conditions</a>
    </label>
                    </div>
                    <!-- Terms & Conditions Card (hidden by default, shown in modal) -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="termsModalLabel">Twilight Events Booking - Terms & Conditions</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="card">
          <div class="card-body">
            <ul>
              <li>All bookings are subject to availability and confirmation by Twilight Events.</li>
              <li>A valid email and phone number must be provided for booking confirmation.</li>
              <li>Full payment or a deposit may be required to secure your booking.</li>
              <li>Cancellations made less than 7 days before the event may not be eligible for a refund.</li>
              <li>Any changes to the booking must be communicated at least 48 hours in advance.</li>
              <li>Twilight Events reserves the right to cancel or reschedule bookings due to unforeseen circumstances.</li>
              <li>Clients are responsible for any damages caused to the venue or property during the event.</li>
              <li>All personal information will be handled in accordance with our privacy policy.</li>
              <li>By booking, you agree to abide by all venue rules and regulations.</li>
              <li>For full details, please contact our office.</li>
            </ul>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
                    

                    <div id="paymentProcessing" class="text-center mb-3">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Processing...</span>
                        </div>
                        <p class="mt-2">Processing your booking...</p>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-3">
                        <i class="bi bi-check-circle"></i> Confirm Booking
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="modalTitle">Booking Confirmed!</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                    <h4 class="mt-3" id="successMessage">Thank you for your booking!</h4>
                    <p>Your booking reference is: <strong id="bookingRef"></strong></p>
                    <div id="paymentInstructions"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success w-100" data-bs-dismiss="modal">Done</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('bookingForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            if (!document.getElementById('termsCheck').checked) {
                alert('Please agree to the terms & conditions');
                return;
            }
            
            // Show processing
            document.getElementById('paymentProcessing').style.display = 'block';
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            
            try {
                const formData = new FormData(this);
                
                // Add any additional booking data
                formData.append('venue_id', '<?= $_SESSION['booking_details']['venue_id'] ?? '' ?>');
                formData.append('event_date', '<?= $_SESSION['booking_details']['event_date'] ?? '' ?>');
                formData.append('guest_count', '<?= $_SESSION['booking_details']['guest_count'] ?? '' ?>');
                formData.append('package_type', '<?= $_SESSION['booking_details']['package_type'] ?? '' ?>');
                formData.append('total_price', '<?= $_SESSION['booking_details']['total_price'] ?? '' ?>');
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Update success modal
                    document.getElementById('bookingRef').textContent = data.booking_reference;
                    
                    if (data.payment_method === 'credit_card') {
                        document.getElementById('modalTitle').textContent = 'Payment Successful!';
                        document.getElementById('successMessage').textContent = 'Your booking is confirmed!';
                        document.getElementById('paymentInstructions').innerHTML = `
                            <p>We've sent a confirmation to your email.</p>
                        `;
                    } else {
                        document.getElementById('modalTitle').textContent = 'Booking Reserved!';
                        document.getElementById('successMessage').textContent = 'Please complete payment at our office.';
                        document.getElementById('paymentInstructions').innerHTML = `
                            <p>Visit us within 48 hours to complete payment:</p>
                            <p><strong>KHB colony,Kormangla,
Bengaluru,karnataka,<br>karnataka,India-5600346</strong></p>
                        `;
                    }
                    
                    // Show modal
                    const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                    successModal.show();
                    
                    // Reset form
                    this.reset();
                } else {
                    throw new Error(data.message || 'Booking failed');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error: ' + error.message);
            } finally {
                document.getElementById('paymentProcessing').style.display = 'none';
                submitBtn.disabled = false;
            }
        });
    </script>
</body>
</html>