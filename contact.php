<?php 
include 'includes/header.php';

// Check if user is logged in to get their info, but allow non-logged in users to contact too
$user = Auth::isLoggedIn() ? Auth::getCurrentUser() : null;
$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message_content = trim($_POST['message'] ?? '');
    
    // Enhanced validation
    if (!empty($name) && !empty($email) && !empty($subject) && !empty($message_content)) {
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                // If user is logged in, use their user_id, otherwise store as guest message
                $user_id = $user ? $user['id'] : NULL;
                
                // Save to database
                $query = "INSERT INTO messages (user_id, name, email, subject, message, status, created_at) VALUES (?, ?, ?, ?, ?, 'unread', NOW())";
                $stmt = $db->prepare($query);
                $stmt->execute([$user_id, $name, $email, $subject, $message_content]);
                
                $success_message = 'Thank you for your message, ' . htmlspecialchars($name) . '! I will get back to you within 24 hours.';
                
                // Clear form
                $name = $email = $subject = $message_content = '';
                
            } catch (Exception $e) {
                $error_message = 'Sorry, there was an error sending your message. Please try again or email me directly.';
            }
        } else {
            $error_message = 'Please provide a valid email address.';
        }
    } else {
        $error_message = 'Please fill in all required fields.';
    }
}
?>

<div class="page-header">
    <div class="container">
        <div class="header-content">
            <h1>Get In Touch</h1>
            <p>Let's discuss opportunities, projects, or any questions you may have</p>
        </div>
    </div>
</div>

<div class="container page-content">
    <div class="contact-container">
        <!-- Contact Information Card -->
        <div class="contact-info-card content-card">
            <div class="contact-header">
                <div class="avatar-container">
                    <div class="avatar-circle">HN</div>
                </div>
                <div class="contact-title">
                    <h2>Hendry Ntshangase</h2>
                    <p class="professional-title">Full Stack Developer & IT Specialist</p>
                </div>
            </div>
            
            <div class="contact-details">
                <div class="contact-item">
                    <div class="contact-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                            <polyline points="22,6 12,13 2,6"/>
                        </svg>
                    </div>
                    <div class="contact-text">
                        <span class="contact-label">Email</span>
                        <a href="mailto:hendry91234@gmail.com" class="contact-value">hendry91234@gmail.com</a>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                        </svg>
                    </div>
                    <div class="contact-text">
                        <span class="contact-label">Phone</span>
                        <a href="tel:+27636825103" class="contact-value" >+27 63 682 5103</a>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                    </div>
                    <div class="contact-text">
                        <span class="contact-label">Location</span>
                        <span class="contact-value">Ermelo, Mpumalanga, South Africa</span>
                    </div>
                </div>
            </div>
            
            <div class="availability-section">
                <h3 class="availability-title">Available For</h3>
                <div class="availability-grid">
                    <div class="availability-item">
                        <div class="availability-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/>
                                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
                            </svg>
                        </div>
                        <span>Full-time Positions</span>
                    </div>
                    <div class="availability-item">
                        <div class="availability-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 20h9"/>
                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                            </svg>
                        </div>
                        <span>Contract Work</span>
                    </div>
                    <div class="availability-item">
                        <div class="availability-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                                <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                            </svg>
                        </div>
                        <span>Internships</span>
                    </div>
                    <div class="availability-item">
                        <div class="availability-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </div>
                        <span>Collaborative Projects</span>
                    </div>
                </div>
            </div>
            
            <div class="response-time">
                <div class="response-indicator">
                    <div class="status-dot"></div>
                    <span>Typically responds within 24 hours</span>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="form-container content-card">
            <div class="card-header">
                <div class="header-title">
                    <h2>Send Message</h2>
                    <p class="form-subtitle">Fill out the form below and I'll get back to you promptly</p>
                </div>
            </div>
            
            <div class="form-content">
                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-error">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="15" y1="9" x2="9" y2="15"/>
                            <line x1="9" y1="9" x2="15" y2="15"/>
                        </svg>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="contact-form">
                    <div class="form-group">
                        <label for="name" class="form-label">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            Full Name
                            <span class="required">*</span>
                        </label>
                        <input type="text" id="name" name="name" required 
                               value="<?php echo htmlspecialchars($_POST['name'] ?? ($user ? $user['name'] : '')); ?>"
                               class="form-input"
                               placeholder="Enter your full name">
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                                <polyline points="22,6 12,13 2,6"/>
                            </svg>
                            Email Address
                            <span class="required">*</span>
                        </label>
                        <input type="email" id="email" name="email" required 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ($user ? $user['email'] : '')); ?>"
                               class="form-input"
                               placeholder="your.email@example.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="subject" class="form-label">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 4v6h6"/>
                                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                            </svg>
                            Subject
                            <span class="required">*</span>
                        </label>
                        <input type="text" id="subject" name="subject" required 
                               value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>"
                               class="form-input"
                               placeholder="What is this regarding?">
                    </div>
                    
                    <div class="form-group">
                        <label for="message" class="form-label">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                            Message
                            <span class="required">*</span>
                        </label>
                        <textarea id="message" name="message" required rows="6" 
                                  class="form-textarea"
                                  placeholder="Please describe your inquiry, project details, or opportunity..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-full">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="22" y1="2" x2="11" y2="13"/>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                            </svg>
                            Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
