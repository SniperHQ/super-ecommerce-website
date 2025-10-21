/**
 * TechShop Mobile Navigation & Cart System
 * Professional implementation - Single source of truth
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('🛍️ TechShop System Initialized');
    
    // Initialize all systems
    initMobileNavigation();
    initCartSystem();
    initUserMenu();
    initUtilities();
});

/**
 * Mobile Navigation System
 */
function initMobileNavigation() {
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const mainNav = document.getElementById('mainNav');
    const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
    
    if (!mobileMenuToggle || !mainNav || !mobileMenuOverlay) {
        console.warn('Mobile navigation elements not found');
        return;
    }
    
    let isMenuOpen = false;
    
    // Toggle mobile menu
    function toggleMobileMenu() {
        isMenuOpen = !isMenuOpen;
        
        mainNav.classList.toggle('active', isMenuOpen);
        mobileMenuOverlay.classList.toggle('active', isMenuOpen);
        mobileMenuToggle.classList.toggle('active', isMenuOpen);
        
        // Update ARIA attributes
        mobileMenuToggle.setAttribute('aria-expanded', isMenuOpen);
        
        // Prevent body scroll when menu is open
        document.body.style.overflow = isMenuOpen ? 'hidden' : '';
    }
    
    // Close mobile menu
    function closeMobileMenu() {
        isMenuOpen = false;
        mainNav.classList.remove('active');
        mobileMenuOverlay.classList.remove('active');
        mobileMenuToggle.classList.remove('active');
        mobileMenuToggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }
    
    // Event listeners
    mobileMenuToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        toggleMobileMenu();
    });
    
    mobileMenuOverlay.addEventListener('click', closeMobileMenu);
    
    // Close menu when clicking on nav links (mobile)
    const navLinks = mainNav.querySelectorAll('a');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                closeMobileMenu();
            }
        });
    });
    
    // Close menu on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && isMenuOpen) {
            closeMobileMenu();
        }
    });
    
    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768 && isMenuOpen) {
            closeMobileMenu();
        }
    });
}

/**
 * Cart System
 */
function initCartSystem() {
    // Update cart count on page load
    updateCartCount();
    
    // You can add more cart functionality here
}

function updateCartCount() {
    // Try to get cart count from multiple sources
    const cartCountElements = document.querySelectorAll('.cart-count');
    
    // Priority 1: Fetch from server
    fetch('cart-count.php')
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(data => {
            if (data.success) {
                updateCartCountElements(data.count);
            } else {
                throw new Error('Server response not successful');
            }
        })
        .catch(error => {
            console.log('Using fallback cart count methods');
            // Priority 2: Check localStorage
            const localCount = localStorage.getItem('techshop_cart_count');
            if (localCount) {
                updateCartCountElements(localCount);
            } else {
                // Priority 3: Default to 0
                updateCartCountElements(0);
            }
        });
}

function updateCartCountElements(count) {
    const cartCountElements = document.querySelectorAll('.cart-count');
    cartCountElements.forEach(element => {
        element.textContent = count;
        element.setAttribute('aria-label', `${count} items in cart`);
    });
}

/**
 * User Menu System
 */
function initUserMenu() {
    const userDropdown = document.querySelector('.user-dropdown');
    const dropdownMenu = document.querySelector('.dropdown-menu');
    
    if (!userDropdown || !dropdownMenu) return;
    
    let isUserMenuOpen = false;
    
    userDropdown.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        isUserMenuOpen = !isUserMenuOpen;
        dropdownMenu.style.display = isUserMenuOpen ? 'block' : 'none';
    });
    
    // Close user menu when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.user-menu')) {
            dropdownMenu.style.display = 'none';
            isUserMenuOpen = false;
        }
    });
    
    // Close user menu on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && isUserMenuOpen) {
            dropdownMenu.style.display = 'none';
            isUserMenuOpen = false;
        }
    });
}

/**
 * Utility Functions
 */
