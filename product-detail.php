<?php 
// Start session and include necessary files
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once 'includes/config.php';
include_once 'includes/Database.php';
include_once 'includes/Cart.php';

// Get product ID from URL
$productId = $_GET['id'] ?? null;

if (!$productId) {
    header('Location: products.php');
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get product details with category information
    $query = "SELECT p.*, c.name as category_name, c.description as category_description 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE p.id = ? AND p.stock_quantity > 0";
    $stmt = $db->prepare($query);
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header('Location: products.php');
        exit;
    }
    
    // Get related products
    $relatedQuery = "SELECT * FROM products 
                    WHERE category_id = ? AND id != ? 
                    AND stock_quantity > 0 
                    ORDER BY RAND() 
                    LIMIT 4";
    $relatedStmt = $db->prepare($relatedQuery);
    $relatedStmt->execute([$product['category_id'], $productId]);
    $relatedProducts = $relatedStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    error_log("Product details error: " . $e->getMessage());
    header('Location: products.php');
    exit;
}

// Handle add to cart
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    try {
        $quantity = intval($_POST['quantity'] ?? 1);
        $cart = new Cart($database);
        $result = $cart->addItem($productId, $quantity);
        $message = $result['message'];
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

include 'includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <div class="header-content">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="index.php" class="breadcrumb-link">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    Home
                </a>
                <span class="breadcrumb-separator">/</span>
                <a href="products.php" class="breadcrumb-link">Products</a>
                <span class="breadcrumb-separator">/</span>
                <a href="products.php?category=<?php echo $product['category_id']; ?>" class="breadcrumb-link">
                    <?php echo htmlspecialchars($product['category_name']); ?>
                </a>
                <span class="breadcrumb-separator">/</span>
                <span class="breadcrumb-current" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></span>
            </nav>
            <h1 class="page-title"><?php echo htmlspecialchars($product['name']); ?></h1>
            <p class="page-subtitle">Premium quality product with exceptional performance and reliability</p>
        </div>
    </div>
</div>

<div class="container page-content">
    <!-- Notifications -->
    <?php if ($message): ?>
        <div class="notification success slide-in">
            <div class="notification-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </div>
            <div class="notification-content">
                <strong>Success!</strong>
                <p><?php echo htmlspecialchars($message); ?></p>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="notification error slide-in">
            <div class="notification-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="15" y1="9" x2="9" y2="15"/>
                    <line x1="9" y1="9" x2="15" y2="15"/>
                </svg>
            </div>
            <div class="notification-content">
                <strong>Error</strong>
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Product Layout -->
    <div class="product-detail-layout">
        <!-- Product Gallery -->
        <div class="product-gallery-section">
            <div class="main-image-container">
                <div class="main-image">
                    <img src="<?php echo htmlspecialchars($product['image_url'] ?: 'https://via.placeholder.com/800x800'); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>" 
                         id="mainProductImage"
                         class="product-image">
                    <?php if ($product['stock_quantity'] <= 5 && $product['stock_quantity'] > 0): ?>
                        <div class="stock-badge low-stock">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12" y2="16"/>
                            </svg>
                            Low Stock - Only <?php echo $product['stock_quantity']; ?> left
                        </div>
                    <?php elseif ($product['stock_quantity'] <= 0): ?>
                        <div class="stock-badge out-of-stock">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="15" y1="9" x2="9" y2="15"/>
                                <line x1="9" y1="9" x2="15" y2="15"/>
                            </svg>
                            Out of Stock
                        </div>
                    <?php else: ?>
                        <div class="stock-badge in-stock">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                            In Stock
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Thumbnail Gallery -->
            <div class="thumbnail-gallery">
                <div class="thumbnail active" data-image="<?php echo htmlspecialchars($product['image_url'] ?: 'https://via.placeholder.com/800x800'); ?>">
                    <img src="<?php echo htmlspecialchars($product['image_url'] ?: 'https://via.placeholder.com/800x800'); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                </div>
                <div class="thumbnail" data-image="https://via.placeholder.com/800x800/007bff/ffffff?text=Side+View">
                    <img src="https://via.placeholder.com/800x800/007bff/ffffff?text=Side+View" 
                         alt="Product side view">
                </div>
                <div class="thumbnail" data-image="https://via.placeholder.com/800x800/28a745/ffffff?text=Close+Up">
                    <img src="https://via.placeholder.com/800x800/28a745/ffffff?text=Close+Up" 
                         alt="Product close up">
                </div>
                <div class="thumbnail" data-image="https://via.placeholder.com/800x800/6c757d/ffffff?text=In+Use">
                    <img src="https://via.placeholder.com/800x800/6c757d/ffffff?text=In+Use" 
                         alt="Product in use">
                </div>
            </div>
        </div>

        <!-- Product Information -->
        <div class="product-info-section">
            <div class="product-header">
                <div class="category-badge">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                    </svg>
                    <?php echo htmlspecialchars($product['category_name']); ?>
                </div>
                
                <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="product-rating">
                    <div class="rating-stars">
                        <?php
                        $rating = 4.5;
                        $fullStars = floor($rating);
                        $hasHalfStar = ($rating - $fullStars) >= 0.5;
                        
                        for ($i = 1; $i <= 5; $i++): 
                            if ($i <= $fullStars): ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                            <?php elseif ($hasHalfStar && $i == $fullStars + 1): ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                                    <defs>
                                        <linearGradient id="half">
                                            <stop offset="50%" stop-color="currentColor"/>
                                            <stop offset="50%" stop-color="transparent"/>
                                        </linearGradient>
                                    </defs>
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" fill="url(#half)"/>
                                </svg>
                            <?php else: ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                            <?php endif;
                        endfor; ?>
                    </div>
                    <span class="rating-value"><?php echo number_format($rating, 1); ?></span>
                    <span class="rating-count">(128 reviews)</span>
                    <a href="#reviews" class="review-link">View all reviews</a>
                </div>
            </div>

            <!-- Pricing -->
            <div class="product-pricing">
                <div class="current-price">R <?php echo number_format($product['price'], 2); ?></div>
                <div class="price-comparison">
                    <span class="original-price">R <?php echo number_format($product['price'] * 1.2, 2); ?></span>
                    <span class="discount-badge">Save 20%</span>
                </div>
            </div>

            <!-- Product Description -->
            <div class="product-description">
                <p><?php echo htmlspecialchars($product['description']); ?></p>
            </div>

            <!-- Key Features -->
            <div class="key-features">
                <h3 class="features-title">Key Features</h3>
                <div class="features-grid">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 6L9 17l-5-5"/>
                            </svg>
                        </div>
                        <span class="feature-text">Premium Quality Materials</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 6L9 17l-5-5"/>
                            </svg>
                        </div>
                        <span class="feature-text">2-Year Warranty Included</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 6L9 17l-5-5"/>
                            </svg>
                        </div>
                        <span class="feature-text">Free Shipping Available</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 6L9 17l-5-5"/>
                            </svg>
                        </div>
                        <span class="feature-text">24/7 Customer Support</span>
                    </div>
                </div>
            </div>

            <!-- Add to Cart Section -->
            <form method="POST" action="" class="add-to-cart-form">
                <div class="quantity-section">
                    <label for="quantity" class="quantity-label">Quantity:</label>
                    <div class="quantity-controls">
                        <button type="button" class="quantity-btn btn-quantity-minus" onclick="updateQuantity(-1)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M19 13H5v-2h14v2z"/>
                            </svg>
                        </button>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" 
                               max="<?php echo $product['stock_quantity']; ?>" 
                               class="quantity-input"
                               aria-label="Product quantity">
                        <button type="button" class="quantity-btn btn-quantity-plus" onclick="updateQuantity(1)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="action-buttons">
                    <button type="submit" name="add_to_cart" class="btn btn-primary btn-large btn-add-cart" 
                            <?php echo $product['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="9" cy="21" r="1"/>
                            <circle cx="20" cy="21" r="1"/>
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                        </svg>
                        <?php echo $product['stock_quantity'] <= 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                    </button>
                    
                    <button type="button" class="btn btn-outline btn-large btn-wishlist" id="wishlistBtn">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                        Add to Wishlist
                    </button>
                </div>
            </form>

            <!-- Trust Badges -->
            <div class="trust-badges">
                <div class="trust-item">
                    <div class="trust-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                    </div>
                    <span class="trust-text">Secure Payment</span>
                </div>
                <div class="trust-item">
                    <div class="trust-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </div>
                    <span class="trust-text">SSL Encrypted</span>
                </div>
                <div class="trust-item">
                    <div class="trust-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                        </svg>
                    </div>
                    <span class="trust-text">30-Day Returns</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Details Tabs -->
    <div class="product-tabs-section">
        <div class="tabs-navigation">
            <button class="tab-button active" data-tab="description" role="tab" aria-selected="true" aria-controls="description-tab">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14,2 14,8 20,8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                    <polyline points="10,9 9,9 8,9"/>
                </svg>
                Description
            </button>
            <button class="tab-button" data-tab="specifications" role="tab" aria-selected="false" aria-controls="specifications-tab">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12" y2="16"/>
                </svg>
                Specifications
            </button>
            <button class="tab-button" data-tab="reviews" role="tab" aria-selected="false" aria-controls="reviews-tab">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                </svg>
                Reviews
            </button>
            <button class="tab-button" data-tab="shipping" role="tab" aria-selected="false" aria-controls="shipping-tab">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12" y2="16"/>
                </svg>
                Shipping & Returns
            </button>
        </div>
        
        <div class="tabs-content">
            <!-- Description Tab -->
            <div class="tab-panel active" id="description-tab" role="tabpanel" aria-labelledby="description-tab">
                <div class="tab-content">
                    <h3>Product Description</h3>
                    <p><?php echo htmlspecialchars($product['description']); ?></p>
                    
                    <div class="detailed-features">
                        <h4>Why Choose This Product?</h4>
                        <div class="features-details-grid">
                            <div class="feature-detail-card">
                                <div class="feature-detail-icon">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                </div>
                                <h5>Premium Quality</h5>
                                <p>Manufactured with the highest quality materials and rigorous quality control standards to ensure long-lasting performance.</p>
                            </div>
                            <div class="feature-detail-card">
                                <div class="feature-detail-icon">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                </div>
                                <h5>Advanced Technology</h5>
                                <p>Incorporates the latest technological advancements and innovative features for optimal performance and user experience.</p>
                            </div>
                            <div class="feature-detail-card">
                                <div class="feature-detail-icon">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                </div>
                                <h5>Eco-Friendly Design</h5>
                                <p>Designed with sustainability in mind, using recyclable materials and energy-efficient manufacturing processes.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Specifications Tab -->
            <div class="tab-panel" id="specifications-tab" role="tabpanel" aria-labelledby="specifications-tab" hidden>
                <div class="tab-content">
                    <h3>Technical Specifications</h3>
                    <div class="specifications-table">
                        <div class="spec-row">
                            <div class="spec-label">Product Dimensions</div>
                            <div class="spec-value">15.5 × 10.2 × 3.8 cm</div>
                        </div>
                        <div class="spec-row">
                            <div class="spec-label">Weight</div>
                            <div class="spec-value">450 grams</div>
                        </div>
                        <div class="spec-row">
                            <div class="spec-label">Material</div>
                            <div class="spec-value">Premium ABS Plastic + Aluminum Alloy</div>
                        </div>
                        <div class="spec-row">
                            <div class="spec-label">Color Options</div>
                            <div class="spec-value">Matte Black, Silver, Space Gray</div>
                        </div>
                        <div class="spec-row">
                            <div class="spec-label">Warranty</div>
                            <div class="spec-value">2 Years Limited Manufacturer Warranty</div>
                        </div>
                        <div class="spec-row">
                            <div class="spec-label">Compatibility</div>
                            <div class="spec-value">Universal compatibility with most systems</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Reviews Tab -->
            <div class="tab-panel" id="reviews-tab" role="tabpanel" aria-labelledby="reviews-tab" hidden>
                <div class="tab-content">
                    <h3>Customer Reviews</h3>
                    
                    <div class="reviews-summary-card">
                        <div class="overall-rating-section">
                            <div class="rating-score-large">4.5</div>
                            <div class="rating-stars-large">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="<?php echo $i <= 4 ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="1">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                    </svg>
                                <?php endfor; ?>
                            </div>
                            <div class="rating-count-text">Based on 128 verified reviews</div>
                        </div>
                        
                        <div class="rating-distribution">
                            <?php 
                            $ratingDistribution = [
                                5 => 70,
                                4 => 20, 
                                3 => 6,
                                2 => 2,
                                1 => 2
                            ];
                            foreach ($ratingDistribution as $stars => $percentage): ?>
                            <div class="rating-bar-item">
                                <span class="stars-label"><?php echo $stars; ?> star<?php echo $stars > 1 ? 's' : ''; ?></span>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                                <span class="percentage-label"><?php echo $percentage; ?>%</span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="reviews-list">
                        <div class="review-card">
                            <div class="review-header">
                                <div class="reviewer-info">
                                    <div class="reviewer-name">John D.</div>
                                    <div class="review-verification">Verified Purchase</div>
                                </div>
                                <div class="review-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                        </svg>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="review-content">
                                <p>"Excellent product! Exceeded my expectations in every way. The quality is outstanding and it works perfectly for my needs. Highly recommended!"</p>
                            </div>
                            <div class="review-date">Posted on March 15, 2024</div>
                        </div>
                        
                        <div class="review-card">
                            <div class="review-header">
                                <div class="reviewer-info">
                                    <div class="reviewer-name">Sarah M.</div>
                                    <div class="review-verification">Verified Purchase</div>
                                </div>
                                <div class="review-rating">
                                    <?php for ($i = 1; $i <= 4; $i++): ?>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                        </svg>
                                    <?php endfor; ?>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                    </svg>
                                </div>
                            </div>
                            <div class="review-content">
                                <p>"Very good product overall. The build quality is impressive and it does exactly what it promises. Fast shipping and great customer service."</p>
                            </div>
                            <div class="review-date">Posted on March 10, 2024</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Shipping Tab -->
            <div class="tab-panel" id="shipping-tab" role="tabpanel" aria-labelledby="shipping-tab" hidden>
                <div class="tab-content">
                    <h3>Shipping & Returns</h3>
                    
                    <div class="shipping-returns-info">
                        <div class="info-section">
                            <h4>Shipping Information</h4>
                            <ul class="info-list">
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    Free standard shipping on orders over R1000
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    Express shipping available for R99
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    Orders processed within 1-2 business days
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    Delivery within 3-7 business days
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    Tracking information provided for all orders
                                </li>
                            </ul>
                        </div>
                        
                        <div class="info-section">
                            <h4>Return Policy</h4>
                            <ul class="info-list">
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    30-day money-back guarantee
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    Free returns for defective products
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    Products must be in original condition
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    Return shipping label provided for defective items
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 6L9 17l-5-5"/>
                                    </svg>
                                    Refunds processed within 5-7 business days
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products Section -->
<?php if (!empty($relatedProducts)): ?>
<section class="related-products-section" aria-labelledby="related-products-heading">
    <div class="container">
        <div class="section-header">
            <h2 id="related-products-heading">Related Products</h2>
            <p class="section-subtitle">Discover more products you might love from our collection</p>
        </div>
        
        <div class="products-grid compact">
            <?php foreach ($relatedProducts as $index => $related): ?>
            <div class="product-card related fade-in stagger-item" style="animation-delay: <?php echo ($index * 0.1) + 0.1; ?>s;">
                <div class="product-image">
                    <img src="<?php echo htmlspecialchars($related['image_url'] ?: 'https://via.placeholder.com/300x300'); ?>" 
                         alt="<?php echo htmlspecialchars($related['name']); ?>"
                         loading="lazy">
                    
                    <!-- Stock Status -->
                    <div class="stock-status <?php echo $related['stock_quantity'] <= 0 ? 'out-of-stock' : ($related['stock_quantity'] <= 5 ? 'low-stock' : 'in-stock'); ?>">
                        <?php echo $related['stock_quantity'] <= 0 ? 'Out of Stock' : ($related['stock_quantity'] <= 5 ? 'Low Stock' : 'In Stock'); ?>
                    </div>
                    
                    <!-- Rating Badge -->
                    <div class="rating-badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                        </svg>
                        <span>4.5</span>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="quick-actions">
                        <button class="quick-action-btn wishlist" title="Add to wishlist">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                            </svg>
                        </button>
                        <button class="quick-action-btn compare" title="Add to compare">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="16 3 21 3 21 8"/>
                                <line x1="4" y1="20" x2="21" y2="3"/>
                                <polyline points="21 16 21 21 16 21"/>
                                <line x1="15" y1="15" x2="21" y2="21"/>
                                <line x1="4" y1="4" x2="9" y2="9"/>
                            </svg>
                        </button>
                    </div>
                    
                    <!-- Product Overlay -->
                    <div class="product-overlay">
                        <button class="btn-view-details" onclick="window.location.href='product-detail.php?id=<?php echo $related['id']; ?>'">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            View Details
                        </button>
                    </div>
                </div>
                
                <div class="product-content">
                    <div class="product-category">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                        </svg>
                        <?php echo htmlspecialchars($product['category_name']); ?>
                    </div>
                    
                    <h3 class="product-title"><?php echo htmlspecialchars($related['name']); ?></h3>
                    
                    <div class="product-footer">
                        <div class="product-price">R <?php echo number_format($related['price'], 2); ?></div>
                        
                        <div class="product-actions">
                            <button class="btn btn-primary btn-sm" 
                                    onclick="addToCart(<?php echo $related['id']; ?>)"
                                    <?php echo $related['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="9" cy="21" r="1"/>
                                    <circle cx="20" cy="21" r="1"/>
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                                </svg>
                                <?php echo $related['stock_quantity'] <= 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Navigation Arrows -->
        <div class="related-products-nav">
            <button class="nav-btn prev" aria-label="Previous products">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="15 18 9 12 15 6"/>
                </svg>
            </button>
            <button class="nav-btn next" aria-label="Next products">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="9 18 15 12 9 6"/>
                </svg>
            </button>
        </div>
    </div>
</section>
<?php else: ?>
<!-- Empty State -->
<section class="related-products-section">
    <div class="container">
        <div class="related-products-empty">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                <circle cx="9" cy="21" r="1"/>
                <circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>
            <h3>No Related Products</h3>
            <p>Check back later for more products in this category</p>
            <a href="products.php" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                Browse All Products
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
// Product Details Page JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Thumbnail gallery functionality
    const thumbnails = document.querySelectorAll('.thumbnail');
    const mainImage = document.getElementById('mainProductImage');
    
    thumbnails.forEach(thumb => {
        thumb.addEventListener('click', function() {
            // Update active thumbnail
            thumbnails.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            // Update main image with fade effect
            const newImage = this.getAttribute('data-image');
            mainImage.style.opacity = '0';
            
            setTimeout(() => {
                mainImage.src = newImage;
                mainImage.style.opacity = '1';
            }, 200);
        });
    });
    
    // Tab functionality with accessibility
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabPanels = document.querySelectorAll('.tab-panel');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            const targetPanel = document.getElementById(`${targetTab}-tab`);
            
            // Update active tab button
            tabButtons.forEach(btn => {
                btn.classList.remove('active');
                btn.setAttribute('aria-selected', 'false');
            });
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');
            
            // Show target tab panel
            tabPanels.forEach(panel => {
                panel.classList.remove('active');
                panel.hidden = true;
            });
            targetPanel.classList.add('active');
            targetPanel.hidden = false;
        });
    });
    
    // Wishlist functionality
    const wishlistBtn = document.getElementById('wishlistBtn');
    wishlistBtn.addEventListener('click', function() {
        const isActive = this.classList.toggle('active');
        
        if (isActive) {
            this.innerHTML = `
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                </svg>
                Remove from Wishlist
            `;
            showNotification('Product added to wishlist!', 'success');
        } else {
            this.innerHTML = `
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                </svg>
                Add to Wishlist
            `;
            showNotification('Product removed from wishlist!', 'info');
        }
    });
    
    // Quantity input validation
    const quantityInput = document.getElementById('quantity');
    quantityInput.addEventListener('change', function() {
        const max = parseInt(this.max);
        const value = parseInt(this.value);
        
        if (value < 1) this.value = 1;
        if (value > max) this.value = max;
    });
    
    // Add smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});

