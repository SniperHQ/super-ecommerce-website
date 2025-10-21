<?php include 'includes/header.php'; ?>

<section class="hero">
    <div class="container">
        <div class="hero-content">
            <h2>Welcome to TechShop</h2>
            <p>Your Portfolio E-commerce Platform Built with Modern Web Technologies</p>
            <div class="hero-actions">
                <a href="products.php" class="btn btn-primary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    Shop Now
                </a>
                <a href="about.php" class="btn btn-outline-light">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                    Learn More
                </a>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <!-- Technologies Section -->
    <section class="technologies-section">
        <div class="content-card">
            <div class="card-header">
                <div class="header-title">
                    <h2>Featured Technologies</h2>
                    <p>This project showcases expertise in full-stack development</p>
                </div>
            </div>
            
            <div class="technologies-grid">
                <div class="tech-card">
                    <div class="tech-icon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </div>
                    <h3>Backend Development</h3>
                    <p>PHP OOP, MySQL Database</p>
                </div>
                
                <div class="tech-card">
                    <div class="tech-icon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                            <line x1="8" y1="21" x2="16" y2="21"></line>
                            <line x1="12" y1="17" x2="12" y2="21"></line>
                        </svg>
                    </div>
                    <h3>Frontend Design</h3>
                    <p>HTML5, CSS3, JavaScript</p>
                </div>
                
                <div class="tech-card">
                    <div class="tech-icon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                        </svg>
                    </div>
                    <h3>Database Management</h3>
                    <p>phpMyAdmin Management</p>
                </div>
                
                <div class="tech-card">
                    <div class="tech-icon">
                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                    </div>
                    <h3>Advanced Features</h3>
                    <p>Full E-commerce System</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products Section -->
    <section class="featured-products-section">
        <div class="content-card">
            <div class="card-header">
                <div class="header-title">
                    <h2>Featured Products</h2>
                    <p>Discover our latest and most popular products</p>
                </div>
            </div>
            
            <div class="products-grid">
                <?php
                include_once 'includes/Database.php';
                $database = new Database();
                $db = $database->getConnection();
                
                $stmt = $db->query("SELECT * FROM products WHERE stock_quantity > 0 ORDER BY created_at DESC LIMIT 4");
                
                if($stmt->rowCount() > 0) {
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        // Stock status
                        $stockClass = '';
                        $stockText = $row['stock_quantity'] . ' available';
                        if ($row['stock_quantity'] <= 5) {
                            $stockClass = 'stock-low';
                            $stockText = 'Low Stock';
                        } elseif ($row['stock_quantity'] <= 0) {
                            $stockClass = 'stock-out';
                            $stockText = 'Out of Stock';
                        }
                        
                        echo '
                        <div class="product-card">
                            <div class="product-image">
                                <img src="' . ($row['image_url'] ?: 'https://via.placeholder.com/300x300') . '" alt="' . htmlspecialchars($row['name']) . '">
                                <div class="product-overlay">
                                    <button class="btn-view-details" onclick="window.location.href=\'product-detail.php?id=' . $row['id'] . '\'">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        Quick View
                                    </button>
                                </div>
                            </div>
                            
                            <div class="product-content">
                                <h3 class="product-title">' . htmlspecialchars($row['name']) . '</h3>
                                
                                <p class="product-description">' . substr(htmlspecialchars($row['description']), 0, 100) . '...</p>
                                
                                <div class="product-meta">
                                    <div class="stock-info ' . $stockClass . '">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                            <line x1="3" y1="6" x2="21" y2="6"></line>
                                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                                        </svg>
                                        ' . $stockText . '
                                    </div>
                                </div>
                                
                                <div class="product-footer">
                                    <div class="product-price">
                                        R ' . number_format($row['price'], 2) . '
                                    </div>
                                    
                                    <div class="product-actions">
                                        <button class="btn btn-primary btn-equal" onclick="addToCart(' . $row['id'] . ')">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <circle cx="9" cy="21" r="1"></circle>
                                                <circle cx="20" cy="21" r="1"></circle>
                                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                            </svg>
                                            Add to Cart
                                        </button>
                                        
                                        <a href="product-detail.php?id=' . $row['id'] . '" class="btn btn-outline btn-equal">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                            Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>';
                    }
                } else {
                    echo '
                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                        </div>
                        <h3>No Products Available</h3>
                        <p>Please add products through the admin panel.</p>
                    </div>';
                }
                ?>
            </div>
            
            <div class="view-all-section">
                <a href="products.php" class="btn btn-primary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 18l6-6-6-6"></path>
                    </svg>
                    View All Products
                </a>
            </div>
        </div>
    </section>
