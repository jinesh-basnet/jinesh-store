<?php
// Base URL Configuration
define('BASE_URL', 'http://localhost/generalstore'); // Local development URL

// Database Configuration
define('DB_HOST', 'localhost');  // Local database host
define('DB_USER', 'root');       // Default XAMPP username
define('DB_PASS', '');           // Default XAMPP password (empty)
define('DB_NAME', 'project2');    // Your database name

// Esewa Configuration - Test Environment (Comment out for production)
define('ESEWA_PAYMENT_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');  // Test URL
define('ESEWA_MERCHANT_ID', 'EPAYTEST');            // Replace with your Esewa merchant ID for testing
define('ESEWA_SUCCESS_URL', 'http://localhost/generalstore/esewa_success.php');  //  Adjusted for your folder
define('ESEWA_FAILURE_URL', 'http://localhost/generalstore/esewa_failure.php');  //  Adjusted for your folder
define('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q');   // Test secret key

// Esewa Configuration - Live Environment (Commented out for local development)
// define('ESEWA_PAYMENT_URL', 'https://epay.esewa.com.np/api/epay/main/v2/form'); // Production URL
// define('ESEWA_MERCHANT_ID', 'EPAYTEST'); // Change to your live merchant ID when available
// define('ESEWA_SUCCESS_URL', BASE_URL . '/esewa_success.php'); // Live site URL
// define('ESEWA_FAILURE_URL', BASE_URL . '/esewa_failure.php'); // Live site URL
// define('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q'); // Change to your live secret key when available
?>