function updateQuantity(change) {
    const quantityInput = document.getElementById('quantity');
    const currentValue = parseInt(quantityInput.value);
    const maxValue = parseInt(quantityInput.max);
    const newValue = currentValue + change;
    
    if (newValue >= 1 && newValue <= maxValue) {
        quantityInput.value = newValue;
        
        // Add visual feedback
        const btn = change > 0 ? document.querySelector('.btn-quantity-plus') : document.querySelector('.btn-quantity-minus');
        btn.style.transform = 'scale(0.95)';
        setTimeout(() => {
            btn.style.transform = 'scale(1)';
        }, 150);
    }
}

function addToCart(productId) {
    const quantity = document.getElementById('quantity')?.value || 1;
    
    fetch('add-to-cart-simple.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Product added to cart!', 'success');
            // Update cart count in header
            const cartCount = document.querySelector('.cart-count');
            if (cartCount) {
                cartCount.textContent = data.cart_count || data.count;
            }
        } else {
            showNotification(data.message || 'Failed to add product to cart.', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred while adding the product to cart.', 'error');
    });
}

function showNotification(message, type) {
    // Remove existing notifications
    document.querySelectorAll('.notification.slide-in').forEach(notification => {
        notification.remove();
    });
    
    const notification = document.createElement('div');
    notification.className = `notification ${type} slide-in`;
    notification.innerHTML = `
        <div class="notification-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                ${type === 'success' ? 
                    '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>' : 
                 type === 'error' ?
                    '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>' :
                    '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="8"/>'
                }
            </svg>
        </div>
        <div class="notification-content">
            <strong>${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
            <p>${message}</p>
        </div>
    `;
    
    document.querySelector('.page-content').insertBefore(notification, document.querySelector('.product-detail-layout'));
    
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Keyboard navigation for accessibility
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        // Close any open modals or overlays
        document.querySelectorAll('.notification.slide-in').forEach(notification => {
            notification.remove();
        });
    }
});
</script>

