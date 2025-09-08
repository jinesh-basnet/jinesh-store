<?php
require_once '../includes/db.php';
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get stats for dashboard
// Total products
$products_query = "SELECT COUNT(*) as total FROM products";
$products_result = mysqli_query($conn, $products_query);
$products_count = mysqli_fetch_assoc($products_result)['total'];

// Total orders
$orders_query = "SELECT COUNT(*) as total FROM orders";
$orders_result = mysqli_query($conn, $orders_query);
$orders_count = mysqli_fetch_assoc($orders_result)['total'];

// Total users (excluding admins)
$users_query = "SELECT COUNT(*) as total FROM users WHERE role = 'user'";
$users_result = mysqli_query($conn, $users_query);
$users_count = mysqli_fetch_assoc($users_result)['total'];

// Revenue
$revenue_query = "SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'completed'";
$revenue_result = mysqli_query($conn, $revenue_query);
$revenue = mysqli_fetch_assoc($revenue_result)['total'] ?? 0;

// Recent orders
$recent_orders_query = "SELECT o.*, u.username, u.email 
                        FROM orders o 
                        JOIN users u ON o.user_id = u.id 
                        ORDER BY o.created_at DESC LIMIT 5";
$recent_orders_result = mysqli_query($conn, $recent_orders_query);

// Low stock products (less than 10 items)
$low_stock_query = "SELECT * FROM products WHERE stock_quantity < 10 ORDER BY stock_quantity ASC LIMIT 5";
$low_stock_result = mysqli_query($conn, $low_stock_query);

// Monthly revenue data for chart
$monthly_revenue_query = "SELECT 
    YEAR(created_at) as year, 
    MONTH(created_at) as month, 
    SUM(total_amount) as total 
    FROM orders 
    WHERE payment_status = 'completed' 
    AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY year, month";
$monthly_revenue_result = mysqli_query($conn, $monthly_revenue_query);

$revenue_data = [];
$revenue_labels = [];
while ($row = mysqli_fetch_assoc($monthly_revenue_result)) {
    $revenue_data[] = $row['total'];
    $revenue_labels[] = date('M Y', mktime(0, 0, 0, $row['month'], 1, $row['year']));
}

// Order status distribution for chart
$order_status_query = "SELECT 
    order_status, 
    COUNT(*) as count 
    FROM orders 
    GROUP BY order_status";
$order_status_result = mysqli_query($conn, $order_status_query);

