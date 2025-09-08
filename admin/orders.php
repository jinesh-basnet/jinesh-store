<?php
require_once '../includes/db.php';
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle order status update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_order'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $new_status = mysqli_real_escape_string($conn, $_POST['order_status']);

    // Get previous status to ensure we only deduct stock once on transition to delivered
    $prev_status = null;
    $prev_q = mysqli_query($conn, "SELECT order_status FROM orders WHERE id = '$order_id' LIMIT 1");
    if ($prev_q && mysqli_num_rows($prev_q) === 1) {
        $row_prev = mysqli_fetch_assoc($prev_q);
        $prev_status = $row_prev['order_status'];
    } else {
        $_SESSION['order_message'] = "Error: Order not found or database error.";
        header("Location: orders.php");
        exit();
    }

    // Business rule: Only allow delivered when payment is completed
    $pay_q = mysqli_query($conn, "SELECT payment_status FROM orders WHERE id = '$order_id' LIMIT 1");
    if ($pay_q && mysqli_num_rows($pay_q) === 1) {
        $pay_row = mysqli_fetch_assoc($pay_q);
        if ($new_status === 'delivered' && $pay_row['payment_status'] !== 'completed') {
            $_SESSION['order_message'] = "Cannot mark as delivered until payment is completed.";
            header("Location: orders.php");
            exit();
        }
    }

    // Start transaction
    mysqli_begin_transaction($conn);
    $had_error = false;

    // Update order status first
    $update_query = "UPDATE orders SET order_status = '$new_status', updated_at = CURRENT_TIMESTAMP WHERE id = '$order_id'";
    if (!mysqli_query($conn, $update_query)) {
        $had_error = true;
        $err = "Error updating order status: " . mysqli_error($conn);
    }

    // If transitioning to delivered (and wasn't delivered before), deduct stock
    if (!$had_error && $prev_status !== 'delivered' && $new_status === 'delivered') {
        $items_q = mysqli_query($conn, "SELECT product_id, quantity FROM order_items WHERE order_id = '$order_id'");
        if ($items_q === false) {
            $had_error = true;
            $err = "Error fetching order items: " . mysqli_error($conn);
        } else {
            while ($item = mysqli_fetch_assoc($items_q)) {
                $product_id = mysqli_real_escape_string($conn, $item['product_id']);
                $qty = (int)$item['quantity'];
                if ($qty < 0) { $qty = 0; }
                // Clamp to non-negative using GREATEST; one update per product
                $upd_p = mysqli_query($conn, "UPDATE products SET stock_quantity = GREATEST(stock_quantity - $qty, 0) WHERE id = '$product_id'");
                if (!$upd_p) {
                    $had_error = true;
                    $err = "Error updating product stock: " . mysqli_error($conn);
                    break;
                }
            }
        }
    }

    if ($had_error) {
        mysqli_rollback($conn);
        $_SESSION['order_message'] = $err;
    } else {
        mysqli_commit($conn);
        $_SESSION['order_message'] = "Order status updated successfully!" . ($prev_status !== 'delivered' && $new_status === 'delivered' ? " Stock adjusted." : "");
    }

    // Redirect to refresh the page
    header("Location: orders.php");
    exit();
}