<style>
/* Product Details Specific Styles */
.product-detail-layout {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4rem;
    margin: 3rem 0;
    align-items: start;
}

/* Product Gallery Styles */
.product-gallery-section {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.main-image-container {
    position: relative;
    border-radius: var(--border-radius);
    overflow: hidden;
    background: var(--white);
    box-shadow: var(--shadow-light);
    border: 1px solid var(--border-color);
}

.main-image {
    position: relative;
    aspect-ratio: 1;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: opacity 0.3s ease;
}

.stock-badge {
    position: absolute;
    top: 1rem;
    right: 1rem;
    padding: 0.75rem 1.25rem;
    border-radius: 50px;
    font-size: 0.875rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.stock-badge.in-stock {
    background: rgba(34, 197, 94, 0.95);
    color: white;
}

.stock-badge.low-stock {
    background: rgba(245, 158, 11, 0.95);
    color: white;
}

.stock-badge.out-of-stock {
    background: rgba(239, 68, 68, 0.95);
    color: white;
}

.thumbnail-gallery {
    display: flex;
    gap: 1rem;
    justify-content: center;
}

.thumbnail {
    width: 80px;
    height: 80px;
    border-radius: 8px;
    overflow: hidden;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.3s ease;
    opacity: 0.7;
    background: var(--white);
    box-shadow: var(--shadow-light);
}

.thumbnail.active {
    border-color: var(--primary-color);
    opacity: 1;
    transform: scale(1.05);
}

.thumbnail:hover {
    opacity: 1;
    border-color: var(--primary-color);
}

.thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Product Information Styles */
.product-info-section {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.product-header {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.category-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: var(--light-color);
    border-radius: 50px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-light);
    width: fit-content;
}

.product-title {
    font-size: 2.25rem;
    font-weight: 700;
    color: var(--text-dark);
    line-height: 1.2;
    margin: 0;
}

.product-rating {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.rating-stars {
    display: flex;
    gap: 0.25rem;
}

.rating-stars svg {
    color: #fbbf24;
}

.rating-value {
    font-weight: 600;
    color: var(--text-dark);
    font-size: 1.125rem;
}

.rating-count {
    color: var(--text-light);
    font-size: 0.875rem;
}

.review-link {
    color: var(--primary-color);
    font-size: 0.875rem;
    text-decoration: none;
    font-weight: 500;
}

.review-link:hover {
    text-decoration: underline;
}

/* Pricing Styles */
.product-pricing {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    padding: 1rem 0;
    border-bottom: 1px solid var(--border-color);
}

.current-price {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--primary-color);
}

.price-comparison {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.original-price {
    color: var(--text-light);
    text-decoration: line-through;
    font-size: 1.25rem;
}

.discount-badge {
    background: var(--success-color);
    color: white;
    padding: 0.375rem 0.75rem;
    border-radius: 50px;
    font-size: 0.875rem;
    font-weight: 600;
}

/* Product Description */
.product-description {
    color: var(--text-light);
    line-height: 1.6;
    font-size: 1.125rem;
    margin: 0;
}

/* Key Features */
.key-features {
    padding: 1.5rem 0;
}

.features-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 1rem;
}

.features-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.feature-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.feature-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    background: var(--success-color);
    border-radius: 6px;
    color: white;
    flex-shrink: 0;
}

.feature-text {
    color: var(--text-dark);
    font-weight: 500;
}

/* Add to Cart Form */
.add-to-cart-form {
    background: var(--white);
    border-radius: var(--border-radius);
    padding: 2rem;
    box-shadow: var(--shadow-light);
    border: 1px solid var(--border-color);
}

.quantity-section {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.quantity-label {
    font-weight: 600;
    color: var(--text-dark);
    min-width: 80px;
}

.quantity-controls {
    display: flex;
    align-items: center;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    overflow: hidden;
    background: var(--white);
}

.quantity-btn {
    background: var(--light-color);
    border: none;
    padding: 0.75rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    color: var(--text-dark);
}

.quantity-btn:hover {
    background: var(--primary-color);
    color: white;
}

.quantity-btn:active {
    transform: scale(0.95);
}

.quantity-input {
    width: 60px;
    border: none;
    text-align: center;
    font-size: 1rem;
    font-weight: 600;
    background: var(--white);
    padding: 0.75rem 0;
    outline: none;
}

.action-buttons {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.btn-large {
    flex: 1;
    min-width: 200px;
    padding: 1rem 2rem;
    font-size: 1.125rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
}

.btn-wishlist.active {
    background: var(--danger-color);
    border-color: var(--danger-color);
    color: white;
}

/* Trust Badges */
.trust-badges {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.5rem 0;
    border-top: 1px solid var(--border-color);
}

.trust-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex: 1;
}

.trust-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    background: var(--primary-light);
    border-radius: 6px;
    color: var(--primary-color);
    flex-shrink: 0;
}

.trust-text {
    font-size: 0.875rem;
    color: var(--text-light);
    font-weight: 500;
}

/* Product Tabs */
.product-tabs-section {
    margin: 4rem 0;
    background: var(--white);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-light);
    border: 1px solid var(--border-color);
    overflow: hidden;
}

