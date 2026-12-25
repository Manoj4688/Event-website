<?php
require_once __DIR__ . '/includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $db->prepare("INSERT INTO contact_inquiries 
            (first_name, last_name, email, partner_name, query_type, guest_amount, details, about_you, how_heard)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $_POST['firstName'],
            $_POST['lastName'],
            $_POST['email'],
            $_POST['partnerName'],
            $_POST['queryType'],
            $_POST['guestAmount'],
            $_POST['details'],
            $_POST['aboutYou'],
            $_POST['howHeard']
        ]);

        // Display a styled success message
        echo '
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Success</title>
            <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
            <style>
                body {
                    font-family: "Inter", sans-serif;
                    background-color: #f7e8e8;
                    color: #333;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    margin: 0;
                }
                .success-container {
                    text-align: center;
                    background-color: #ffffff;
                    padding: 30px;
                    border-radius: 10px;
                    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                }
                .success-message {
                    font-size: 1.5rem;
                    color: #4caf50;
                    margin-bottom: 20px;
                }
                .back-button {
                    display: inline-block;
                    padding: 10px 20px;
                    font-size: 1rem;
                    color: #ffffff;
                    background-color: #007bff;
                    text-decoration: none;
                    border-radius: 5px;
                    transition: background-color 0.3s ease;
                }
                .back-button:hover {
                    background-color: #0056b3;
                }
            </style>
        </head>
        <body>
            <div class="success-container">
                <p class="success-message">Success! Your inquiry has been submitted.</p>
                <a href="index.php" class="back-button">Go Back to Home</a>
            </div>
        </body>
        </html>
        ';
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>