</div>

<script>
function addToCart(productId) {
    // Simple add to cart functionality
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'product_id=' + productId + '&quantity=1'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showNotification('Product added to cart!', 'success');
            // Update cart count
            if (document.querySelector('.cart-count')) {
                document.querySelector('.cart-count').textContent = data.cart_count;
            }
        } else {
            showNotification('Failed to add product to cart.', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred.', 'error');
    });
}

function showNotification(message, type) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            ${type === 'success' ? '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline>' : 
            '<circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line>'}
        </svg>
        <span>${message}</span>
        <button onclick="this.parentElement.remove()">&times;</button>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Remove after 3 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 3000);
}
</script>

<style>
/* Hero Section Enhancements */
.hero {
    background: var(--gradient-primary);
    color: white;
    padding: 6rem 0;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.hero::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(255,255,255,0.05)" points="0,1000 1000,0 1000,1000"/></svg>');
}

.hero-content {
    position: relative;
    z-index: 2;
}

.hero-content h2 {
    font-size: 3.5rem;
    font-weight: 800;
    margin-bottom: 1.5rem;
    text-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.hero-content p {
    font-size: 1.4rem;
    opacity: 0.95;
    margin-bottom: 3rem;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
    line-height: 1.6;
}

.hero-actions {
    display: flex;
    gap: 1.5rem;
    justify-content: center;
    flex-wrap: wrap;
}

.btn-outline-light {
    background: transparent;
    color: white;
    border: 2px solid white;
}

.btn-outline-light:hover {
    background: white;
    color: var(--primary-color);
    transform: translateY(-2px);
    box-shadow: var(--shadow-medium);
}

/* Technologies Section */
.technologies-section {
    margin: 4rem 0;
}

.technologies-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    padding: 2rem 2.5rem;
}

.tech-card {
    background: var(--light-color);
    padding: 2.5rem 2rem;
    border-radius: 16px;
    text-align: center;
    border-left: 4px solid var(--primary-color);
    transition: var(--transition);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1.5rem;
}

.tech-card:hover {
    background: var(--primary-light);
    transform: translateY(-8px);
    box-shadow: var(--shadow-heavy);
}

.tech-icon {
    padding: 1.5rem;
    background: var(--white);
    border-radius: 16px;
    border: 2px solid var(--border-color);
    color: var(--primary-color);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
}

.tech-card:hover .tech-icon {
    background: var(--primary-color);
    color: white;
    border-color: var(--primary-color);
    transform: scale(1.1);
}

.tech-card h3 {
    margin: 0;
    color: var(--text-dark);
    font-size: 1.3rem;
    font-weight: 700;
}

.tech-card p {
    margin: 0;
    color: var(--text-light);
    font-size: 1rem;
    line-height: 1.5;
}

/* Featured Products Section */
.featured-products-section {
    margin: 4rem 0;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 2rem;
    padding: 2rem 2.5rem;
}

.product-card {
    background: var(--white);
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--shadow-light);
    transition: var(--transition);
    border: 1px solid var(--border-color);
    display: flex;
    flex-direction: column;
}

.product-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-heavy);
    border-color: var(--primary-color);
}

.product-image {
    position: relative;
    overflow: hidden;
    height: 220px;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: var(--transition);
}

.product-card:hover .product-image img {
    transform: scale(1.05);
}

