<?php
require_once '../includes/db.php';
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle product deletion
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_product'])) {
    $product_id = mysqli_real_escape_string($conn, $_POST['delete_product']);
    
    // First, get the product image path for deletion
    $image_query = "SELECT image_url FROM products WHERE id = '$product_id'";
    $image_result = mysqli_query($conn, $image_query);
    
    if (mysqli_num_rows($image_result) > 0) {
        $product = mysqli_fetch_assoc($image_result);
        $image_path = "../" . $product['image_url'];
        
        // Delete the product
        $delete_query = "DELETE FROM products WHERE id = '$product_id'";
        if (mysqli_query($conn, $delete_query)) {
            // Delete the image file if it exists and is not a default image
            if (file_exists($image_path) && !strpos($image_path, 'default.jpg')) {
                unlink($image_path);
            }
            
            $_SESSION['product_message'] = "Product deleted successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['product_message'] = "Error deleting product: " . mysqli_error($conn);
            $_SESSION['message_type'] = "error";
        }
    }
    
    // Redirect to refresh the page
    header("Location: products.php");
    exit();
}

// Get search and filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category = isset($_GET['category']) ? mysqli_real_escape_string($conn, $_GET['category']) : '';
$sort = isset($_GET['sort']) ? mysqli_real_escape_string($conn, $_GET['sort']) : 'name_asc';

// Prepare query
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";

// Add search condition
if (!empty($search)) {
    $query .= " AND (p.name LIKE '%$search%' OR p.description LIKE '%$search%')";
}

// Add category filter
if (!empty($category)) {
    $query .= " AND p.category_id = '$category'";
}

// Add sorting
switch ($sort) {
    case 'name_desc':
        $query .= " ORDER BY p.name DESC";
        break;
    case 'price_asc':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'newest':
        $query .= " ORDER BY p.created_at DESC";
        break;
    case 'stock_low':
        $query .= " ORDER BY p.stock_quantity ASC";
        break;
    default:
        $query .= " ORDER BY p.name ASC";
}

// Execute query
$result = mysqli_query($conn, $query);

