<?php
require_once 'includes/db.php';
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Check if order ID is provided
if (!isset($_GET['order_id']) || !isset($_POST['cancel_order'])) {
    header("Location: orders.php");
    exit();
}

$order_id = (int)$_GET['order_id'];

// Fetch order details and verify ownership
$order_query = "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'";
$order_result = mysqli_query($conn, $order_query);

if (mysqli_num_rows($order_result) == 0) {
    header("Location: orders.php");
    exit();
}

$order = mysqli_fetch_assoc($order_result);

// Check if order can be canceled
$cancelable_statuses = ['pending', 'processing'];
if (!in_array($order['order_status'], $cancelable_statuses)) {
    $error = "This order cannot be canceled. Only pending or processing orders can be canceled.";
} else {
    // Process cancellation
    $cancel_reason = mysqli_real_escape_string($conn, $_POST['cancel_reason'] ?? '');
    
    // Update order status to canceled
    $update_query = "UPDATE orders SET 
                     order_status = 'canceled', 
                     updated_at = CURRENT_TIMESTAMP,
                     cancel_reason = '$cancel_reason'
                     WHERE id = '$order_id' AND user_id = '$user_id'";
    
    if (mysqli_query($conn, $update_query)) {
        // Restore product stock quantities
        $items_query = "SELECT oi.product_id, oi.quantity 
                       FROM order_items oi 
                       WHERE oi.order_id = '$order_id'";
        $items_result = mysqli_query($conn, $items_query);
        
        while ($item = mysqli_fetch_assoc($items_result)) {
            $product_id = $item['product_id'];
            $quantity = $item['quantity'];
            
            // Restore stock
            $restore_stock_query = "UPDATE products 
                                   SET stock_quantity = stock_quantity + '$quantity' 
                                   WHERE id = '$product_id'";
            mysqli_query($conn, $restore_stock_query);
        }
        
        $success = "Order #$order_id has been successfully canceled. Product stock has been restored.";
        
        // Redirect to orders page after a short delay
        header("Refresh: 2; URL=orders.php");
    } else {
        $error = "Error canceling order: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Order - General Online Groceries</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<style>
/* Custom styles for enhanced UI */
.hero-gradient {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    transition: all 0.3s ease;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    transform: translateY(-2px);
}

.btn-danger {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    transition: all 0.3s ease;
}

.btn-danger:hover {
    background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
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

.cancel-card {
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.cancel-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}
</style>

<body class="bg-gray-50 text-gray-800 antialiased font-sans">
    <!-- Navigation Bar -->
    <header class="sticky top-0 z-50 bg-white shadow-lg border-b border-gray-200">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-purple-600">
                    General Online <span class="text-orange-500">Groceries</span>
                </a>
                
                <nav class="flex items-center space-x-4 text-sm">
                    <a href="index.php" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Home">
                        <i class="fas fa-home text-lg"></i> <span class="text-xs hidden sm:inline">Home</span>
                    </a>
                    <a href="profile.php" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Profile">
                        <i class="fas fa-user text-lg"></i> <span class="text-xs hidden sm:inline">Profile</span>
                    </a>
                    <a href="cart.php" class="hover:text-blue-600 flex flex-col items-center relative transition-colors duration-200" title="Cart">
                        <i class="fas fa-shopping-cart text-lg"></i> <span class="text-xs hidden sm:inline">Cart</span>
                    </a>
                    <a href="orders.php" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Orders">
                        <i class="fas fa-box-archive text-lg"></i> <span class="text-xs hidden sm:inline">Orders</span>
                    </a>
                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <a href="admin/dashboard.php" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Admin">
                            <i class="fas fa-user-shield text-lg"></i> <span class="text-xs hidden sm:inline">Admin</span>
                        </a>
                    <?php endif; ?>
                    <a href="logout.php" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Logout">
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
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-800 mb-4">Cancel Order</h1>
            <div class="w-24 h-1 bg-gradient-to-r from-blue-600 to-purple-600 mx-auto rounded-full"></div>
        </div>

        <!-- Messages -->
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                <i class="fas fa-exclamation-circle mr-2 text-red-500"></i>
                <span class="font-medium"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                <i class="fas fa-check-circle mr-2 text-green-500"></i>
                <span class="font-medium"><?php echo htmlspecialchars($success); ?></span>
            </div>
            <div class="text-center">
                <p class="text-gray-600 mb-4">Redirecting to orders page...</p>
                <a href="orders.php" class="btn-primary inline-block px-6 py-3 text-white font-semibold rounded-lg">
                    <i class="fas fa-arrow-left mr-2"></i> Go to Orders
                </a>
            </div>
        <?php else: ?>
            <!-- Cancel Order Form -->
            <div class="max-w-2xl mx-auto">
                <div class="cancel-card bg-white rounded-2xl shadow-lg p-6 mb-6">
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-times text-2xl text-red-600"></i>
                        </div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-2">Cancel Order #<?php echo $order_id; ?></h2>
                        <p class="text-gray-600">Are you sure you want to cancel this order?</p>
                    </div>

                    <!-- Order Details -->
                    <div class="bg-gray-50 rounded-lg p-4 mb-6">
                        <h3 class="font-semibold text-gray-800 mb-3">Order Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-600">Order Date:</p>
                                <p class="font-medium text-gray-800"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Total Amount:</p>
                                <p class="font-medium text-gray-800">₹<?php echo number_format($order['total_amount'], 2); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Current Status:</p>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    <?php echo ucfirst($order['order_status']); ?>
                                </span>
                            </div>
                            <div>
                                <p class="text-gray-600">Payment Method:</p>
                                <p class="font-medium text-gray-800">
                                    <?php echo ($order['payment_method'] == 'esewa') ? 'eSewa' : 'Cash on Delivery'; ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Cancellation Form -->
                    <form action="cancel_order.php?order_id=<?php echo $order_id; ?>" method="POST" class="space-y-6">
                        <div>
                            <label for="cancel_reason" class="block text-gray-700 mb-2 font-medium">Reason for Cancellation (Optional)</label>
                            <textarea name="cancel_reason" id="cancel_reason" rows="3" 
                                      class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" 
                                      placeholder="Please provide a reason for cancellation..."></textarea>
                        </div>

                        <!-- Important Notice -->
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <div class="flex items-start">
                                <i class="fas fa-exclamation-triangle text-yellow-600 mt-1 mr-3"></i>
                                <div>
                                    <h4 class="font-medium text-yellow-800 mb-2">Important Information</h4>
                                    <ul class="text-sm text-yellow-700 space-y-1">
                                        <li>• Canceling this order will restore product stock quantities</li>
                                        <li>• If payment was made via eSewa, refund will be processed according to their policy</li>
                                        <li>• This action cannot be undone once confirmed</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-col sm:flex-row justify-center space-y-3 sm:space-y-0 sm:space-x-4">
                            <a href="orders.php" class="btn-primary px-8 py-3 text-white font-semibold rounded-lg text-center">
                                <i class="fas fa-arrow-left mr-2"></i> Go Back
                            </a>
                            <button type="submit" name="cancel_order" class="btn-danger px-8 py-3 text-white font-semibold rounded-lg">
                                <i class="fas fa-times mr-2"></i> Confirm Cancellation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Add some interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide success messages after 5 seconds
            const messages = document.querySelectorAll('.bg-green-100');
            messages.forEach(message => {
                setTimeout(() => {
                    message.style.transition = 'opacity 0.5s ease';
                    message.style.opacity = '0';
                    setTimeout(() => message.remove(), 500);
                }, 5000);
            });
        });
    </script>

</body>
</html> 