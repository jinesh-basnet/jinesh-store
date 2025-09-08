<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Fetch user information
$user_query = "SELECT * FROM users WHERE id = '$user_id'";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

if (!$user) {
    session_destroy();
    redirect('login.php');
}

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_profile'])) {
        $full_name = mysqli_real_escape_string($conn, trim($_POST['full_name']));
        $email = mysqli_real_escape_string($conn, trim($_POST['email']));
        $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
        $address = mysqli_real_escape_string($conn, trim($_POST['address'] ?? ''));
        
        // Validation
        if (empty($full_name) || empty($email)) {
            $error_message = "Full name and email are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email format.";
        } else {
            // Check if email is already taken by another user
            $email_check_query = "SELECT id FROM users WHERE email = '$email' AND id != '$user_id'";
            $email_check_result = mysqli_query($conn, $email_check_query);
            
            if (mysqli_num_rows($email_check_result) > 0) {
                $error_message = "Email address is already taken by another user.";
            } else {
                // Update profile
                $update_query = "UPDATE users SET full_name = '$full_name', email = '$email', phone = '$phone', address = '$address' WHERE id = '$user_id'";
                
                if (mysqli_query($conn, $update_query)) {
                    $success_message = "Profile updated successfully!";
                    // Refresh user data
                    $user_result = mysqli_query($conn, $user_query);
                    $user = mysqli_fetch_assoc($user_result);
                } else {
                    $error_message = "Error updating profile: " . mysqli_error($conn);
                }
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validation
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = "All password fields are required.";
        } elseif (!password_verify($current_password, $user['password'])) {
            $error_message = "Current password is incorrect.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "New passwords do not match.";
        } elseif (strlen($new_password) < 8) {
            $error_message = "Password must be at least 8 characters long.";
        } elseif (!preg_match('/[A-Za-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
            $error_message = "Password must contain both letters and numbers.";
        } else {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $password_update_query = "UPDATE users SET password = '$hashed_password' WHERE id = '$user_id'";
            
            if (mysqli_query($conn, $password_update_query)) {
                $success_message = "Password changed successfully!";
            } else {
                $error_message = "Error changing password: " . mysqli_error($conn);
            }
        }
    }
}

// Fetch user's order history
$orders_query = "SELECT o.*, COUNT(oi.id) as item_count 
                 FROM orders o 
                 LEFT JOIN order_items oi ON o.id = oi.order_id 
                 WHERE o.user_id = '$user_id' 
                 GROUP BY o.id 
                 ORDER BY o.created_at DESC 
                 LIMIT 10";
$orders_result = mysqli_query($conn, $orders_query);

// Include the header
require_once 'includes/header.php';
?>

<style>
/* Custom styles for profile page */
.profile-card {
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.profile-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    transition: all 0.3s ease;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    transform: translateY(-2px);
}

.btn-secondary {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    transition: all 0.3s ease;
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
    transform: translateY(-2px);
}

.input-field {
    transition: all 0.2s ease;
    border: 2px solid #e5e7eb;
}

.input-field:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.tab-button {
    transition: all 0.3s ease;
    border-bottom: 2px solid transparent;
}

.tab-button.active {
    border-bottom-color: #667eea;
    color: #667eea;
}

.tab-button:hover {
    border-bottom-color: #667eea;
    color: #667eea;
}
</style>