.tabs-navigation {
    display: flex;
    background: var(--light-color);
    border-bottom: 1px solid var(--border-color);
    flex-wrap: wrap;
}

.tab-button {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    background: none;
    border: none;
    padding: 1.25rem 2rem;
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-light);
    cursor: pointer;
    border-bottom: 3px solid transparent;
    transition: all 0.3s ease;
    flex: 1;
    min-width: 200px;
    justify-content: center;
}

.tab-button.active {
    color: var(--primary-color);
    border-bottom-color: var(--primary-color);
    background: var(--white);
}

.tab-button:hover:not(.active) {
    color: var(--text-dark);
    background: rgba(255, 255, 255, 0.5);
}

.tabs-content {
    padding: 0;
}

.tab-panel {
    display: none;
    animation: fadeIn 0.5s ease;
}

.tab-panel.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.tab-content {
    padding: 2.5rem;
}

.tab-content h3 {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--text-dark);
    margin-bottom: 1.5rem;
}

.tab-content h4 {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-dark);
    margin: 2rem 0 1rem 0;
}

/* Detailed Features */
.detailed-features {
    margin-top: 2rem;
}

.features-details-grid {
    display: grid;
    gap: 1.5rem;
    margin-top: 1.5rem;
}

.feature-detail-card {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1.5rem;
    background: var(--light-color);
    border-radius: var(--border-radius);
    border-left: 4px solid var(--primary-color);
}

