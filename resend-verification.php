<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Resend Verification';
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
        // Check if user exists and needs verification
        $query = "SELECT id, username, email, is_verified FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            if ($user['is_verified']) {
                $error = 'This email is already verified. You can login to your account.';
            } else {
                // Generate new verification token
                $verification_token = bin2hex(random_bytes(32));
                $verification_expires = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // 24 hours
                
                // Update user's verification token
                $query = "UPDATE users SET 
                          verification_token = ?, 
                          verification_expires = ?,
                          updated_at = NOW() 
                          WHERE id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "ssi", $verification_token, $verification_expires, $user['id']);
                
                if (mysqli_stmt_execute($stmt)) {
                    // Send verification email
                    $verification_link = url('verify.php?token=' . $verification_token);
                    $to = $user['email'];
                    $subject = 'Verify your ' . SITE_NAME . ' account';
                    $message = "Hello " . $user['username'] . ",\n\n";
                    $message .= "You requested a new verification link for your " . SITE_NAME . " account. ";
                    $message .= "Please click the link below to verify your account:\n\n";
                    $message .= $verification_link . "\n\n";
                    $message .= "This link will expire in 24 hours.\n\n";
                    $message .= "If you did not request this verification link, please ignore this email.\n\n";
                    $message .= "Best regards,\n" . SITE_NAME . " Team";
                    $headers = 'From: ' . SITE_EMAIL . "\r\n" .
                              'Reply-To: ' . SITE_EMAIL . "\r\n" .
                              'X-Mailer: PHP/' . phpversion();
                    
                    if (mail($to, $subject, $message, $headers)) {
                        $success = 'A new verification link has been sent to your email address.';
                        
                        // Log activity
                        log_activity($conn, $user['id'], 'resend_verification', 'User requested new verification link');
                    } else {
                        $error = 'Failed to send verification email. Please try again or contact support.';
                    }
                } else {
                    $error = 'Failed to generate new verification link. Please try again.';
                }
            }
        } else {
            // Don't reveal if email exists or not for security
            $success = 'If your email is registered and not verified, you will receive a verification link shortly.';
        }
    }
}

// Include header
include 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-box">
        <h1>Resend Verification</h1>
        <p class="auth-subtitle">Enter your email to receive a new verification link</p>
        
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
            
            <?php if (strpos($success, 'already verified') !== false): ?>
                <div class="text-center mt-4">
                    <a href="<?php echo url('login.php'); ?>" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Proceed to Login
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if (!$success || strpos($success, 'will receive') !== false): ?>
            <form action="<?php echo url('resend-verification.php'); ?>" method="POST" class="auth-form" data-validate>
                <?php echo csrf_field(); ?>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required autofocus>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-paper-plane"></i> Send Verification Link
                </button>
            </form>
        <?php endif; ?>
        
        <p class="auth-footer">
            Remember your password? <a href="<?php echo url('login.php'); ?>">Sign In</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 