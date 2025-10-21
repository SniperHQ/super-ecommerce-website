<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'portfolio_ecommerce');
define('DB_USER', 'root');
define('DB_PASS', '');

// Site configuration
define('SITE_NAME', 'TechShop');
define('SITE_URL', 'https://localhost/web/ecommerce-portfolio');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>