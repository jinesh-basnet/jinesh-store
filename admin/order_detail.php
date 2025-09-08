<?php
require_once '../includes/db.php';
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Check if order ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: orders.php");
    exit();
}

$order_id = mysqli_real_escape_string($conn, $_GET['id']);

// Handle order status update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_order'])) {
    $order_status = mysqli_real_escape_string($conn, $_POST['order_status']);
    $payment_status = mysqli_real_escape_string($conn, $_POST['payment_status']);
    
    $update_query = "UPDATE orders SET 
                    order_status = '$order_status', 
                    payment_status = '$payment_status',
                    updated_at = CURRENT_TIMESTAMP 
                    WHERE id = '$order_id'";
    
    if (mysqli_query($conn, $update_query)) {
        $_SESSION['order_message'] = "Order status updated successfully!";
    } else {
        $_SESSION['order_message'] = "Error updating order: " . mysqli_error($conn);
    }
    
    // Redirect to refresh the page
    header("Location: order_detail.php?id=$order_id");
    exit();
}

// Fetch order details
$order_query = "SELECT o.*, u.username, u.email, u.full_name
                FROM orders o
                JOIN users u ON o.user_id = u.id
                WHERE o.id = '$order_id'";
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
    <title>Order Details - Jinesh Store</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <div class="bg-gray-800 text-white w-64 flex-shrink-0 hidden md:block">
            <div class="p-4 text-2xl font-bold">
                Jinesh Groceries
            </div>
            <nav class="mt-6">
                <a href="dashboard.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-tachometer-alt mr-3"></i> Dashboard
                </a>
                <a href="products.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-box mr-3"></i> Products
                </a>
                <a href="orders.php" class="flex items-center py-3 px-4 bg-gray-700 text-white">
                    <i class="fas fa-shopping-cart mr-3"></i> Orders
                </a>
                <a href="categories.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-tags mr-3"></i> Categories
                </a>
                <a href="users.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-users mr-3"></i> Users
                </a>
                <a href="../index.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-home mr-3"></i> Visit Store
                </a>
                <a href="../logout.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white">
                    <i class="fas fa-sign-out-alt mr-3"></i> Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Top Navigation -->
            <header class="bg-white shadow-sm">
                <div class="p-4 flex justify-between items-center">
                    <div class="flex items-center">
                        <button class="md:hidden text-gray-700 mr-4">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                        <h2 class="text-xl font-semibold">Order Details</h2>
                    </div>
                    <div>
                        <a href="orders.php" class="text-gray-600 hover:text-gray-900">
                            <i class="fas fa-arrow-left mr-1"></i> Back to Orders
                        </a>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto bg-gray-100 p-4">
                <?php if (isset($_SESSION['order_message'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?php 
                        echo $_SESSION['order_message']; 
                        unset($_SESSION['order_message']); 
                        ?>
                    </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Order Info and Update Form -->
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                            <div class="flex justify-between items-center border-b pb-4 mb-4">
                                <div>
                                    <h3 class="text-lg font-semibold">Order #<?php echo $order['id']; ?></h3>
                                    <p class="text-sm text-gray-500">
                                        <?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?>
                                    </p>
                                </div>
                                <div>
                                    <button id="printButton" class="bg-gray-500 hover:bg-gray-600 text-white py-1 px-3 rounded-lg text-sm">
                                        <i class="fas fa-print mr-1"></i> Print
                                    </button>
                                </div>
                            </div>
                            
                            <form action="order_detail.php?id=<?php echo $order_id; ?>" method="post">
                                <div class="mb-4">
                                    <label for="order_status" class="block text-sm font-medium text-gray-700 mb-1">Order Status</label>
                                    <select name="order_status" id="order_status" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="pending" <?php echo ($order['order_status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="processing" <?php echo ($order['order_status'] == 'processing') ? 'selected' : ''; ?>>Processing</option>
                                        <option value="shipped" <?php echo ($order['order_status'] == 'shipped') ? 'selected' : ''; ?>>Shipped</option>
                                        <option value="delivered" <?php echo ($order['order_status'] == 'delivered') ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="canceled" <?php echo ($order['order_status'] == 'canceled') ? 'selected' : ''; ?>>Canceled</option>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                                    <select name="payment_status" id="payment_status" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="pending" <?php echo ($order['payment_status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                        <option value="completed" <?php echo ($order['payment_status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                        <option value="failed" <?php echo ($order['payment_status'] == 'failed') ? 'selected' : ''; ?>>Failed</option>
                                    </select>
                                </div>
                                
                                <button type="submit" name="update_order" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg">
                                    <i class="fas fa-save mr-1"></i> Update Order
                                </button>
                            </form>
                        </div>
                        
                        <!-- Customer Information -->
                        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                            <h3 class="text-lg font-semibold border-b pb-2 mb-3">Customer Information</h3>
                            
                            <div class="mb-4">
                                <p class="text-sm font-medium text-gray-700">Customer Name</p>
                                <p class="text-gray-800"><?php echo htmlspecialchars($order['full_name']); ?></p>
                            </div>
                            
                            <div class="mb-4">
                                <p class="text-sm font-medium text-gray-700">Email</p>
                                <p class="text-gray-800"><?php echo htmlspecialchars($order['email']); ?></p>
                            </div>
                            
                            <div class="mb-4">
                                <p class="text-sm font-medium text-gray-700">Username</p>
                                <p class="text-gray-800"><?php echo htmlspecialchars($order['username']); ?></p>
                            </div>
                            
                            <div class="mb-4">
                                <p class="text-sm font-medium text-gray-700">Shipping Address</p>
                                <p class="text-gray-800 whitespace-pre-line"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                            </div>
                            
                            <div>
                                <p class="text-sm font-medium text-gray-700">Contact Phone</p>
                                <p class="text-gray-800"><?php echo htmlspecialchars($order['contact_phone']); ?></p>
                            </div>
                        </div>
                        
                        <!-- Payment Information -->
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <h3 class="text-lg font-semibold border-b pb-2 mb-3">Payment Information</h3>
                            
                            <div class="mb-4">
                                <p class="text-sm font-medium text-gray-700">Payment Method</p>
                                <p class="text-gray-800">
                                    <?php echo ($order['payment_method'] == 'esewa') ? 'eSewa' : 'Cash on Delivery'; ?>
                                </p>
                            </div>
                            
                            <div class="mb-4">
                                <p class="text-sm font-medium text-gray-700">Payment Status</p>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                    <?php 
                                    $payment_color = 'bg-yellow-100 text-yellow-800';
                                    if ($order['payment_status'] == 'completed') {
                                        $payment_color = 'bg-green-100 text-green-800';
                                    } elseif ($order['payment_status'] == 'failed') {
                                        $payment_color = 'bg-red-100 text-red-800';
                                    }
                                    echo $payment_color;
                                    ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </div>
                            
                            <?php if (!empty($order['transaction_id'])): ?>
                            <div>
                                <p class="text-sm font-medium text-gray-700">Transaction ID</p>
                                <p class="text-gray-800 break-all"><?php echo htmlspecialchars($order['transaction_id']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Order Items and Summary -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-lg shadow-sm overflow-hidden mb-6">
                            <div class="px-6 py-4 border-b">
                                <h3 class="text-lg font-semibold">Order Items</h3>
                            </div>
                            
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Product
                                            </th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Price
                                            </th>
                                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Quantity
                                            </th>
                                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Subtotal
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php 
                                        $total = 0;
                                        while ($item = mysqli_fetch_assoc($items_result)): 
                                            $subtotal = $item['price'] * $item['quantity'];
                                            $total += $subtotal;
                                        ?>
                                            <tr>
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center">
                                                        <img src="../<?php echo $item['image_url']; ?>" alt="<?php echo $item['name']; ?>" class="w-12 h-12 object-cover rounded mr-3">
                                                        <div>
                                                            <p class="font-medium text-gray-900"><?php echo htmlspecialchars($item['name']); ?></p>
                                                            <p class="text-sm text-gray-500">Product ID: <?php echo $item['product_id']; ?></p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 text-center text-gray-800">
                                                    ₹<?php echo number_format($item['price'], 2); ?>
                                                </td>
                                                <td class="px-6 py-4 text-center text-gray-800">
                                                    <?php echo $item['quantity']; ?>
                                                </td>
                                                <td class="px-6 py-4 text-right font-medium text-gray-900">
                                                    ₹<?php echo number_format($subtotal, 2); ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                    <tfoot class="bg-gray-50">
                                        <tr>
                                            <td colspan="3" class="px-6 py-4 text-right font-medium text-gray-700">
                                                Subtotal:
                                            </td>
                                            <td class="px-6 py-4 text-right font-medium text-gray-900">
                                                ₹<?php echo number_format($total, 2); ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" class="px-6 py-4 text-right font-medium text-gray-700">
                                                Shipping:
                                            </td>
                                            <td class="px-6 py-4 text-right font-medium text-gray-900">
                                                Free
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="3" class="px-6 py-4 text-right font-bold text-gray-900">
                                                Total:
                                            </td>
                                            <td class="px-6 py-4 text-right font-bold text-xl text-gray-900">
                                                ₹<?php echo number_format($order['total_amount'], 2); ?>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Order Timeline -->
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <h3 class="text-lg font-semibold mb-4">Order Status</h3>
                            
                            <div class="space-y-6">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-full bg-blue-100 text-blue-800">
                                        <i class="fas fa-shopping-cart"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-900">Order Placed</p>
                                        <p class="text-sm text-gray-500"><?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></p>
                                        <p class="text-sm text-gray-600 mt-1">Order #<?php echo $order['id']; ?> was placed by <?php echo htmlspecialchars($order['username']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="flex items-start">
                                    <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-full 
                                        <?php echo ($order['payment_status'] == 'completed') ? 'bg-green-100 text-green-800' : 
                                               (($order['payment_status'] == 'failed') ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'); ?>">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-900">Payment <?php echo ucfirst($order['payment_status']); ?></p>
                                        <p class="text-sm text-gray-500"><?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                                        <p class="text-sm text-gray-600 mt-1">
                                            Payment Method: <?php echo ($order['payment_method'] == 'esewa') ? 'eSewa' : 'Cash on Delivery'; ?>
                                            <?php if (!empty($order['transaction_id'])): ?>
                                                <br>Transaction ID: <?php echo htmlspecialchars($order['transaction_id']); ?>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="flex items-start">
                                    <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-full
                                        <?php 
                                        $status_color = 'bg-yellow-100 text-yellow-800';
                                        $status_icon = 'fa-clock';
                                        
                                        if ($order['order_status'] == 'processing') {
                                            $status_color = 'bg-blue-100 text-blue-800';
                                            $status_icon = 'fa-cogs';
                                        } elseif ($order['order_status'] == 'shipped') {
                                            $status_color = 'bg-purple-100 text-purple-800';
                                            $status_icon = 'fa-truck';
                                        } elseif ($order['order_status'] == 'delivered') {
                                            $status_color = 'bg-green-100 text-green-800';
                                            $status_icon = 'fa-check-circle';
                                        } elseif ($order['order_status'] == 'canceled') {
                                            $status_color = 'bg-red-100 text-red-800';
                                            $status_icon = 'fa-times-circle';
                                        }
                                        echo $status_color;
                                        ?>">
                                        <i class="fas <?php echo $status_icon; ?>"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-900">Order <?php echo ucfirst($order['order_status']); ?></p>
                                        <p class="text-sm text-gray-500"><?php echo date('F j, Y', strtotime($order['updated_at'])); ?></p>
                                        <p class="text-sm text-gray-600 mt-1">
                                            <?php 
                                            switch ($order['order_status']) {
                                                case 'pending':
                                                    echo 'Your order is pending processing.';
                                                    break;
                                                case 'processing':
                                                    echo 'Your order is being processed.';
                                                    break;
                                                case 'shipped':
                                                    echo 'Your order has been shipped.';
                                                    break;
                                                case 'delivered':
                                                    echo 'Your order has been delivered.';
                                                    break;
                                                case 'canceled':
                                                    echo 'Your order has been canceled.';
                                                    break;
                                            }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Print Scripts -->
    <script>
        // Print functionality
        document.getElementById('printButton').addEventListener('click', function() {
            window.print();
        });
        
        // Mobile Sidebar Toggle
        const sidebarButton = document.querySelector('.md\\:hidden');
        const sidebar = document.querySelector('.bg-gray-800');
        
        sidebarButton.addEventListener('click', () => {
            sidebar.classList.toggle('hidden');
        });
    </script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 