.feature-detail-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    background: var(--primary-color);
    border-radius: 8px;
    color: white;
    flex-shrink: 0;
}

.feature-detail-card h5 {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--text-dark);
    margin: 0 0 0.5rem 0;
}

.feature-detail-card p {
    color: var(--text-light);
    line-height: 1.6;
    margin: 0;
}

/* Specifications */
.specifications-table {
    display: grid;
    gap: 0;
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    overflow: hidden;
}

.spec-row {
    display: grid;
    grid-template-columns: 250px 1fr;
    gap: 0;
    background: var(--white);
}

.spec-row:nth-child(even) {
    background: var(--light-color);
}

.spec-label {
    padding: 1rem 1.5rem;
    font-weight: 600;
    color: var(--text-dark);
    border-right: 1px solid var(--border-color);
}

.spec-value {
    padding: 1rem 1.5rem;
    color: var(--text-light);
}

/* Reviews */
.reviews-summary-card {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 3rem;
    padding: 2rem;
    background: var(--light-color);
    border-radius: var(--border-radius);
    margin-bottom: 2rem;
}

.overall-rating-section {
    text-align: center;
    padding: 1rem;
}

.rating-score-large {
    font-size: 3.5rem;
    font-weight: 700;
    color: var(--text-dark);
    margin-bottom: 0.5rem;
}

