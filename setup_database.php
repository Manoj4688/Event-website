<?php
// File: setup_database.php
require_once __DIR__ . '/includes/db_connect.php';

try {
    // Create database directory if it doesn't exist
    if (!file_exists(__DIR__ . '/database')) {
        mkdir(__DIR__ . '/database', 0755, true);
    }

    // Connect to SQLite database
    $db = new PDO('sqlite:' . $dbFile);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Enable exception handling

    // Enable foreign key constraints
    $db->exec("PRAGMA foreign_keys = ON");

    // Clear existing data
    $db->exec("PRAGMA foreign_keys = OFF;");
    $db->exec("DROP TABLE IF EXISTS venues;");
    $db->exec("DROP TABLE IF EXISTS subcategories;");
    $db->exec("DROP TABLE IF EXISTS categories;");
    $db->exec("PRAGMA foreign_keys = ON;");

    // Create tables
    $db->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            icon TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS subcategories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS venues (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            subcategory_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            description TEXT NOT NULL,
            address TEXT NOT NULL,
            price INTEGER NOT NULL,
            capacity INTEGER NOT NULL,
            rating REAL DEFAULT 0,
            image_url TEXT NOT NULL,
            phone TEXT NOT NULL,
            email TEXT NOT NULL,
            website TEXT,
            amenities TEXT,
            FOREIGN KEY (subcategory_id) REFERENCES subcategories(id) ON DELETE CASCADE
        );
    ");

    // Insert sample data
    $db->exec("
        -- Insert categories
        INSERT INTO categories (name, icon) VALUES 
        ('Wedding', 'bi-heart-fill'),
        ('Birthday', 'bi-balloon-fill'),
        ('Private Party', 'bi-people-fill');
        
        -- Insert subcategories
        INSERT INTO subcategories (category_id, name, slug) VALUES
        (1, 'Destination Wedding', 'destination-wedding'),
        (1, 'Banquet Halls', 'banquet-halls'),
        (1, 'Kalyana Mantapa', 'kalyana-mantapa'),
        (1, 'Wedding Garden', 'wedding-garden'),
        (2, 'Rooftop', 'rooftop'),
        (2, 'Party Hall', 'party-hall'),
        (2, 'Hotel', 'hotel'),
        (2, 'Resort', 'resort'),
        (3, 'Get Together', 'get-together'),
        (3, 'Dinner Party', 'dinner-party'),
        (3, 'Corporate Party', 'corporate-party');
        
        -- Insert venues
        INSERT INTO venues (subcategory_id, name, description, address, price, capacity, rating, image_url, phone, email, website, amenities) VALUES
        (1, 'Grand Paradise Resort', 'Luxury beachfront wedding destination with panoramic ocean views', '123 Beach Road, Goa', 500000, 300, 4.8, 'images/dw1.jpg', '+919876543210', 'info@grandparadise.com', 'https://grandparadise.com', 'Pool, Beach Access, Catering, Decor'),
        (1, 'Himalayan Wedding Retreat', 'Mountain resort perfect for intimate destination weddings', 'Mountain Valley, Himachal Pradesh', 750000, 150, 4.9, 'images/dw2.jpg', '+918765432109', 'events@himalayanretreat.com', 'https://himalayanweddings.com', 'Mountain View, Spa, Adventure Activities'),
        (2, 'Royal Grand Ballroom', 'Elegant banquet hall with crystal chandeliers and marble floors', '45 MG Road, Bangalore', 250000, 500, 4.7, 'images/bh1.jpg', '+917654321098', 'events@royalgrand.com', 'https://royalgrand.com', 'Stage, Dance Floor, LED Lighting'),
        (2, 'The Grand Palace', 'Historic palace converted into luxurious banquet venue', 'Heritage Road, Jaipur', 900000, 1000, 4.9, 'images/bh2.jpg', '+916543210987', 'bookings@grandpalace.com', 'https://grandpalacejaipur.com', 'Gardens, Royal Decor, Traditional Catering');
    ");

    echo "Database setup successfully completed!<br>";
    echo "You can now access the venue system. <a href='venue.php'>Go to Venue Categories</a>";

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>