// Get filter parameters
$status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$payment_status = isset($_GET['payment_status']) ? mysqli_real_escape_string($conn, $_GET['payment_status']) : '';
$payment_method = isset($_GET['payment_method']) ? mysqli_real_escape_string($conn, $_GET['payment_method']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'newest';

// Build query
$query = "SELECT o.*, u.username, u.email 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE 1=1";

// Add filters
if (!empty($status)) {
    $query .= " AND o.order_status = '$status'";
}

if (!empty($payment_status)) {
    $query .= " AND o.payment_status = '$payment_status'";
}

if (!empty($payment_method)) {
    $query .= " AND o.payment_method = '$payment_method'";
}

if (!empty($search)) {
    $query .= " AND (u.username LIKE '%$search%' OR u.email LIKE '%$search%' OR o.id LIKE '%$search%' OR o.shipping_address LIKE '%$search%')";
}

// Add sorting
switch ($sort) {
    case 'oldest':
        $query .= " ORDER BY o.created_at ASC";
        break;
    case 'total_asc':
        $query .= " ORDER BY o.total_amount ASC";
        break;
    case 'total_desc':
        $query .= " ORDER BY o.total_amount DESC";
        break;
    default:
        $query .= " ORDER BY o.created_at DESC"; // newest
}

// Execute query
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - KC Store</title>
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
                        <h2 class="text-xl font-semibold">Manage Orders</h2>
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
                
                <!-- Search and Filters -->
                <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
                    <form action="orders.php" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <div>
                            <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                            <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Order #, customer..." class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Order Status</label>
                            <select name="status" id="status" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Statuses</option>
                                <option value="pending" <?php echo ($status == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo ($status == 'processing') ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo ($status == 'shipped') ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo ($status == 'delivered') ? 'selected' : ''; ?>>Delivered</option>
                                <option value="canceled" <?php echo ($status == 'canceled') ? 'selected' : ''; ?>>Canceled</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                            <select name="payment_status" id="payment_status" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Payment Statuses</option>
                                <option value="pending" <?php echo ($payment_status == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="completed" <?php echo ($payment_status == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                <option value="failed" <?php echo ($payment_status == 'failed') ? 'selected' : ''; ?>>Failed</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                            <select name="payment_method" id="payment_method" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Methods</option>
                                <option value="cash" <?php echo ($payment_method == 'cash') ? 'selected' : ''; ?>>Cash on Delivery</option>
                                <option value="esewa" <?php echo ($payment_method == 'esewa') ? 'selected' : ''; ?>>eSewa</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="sort" class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
                            <div class="flex">
                                <select name="sort" id="sort" class="w-full px-3 py-2 border rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="newest" <?php echo ($sort == 'newest') ? 'selected' : ''; ?>>Newest First</option>
                                    <option value="oldest" <?php echo ($sort == 'oldest') ? 'selected' : ''; ?>>Oldest First</option>
                                    <option value="total_desc" <?php echo ($sort == 'total_desc') ? 'selected' : ''; ?>>Amount (High to Low)</option>
                                    <option value="total_asc" <?php echo ($sort == 'total_asc') ? 'selected' : ''; ?>>Amount (Low to High)</option>
                                </select>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 rounded-r-lg">
                                    <i class="fas fa-filter"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Orders Table -->
                <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Order ID
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Customer
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Amount
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Date
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Payment
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Status
                                        </th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php while ($order = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">#<?php echo $order['id']; ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900"><?php echo $order['username']; ?></div>
                                                <div class="text-sm text-gray-500"><?php echo $order['email']; ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">₹<?php echo number_format($order['total_amount'], 2); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo date('h:i A', strtotime($order['created_at'])); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex flex-col">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                        <?php echo ($order['payment_method'] == 'esewa') ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                                                        <?php echo ($order['payment_method'] == 'esewa') ? 'eSewa' : 'Cash on Delivery'; ?>
                                                    </span>
                                                    <span class="mt-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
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
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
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
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                                <!-- Status Update Modal Trigger -->
                                                <button type="button" onclick="openUpdateModal(<?php echo $order['id']; ?>, '<?php echo $order['order_status']; ?>')" class="text-green-600 hover:text-green-900">
                                                    <i class="fas fa-edit"></i> Update
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-6 text-center">
                            <i class="fas fa-shopping-cart text-gray-400 text-5xl mb-4"></i>
                            <h3 class="text-lg font-medium text-gray-900 mb-1">No orders found</h3>
                            <p class="text-gray-500 mb-4">
                                <?php if (!empty($search) || !empty($status) || !empty($payment_status) || !empty($payment_method)): ?>
                                    No orders match your search criteria.
                                <?php else: ?>
                                    There are no orders in the database yet.
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($search) || !empty($status) || !empty($payment_status) || !empty($payment_method)): ?>
                                <a href="orders.php" class="text-blue-600 hover:underline">
                                    <i class="fas fa-undo mr-1"></i> Reset filters
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Status Update Modal -->
    <div id="updateModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-md">
            <h3 class="text-lg font-semibold mb-4">Update Order Status</h3>
            <form action="orders.php" method="post">
                <input type="hidden" name="order_id" id="modal_order_id">
                
                <div class="mb-4">
                    <label for="order_status" class="block text-sm font-medium text-gray-700 mb-1">Order Status</label>
                    <select name="order_status" id="modal_order_status" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                        <option value="canceled">Canceled</option>
                    </select>
                </div>
                
                <div class="flex justify-end space-x-2">
                    <button type="button" onclick="closeUpdateModal()" class="bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg">
                        Cancel
                    </button>
                    <button type="submit" name="update_order" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg">
                        Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Mobile Sidebar Toggle -->
    <script>
        const sidebarButton = document.querySelector('.md\\:hidden');
        const sidebar = document.querySelector('.bg-gray-800');
        
        sidebarButton.addEventListener('click', () => {
            sidebar.classList.toggle('hidden');
        });

        // Modal functions
        function openUpdateModal(orderId, currentStatus) {
            document.getElementById('modal_order_id').value = orderId;
            document.getElementById('modal_order_status').value = currentStatus;
            document.getElementById('updateModal').classList.remove('hidden');
        }
        
        function closeUpdateModal() {
            document.getElementById('updateModal').classList.add('hidden');
        }
    </script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 