.rating-stars-large {
    display: flex;
    justify-content: center;
    gap: 0.25rem;
    margin-bottom: 0.5rem;
}

.rating-stars-large svg {
    color: #fbbf24;
}

.rating-count-text {
    color: var(--text-light);
    font-size: 0.875rem;
}

.rating-distribution {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    justify-content: center;
}

.rating-bar-item {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.stars-label {
    min-width: 70px;
    color: var(--text-light);
    font-size: 0.875rem;
}

.progress-bar {
    flex: 1;
    height: 8px;
    background: var(--border-color);
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: var(--primary-color);
    border-radius: 4px;
    transition: width 1s ease;
}

.percentage-label {
    min-width: 40px;
    color: var(--text-light);
    font-size: 0.875rem;
    text-align: right;
}

.reviews-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.review-card {
    padding: 1.5rem;
    background: var(--white);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-light);
    border: 1px solid var(--border-color);
}

.review-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    gap: 1rem;
    flex-wrap: wrap;
}

.reviewer-info {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.reviewer-name {
    font-weight: 600;
    color: var(--text-dark);
}

.review-verification {
    font-size: 0.75rem;
    color: var(--success-color);
    font-weight: 500;
}

.review-rating {
    display: flex;
    gap: 0.25rem;
}

.review-rating svg {
    color: #fbbf24;
}

.review-content p {
    color: var(--text-light);
    line-height: 1.6;
    margin-bottom: 1rem;
    font-style: italic;
}

.review-date {
    color: var(--text-light);
    font-size: 0.875rem;
}

/* Shipping & Returns */
.shipping-returns-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
}