/* Contact Container Layout */
.contact-container {
    display: grid;
    grid-template-columns: 1fr 1.5fr;
    gap: 2rem;
    align-items: start;
    margin: 2rem 0;
}

/* Contact Information Card */
.contact-info-card {
    position: sticky;
    top: 2rem;
    padding: 2rem;
}

.contact-header {
    text-align: center;
    margin-bottom: 2rem;
    padding-bottom: 2rem;
    border-bottom: 1px solid var(--border-color);
}

.avatar-container {
    margin-bottom: 1rem;
}

.avatar-circle {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary-color), #0056b3);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    font-weight: bold;
    color: white;
    margin: 0 auto;
    box-shadow: var(--shadow-medium);
    border: 4px solid var(--white);
}

.contact-title h2 {
    color: var(--text-dark);
    margin-bottom: 0.5rem;
    font-size: 1.3rem;
}

.professional-title {
    color: var(--text-light);
    font-size: 0.9rem;
    margin: 0;
}

/* Contact Details */
.contact-details {
    margin-bottom: 2rem;
}

.contact-item {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid var(--border-color);
}

.contact-item:last-child {
    border-bottom: none;
}

.contact-icon {
    background: var(--light-color);
    border-radius: 10px;
    padding: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-color);
    flex-shrink: 0;
}

.contact-text {
    flex: 1;
    color: var(--text-dark);
}

.contact-label {
    display: block;
    font-size: 0.8rem;
    color: var(--text-light);
    margin-bottom: 0.25rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.contact-value {
    display: block;
    color: var(--text-dark);
    text-decoration: none;
    font-weight: 500;
    transition: var(--transition);
}

.contact-value:hover {
    color: var(--primary-color);
}

/* Availability Section */
.availability-section {
    margin-bottom: 2rem;
}

.availability-title {
    font-size: 1.1rem;
    margin-bottom: 1rem;
    color: var(--text-dark);
    font-weight: 600;
}

.availability-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0.75rem;
}

.availability-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.75rem;
    background: var(--light-color);
    border-radius: 8px;
    font-size: 0.9rem;
    color: var(--text-dark);
    transition: var(--transition);
}

.availability-item:hover {
    background: var(--primary-light);
    transform: translateX(5px);
}

.availability-icon {
    color: var(--primary-color);
    flex-shrink: 0;
}

/* Response Time */
.response-time {
    padding-top: 1.5rem;
    border-top: 1px solid var(--border-color);
}

.response-indicator {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 0.85rem;
    color: var(--success-color);
    font-weight: 500;
}

.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--success-color);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

/* Form Container */
.form-container {
    padding: 0;
}

.form-content {
    padding: 0 2.5rem 2.5rem;
}

/* Form Elements */
.contact-form {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.form-group {
    display: flex;
    flex-direction: column;
    margin-bottom: 0;
}

.form-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
    font-weight: 600;
    color: var(--text-dark);
    font-size: 0.95rem;
}

.required {
    color: var(--danger-color);
    margin-left: 0.25rem;
}

.form-input,
.form-textarea {
    width: 100%;
    padding: 1rem 1.25rem;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 1rem;
    font-family: inherit;
    transition: var(--transition);
    background: var(--white);
}

.form-textarea {
    resize: vertical;
    min-height: 120px;
    line-height: 1.5;
}

.form-input:focus,
.form-textarea:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    background: var(--white);
}

.form-input::placeholder,
.form-textarea::placeholder {
    color: var(--text-light);
}

/* Button Styles */
.btn-full {
    width: 100%;
    justify-content: center;
    padding: 1rem 2rem;
    font-size: 1rem;
    border-radius: 8px;
}

/* Alert Styles */
.alert {
    padding: 1.25rem 1.5rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-weight: 500;
    animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .contact-container {
        grid-template-columns: 280px 1fr;
        gap: 1.5rem;
    }
}

@media (max-width: 768px) {
    .contact-container {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .contact-info-card {
        position: static;
    }
    
    .form-content {
        padding: 0 1.5rem 1.5rem;
    }
    
    .contact-header {
        margin-bottom: 1.5rem;
        padding-bottom: 1.5rem;
    }
    
    .avatar-circle {
        width: 70px;
        height: 70px;
        font-size: 1.5rem;
    }
}

@media (max-width: 480px) {
    .form-content {
        padding: 0 1rem 1rem;
    }
    
    .contact-item {
        flex-direction: column;
        gap: 0.75rem;
        text-align: center;
    }
    
    .contact-icon {
        align-self: center;
    }
    
    .availability-grid {
        grid-template-columns: 1fr;
    }
    
    .btn-full {
        padding: 0.875rem 1.5rem;
    }
    
    .card-header {
        padding: 1.5rem 1rem 0.5rem;
    }
}

/* Animation for form elements */
.form-group {
    animation: fadeInUp 0.6s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Hover effects */
.contact-info-card:hover,
.form-container:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-medium);
}
</style>

<?php include 'includes/footer.php'; ?>