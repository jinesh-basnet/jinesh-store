<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$page_title = 'Forgot Password';
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token();
    
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Check if user exists
        $query = "SELECT id, username, email FROM users WHERE email = ? AND is_verified = 1";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            // Generate reset token
            $reset_token = bin2hex(random_bytes(32));
            $reset_expires = date('Y-m-d H:i:s', time() + (1 * 60 * 60)); // 1 hour
            
            // Update user's reset token
            $query = "UPDATE users SET 
                      reset_token = ?, 
                      reset_expires = ?,
                      updated_at = NOW() 
                      WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssi", $reset_token, $reset_expires, $user['id']);
            
            if (mysqli_stmt_execute($stmt)) {
                // Send reset email
                $reset_link = url('reset-password.php?token=' . $reset_token);
                $to = $user['email'];
                $subject = 'Reset your ' . SITE_NAME . ' password';
                $message = "Hello " . $user['username'] . ",\n\n";
                $message .= "You requested to reset your password for your " . SITE_NAME . " account. ";
                $message .= "Please click the link below to reset your password:\n\n";
                $message .= $reset_link . "\n\n";
                $message .= "This link will expire in 1 hour.\n\n";
                $message .= "If you did not request a password reset, please ignore this email or contact support if you have concerns.\n\n";
                $message .= "Best regards,\n" . SITE_NAME . " Team";
                $headers = 'From: ' . SITE_EMAIL . "\r\n" .
                          'Reply-To: ' . SITE_EMAIL . "\r\n" .
                          'X-Mailer: PHP/' . phpversion();
                
                if (mail($to, $subject, $message, $headers)) {
                    $success = 'Password reset instructions have been sent to your email address.';
                    
                    // Log activity
                    log_activity($conn, $user['id'], 'reset_password_request', 'User requested password reset');
                } else {
                    $error = 'Failed to send reset email. Please try again or contact support.';
                }
            } else {
                $error = 'Failed to generate reset token. Please try again.';
            }
        } else {
            // Don't reveal if email exists or not for security
            $success = 'If your email is registered, you will receive password reset instructions shortly.';
        }
    }
}

// Include header
include 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-box">
        <h1>Forgot Password</h1>
        <p class="auth-subtitle">Enter your email to reset your password</p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!$success || strpos($success, 'will receive') !== false): ?>
            <form action="<?php echo url('forgot-password.php'); ?>" method="POST" class="auth-form" data-validate>
                <?php echo csrf_field(); ?>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required autofocus>
                    </div>
                    <small class="form-text">Enter the email address associated with your account</small>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-paper-plane"></i> Send Reset Instructions
                </button>
            </form>
        <?php endif; ?>
        
        <p class="auth-footer">
            Remember your password? <a href="<?php echo url('login.php'); ?>">Sign In</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 