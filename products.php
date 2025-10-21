<?php include 'includes/header.php'; ?>
<?php include_once 'includes/Database.php'; ?>

<div class="page-header">
    <div class="container">
        <div class="header-content">
            <h1>Our Products</h1>
            <p>Discover our amazing collection of products</p>
        </div>
    </div>
</div>

<div class="container page-content">
    <!-- Products Filter Section -->
    <div class="content-card">
        <div class="card-header">
            <div class="header-title">
                <h2>Filter Products</h2>
                <p>Find exactly what you're looking for</p>
            </div>
        </div>
        
        <div class="filter-content">
            <form method="GET" action="" class="filter-form">
                <div class="filter-grid">
                    <div class="form-group">
                        <label for="search">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            Search Products
                        </label>
                        <input type="text" id="search" name="search" 
                               value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" 
                               placeholder="Enter product name or description...">
                    </div>
                    
                    <div class="form-group">
                        <label for="category">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                            </svg>
                            Category
                        </label>
                        <select id="category" name="category">
                            <option value="">All Categories</option>
                            <?php
                            $database = new Database();
                            $db = $database->getConnection();
                            $categoryQuery = $db->query("SELECT * FROM categories");
                            while ($category = $categoryQuery->fetch(PDO::FETCH_ASSOC)) {
                                $selected = ($_GET['category'] ?? '') == $category['id'] ? 'selected' : '';
                                echo "<option value='{$category['id']}' $selected>{$category['name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="sort">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 6h18"></path>
                                <path d="M7 12h10"></path>
                                <path d="M10 18h4"></path>
                            </svg>
                            Sort By
                        </label>
                        <select id="sort" name="sort">
                            <option value="name" <?php echo ($_GET['sort'] ?? '') == 'name' ? 'selected' : ''; ?>>Name A-Z</option>
                            <option value="name_desc" <?php echo ($_GET['sort'] ?? '') == 'name_desc' ? 'selected' : ''; ?>>Name Z-A</option>
                            <option value="price_low" <?php echo ($_GET['sort'] ?? '') == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo ($_GET['sort'] ?? '') == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"></path>
                            </svg>
                            Apply Filters
                        </button>
                        <a href="products.php" class="btn btn-outline">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 6h18"></path>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                            </svg>
                            Reset Filters
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Products Grid -->
    <div class="products-section">
        <?php
        $database = new Database();
        $db = $database->getConnection();
        
        // Build query with filters
        $query = "SELECT p.*, c.name as category_name FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE p.stock_quantity > 0";
        
        $params = [];
        
        // Search filter
        if (!empty($_GET['search'])) {
            $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
            $searchTerm = "%{$_GET['search']}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        // Category filter
        if (!empty($_GET['category'])) {
            $query .= " AND p.category_id = ?";
            $params[] = $_GET['category'];
        }
        
        // Sorting
        $sort = $_GET['sort'] ?? 'name';
        switch ($sort) {
            case 'name_desc': $query .= " ORDER BY p.name DESC"; break;
            case 'price_low': $query .= " ORDER BY p.price ASC"; break;
            case 'price_high': $query .= " ORDER BY p.price DESC"; break;
            default: $query .= " ORDER BY p.name ASC"; break;
        }
        
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        
        if ($stmt->rowCount() > 0) {
            echo '<div class="products-grid">';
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
                        <img src="' . ($row['image_url'] ?: 'https://via.placeholder.com/300x300') . '" alt="' . $row['name'] . '">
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
                        <div class="product-category">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                            </svg>
                            ' . htmlspecialchars($row['category_name']) . '
                        </div>
                        
                        <h3 class="product-title">' . htmlspecialchars($row['name']) . '</h3>
                        
                        <p class="product-description">' . substr(htmlspecialchars($row['description']), 0, 120) . '...</p>
                        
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
                                <button class="btn btn-primary btn-add-cart" onclick="addToCart(' . $row['id'] . ')">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="9" cy="21" r="1"></circle>
                                        <circle cx="20" cy="21" r="1"></circle>
                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                    </svg>
                                    Add to Cart
                                </button>
                                
                                <a href="product-detail.php?id=' . $row['id'] . '" class="btn btn-outline">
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
            echo '</div>';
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
                <h3>No Products Found</h3>
                <p>No products match your search criteria. Try adjusting your filters.</p>
                <a href="products.php" class="btn btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"></path>
                    </svg>
                    View All Products
                </a>
            </div>';
        }
        ?>
    </div>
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
/* Products Page Specific Styles */
.products-section {
    margin: 2rem 0;
}

/* Filter Styles */
.filter-content {
    padding: 2rem 2.5rem;
}

.filter-form {
    width: 100%;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    align-items: end;
}

.filter-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

/* Products Grid */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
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
    height: 250px;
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

.product-category {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    color: var(--text-light);
    margin-bottom: 0.75rem;
    font-weight: 500;
}

.product-title {
    margin: 0 0 1rem 0;
    color: var(--text-dark);
    font-size: 1.3rem;
    font-weight: 700;
    line-height: 1.4;
}

.product-description {
    color: var(--text-light);
    font-size: 0.95rem;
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
    font-size: 0.9rem;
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
    font-size: 1.5rem;
    font-weight: bold;
    color: var(--primary-color);
    white-space: nowrap;
}

.product-actions {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.btn-add-cart {
    white-space: nowrap;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: var(--white);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-light);
    margin: 2rem 0;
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

/* Form Styles */
.form-group {
    margin-bottom: 0;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
    font-weight: 600;
    color: var(--text-dark);
    font-size: 0.95rem;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 0.875rem 1.25rem;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 1rem;
    transition: var(--transition);
    background: var(--white);
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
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
    border-left: 4px solid;
    transform: translateX(100%);
    opacity: 0;
}

.notification.success {
    background: #d4edda;
    color: #155724;
    border-left-color: #28a745;
}

.notification.error {
    background: #f8d7da;
    color: #721c24;
    border-left-color: #dc3545;
}

.notification.warning {
    background: #fff3cd;
    color: #856404;
    border-left-color: #ffc107;
}

.notification.info {
    background: #d1ecf1;
    color: #0c5460;
    border-left-color: #17a2b8;
}

.notification-icon {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-content {
    flex: 1;
    min-width: 0;
}

.notification-message {
    font-size: 0.9rem;
    line-height: 1.4;
    word-wrap: break-word;
}

.notification-close {
    background: none;
    border: none;
    padding: 0.25rem;
    border-radius: 4px;
    cursor: pointer;
    color: inherit;
    opacity: 0.7;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-close:hover {
    opacity: 1;
    background: rgba(0, 0, 0, 0.1);
}

/* Mobile responsiveness */
@media (max-width: 768px) {
    .notification {
        top: 15px;
        right: 10px;
        left: 10px;
        max-width: none;
    }
}

/* Ensure header stays on top */
.header {
    z-index: 10001;
    position: relative;
}
/* Responsive Design */
@media (max-width: 1024px) {
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.5rem;
    }
}

@media (max-width: 768px) {
    .filter-grid {
        grid-template-columns: 1fr;
    }
    
    .filter-actions {
        justify-content: stretch;
    }
    
    .filter-actions .btn {
        flex: 1;
        justify-content: center;
    }
    
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1rem;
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
    
    .filter-content {
        padding: 1.5rem;
    }
}

@media (max-width: 480px) {
    .products-grid {
        grid-template-columns: 1fr;
    }
    
    .product-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .product-actions .btn {
        width: 100%;
        justify-content: center;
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