.info-section h4 {
    margin-bottom: 1rem;
}

.info-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.info-list li {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.75rem 0;
    color: var(--text-light);
}

.info-list li svg {
    color: var(--success-color);
    flex-shrink: 0;
    margin-top: 0.125rem;
}

/* Related Products Section - Professional Styling */
.related-products-section {
    margin: 4rem 0;
    padding: 3rem 0;
    border-top: 1px solid var(--border-color);
    background: linear-gradient(135deg, var(--light-color) 0%, var(--white) 100%);
    position: relative;
    overflow: hidden;
}

.related-products-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
}

.section-header {
    text-align: center;
    margin-bottom: 3rem;
    position: relative;
}

.section-header h2 {
    font-size: 2.25rem;
    font-weight: 700;
    color: var(--text-dark);
    margin-bottom: 0.75rem;
    position: relative;
    display: inline-block;
}

.section-header h2::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 3px;
    background: var(--primary-color);
    border-radius: 2px;
}

.section-subtitle {
    color: var(--text-light);
    font-size: 1.125rem;
    font-weight: 400;
    max-width: 500px;
    margin: 0 auto;
    line-height: 1.6;
}

/* Enhanced Products Grid for Related Items */
.products-grid.compact {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 2rem;
    margin: 0 auto;
}

/* Enhanced Product Card for Related Items */
.product-card.related {
    background: var(--white);
    border-radius: 16px;
    overflow: hidden;
    box-shadow: var(--shadow-light);
    border: 1px solid var(--border-color);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.product-card.related::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--primary-color), var(--success-color));
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.product-card.related:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-heavy);
    border-color: var(--primary-color);
}

.product-card.related:hover::before {
    transform: scaleX(1);
}

.product-card.related:hover .product-image img {
    transform: scale(1.08);
}

.product-card.related:hover .product-overlay {
    opacity: 1;
    transform: translateY(0);
}

/* Product Image Container */
.product-image {
    position: relative;
    overflow: hidden;
    height: 220px;
    background: var(--light-color);
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}

.product-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(0, 123, 255, 0.9) 0%, rgba(0, 86, 179, 0.9) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transform: translateY(10px);
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.btn-view-details {
    background: var(--white);
    color: var(--text-dark);
    border: none;
    padding: 0.875rem 1.5rem;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
    font-size: 0.9rem;
    box-shadow: var(--shadow-medium);
}

.btn-view-details:hover {
    background: var(--primary-color);
    color: white;
    transform: translateY(-2px);
    box-shadow: var(--shadow-heavy);
}

/* Product Content */
.product-content {
    padding: 1.5rem;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.product-category {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    color: var(--text-light);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.product-category svg {
    color: var(--primary-color);
}

.product-title {
    margin: 0;
    color: var(--text-dark);
    font-size: 1.1rem;
    font-weight: 600;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Product Footer */
.product-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: auto;
    padding-top: 1rem;
    border-top: 1px solid var(--border-color);
}

.product-price {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--primary-color);
    white-space: nowrap;
}

.product-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.85rem;
    min-width: auto;
    white-space: nowrap;
}

/* Quick Action Buttons */
.quick-actions {
    position: absolute;
    top: 1rem;
    right: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    opacity: 0;
    transform: translateX(10px);
    transition: all 0.3s ease;
}

.product-card.related:hover .quick-actions {
    opacity: 1;
    transform: translateX(0);
}

.quick-action-btn {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--white);
    border: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: var(--shadow-light);
}

.quick-action-btn:hover {
    background: var(--primary-color);
    color: white;
    transform: scale(1.1);
}

.quick-action-btn.wishlist.active {
    background: var(--danger-color);
    border-color: var(--danger-color);
    color: white;
}

