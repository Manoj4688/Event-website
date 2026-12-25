<?php
try {
    $db = new PDO('sqlite:' . __DIR__ . '/../database/event_website.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}