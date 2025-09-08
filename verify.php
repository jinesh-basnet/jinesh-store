<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Verify Account';
$error = '';
$success = '';

// Check if token is provided
if (!isset($_GET['token']) || empty($_GET['token'])) {
    $error = 'Invalid verification link.';
} else {
    $token = $_GET['token'];
    
    // Verify token
    $query = "SELECT id, username, email, verification_expires FROM users 
              WHERE verification_token = ? AND is_verified = 0 
              AND verification_expires > NOW()";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($user = mysqli_fetch_assoc($result)) {
        // Update user verification status
        $query = "UPDATE users SET 
                  is_verified = 1, 
                  verification_token = NULL, 
                  verification_expires = NULL,
                  updated_at = NOW() 
                  WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $user['id']);
        
        if (mysqli_stmt_execute($stmt)) {
            // Log activity
            log_activity($conn, $user['id'], 'verify', 'User verified email');
            
            $success = 'Your email has been verified successfully! You can now login to your account.';
            
            // Send welcome email
            $to = $user['email'];
            $subject = 'Welcome to ' . SITE_NAME;
            $message = "Hello " . $user['username'] . ",\n\n";
            $message .= "Welcome to " . SITE_NAME . "! Your account has been verified and is now active.\n\n";
            $message .= "You can now login to your account and start exploring our music platform.\n\n";
            $message .= "If you have any questions, feel free to contact our support team.\n\n";
            $message .= "Best regards,\n" . SITE_NAME . " Team";
            $headers = 'From: ' . SITE_EMAIL . "\r\n" .
                      'Reply-To: ' . SITE_EMAIL . "\r\n" .
                      'X-Mailer: PHP/' . phpversion();
            
            mail($to, $subject, $message, $headers);
        } else {
            $error = 'Failed to verify your email. Please try again or contact support.';
        }
    } else {
        // Check if token exists but is expired
        $query = "SELECT id FROM users WHERE verification_token = ? AND verification_expires <= NOW()";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $error = 'Verification link has expired. Please request a new verification link.';
        } else {
            $error = 'Invalid or already used verification link.';
        }
    }
}

// Include header
include 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-box">
        <h1>Verify Account</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
            
            <?php if (strpos($error, 'expired') !== false): ?>
                <div class="text-center mt-4">
                    <p class="text-muted mb-3">Would you like to request a new verification link?</p>
                    <form action="<?php echo url('resend-verification.php'); ?>" method="POST" class="d-inline">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Resend Verification Link
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="<?php echo url('login.php'); ?>" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Proceed to Login
                </a>
            </div>
        <?php endif; ?>
        
        <?php if (!$error && !$success): ?>
            <div class="text-center">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="visually-hidden">Verifying...</span>
                </div>
                <p class="text-muted">Verifying your account...</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 