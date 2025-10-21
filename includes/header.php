<?php
// Start session at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include necessary files
include_once 'config.php';
include_once 'Database.php';
include_once 'Auth.php';

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechShop - <?php echo ucfirst(pathinfo($current_page, PATHINFO_FILENAME)); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Professional Header Enhancements */
        .logo-icon {
            width: 32px;
            height: 32px;
            margin-right: 12px;
            color: white;
        }
        
        .nav-icon {
            width: 18px;
            height: 18px;
            margin-right: 8px;
            flex-shrink: 0;
        }
        
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--gradient-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: white;
            font-size: 0.9rem;
            margin-right: 8px;
        }
        
        .search-container {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .search-input {
            padding: 0.5rem 1rem 0.5rem 2.5rem;
            border: 2px solid rgba(255,255,255,0.2);
            border-radius: 25px;
            background: rgba(255,255,255,0.1);
            color: white;
            font-size: 0.9rem;
            width: 200px;
            transition: var(--transition);
            backdrop-filter: blur(10px);
        }
        
        .search-input::placeholder {
            color: rgba(255,255,255,0.7);
        }
        
        .search-input:focus {
            outline: none;
            border-color: rgba(255,255,255,0.4);
            background: rgba(255,255,255,0.15);
            width: 250px;
        }
        
        .search-icon {
            position: absolute;
            left: 12px;
            width: 16px;
            height: 16px;
            color: rgba(255,255,255,0.8);
            pointer-events: none;
        }
        
        /* Enhanced Navigation */
        .nav {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .nav a {
            display: flex;
            align-items: center;
            padding: 0.6rem 1rem;
            border-radius: 8px;
            transition: var(--transition);
            position: relative;
            white-space: nowrap;
        }
        
        .cart-count {
            background: var(--success-color);
            color: white;
            border-radius: 50%;
            padding: 0.2rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            min-width: 18px;
            height: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-left: 6px;
        }
        
        /* User Menu Enhancements */
        .user-menu {
            position: relative;
        }
        
        .user-dropdown {
            display: flex;
            align-items: center;
            background: rgba(255,255,255,0.15) !important;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            transition: var(--transition);
        }
        
        .user-dropdown:hover {
            background: rgba(255,255,255,0.25) !important;
        }
        
        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            box-shadow: var(--shadow-heavy);
            border-radius: 8px;
            min-width: 200px;
            z-index: 1000;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        
        .dropdown-menu a {
            color: var(--dark-color) !important;
            padding: 0.8rem 1rem;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            transition: var(--transition);
        }
        
        .dropdown-menu a:hover {
            background: var(--light-color);
            padding-left: 1.2rem;
        }
        
        .dropdown-menu .nav-icon {
            color: var(--secondary-color);
            margin-right: 0.75rem;
        }
        
        .user-menu:hover .dropdown-menu {
            display: block;
        }
        
        /* Mobile Menu */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
        }
        
        /* Responsive Design */
        @media (max-width: 1024px) {
            .search-input {
                width: 150px;
            }
            
            .search-input:focus {
                width: 180px;
            }
        }
        
        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
            
            .nav {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: var(--dark-color);
                flex-direction: column;
                padding: 1rem;
                box-shadow: var(--shadow-heavy);
                gap: 0.5rem;
            }
            
            .nav.active {
                display: flex;
            }
            
            .nav a {
                width: 100%;
                justify-content: flex-start;
                padding: 1rem;
            }
            
            .search-container {
                width: 100%;
                margin: 0.5rem 0;
            }
            
            .search-input {
                width: 100%;
            }
            
            .search-input:focus {
                width: 100%;
            }
            
            .user-menu {
                width: 100%;
            }
            
            .dropdown-menu {
                position: static;
                width: 100%;
                margin-top: 0.5rem;
                background: rgba(255,255,255,0.05);
            }
            
            .dropdown-menu a {
                color: white !important;
                border-bottom-color: rgba(255,255,255,0.1);
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="logo" style="display: flex; align-items: center;">
                <svg class="logo-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <div>
                    <h1 style="margin: 0; font-size: 1.6rem;">TechShop</h1>
                    <span style="font-size: 0.75rem; opacity: 0.8;">Built by Hendry Ntshangase</span>
                </div>
            </div>
            
            <button class="menu-toggle" id="menuToggle">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            
            <nav class="nav" id="mainNav">
                <a href="index.php" class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                   
                    Home
                </a>
                
                <a href="products.php" class="<?php echo $current_page == 'products.php' ? 'active' : ''; ?>">
                   
                    Products
                </a>
                
                <a href="about.php" class="<?php echo $current_page == 'about.php' ? 'active' : ''; ?>">
                    
                    About
                </a>
                
                <a href="contact.php" class="<?php echo $current_page == 'contact.php' ? 'active' : ''; ?>">
                   
                    Contact
                </a>
                
               
                
                <!-- Search Bar -->
                <div class="search-container">
                    <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input type="text" class="search-input" placeholder="Search products..." id="searchInput">
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php 
                    $userName = $_SESSION['user_name'] ?? 'User';
                    $firstName = explode(' ', $userName)[0];
                    $userInitials = strtoupper(substr($firstName, 0, 1));
                    ?>
                    <div class="user-menu">
                        <a href="#" class="user-dropdown">
                            <div class="user-avatar"><?php echo $userInitials; ?></div>
                            <?php echo htmlspecialchars($firstName); ?>
                            <svg class="nav-icon" style="margin-left: 4px; margin-right: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="6 9 12 15 18 9"/>
                            </svg>
                        </a>
                        
                        <div class="dropdown-menu">
                            <a href="profile.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                                Profile
                            </a>
                            <?php if (($_SESSION['is_admin'] ?? false)): ?>
                                <a href="admin/">
                                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="3"/>
                                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                                    </svg>
                                    Admin Panel
                                </a>
                            <?php endif; ?>
                            <a href="logout.php" class="logout-link">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                    <polyline points="16 17 21 12 16 7"/>
                                    <line x1="21" y1="12" x2="9" y2="12"/>
                                </svg>
                                Logout
                            </a>
                        </div>
                    </div>
                    <div class="cart-container"> <a href="cart.php" class="cart-link">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="9" cy="21" r="1"/>
                        <circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    Cart <span class="cart-count">0</span>
                </a></div>
                <?php else: ?>
                    <a href="login.php" class="<?php echo $current_page == 'login.php' ? 'active' : ''; ?>">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                            <polyline points="10 17 15 12 10 7"/>
                            <line x1="15" y1="12" x2="3" y2="12"/>
                        </svg>
                        Login
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    
    <main class="main">

<script>
// Mobile menu toggle
document.getElementById('menuToggle')?.addEventListener('click', function() {
    const nav = document.getElementById('mainNav');
    nav.classList.toggle('active');
});

// Close mobile menu when clicking outside
document.addEventListener('click', function(event) {
    const nav = document.getElementById('mainNav');
    const menuToggle = document.getElementById('menuToggle');
    
    if (!nav.contains(event.target) && !menuToggle.contains(event.target)) {
        nav.classList.remove('active');
    }
});

// Search functionality
document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        const searchTerm = this.value.trim();
        if (searchTerm) {
            window.location.href = `products.php?search=${encodeURIComponent(searchTerm)}`;
        }
    }
});

// Update cart count (you can integrate this with your actual cart system)
function updateCartCount(count) {
    const cartCount = document.querySelector('.cart-count');
    if (cartCount) {
        cartCount.textContent = count;
    }
}

// Initialize cart count (replace with actual cart count from your system)
document.addEventListener('DOMContentLoaded', function() {
    // Example: updateCartCount(3);
});
</script>