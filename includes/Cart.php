<?php
class Cart {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
        
        // Initialize cart session if not exists
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }
    
    // Add item to cart
    public function addItem($productId, $quantity = 1) {
        // Validate product exists
        $product = $this->getProduct($productId);
        
        if (!$product) {
            throw new Exception('Product not found');
        }
        
        // Check stock availability
        if ($product['stock_quantity'] < $quantity) {
            throw new Exception('Not enough stock available. Only ' . $product['stock_quantity'] . ' left.');
        }
        
        // Add or update item in cart
        if (isset($_SESSION['cart'][$productId])) {
            $newQuantity = $_SESSION['cart'][$productId] + $quantity;
            if ($newQuantity > $product['stock_quantity']) {
                throw new Exception('Cannot add more than available stock. Only ' . $product['stock_quantity'] . ' available.');
            }
            $_SESSION['cart'][$productId] = $newQuantity;
        } else {
            $_SESSION['cart'][$productId] = $quantity;
        }
        
        return [
            'success' => true,
            'message' => 'Product added to cart',
            'cart_count' => $this->getTotalQuantity()
        ];
    }
    
    // Update item quantity
    public function updateQuantity($productId, $quantity) {
        if ($quantity <= 0) {
            return $this->removeItem($productId);
        }
        
        $product = $this->getProduct($productId);
        if (!$product) {
            throw new Exception('Product not found');
        }
        
        if ($product['stock_quantity'] < $quantity) {
            throw new Exception('Not enough stock available');
        }
        
        $_SESSION['cart'][$productId] = $quantity;
        return true;
    }
    
    // Remove item from cart
    public function removeItem($productId) {
        if (isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
            return true;
        }
        return false;
    }
    
    // Get cart items with product details
    public function getItems() {
        $items = [];
        $total = 0;
        
        foreach ($_SESSION['cart'] as $productId => $quantity) {
            $product = $this->getProduct($productId);
            if ($product) {
                $itemTotal = $product['price'] * $quantity;
                $items[] = [
                    'product_id' => $productId,
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'quantity' => $quantity,
                    'total' => $itemTotal,
                    'image_url' => $product['image_url'],
                    'stock_quantity' => $product['stock_quantity'],
                    'description' => $product['description']
                ];
                $total += $itemTotal;
            }
        }
        
        return [
            'items' => $items,
            'total' => $total,
            'item_count' => count($items),
            'total_quantity' => $this->getTotalQuantity()
        ];
    }
    
    // Get total quantity in cart
    public function getTotalQuantity() {
        return array_sum($_SESSION['cart']);
    }
    
    // Get cart summary
    public function getSummary() {
        $cart = $this->getItems();
        return [
            'item_count' => $cart['item_count'],
            'total_quantity' => $cart['total_quantity'],
            'total_amount' => $cart['total']
        ];
    }
    
    // Clear cart
    public function clear() {
        $_SESSION['cart'] = [];
        return true;
    }
    
    // Get product details
    private function getProduct($productId) {
        $query = "SELECT * FROM products WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$productId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Check if cart is empty
    public function isEmpty() {
        return empty($_SESSION['cart']);
    }
    
    // Save cart to database as an order
    public function saveToDatabase($userId)
    {
        try {
            // Start transaction
            $this->db->beginTransaction();
            
            // Get cart items from session
            $cartData = $this->getItems();
            
            if (empty($cartData['items'])) {
                throw new Exception("Cart is empty");
            }
            
            // Get form data
            $fullName = $_POST['full_name'] ?? '';
            $email = $_POST['email'] ?? '';
            $address = $_POST['address'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $paymentMethod = $_POST['payment_method'] ?? '';
            $notes = $_POST['notes'] ?? '';
            
            // Validate required fields
            if (empty($address) || empty($phone) || empty($paymentMethod)) {
                throw new Exception("Please fill in all required shipping information");
            }
            
            $totalAmount = $cartData['total'] + 50 + ($cartData['total'] * 0.15); // Include shipping and tax
            
            // 1. Create order record
            $orderQuery = "INSERT INTO orders (user_id, total_amount, shipping_address, phone, payment_method, notes, status, created_at) 
                          VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
            $orderStmt = $this->db->prepare($orderQuery);
            $orderStmt->execute([
                $userId, 
                $totalAmount, 
                $address, 
                $phone, 
                $paymentMethod, 
                $notes
            ]);
            $orderId = $this->db->lastInsertId();
            
            // 2. Create order items
            $orderItemQuery = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price, total) 
                              VALUES (?, ?, ?, ?, ?, ?)";
            $orderItemStmt = $this->db->prepare($orderItemQuery);
            
            foreach ($cartData['items'] as $item) {
                $orderItemStmt->execute([
                    $orderId, 
                    $item['product_id'], 
                    $item['name'], 
                    $item['quantity'], 
                    $item['price'],
                    $item['total']
                ]);
                
                // Update product stock
                $updateStockQuery = "UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?";
                $updateStmt = $this->db->prepare($updateStockQuery);
                $updateStmt->execute([$item['quantity'], $item['product_id']]);
            }
            
            // 3. Clear the cart after successful order
            $this->clear();
            
            // Commit transaction
            $this->db->commit();
            
            return $orderId;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new Exception("Failed to save order: " . $e->getMessage());
        }
    }
}
?>