/* Stock Status */
.stock-status {
    position: absolute;
    top: 1rem;
    left: 1rem;
    padding: 0.375rem 0.75rem;
    border-radius: 15px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stock-status.in-stock {
    background: rgba(34, 197, 94, 0.95);
    color: white;
}

.stock-status.low-stock {
    background: rgba(245, 158, 11, 0.95);
    color: white;
}

.stock-status.out-of-stock {
    background: rgba(239, 68, 68, 0.95);
    color: white;
}

/* Rating Badge */
.rating-badge {
    position: absolute;
    bottom: 1rem;
    left: 1rem;
    display: flex;
    align-items: center;
    gap: 0.25rem;
    background: rgba(255, 255, 255, 0.95);
    padding: 0.375rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.rating-badge svg {
    color: #fbbf24;
}

/* Navigation Arrows for Related Products */
.related-products-nav {
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-top: 2rem;
}

.nav-btn {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: var(--white);
    border: 2px solid var(--border-color);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    color: var(--text-light);
}

.nav-btn:hover {
    background: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
    transform: scale(1.1);
}

.nav-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

.nav-btn:disabled:hover {
    background: var(--white);
    border-color: var(--border-color);
    color: var(--text-light);
}

/* Loading State */
.products-grid.loading {
    opacity: 0.6;
    pointer-events: none;
}

.loading-skeleton {
    background: linear-gradient(90deg, var(--light-color) 25%, var(--border-color) 50%, var(--light-color) 75%);
    background-size: 200% 100%;
    animation: loading 1.5s infinite;
    border-radius: 8px;
}

@keyframes loading {
    0% {
        background-position: 200% 0;
    }
    100% {
        background-position: -200% 0;
    }
}

/* Empty State */
.related-products-empty {
    text-align: center;
    padding: 3rem 2rem;
    color: var(--text-light);
}

.related-products-empty svg {
    width: 64px;
    height: 64px;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.related-products-empty h3 {
    color: var(--text-dark);
    margin-bottom: 0.5rem;
}

.related-products-empty p {
    margin-bottom: 1.5rem;
}

/* Responsive Design */
@media (max-width: 1200px) {
    .products-grid.compact {
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 1.5rem;
    }
}

@media (max-width: 768px) {
    .related-products-section {
        margin: 3rem 0;
        padding: 2rem 0;
    }
    
    .section-header h2 {
        font-size: 1.75rem;
    }
    
    .products-grid.compact {
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 1rem;
    }
    
    .product-content {
        padding: 1.25rem;
    }
    
    .product-footer {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .product-actions {
        justify-content: center;
    }
    
    .quick-actions {
        position: static;
        flex-direction: row;
        opacity: 1;
        transform: none;
        margin-bottom: 1rem;
    }
}

@media (max-width: 480px) {
    .products-grid.compact {
        grid-template-columns: 1fr;
        max-width: 320px;
        margin: 0 auto;
    }
    
    .section-header h2 {
        font-size: 1.5rem;
    }
    
    .section-subtitle {
        font-size: 1rem;
    }
    
    .product-image {
        height: 200px;
    }
}

/* Animation Classes */
.fade-in {
    animation: fadeInUp 0.6s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.stagger-item {
    animation: fadeInUp 0.6s ease forwards;
    opacity: 0;
}

.stagger-item:nth-child(1) { animation-delay: 0.1s; }
.stagger-item:nth-child(2) { animation-delay: 0.2s; }
.stagger-item:nth-child(3) { animation-delay: 0.3s; }
.stagger-item:nth-child(4) { animation-delay: 0.4s; }

/* Hover Effects */
.product-card.related {
    position: relative;
}

.product-card.related::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    border-radius: 16px;
    background: linear-gradient(135deg, var(--primary-color) 0%, transparent 50%);
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
}

.product-card.related:hover::after {
    opacity: 0.02;
}

/* Focus States for Accessibility */
.product-card.related:focus-within {
    outline: 2px solid var(--primary-color);
    outline-offset: 2px;
}

.btn-view-details:focus,
.quick-action-btn:focus,
.nav-btn:focus {
    outline: 2px solid var(--primary-color);
    outline-offset: 2px;
}

/* High Contrast Mode Support */
@media (prefers-contrast: high) {
    .product-card.related {
        border: 2px solid var(--text-dark);
    }
    
    .product-card.related:hover {
        border-color: var(--primary-color);
    }
}

/* Reduced Motion Support */
@media (prefers-reduced-motion: reduce) {
    .product-card.related,
    .btn-view-details,
    .quick-action-btn,
    .nav-btn {
        transition: none;
    }
    
    .product-card.related:hover {
        transform: none;
    }
    
    .fade-in,
    .stagger-item {
        animation: none;
        opacity: 1;
    }
}
/* Breadcrumb */
.breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1rem;
    flex-wrap: wrap;
}

.breadcrumb-link {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: rgba(255, 255, 255, 0.9);
    text-decoration: none;
    font-size: 0.875rem;
    transition: color 0.3s ease;
}

.breadcrumb-link:hover {
    color: white;
}

.breadcrumb-separator {
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.875rem;
}

.breadcrumb-current {
    color: white;
    font-size: 0.875rem;
    font-weight: 600;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .product-detail-layout {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .reviews-summary-card {
        grid-template-columns: 1fr;
        gap: 2rem;
        text-align: center;
    }
    
    .shipping-returns-info {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
}

@media (max-width: 768px) {
    .features-grid {
        grid-template-columns: 1fr;
    }
    
    .spec-row {
        grid-template-columns: 1fr;
    }
    
    .spec-label {
        border-right: none;
        border-bottom: 1px solid var(--border-color);
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .btn-large {
        min-width: auto;
    }
    
    .tabs-navigation {
        flex-direction: column;
    }
    
    .tab-button {
        min-width: auto;
        justify-content: flex-start;
    }
    
    .trust-badges {
        flex-direction: column;
        gap: 1rem;
    }
    
    .tab-content {
        padding: 1.5rem;
    }
}

@media (max-width: 480px) {
    .product-title {
        font-size: 1.75rem;
    }
    
    .current-price {
        font-size: 2rem;
    }
    
    .thumbnail-gallery {
        justify-content: flex-start;
        overflow-x: auto;
        padding-bottom: 0.5rem;
    }
    
    .add-to-cart-form {
        padding: 1.5rem;
    }
    
    .quantity-section {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.75rem;
    }
    
    .features-details-grid {
        grid-template-columns: 1fr;
    }
}

/* Print Styles */
@media print {
    .add-to-cart-form,
    .trust-badges,
    .tabs-navigation,
    .related-products-section {
        display: none !important;
    }
    
    .product-detail-layout {
        grid-template-columns: 1fr !important;
    }
    
    .page-header {
        background: white !important;
        color: black !important;
    }
}
</style>

<?php include 'includes/footer.php'; ?>