<body class="bg-gray-50 text-gray-800 antialiased font-sans">

    <!-- Navigation Bar -->
    <header class="sticky top-0 z-50 bg-white shadow-lg border-b border-gray-200">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="<?php echo url('index.php'); ?>" class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-purple-600">
                    Jinesh <span class="text-orange-500">Groceries</span>
                </a>
                
                <nav class="flex items-center space-x-4 text-sm">
                    <a href="<?php echo url('index.php'); ?>" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Home">
                        <i class="fas fa-home text-lg"></i> <span class="text-xs hidden sm:inline">Home</span>
                    </a>
                    <a href="<?php echo url('cart.php'); ?>" class="hover:text-blue-600 flex flex-col items-center relative transition-colors duration-200" title="Cart">
                        <i class="fas fa-shopping-cart text-lg"></i> <span class="text-xs hidden sm:inline">Cart</span>
                    </a>
                    <!-- <a href="<?php echo url('orders.php'); ?>" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Orders">
                        <i class="fas fa-box-archive text-lg"></i> <span class="text-xs hidden sm:inline">Orders</span>
                    </a> -->
                    <a href="<?php echo url('profile.php'); ?>" class="text-blue-600 flex flex-col items-center transition-colors duration-200" title="Profile">
                        <i class="fas fa-user text-lg"></i> <span class="text-xs hidden sm:inline">Profile</span>
                    </a>
                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <a href="<?php echo url('admin/dashboard.php'); ?>" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Admin">
                            <i class="fas fa-user-shield text-lg"></i> <span class="text-xs hidden sm:inline">Admin</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo url('logout.php'); ?>" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Logout">
                        <i class="fas fa-sign-out-alt text-lg"></i> <span class="text-xs hidden sm:inline">Logout</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8">
        <!-- Page Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-800 mb-4">My Profile</h1>
            <div class="w-24 h-1 bg-gradient-to-r from-blue-600 to-purple-600 mx-auto rounded-full"></div>
        </div>

        <!-- Messages -->
        <?php if ($success_message): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Profile Content -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column - Profile Info -->
            <div class="lg:col-span-2">
                <!-- Profile Information Card -->
                <div class="profile-card bg-white rounded-2xl p-6 mb-6">
                    <div class="flex items-center mb-6">
                        <div class="w-20 h-20 bg-gradient-to-r from-blue-600 to-purple-600 rounded-full flex items-center justify-center text-white text-2xl font-bold mr-4">
                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($user['full_name']); ?></h2>
                            <p class="text-gray-600">@<?php echo htmlspecialchars($user['username']); ?></p>
                            <p class="text-sm text-gray-500">Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                        </div>
                    </div>

                    <!-- Profile Update Form -->
                    <form action="" method="POST" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                       class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" required>
                            </div>
                            <div>
                                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                                <input type="text" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" 
                                       class="w-full px-4 py-3 bg-gray-100 border border-gray-300 rounded-lg" disabled>
                                <p class="text-xs text-gray-500 mt-1">Username cannot be changed</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" 
                                       class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" required>
                            </div>
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                       class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" placeholder="Enter phone number">
                            </div>
                        </div>

                        <div>
                            <label for="address" class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                            <textarea id="address" name="address" rows="3" 
                                      class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" 
                                      placeholder="Enter your address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>

                        <div class="pt-4">
                            <button type="submit" name="update_profile" class="btn-primary px-6 py-3 text-white font-semibold rounded-lg">
                                <i class="fas fa-save mr-2"></i> Update Profile
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Change Password Card -->
                <div class="profile-card bg-white rounded-2xl p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Change Password</h3>
                    <form action="" method="POST" class="space-y-4">
                        <div>
                            <label for="current_password" class="block text-sm font-medium text-gray-700 mb-2">Current Password *</label>
                            <input type="password" id="current_password" name="current_password" 
                                   class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" required>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">New Password *</label>
                                <input type="password" id="new_password" name="new_password" 
                                       class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" required>
                                <p class="text-xs text-gray-500 mt-1">Minimum 8 characters, letters & numbers</p>
                            </div>
                            <div>
                                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password *</label>
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" required>
                            </div>
                        </div>
                        <div class="pt-4">
                            <button type="submit" name="change_password" class="btn-secondary px-6 py-3 text-white font-semibold rounded-lg">
                                <i class="fas fa-key mr-2"></i> Change Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Column - Account Info & Orders -->
            <div class="space-y-6">
                <!-- Account Information Card -->
                <div class="profile-card bg-white rounded-2xl p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Account Information</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-600">Role:</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                <?php echo ($user['role'] == 'admin') ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-600">Member Since:</span>
                            <span class="text-gray-800 font-medium"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-100">
                            <span class="text-gray-600">Account Status:</span>
                            <span class="text-green-600 font-medium">Active</span>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders Card -->
                <div class="profile-card bg-white rounded-2xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-semibold text-gray-800">Recent Orders</h3>
                        <a href="<?php echo url('orders.php'); ?>" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                            View All <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                    
                    <?php if (mysqli_num_rows($orders_result) > 0): ?>
                        <div class="space-y-3">
                            <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <p class="font-medium text-gray-800">Order #<?php echo $order['transaction_id']; ?></p>
                                        <p class="text-sm text-gray-600"><?php echo $order['item_count']; ?> items</p>
                                        <p class="text-xs text-gray-500"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold text-gray-800">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium
                                            <?php echo ($order['payment_status'] == 'completed') ? 'bg-green-100 text-green-800' : 
                                                   (($order['payment_status'] == 'pending') ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-6">
                            <i class="fas fa-shopping-bag text-gray-400 text-3xl mb-3"></i>
                            <p class="text-gray-500">No orders yet</p>
                            <a href="<?php echo url('index.php'); ?>" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                Start Shopping
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions Card -->
                <div class="profile-card bg-white rounded-2xl p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Quick Actions</h3>
                    <div class="space-y-3">
                        <a href="<?php echo url('index.php'); ?>" class="flex items-center p-3 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors duration-200">
                            <i class="fas fa-shopping-cart text-blue-600 mr-3"></i>
                            <span class="text-blue-800 font-medium">Continue Shopping</span>
                        </a>
                        <a href="<?php echo url('orders.php'); ?>" class="flex items-center p-3 bg-green-50 hover:bg-green-100 rounded-lg transition-colors duration-200">
                            <i class="fas fa-box-archive text-green-600 mr-3"></i>
                            <span class="text-green-800 font-medium">View All Orders</span>
                        </a>
                        <a href="<?php echo url('cart.php'); ?>" class="flex items-center p-3 bg-purple-50 hover:bg-purple-100 rounded-lg transition-colors duration-200">
                            <i class="fas fa-shopping-bag text-purple-600 mr-3"></i>
                            <span class="text-purple-800 font-medium">View Cart</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add some interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Password confirmation validation
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            
            function validatePassword() {
                if (newPassword.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity("Passwords don't match");
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }
            
            newPassword.addEventListener('change', validatePassword);
            confirmPassword.addEventListener('keyup', validatePassword);
            
            // Auto-hide success/error messages after 5 seconds
            const messages = document.querySelectorAll('.bg-green-100, .bg-red-100');
            messages.forEach(message => {
                setTimeout(() => {
                    message.style.transition = 'opacity 0.5s ease';
                    message.style.opacity = '0';
                    setTimeout(() => message.remove(), 500);
                }, 5000);
            });
        });
    </script>

<?php require_once 'includes/footer.php'; ?> 