.product-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: var(--transition);
}

.product-card:hover .product-overlay {
    opacity: 1;
}

.btn-view-details {
    background: var(--white);
    color: var(--text-dark);
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: var(--transition);
}

.btn-view-details:hover {
    background: var(--primary-color);
    color: white;
    transform: translateY(-2px);
}

.product-content {
    padding: 1.5rem;
    flex: 1;
    display: flex;
    flex-direction: column;
}

.product-title {
    margin: 0 0 1rem 0;
    color: var(--text-dark);
    font-size: 1.2rem;
    font-weight: 700;
    line-height: 1.4;
}

.product-description {
    color: var(--text-light);
    font-size: 0.9rem;
    line-height: 1.5;
    margin: 0 0 1.5rem 0;
    flex: 1;
}

.product-meta {
    margin-bottom: 1.5rem;
}

.stock-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    background: var(--light-color);
    color: var(--text-light);
    font-weight: 500;
}

.stock-low {
    background: #fff3cd;
    color: #856404;
}

.stock-out {
    background: #f8d7da;
    color: #721c24;
}

.product-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin-top: auto;
}

.product-price {
    font-size: 1.4rem;
    font-weight: bold;
    color: var(--primary-color);
    white-space: nowrap;
}

.product-actions {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

/* Equal button sizes */
.btn-equal {
    min-width: 110px;
    justify-content: center;
    flex: 1;
}

/* View All Section */
.view-all-section {
    padding: 2rem 0;
    text-align: center;
    border-top: 1px solid var(--border-color);
}

/* Empty State */
.empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 4rem 2rem;
    background: var(--white);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-light);
}

.empty-icon {
    margin-bottom: 1.5rem;
    opacity: 0.5;
}

.empty-state h3 {
    margin: 0 0 0.5rem 0;
    color: var(--text-dark);
    font-size: 1.5rem;
}

.empty-state p {
    margin: 0 0 2rem 0;
    color: var(--text-light);
    font-size: 1rem;
}

/* Notification Styles */
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 1rem 1.5rem;
    border-radius: 8px;
    z-index: 10000;
    max-width: 350px;
    box-shadow: var(--shadow-heavy);
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 500;
}

.notification.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.notification.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.notification button {
    background: none;
    border: none;
    font-size: 1.2rem;
    cursor: pointer;
    color: inherit;
    margin-left: auto;
    padding: 0.25rem;
    border-radius: 4px;
}

.notification button:hover {
    background: rgba(0, 0, 0, 0.1);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .hero-content h2 {
        font-size: 3rem;
    }
    
    .technologies-grid,
    .products-grid {
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
    }
}

@media (max-width: 768px) {
    .hero {
        padding: 4rem 0;
    }
    
    .hero-content h2 {
        font-size: 2.5rem;
    }
    
    .hero-content p {
        font-size: 1.2rem;
    }
    
    .hero-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .hero-actions .btn {
        width: 200px;
        justify-content: center;
    }
    
    .technologies-grid,
    .products-grid {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        padding: 1.5rem;
    }
    
    .product-footer {
        flex-direction: row;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .product-price {
        margin-bottom: 0;
        flex: 1;
        min-width: 120px;
    }
    
    .product-actions {
        flex: 2;
        justify-content: flex-end;
    }
    
    .btn-equal {
        min-width: 100px;
    }
}

@media (max-width: 480px) {
    .hero-content h2 {
        font-size: 2rem;
    }
    
    .technologies-grid,
    .products-grid {
        grid-template-columns: 1fr;
    }
    
    .product-actions {
        flex-direction: row;
        width: 100%;
        gap: 0.5rem;
    }
    
    .product-actions .btn {
        flex: 1;
        justify-content: center;
    }
    
    .btn-equal {
        min-width: auto;
    }
    
    .product-footer {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .product-price {
        text-align: center;
        min-width: auto;
    }
    
    .product-actions {
        justify-content: center;
    }
}
</style>

<?php include 'includes/footer.php'; ?>