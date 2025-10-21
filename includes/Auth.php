<?php
class Auth {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getConnection();
    }

    // Register new user
    public function register($userData) {
        // Validate input
        if (empty($userData['email']) || empty($userData['password']) || empty($userData['first_name'])) {
            throw new Exception('All fields are required');
        }

        // Check if email already exists
        $query = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$userData['email']]);
        
        if ($stmt->rowCount() > 0) {
            throw new Exception('Email already registered');
        }

        // Validate email format
        if (!filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }

        // Validate password strength
        if (strlen($userData['password']) < 6) {
            throw new Exception('Password must be at least 6 characters long');
        }

        // Hash password
        $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);

        // Insert user
        $query = "INSERT INTO users (email, password, first_name, last_name, phone, address, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $this->db->prepare($query);
        $success = $stmt->execute([
            $userData['email'],
            $hashedPassword,
            $userData['first_name'],
            $userData['last_name'] ?? '',
            $userData['phone'] ?? '',
            $userData['address'] ?? ''
        ]);

        if ($success) {
            return $this->db->lastInsertId();
        } else {
            throw new Exception('Registration failed. Please try again.');
        }
    }

    // Login user
    public function login($email, $password) {
        // Find user by email
        $query = "SELECT * FROM users WHERE email = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            throw new Exception('Invalid email or password');
        }

        // Verify password
        if (!password_verify($password, $user['password'])) {
            throw new Exception('Invalid email or password');
        }

        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['is_admin'] = (bool)$user['is_admin'];

        return $user;
    }
    
    // Check if user is logged in
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // Check if user is admin
    public static function isAdmin() {
        return isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
    }
    
    // Get current user
    public static function getCurrentUser() {
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'email' => $_SESSION['user_email'],
                'name' => $_SESSION['user_name'],
                'is_admin' => $_SESSION['is_admin']
            ];
        }
        return null;
    }
}
?>