$status_data = [];
$status_labels = [];
while ($row = mysqli_fetch_assoc($order_status_result)) {
    $status_data[] = $row['count'];
    $status_labels[] = ucfirst($row['order_status']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Jinesh Store</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3B82F6',
                        secondary: '#10B981',
                        dark: '#1F2937',
                        light: '#F9FAFB',
                    },
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in-out',
                        'slide-in': 'slideIn 0.3s ease-out',
                    }
                }
            }
        }
    </script>
    <style>
        @keyframes slideIn {
            from { transform: translateY(10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .sidebar { transition: all 0.3s ease; }
        .stat-card { transition: all 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05); }
        .quick-action { transition: all 0.2s ease; }
        .quick-action:hover { transform: translateY(-2px); }
        .chart-container { position: relative; height: 250px; width: 100%; }
        .toast-notification { position: fixed; top: 20px; right: 20px; z-index: 9999; animation: slideIn 0.5s ease-out, fadeOut 0.5s ease-in 4.5s forwards; }
        @keyframes fadeOut { from { opacity: 1; } to { opacity: 0; visibility: hidden; } }
        .skeleton { background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; animation: loading 1.5s infinite; }
        @keyframes loading { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
    </style>
</head>
<body class="bg-gray-100 font-sans antialiased">
    <div class="min-h-screen flex">
        <!-- Mobile sidebar backdrop -->
        <div id="sidebarBackdrop" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-40 hidden"></div>

        <!-- Sidebar -->
        <div id="sidebar" class="bg-gray-800 text-white w-64 flex-shrink-0 fixed md:relative h-screen z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out">
            <div class="p-4 text-2xl font-bold flex justify-between items-center">
                <span>Jinesh Groceries</span>
                <button id="closeSidebar" class="md:hidden text-gray-400 hover:text-white">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <nav class="mt-6">
                <a href="dashboard.php" class="flex items-center py-3 px-4 bg-gray-700 text-white">
                    <i class="fas fa-tachometer-alt mr-3"></i> Dashboard
                </a>
                <a href="products.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200">
                    <i class="fas fa-box mr-3"></i> Products
                </a>
                <a href="orders.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200">
                    <i class="fas fa-shopping-cart mr-3"></i> Orders
                </a>
                <a href="categories.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200">
                    <i class="fas fa-tags mr-3"></i> Categories
                </a>
                <a href="users.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200">
                    <i class="fas fa-users mr-3"></i> Users
                </a>
                <a href="../index.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200">
                    <i class="fas fa-home mr-3"></i> Visit Store
                </a>
                <a href="../logout.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200">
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
                        <button id="openSidebar" class="md:hidden text-gray-700 mr-4">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                        <h2 class="text-xl font-semibold">Dashboard</h2>
                    </div>
                    <div class="flex items-center">
                        <span class="text-gray-600 mr-2 hidden md:inline">Welcome, <?php echo $_SESSION['username']; ?></span>
                        <div class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center font-bold">
                            <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto bg-gray-100 p-4">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="stat-card bg-white rounded-lg shadow-sm p-6 animate__animated animate__fadeInUp" style="animation-delay: 0.1s">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                                <i class="fas fa-box text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-500 text-sm">Total Products</p>
                                <p class="text-2xl font-semibold"><?php echo $products_count; ?></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="text-xs text-gray-500">Updated just now</div>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-lg shadow-sm p-6 animate__animated animate__fadeInUp" style="animation-delay: 0.2s">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 text-green-600">
                                <i class="fas fa-shopping-cart text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-500 text-sm">Total Orders</p>
                                <p class="text-2xl font-semibold"><?php echo $orders_count; ?></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="text-xs text-gray-500">Updated just now</div>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-lg shadow-sm p-6 animate__animated animate__fadeInUp" style="animation-delay: 0.3s">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                                <i class="fas fa-users text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-500 text-sm">Total Users</p>
                                <p class="text-2xl font-semibold"><?php echo $users_count; ?></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="text-xs text-gray-500">Updated just now</div>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-lg shadow-sm p-6 animate__animated animate__fadeInUp" style="animation-delay: 0.4s">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                                <i class="fas fa-rupee-sign text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <p class="text-gray-500 text-sm">Total Revenue</p>
                                <p class="text-2xl font-semibold">₹<?php echo number_format($revenue, 2); ?></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <div class="text-xs text-gray-500">Updated just now</div>
                        </div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Revenue Chart -->
                    <div class="bg-white rounded-lg shadow-sm p-6 animate__animated animate__fadeIn">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold">Revenue (Last 6 Months)</h3>
                        </div>
                        <div class="chart-container">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>

                    <!-- Order Status Chart -->
                    <div class="bg-white rounded-lg shadow-sm p-6 animate__animated animate__fadeIn">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold">Order Status Distribution</h3>
                        </div>
                        <div class="chart-container">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders and Low Stock Products -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                    <!-- Recent Orders -->
                    <div class="bg-white rounded-lg shadow-sm p-6 animate__animated animate__fadeInLeft">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold">Recent Orders</h3>
                            <a href="orders.php" class="text-blue-600 hover:underline text-sm flex items-center">
                                View All <i class="fas fa-arrow-right ml-1 text-xs"></i>
                            </a>
                        </div>
                        
                        <?php if (mysqli_num_rows($recent_orders_result) > 0): ?>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Order ID
                                            </th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Customer
                                            </th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Status
                                            </th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Amount
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php while ($order = mysqli_fetch_assoc($recent_orders_result)): ?>
                                            <tr class="hover:bg-gray-50 transition-colors duration-150">
                                                <td class="px-4 py-2 whitespace-nowrap text-sm font-medium text-gray-900">
                                                    #<?php echo $order['id']; ?>
                                                </td>
                                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900">
                                                    <?php echo $order['username']; ?>
                                                </td>
                                                <td class="px-4 py-2 whitespace-nowrap text-sm">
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
                                                <td class="px-4 py-2 whitespace-nowrap text-sm font-semibold text-gray-900">
                                                    ₹<?php echo number_format($order['total_amount'], 2); ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-shopping-cart text-gray-300 text-4xl mb-3"></i>
                                <p class="text-gray-500">No recent orders found.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Low Stock Products -->
                    <div class="bg-white rounded-lg shadow-sm p-6 animate__animated animate__fadeInRight">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold">Low Stock Products</h3>
                            <a href="products.php" class="text-blue-600 hover:underline text-sm flex items-center">
                                View All <i class="fas fa-arrow-right ml-1 text-xs"></i>
                            </a>
                        </div>
                        
                        <?php if (mysqli_num_rows($low_stock_result) > 0): ?>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Product
                                            </th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Stock
                                            </th>
                                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                Price
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php while ($product = mysqli_fetch_assoc($low_stock_result)): ?>
                                            <tr class="hover:bg-gray-50 transition-colors duration-150">
                                                <td class="px-4 py-2 whitespace-nowrap">
                                                    <div class="flex items-center">
                                                        <div class="flex-shrink-0 h-10 w-10 rounded-md bg-gray-200 overflow-hidden">
                                                            <?php if (!empty($product['image_url'])): ?>
                                                                <img src="../<?php echo $product['image_url']; ?>" alt="<?php echo $product['name']; ?>" class="h-10 w-10 object-cover">
                                                            <?php else: ?>
                                                                <div class="h-10 w-10 bg-gray-200 flex items-center justify-center">
                                                                    <i class="fas fa-image text-gray-400"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="ml-3">
                                                            <p class="text-sm font-medium text-gray-900 truncate max-w-xs"><?php echo $product['name']; ?></p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-2 whitespace-nowrap">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                        <?php echo ($product['stock_quantity'] <= 5) ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                                        <?php echo $product['stock_quantity']; ?> items
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2 whitespace-nowrap text-sm font-semibold text-gray-900">
                                                    ₹<?php echo number_format($product['price'], 2); ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-box-open text-gray-300 text-4xl mb-3"></i>
                                <p class="text-gray-500">No low stock products found.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-lg shadow-sm p-6 mb-6 animate__animated animate__fadeInUp">
                    <h3 class="text-lg font-semibold mb-4">Quick Actions</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <a href="product_add.php" class="quick-action flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 border border-blue-100">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                                <i class="fas fa-plus"></i>
                            </div>
                            <span class="ml-3 font-medium">Add Product</span>
                        </a>
                        <a href="orders.php" class="quick-action flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 border border-green-100">
                            <div class="p-3 rounded-full bg-green-100 text-green-600">
                                <i class="fas fa-truck"></i>
                            </div>
                            <span class="ml-3 font-medium">Manage Orders</span>
                        </a>
                        <a href="category_add.php" class="quick-action flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 border border-purple-100">
                            <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                                <i class="fas fa-tag"></i>
                            </div>
                            <span class="ml-3 font-medium">Add Category</span>
                        </a>
                        <a href="../index.php" class="quick-action flex items-center p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 border border-yellow-100">
                            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                                <i class="fas fa-store"></i>
                            </div>
                            <span class="ml-3 font-medium">View Store</span>
                        </a>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar functionality
        const sidebar = document.getElementById('sidebar');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');
        const openSidebarBtn = document.getElementById('openSidebar');
        const closeSidebarBtn = document.getElementById('closeSidebar');

        function openSidebar() { sidebar.classList.remove('-translate-x-full'); sidebarBackdrop.classList.remove('hidden'); document.body.classList.add('overflow-hidden'); }
        function closeSidebar() { sidebar.classList.add('-translate-x-full'); sidebarBackdrop.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); }

        openSidebarBtn.addEventListener('click', openSidebar);
        closeSidebarBtn.addEventListener('click', closeSidebar);
        sidebarBackdrop.addEventListener('click', closeSidebar);
    </script>
    <script src="../assets/js/chatbot.js"></script>
</body>
</html>