// Get categories for filter
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Get low stock alert count for the badge
$low_stock_query = "SELECT COUNT(*) as count FROM products WHERE stock_quantity < 10";
$low_stock_result = mysqli_query($conn, $low_stock_query);
$low_stock_count = mysqli_fetch_assoc($low_stock_result)['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Jinesh Store</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        .sidebar {
            transition: all 0.3s ease;
        }
        .product-row {
            transition: all 0.2s ease;
        }
        .product-row:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .btn-action {
            transition: all 0.2s ease;
        }
        .btn-action:hover {
            transform: scale(1.05);
        }
        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            animation: slideIn 0.5s ease-out, fadeOut 0.5s ease-in 4.5s forwards;
        }
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; visibility: hidden; }
        }
        .skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }
        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .badge {
            animation: pulse 2s infinite;
        }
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
                <a href="dashboard.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200">
                    <i class="fas fa-tachometer-alt mr-3"></i> Dashboard
                </a>
                <a href="products.php" class="flex items-center py-3 px-4 bg-gray-700 text-white">
                    <i class="fas fa-box mr-3"></i> Products
                    <?php if ($low_stock_count > 0): ?>
                        <span class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full badge">
                            <?php echo $low_stock_count; ?>
                        </span>
                    <?php endif; ?>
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
                        <h2 class="text-xl font-semibold">Products</h2>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="product_add.php" class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded-lg transition-colors duration-200 btn-action">
                            <i class="fas fa-plus mr-2"></i> Add New Product
                        </a>
                        <div class="flex items-center">
                            <span class="text-gray-600 mr-2 hidden md:inline"><?php echo $_SESSION['username']; ?></span>
                            <div class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center font-bold">
                                <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto bg-gray-100 p-4">
                <!-- Toast Notification -->
                <?php if (isset($_SESSION['product_message'])): ?>
                <div id="toast" class="toast-notification bg-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-100 border border-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-400 text-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-700 px-4 py-3 rounded shadow-lg flex items-center justify-between">
                    <div>
                        <span class="font-medium"><?php echo $_SESSION['message_type'] == 'error' ? 'Error!' : 'Success!'; ?></span>
                        <span class="block sm:inline"><?php echo $_SESSION['product_message']; ?></span>
                    </div>
                    <button type="button" class="text-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-700 hover:text-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-900" onclick="dismissToast()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php 
                    unset($_SESSION['product_message']);
                    unset($_SESSION['message_type']);
                endif; 
                ?>
                
                <!-- Search and Filters -->
                <div class="bg-white rounded-lg shadow-sm p-4 mb-6 animate__animated animate__fadeIn">
                    <form action="products.php" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                            <div class="relative">
                                <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search products..." class="w-full pl-10 pr-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-search text-gray-400"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                            <select name="category" id="category" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200">
                                <option value="">All Categories</option>
                                <?php while ($category_row = mysqli_fetch_assoc($categories_result)): ?>
                                    <option value="<?php echo $category_row['id']; ?>" <?php echo ($category == $category_row['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category_row['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label for="sort" class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
                            <select name="sort" id="sort" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200">
                                <option value="name_asc" <?php echo ($sort == 'name_asc') ? 'selected' : ''; ?>>Name (A-Z)</option>
                                <option value="name_desc" <?php echo ($sort == 'name_desc') ? 'selected' : ''; ?>>Name (Z-A)</option>
                                <option value="price_asc" <?php echo ($sort == 'price_asc') ? 'selected' : ''; ?>>Price (Low to High)</option>
                                <option value="price_desc" <?php echo ($sort == 'price_desc') ? 'selected' : ''; ?>>Price (High to Low)</option>
                                <option value="newest" <?php echo ($sort == 'newest') ? 'selected' : ''; ?>>Newest First</option>
                                <option value="stock_low" <?php echo ($sort == 'stock_low') ? 'selected' : ''; ?>>Stock (Low to High)</option>
                            </select>
                        </div>
                        
                        <div class="flex items-end space-x-2">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg transition-colors duration-200 btn-action">
                                <i class="fas fa-filter mr-2"></i> Apply Filters
                            </button>
                            <a href="products.php" class="bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg transition-colors duration-200 btn-action">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Products Table -->
                <div class="bg-white rounded-lg shadow-sm overflow-hidden animate__animated animate__fadeInUp">
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Product
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Category
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Price
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Stock
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Date Added
                                        </th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php while ($product = mysqli_fetch_assoc($result)): ?>
                                        <tr class="product-row animate__animated animate__fadeIn">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-12 w-12 rounded-md overflow-hidden bg-gray-200">
                                                        <img src="../<?php echo $product['image_url']; ?>" alt="<?php echo $product['name']; ?>" class="h-12 w-12 object-cover">
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm font-medium text-gray-900"><?php echo $product['name']; ?></div>
                                                        <div class="text-sm text-gray-500 max-w-xs truncate"><?php echo $product['description']; ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                        <?php echo $product['category_name'] ?? 'Uncategorized'; ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900">₹<?php echo number_format($product['price'], 2); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                    <?php 
                                                    if ($product['stock_quantity'] <= 0) {
                                                        echo 'bg-red-100 text-red-800';
                                                    } elseif ($product['stock_quantity'] < 10) {
                                                        echo 'bg-yellow-100 text-yellow-800';
                                                    } else {
                                                        echo 'bg-green-100 text-green-800';
                                                    }
                                                    ?>">
                                                    <?php echo $product['stock_quantity']; ?> in stock
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-500"><?php echo date('M d, Y', strtotime($product['created_at'])); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <div class="flex justify-end space-x-2">
                                                    <a href="product_edit.php?id=<?php echo $product['id']; ?>" class="text-blue-600 hover:text-blue-900 transition-colors duration-200 btn-action" title="Edit Product">
                                                        <i class="fas fa-edit text-lg"></i>
                                                    </a>
                                                    <form action="products.php" method="post" class="inline" onsubmit="return confirmAction('delete', '<?php echo htmlspecialchars($product['name']); ?>')">
                                                        <button type="submit" name="delete_product" value="<?php echo $product['id']; ?>" class="text-red-600 hover:text-red-900 transition-colors duration-200 btn-action" title="Delete Product">
                                                            <i class="fas fa-trash text-lg"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-8 text-center animate__animated animate__fadeIn">
                            <i class="fas fa-box-open text-gray-300 text-5xl mb-4"></i>
                            <h3 class="text-lg font-medium text-gray-900 mb-1">No products found</h3>
                            <p class="text-gray-500 mb-6">
                                <?php if (!empty($search) || !empty($category)): ?>
                                    No products match your search criteria.
                                <?php else: ?>
                                    There are no products in the database yet.
                                <?php endif; ?>
                            </p>
                            <a href="product_add.php" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors duration-200">
                                <i class="fas fa-plus mr-2"></i> Add New Product
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmationModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0">
            <div class="p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-2" id="modalTitle">Confirm Action</h3>
                <p class="text-gray-500 mb-4" id="modalMessage">Are you sure you want to perform this action?</p>
                <div class="flex justify-end space-x-3">
                    <button type="button" id="cancelAction" class="px-4 py-2 bg-gray-300 text-gray-800 rounded-lg hover:bg-gray-400 transition-colors duration-200">Cancel</button>
                    <button type="button" id="confirmAction" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors duration-200">Confirm</button>
                </div>
            </div>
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

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            sidebarBackdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            sidebarBackdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        openSidebarBtn.addEventListener('click', openSidebar);
        closeSidebarBtn.addEventListener('click', closeSidebar);
        sidebarBackdrop.addEventListener('click', closeSidebar);

        // Toast notification
        function dismissToast() {
            const toast = document.getElementById('toast');
            if (toast) {
                toast.style.animation = 'fadeOut 0.5s ease-in forwards';
                setTimeout(() => {
                    toast.remove();
                }, 500);
            }
        }

        // Auto-dismiss toast after 5 seconds
        setTimeout(dismissToast, 5000);

        // Confirmation modal
        const modal = document.getElementById('confirmationModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalMessage = document.getElementById('modalMessage');
        const confirmButton = document.getElementById('confirmAction');
        const cancelButton = document.getElementById('cancelAction');
        
        let currentForm = null;

        function showModal(title, message) {
            modalTitle.textContent = title;
            modalMessage.textContent = message;
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.querySelector('.max-w-md').classList.remove('scale-95', 'opacity-0');
                modal.querySelector('.max-w-md').classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function hideModal() {
            modal.querySelector('.max-w-md').classList.remove('scale-100', 'opacity-100');
            modal.querySelector('.max-w-md').classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }

        function confirmAction(action, name) {
            if (action === 'delete') {
                showModal('Confirm Deletion', `Are you sure you want to delete the product "${name}"? This action cannot be undone.`);
            }
            
            return false; // Prevent form submission
        }

        cancelButton.addEventListener('click', hideModal);
        
        confirmButton.addEventListener('click', () => {
            if (currentForm) {
                currentForm.submit();
            }
        });

        // Set up form submission via modal
        document.querySelectorAll('form').forEach(form => {
            if (form.querySelector('[name="delete_product"]')) {
                form.addEventListener('submit', function(e) {
                    const name = this.closest('tr').querySelector('.text-sm.font-medium').textContent;
                    
                    e.preventDefault();
                    currentForm = this;
                    confirmAction('delete', name);
                });
            }
        });

        // Animation on page load
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.product-row');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
            });
        });
    </script>
</body>
</html>