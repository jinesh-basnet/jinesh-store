<?php
require_once 'includes/db.php';
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user's orders
$orders_query = "SELECT * FROM orders WHERE user_id = '$user_id' ORDER BY created_at DESC";
$orders_result = mysqli_query($conn, $orders_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Jinesh Groceries</title>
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

.order-card {
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.order-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

.status-badge {
    transition: all 0.3s ease;
}

.status-badge:hover {
    transform: scale(1.05);
}
</style>

<body class="bg-gray-50 text-gray-800 antialiased font-sans">
    <!-- Navigation Bar -->
    <header class="sticky top-0 z-50 bg-white shadow-lg border-b border-gray-200">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-purple-600">
                    Jinesh<span> Groceries</span>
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
                    <a href="orders.php" class="text-blue-600 flex flex-col items-center transition-colors duration-200" title="Orders">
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
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-800 mb-4">My Orders</h1>
            <div class="w-24 h-1 bg-gradient-to-r from-blue-600 to-purple-600 mx-auto rounded-full"></div>
        </div>

        <!-- Payment Reminder -->
        <?php
        // Check if user has any pending payments
        $pending_payments_query = "SELECT COUNT(*) as count FROM orders WHERE user_id = '$user_id' AND order_status = 'pending' AND payment_status = 'pending'";
        $pending_payments_result = mysqli_query($conn, $pending_payments_query);
        $pending_payments = mysqli_fetch_assoc($pending_payments_result)['count'];
        
        if ($pending_payments > 0):
        ?>
            <div class="bg-orange-50 border border-orange-200 rounded-lg p-4 mb-6">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-orange-600 text-xl mr-3"></i>
                    <div class="flex-1">
                        <h3 class="font-semibold text-orange-800 mb-1">Payment Required</h3>
                        <p class="text-orange-700 text-sm">
                            You have <strong><?php echo $pending_payments; ?> order<?php echo $pending_payments > 1 ? 's' : ''; ?></strong> 
                            waiting for payment. Complete your payment to proceed with order processing.
                        </p>
                    </div>
                    <a href="orders.php" class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                        View Orders
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (mysqli_num_rows($orders_result) > 0): ?>
            <div class="grid grid-cols-1 gap-6">
                <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                    <div class="order-card bg-white rounded-2xl shadow-lg overflow-hidden">
                        <div class="bg-gray-50 p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-gray-100">
                            <div>
                                <p class="font-semibold text-gray-700 text-lg">Order #<?php echo $order['id']; ?></p>
                                <p class="text-sm text-gray-500"><?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div class="mt-4 sm:mt-0 flex flex-wrap gap-2">
                                <span class="status-badge inline-block px-3 py-1 text-sm rounded-full font-medium
                                    <?php 
                                    $status_color = 'bg-yellow-100 text-yellow-800';
                                    if ($order['order_status'] == 'processing') {
                                        $status_color = 'bg-blue-100 text-blue-800';
                                    } elseif ($order['order_status'] == 'shipped') {
                                        $status_color = 'bg-purple-100 text-purple-800';
                                    } elseif ($order['order_status'] == 'delivered') {
                                        $status_color = 'bg-green-100 text-green-800';
                                    } elseif ($order['order_status'] == 'canceled') {
                                        $status_color = 'bg-red-100 text-red-800';
                                    }
                                    echo $status_color;
                                    ?>">
                                    <?php echo ucfirst($order['order_status']); ?>
                                </span>
                                
                                <span class="status-badge inline-block px-3 py-1 text-sm rounded-full font-medium
                                    <?php 
                                    $payment_color = 'bg-yellow-100 text-yellow-800';
                                    if ($order['payment_status'] == 'completed') {
                                        $payment_color = 'bg-green-100 text-green-800';
                                    } elseif ($order['payment_status'] == 'failed') {
                                        $payment_color = 'bg-red-100 text-red-800';
                                    }
                                    echo $payment_color;
                                    ?>">
                                    Payment: <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                                
                                <?php if ($order['order_status'] == 'pending' && $order['payment_status'] == 'pending'): ?>
                                    <span class="status-badge inline-block px-3 py-1 text-sm rounded-full font-medium bg-orange-100 text-orange-800 animate-pulse">
                                        <i class="fas fa-exclamation-triangle mr-1"></i> Payment Required
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800 mb-3">Order Details</h3>
                                    <div class="space-y-2">
                                        <p class="flex justify-between text-gray-700">
                                            <span class="font-medium">Order ID:</span>
                                            <span>#<?php echo $order['id']; ?></span>
                                        </p>
                                        <p class="flex justify-between text-gray-700">
                                            <span class="font-medium">Date:</span>
                                            <span><?php echo date('M d, Y', strtotime($order['created_at'])); ?></span>
                                        </p>
                                        <p class="flex justify-between text-gray-700">
                                            <span class="font-medium">Time:</span>
                                            <span><?php echo date('g:i A', strtotime($order['created_at'])); ?></span>
                                        </p>
                                        <p class="flex justify-between text-gray-700">
                                            <span class="font-medium">Total Amount:</span>
                                            <span class="font-semibold text-blue-600">₹<?php echo number_format($order['total_amount'], 2); ?></span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800 mb-3">Payment Information</h3>
                                    <div class="space-y-2">
                                        <p class="flex justify-between text-gray-700">
                                            <span class="font-medium">Payment Method:</span>
                                            <span><?php echo ($order['payment_method'] == 'esewa') ? 'eSewa' : 'Cash on Delivery'; ?></span>
                                        </p>
                                        <p class="flex justify-between text-gray-700">
                                            <span class="font-medium">Payment Status:</span>
                                            <span class="font-medium <?php echo ($order['payment_status'] == 'completed') ? 'text-green-600' : 'text-yellow-600'; ?>">
                                                <?php echo ucfirst($order['payment_status']); ?>
                                            </span>
                                        </p>
                                        <?php if ($order['payment_method'] == 'esewa' && !empty($order['transaction_id'])): ?>
                                            <p class="flex justify-between text-gray-700">
                                                <span class="font-medium">Transaction ID:</span>
                                                <span class="font-mono text-sm"><?php echo $order['transaction_id']; ?></span>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($order['shipping_address'])): ?>
                                <div class="border-t border-gray-100 pt-6">
                                    <h3 class="text-lg font-semibold text-gray-800 mb-3">Shipping Information</h3>
                                    <div class="bg-gray-50 rounded-lg p-4">
                                        <p class="text-gray-700"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                                        <?php if (!empty($order['contact_phone'])): ?>
                                            <p class="text-gray-600 mt-2">
                                                <i class="fas fa-phone mr-2"></i>
                                                <?php echo htmlspecialchars($order['contact_phone']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($order['order_status'] == 'canceled' && !empty($order['cancel_reason'])): ?>
                                <div class="border-t border-gray-100 pt-6">
                                    <h3 class="text-lg font-semibold text-gray-800 mb-3">Cancellation Information</h3>
                                    <div class="bg-red-50 rounded-lg p-4 border border-red-200">
                                        <p class="text-red-800 font-medium mb-2">Cancellation Reason:</p>
                                        <p class="text-red-700"><?php echo htmlspecialchars($order['cancel_reason']); ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="border-t border-gray-100 pt-6">
                                <div class="flex flex-col sm:flex-row justify-between items-center space-y-3 sm:space-y-0">
                                    <div class="text-sm text-gray-500">
                                        <i class="fas fa-info-circle mr-2"></i>
                                        Order placed on <?php echo date('F j, Y', strtotime($order['created_at'])); ?>
                                    </div>
                                    <div class="flex space-x-3">
                                        <a href="order_confirmation.php?order_id=<?php echo $order['id']; ?>" 
                                           class="btn-secondary px-4 py-2 text-white font-medium rounded-lg text-sm">
                                            <i class="fas fa-eye mr-2"></i> View Details
                                        </a>
                                        <?php if ($order['order_status'] == 'pending' || $order['order_status'] == 'processing'): ?>
                                            <button class="bg-gray-100 text-gray-700 px-4 py-2 font-medium rounded-lg text-sm hover:bg-gray-200 transition-colors">
                                                <i class="fas fa-clock mr-2"></i> Track Order
                                            </button>
                                            <?php if ($order['order_status'] == 'pending' && $order['payment_status'] == 'pending'): ?>
                                                <a href="process_payment.php?order_id=<?php echo $order['id']; ?>" 
                                                   class="bg-green-100 text-green-700 px-4 py-2 font-medium rounded-lg text-sm hover:bg-green-200 transition-colors">
                                                    <i class="fas fa-credit-card mr-2"></i> Pay Now
                                                </a>
                                            <?php endif; ?>
                                            <a href="cancel_order.php?order_id=<?php echo $order['id']; ?>" 
                                               class="bg-red-100 text-red-700 px-4 py-2 font-medium rounded-lg text-sm hover:bg-red-200 transition-colors"
                                               onclick="return confirm('Are you sure you want to cancel this order? This action cannot be undone.')">
                                                <i class="fas fa-times mr-2"></i> Cancel Order
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <!-- Empty Orders State -->
            <div class="text-center py-16">
                <div class="max-w-md mx-auto">
                    <div class="w-32 h-32 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-box-open text-4xl text-gray-400"></i>
                    </div>
                    <h3 class="text-2xl font-semibold text-gray-700 mb-4">No orders yet</h3>
                    <p class="text-gray-500 mb-8">You haven't placed any orders yet. Start shopping to see your order history here!</p>
                    <a href="index.php" class="btn-primary inline-block px-8 py-3 text-white font-semibold rounded-lg">
                        <i class="fas fa-shopping-bag mr-2"></i> Start Shopping
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Quick Actions -->
        <?php if (mysqli_num_rows($orders_result) > 0): ?>
            <div class="mt-8 text-center">
                <a href="index.php" class="text-blue-600 hover:text-blue-800 font-medium transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i> Continue Shopping
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Add some interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to order cards
            const orderCards = document.querySelectorAll('.order-card');
            orderCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-4px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>

</body>
</html> 