function initUtilities() {
    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href !== '#') {
                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });
    
    // Form validation helper
    window.validateForm = function(formId) {
        const form = document.getElementById(formId);
        if (!form) return false;
        
        const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
        let isValid = true;
        
        inputs.forEach(input => {
            if (!input.value.trim()) {
                input.style.borderColor = '#e74c3c';
                isValid = false;
            } else {
                input.style.borderColor = '';
            }
        });
        
        return isValid;
    };
}

/**
 * Add to Cart Function (for product pages)
 */
window.addToCart = function(productId, productName = 'Product') {
    console.log(`Adding ${productName} (ID: ${productId}) to cart`);
    
    // Create and submit form
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'cart.php';
    
    const productInput = document.createElement('input');
    productInput.type = 'hidden';
    productInput.name = 'product_id';
    productInput.value = productId;
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'add';
    
    form.appendChild(productInput);
    form.appendChild(actionInput);
    document.body.appendChild(form);
    form.submit();
};

// Related Products JavaScript Enhancement
document.addEventListener('DOMContentLoaded', function() {
    const relatedSection = document.querySelector('.related-products-section');
    if (!relatedSection) return;

    // Initialize quick action buttons
    initQuickActions();
    
    // Initialize navigation
    initNavigation();
    
    // Add intersection observer for animations
    initAnimations();
});

function initQuickActions() {
    // Wishlist functionality
    document.querySelectorAll('.quick-action-btn.wishlist').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const isActive = this.classList.toggle('active');
            const productId = this.closest('.product-card').dataset.productId;
            
            if (isActive) {
                this.innerHTML = `
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                `;
                showNotification('Product added to wishlist!', 'success');
            } else {
                this.innerHTML = `
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
                `;
                showNotification('Product removed from wishlist!', 'info');
            }
        });
    });

    // Compare functionality
    document.querySelectorAll('.quick-action-btn.compare').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            this.classList.toggle('active');
            showNotification('Product added to comparison!', 'success');
        });
    });
}

function initNavigation() {
    const prevBtn = document.querySelector('.nav-btn.prev');
    const nextBtn = document.querySelector('.nav-btn.next');
    const productsGrid = document.querySelector('.products-grid.compact');
    
    if (!prevBtn || !nextBtn || !productsGrid) return;
    
    let currentScroll = 0;
    const scrollAmount = 300;
    
    prevBtn.addEventListener('click', () => {
        currentScroll = Math.max(0, currentScroll - scrollAmount);
        productsGrid.scrollTo({
            left: currentScroll,
            behavior: 'smooth'
        });
        updateNavButtons();
    });
    
    nextBtn.addEventListener('click', () => {
        const maxScroll = productsGrid.scrollWidth - productsGrid.clientWidth;
        currentScroll = Math.min(maxScroll, currentScroll + scrollAmount);
        productsGrid.scrollTo({
            left: currentScroll,
            behavior: 'smooth'
        });
        updateNavButtons();
    });
    
    function updateNavButtons() {
        const maxScroll = productsGrid.scrollWidth - productsGrid.clientWidth;
        prevBtn.disabled = currentScroll <= 0;
        nextBtn.disabled = currentScroll >= maxScroll;
    }
    
    // Initialize button states
    updateNavButtons();
}

function initAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationPlayState = 'running';
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('.stagger-item').forEach(item => {
        observer.observe(item);
    });
}

// Enhanced add to cart for related products
function addToCart(productId) {
    fetch('add-to-cart-simple.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=1`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Product added to cart!', 'success');
            // Add visual feedback
            const btn = event.target;
            btn.style.transform = 'scale(0.95)';
            setTimeout(() => {
                btn.style.transform = 'scale(1)';
            }, 150);
            
            // Update cart count
            const cartCount = document.querySelector('.cart-count');
            if (cartCount) {
                cartCount.textContent = data.cart_count || data.count;
                // Add bounce animation
                cartCount.style.transform = 'scale(1.3)';
                setTimeout(() => {
                    cartCount.style.transform = 'scale(1)';
                }, 300);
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