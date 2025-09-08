<?php
require_once 'includes/db.php';
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get order ID from URL
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if (!$order_id) {
    header("Location: orders.php");
    exit();
}

// Fetch order details
$order_query = "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id'";
$order_result = mysqli_query($conn, $order_query);

if (mysqli_num_rows($order_result) == 0) {
    header("Location: orders.php");
    exit();
}

$order = mysqli_fetch_assoc($order_result);

// Fetch order items
$items_query = "SELECT oi.*, p.name, p.image_url 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = '$order_id'";
$items_result = mysqli_query($conn, $items_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - General Online Groceries</title>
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

.btn-secondary {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    transition: all 0.3s ease;
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
    transform: translateY(-2px);
}

.confirmation-card {
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.confirmation-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

.status-badge {
    transition: all 0.3s ease;
}

.status-badge:hover {
    transform: scale(1.05);
}

@media print {
    .no-print {
        display: none !important;
    }
}
</style>

<body class="bg-gray-50 text-gray-800 antialiased font-sans">
    <!-- Navigation Bar -->
    <header class="sticky top-0 z-50 bg-white shadow-lg border-b border-gray-200 no-print">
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
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-800 mb-4">Order Confirmation</h1>
            <div class="w-24 h-1 bg-gradient-to-r from-blue-600 to-purple-600 mx-auto rounded-full"></div>
        </div>
        
        <?php if (isset($_SESSION['order_message'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center no-print">
                <i class="fas fa-check-circle mr-2 text-green-500"></i>
                <span class="font-medium"><?php 
                echo $_SESSION['order_message']; 
                unset($_SESSION['order_message']); 
                ?></span>
            </div>
        <?php endif; ?>
        
        <div class="confirmation-card bg-white rounded-2xl shadow-lg p-8 mb-8">
            <!-- Order Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 border-b border-gray-100 pb-6">
                <div>
                    <h2 class="text-3xl font-bold mb-2 text-gray-800">Thank you for your order!</h2>
                    <p class="text-gray-600 text-lg">Your order has been successfully placed and is being processed.</p>
                </div>
                <div class="text-right mt-4 sm:mt-0">
                    <p class="text-2xl font-bold text-blue-600">Order #<?php echo $order_id; ?></p>
                    <p class="text-gray-600"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                </div>
            </div>
            
            <!-- Order Details -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
                <div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Shipping Information</h3>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-gray-700 mb-2 font-medium"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                        <?php if (!empty($order['contact_phone'])): ?>
                            <p class="text-gray-600">
                                <i class="fas fa-phone mr-2"></i>
                                <?php echo htmlspecialchars($order['contact_phone']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Order Information</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Payment Method:</span>
                            <span class="font-medium text-gray-800">
                                <?php echo ($order['payment_method'] == 'esewa') ? 'eSewa' : 'Cash on Delivery'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Payment Status:</span>
                            <span class="status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                <?php echo ($order['payment_status'] == 'completed') ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                <?php echo ucfirst($order['payment_status']); ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Order Status:</span>
                            <span class="status-badge inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </div>
                        <?php if ($order['payment_method'] == 'esewa' && !empty($order['transaction_id'])): ?>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">Transaction ID:</span>
                                <span class="font-mono text-sm text-gray-800"><?php echo $order['transaction_id']; ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Cancellation Information (if canceled) -->
            <?php if ($order['order_status'] == 'canceled' && !empty($order['cancel_reason'])): ?>
                <div class="mb-8">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Cancellation Information</h3>
                    <div class="bg-red-50 rounded-lg p-6 border border-red-200">
                        <div class="flex items-start">
                            <i class="fas fa-times-circle text-red-600 text-2xl mr-3 mt-1"></i>
                            <div>
                                <h4 class="font-semibold text-red-800 mb-2">Order Canceled</h4>
                                <p class="text-red-700 mb-3">This order has been canceled by the customer.</p>
                                <div class="bg-white rounded-lg p-4">
                                    <p class="text-red-800 font-medium mb-2">Cancellation Reason:</p>
                                    <p class="text-red-700"><?php echo htmlspecialchars($order['cancel_reason']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Order Items -->
            <div class="mb-8">
                <h3 class="text-xl font-semibold text-gray-800 mb-4">Order Items</h3>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Product</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-gray-700">Price</th>
                                <th class="px-4 py-3 text-center text-sm font-medium text-gray-700">Quantity</th>
                                <th class="px-4 py-3 text-right text-sm font-medium text-gray-700">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-4">
                                        <div class="flex items-center">
                                            <img src="<?php echo $item['image_url']; ?>" 
                                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                 class="w-12 h-12 object-cover rounded-lg mr-3">
                                            <span class="font-medium text-gray-800"><?php echo htmlspecialchars($item['name']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center text-gray-600">₹<?php echo number_format($item['price'], 2); ?></td>
                                    <td class="px-4 py-4 text-center text-gray-600"><?php echo $item['quantity']; ?></td>
                                    <td class="px-4 py-4 text-right font-medium text-gray-800">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Order Summary -->
            <div class="border-t border-gray-100 pt-6">
                <div class="flex justify-between items-center text-xl font-bold text-gray-800">
                    <span>Total Amount:</span>
                    <span class="text-blue-600">₹<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
                <p class="text-gray-500 text-sm mt-2">Free shipping included</p>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row justify-center items-center space-y-4 sm:space-y-0 sm:space-x-6 no-print">
            <a href="orders.php" class="btn-secondary px-8 py-3 text-white font-semibold rounded-lg">
                <i class="fas fa-list mr-2"></i> View All Orders
            </a>
            <a href="index.php" class="btn-primary px-8 py-3 text-white font-semibold rounded-lg">
                <i class="fas fa-shopping-bag mr-2"></i> Continue Shopping
            </a>
            <button onclick="window.print()" class="bg-gray-600 hover:bg-gray-700 text-white px-8 py-3 font-semibold rounded-lg transition-colors">
                <i class="fas fa-print mr-2"></i> Print Receipt
            </button>
            <?php if ($order['order_status'] == 'pending' && $order['payment_status'] == 'pending'): ?>
                <a href="process_payment.php?order_id=<?php echo $order['id']; ?>" 
                   class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 font-semibold rounded-lg transition-colors">
                    <i class="fas fa-credit-card mr-2"></i> Pay Now
                </a>
            <?php endif; ?>
            <?php if ($order['order_status'] == 'pending' || $order['order_status'] == 'processing'): ?>
                <a href="cancel_order.php?order_id=<?php echo $order['id']; ?>" 
                   class="bg-red-600 hover:bg-red-700 text-white px-8 py-3 font-semibold rounded-lg transition-colors"
                   onclick="return confirm('Are you sure you want to cancel this order? This action cannot be undone.')">
                    <i class="fas fa-times mr-2"></i> Cancel Order
                </a>
            <?php endif; ?>
        </div>
        
        <!-- Additional Information -->
        <div class="mt-12 text-center text-gray-600 no-print">
            <p class="mb-2">Need help with your order?</p>
            <p>Contact our customer support at <span class="font-medium">support@generalstore.com</span> or call <span class="font-medium">+977-1-1234567</span></p>
        </div>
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