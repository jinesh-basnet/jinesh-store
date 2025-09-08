<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$page_title = 'Reset Password';
$error = '';
$success = '';
$token_valid = false;
$user_id = null;

// Check if token is provided
if (!isset($_GET['token']) || empty($_GET['token'])) {
    $error = 'Invalid password reset link.';
} else {
    $token = $_GET['token'];
    
    // Verify token
    $query = "SELECT id FROM users 
              WHERE reset_token = ? 
              AND reset_expires > NOW() 
              AND is_verified = 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($user = mysqli_fetch_assoc($result)) {
        $token_valid = true;
        $user_id = $user['id'];
    } else {
        // Check if token exists but is expired
        $query = "SELECT id FROM users WHERE reset_token = ? AND reset_expires <= NOW()";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $error = 'Password reset link has expired. Please request a new one.';
        } else {
            $error = 'Invalid or already used password reset link.';
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    validate_csrf_token();
    
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($password) || empty($confirm_password)) {
        $error = 'Please enter both password fields.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain both letters and numbers.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Update password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET 
                  password = ?, 
                  reset_token = NULL, 
                  reset_expires = NULL,
                  updated_at = NOW() 
                  WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Log activity
            log_activity($conn, $user_id, 'reset_password', 'User reset password');
            
            $success = 'Your password has been reset successfully. You can now login with your new password.';
            
            // Send confirmation email
            $query = "SELECT email, username FROM users WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            
            $to = $user['email'];
            $subject = 'Password Reset Successful - ' . SITE_NAME;
            $message = "Hello " . $user['username'] . ",\n\n";
            $message .= "Your password has been successfully reset for your " . SITE_NAME . " account.\n\n";
            $message .= "If you did not perform this action, please contact our support team immediately.\n\n";
            $message .= "Best regards,\n" . SITE_NAME . " Team";
            $headers = 'From: ' . SITE_EMAIL . "\r\n" .
                      'Reply-To: ' . SITE_EMAIL . "\r\n" .
                      'X-Mailer: PHP/' . phpversion();
            
            mail($to, $subject, $message, $headers);
        } else {
            $error = 'Failed to reset password. Please try again.';
        }
    }
}

// Include header
include 'includes/header.php';
?>

<div class="auth-container">
    <div class="auth-box">
        <h1>Reset Password</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
            
            <?php if (strpos($error, 'expired') !== false): ?>
                <div class="text-center mt-4">
                    <a href="<?php echo url('forgot-password.php'); ?>" class="btn btn-primary">
                        <i class="fas fa-key"></i> Request New Reset Link
                    </a>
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
        
        <?php if ($token_valid && !$success): ?>
            <form action="<?php echo url('reset-password.php?token=' . htmlspecialchars($token)); ?>" method="POST" class="auth-form" data-validate>
                <?php echo csrf_field(); ?>
                
                <div class="form-group">
                    <label for="password">New Password</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" id="password" name="password" required autofocus>
                        <button type="button" class="toggle-password" title="Show/Hide Password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <small class="form-text">At least 8 characters, including letters and numbers</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-key"></i> Reset Password
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
// Toggle password visibility
document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', function() {
        const passwordInput = this.parentElement.querySelector('input[type="password"], input[type="text"]');
        const icon = this.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });
});

// Password strength validation
document.querySelector('#password').addEventListener('input', function() {
    const password = this.value;
    const hasLetter = /[a-zA-Z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const isLongEnough = password.length >= 8;
    
    const formText = this.parentElement.nextElementSibling;
    let message = '';
    
    if (!isLongEnough) {
        message = 'Password must be at least 8 characters long';
    } else if (!hasLetter || !hasNumber) {
        message = 'Password must include both letters and numbers';
    } else {
        message = 'Password strength: Good';
    }
    
    formText.textContent = message;
    formText.className = 'form-text ' + (!isLongEnough || !hasLetter || !hasNumber ? 'text-danger' : 'text-success');
});

// Confirm password validation
document.querySelector('#confirm_password').addEventListener('input', function() {
    const password = document.querySelector('#password').value;
    const confirmPassword = this.value;
    const formText = this.parentElement.nextElementSibling;
    
    if (confirmPassword === '') {
        formText.textContent = '';
    } else if (confirmPassword !== password) {
        formText.textContent = 'Passwords do not match';
        formText.className = 'form-text text-danger';
    } else {
        formText.textContent = 'Passwords match';
        formText.className = 'form-text text-success';
    }
});
</script>

<?php include 'includes/footer.php'; ?> 