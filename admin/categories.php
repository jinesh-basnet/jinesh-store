<?php
require_once '../includes/db.php';
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle category deletion
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_category'])) {
    $category_id = mysqli_real_escape_string($conn, $_POST['delete_category']);
    
    // Check if there are products in this category
    $product_check_query = "SELECT COUNT(*) as count FROM products WHERE category_id = '$category_id'";
    $product_check_result = mysqli_query($conn, $product_check_query);
    $product_count = mysqli_fetch_assoc($product_check_result)['count'];
    
    if ($product_count > 0) {
        $_SESSION['category_message'] = "Cannot delete category. It has $product_count products assigned to it.";
        $_SESSION['message_type'] = "error";
    } else {
        // Delete the category
        $delete_query = "DELETE FROM categories WHERE id = '$category_id'";
        if (mysqli_query($conn, $delete_query)) {
            $_SESSION['category_message'] = "Category deleted successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['category_message'] = "Error deleting category: " . mysqli_error($conn);
            $_SESSION['message_type'] = "error";
        }
    }
    
    // Redirect to refresh the page
    header("Location: categories.php");
    exit();
}

// Process category add/edit form
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_category'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $category_id = isset($_POST['category_id']) ? mysqli_real_escape_string($conn, $_POST['category_id']) : '';
    
    // Validate inputs
    if (empty($name)) {
        $_SESSION['category_message'] = "Category name is required";
        $_SESSION['message_type'] = "error";
    } else {
        if (!empty($category_id)) {
            // Update existing category
            $update_query = "UPDATE categories SET name = '$name', description = '$description' WHERE id = '$category_id'";
            if (mysqli_query($conn, $update_query)) {
                $_SESSION['category_message'] = "Category updated successfully!";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['category_message'] = "Error updating category: " . mysqli_error($conn);
                $_SESSION['message_type'] = "error";
            }
        } else {
            // Add new category
            $insert_query = "INSERT INTO categories (name, description) VALUES ('$name', '$description')";
            if (mysqli_query($conn, $insert_query)) {
                $_SESSION['category_message'] = "Category added successfully!";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['category_message'] = "Error adding category: " . mysqli_error($conn);
                $_SESSION['message_type'] = "error";
            }
        }
    }
    
    // Redirect to refresh the page
    header("Location: categories.php");
    exit();
}

// Get search parameter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Prepare query
$query = "SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count FROM categories c WHERE 1=1";

// Add search condition
if (!empty($search)) {
    $query .= " AND (c.name LIKE '%$search%' OR c.description LIKE '%$search%')";
}

// Add sorting
$query .= " ORDER BY c.name ASC";

// Execute query
$result = mysqli_query($conn, $query);

// Get category for edit if requested
$edit_category = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = mysqli_real_escape_string($conn, $_GET['edit']);
    $edit_query = "SELECT * FROM categories WHERE id = '$edit_id'";
    $edit_result = mysqli_query($conn, $edit_query);
    if (mysqli_num_rows($edit_result) > 0) {
        $edit_category = mysqli_fetch_assoc($edit_result);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories - Jinesh Store</title>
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
        .sidebar {
            transition: all 0.3s ease;
        }
        .category-row {
            transition: all 0.2s ease;
        }
        .category-row:hover {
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
                <a href="products.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200">
                    <i class="fas fa-box mr-3"></i> Products
                </a>
                <a href="orders.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white transition-colors duration-200">
                    <i class="fas fa-shopping-cart mr-3"></i> Orders
                </a>
                <a href="categories.php" class="flex items-center py-3 px-4 bg-gray-700 text-white">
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
                        <h2 class="text-xl font-semibold">Manage Categories</h2>
                    </div>
                    <div class="flex items-center">
                        <span class="text-gray-600 mr-2 hidden md:inline"><?php echo $_SESSION['username']; ?></span>
                        <div class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center font-bold">
                            <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto bg-gray-100 p-4">
                <!-- Toast Notification -->
                <?php if (isset($_SESSION['category_message'])): ?>
                <div id="toast" class="toast-notification bg-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-100 border border-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-400 text-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-700 px-4 py-3 rounded shadow-lg flex items-center justify-between">
                    <div>
                        <span class="font-medium"><?php echo $_SESSION['message_type'] == 'error' ? 'Error!' : 'Success!'; ?></span>
                        <span class="block sm:inline"><?php echo $_SESSION['category_message']; ?></span>
                    </div>
                    <button type="button" class="text-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-700 hover:text-<?php echo $_SESSION['message_type'] == 'error' ? 'red' : 'green'; ?>-900" onclick="dismissToast()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php 
                    unset($_SESSION['category_message']);
                    unset($_SESSION['message_type']);
                endif; 
                ?>
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Add/Edit Category Form -->
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-lg shadow-sm p-6 animate__animated animate__fadeInLeft">
                            <h3 class="text-lg font-semibold mb-4">
                                <?php echo ($edit_category) ? 'Edit Category' : 'Add New Category'; ?>
                            </h3>
                            
                            <form action="categories.php" method="post">
                                <?php if ($edit_category): ?>
                                    <input type="hidden" name="category_id" value="<?php echo $edit_category['id']; ?>">
                                <?php endif; ?>
                                
                                <div class="mb-4">
                                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Category Name <span class="text-red-500">*</span></label>
                                    <input type="text" name="name" id="name" value="<?php echo ($edit_category) ? htmlspecialchars($edit_category['name']) : ''; ?>" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                    <textarea name="description" id="description" rows="4" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200"><?php echo ($edit_category) ? htmlspecialchars($edit_category['description']) : ''; ?></textarea>
                                </div>
                                
                                <div class="flex justify-between">
                                    <?php if ($edit_category): ?>
                                        <a href="categories.php" class="bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg transition-colors duration-200">
                                            Cancel
                                        </a>
                                    <?php endif; ?>
                                    <button type="submit" name="save_category" class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded-lg transition-colors duration-200 btn-action">
                                        <?php echo ($edit_category) ? 'Update Category' : 'Add Category'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Categories List -->
                    <div class="lg:col-span-2">
                        <!-- Search Bar -->
                        <div class="bg-white rounded-lg shadow-sm p-4 mb-6 animate__animated animate__fadeInRight">
                            <form action="categories.php" method="GET" class="flex">
                                <div class="relative flex-grow">
                                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search categories..." class="w-full pl-10 pr-3 py-2 border rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-search text-gray-400"></i>
                                    </div>
                                </div>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 rounded-r-lg transition-colors duration-200">
                                    <i class="fas fa-search"></i>
                                </button>
                                <?php if (!empty($search)): ?>
                                    <a href="categories.php" class="ml-2 flex items-center justify-center bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 rounded-lg transition-colors duration-200">
                                        <i class="fas fa-times"></i>
                                    </a>
                                <?php endif; ?>
                            </form>
                        </div>
                        
                        <!-- Categories Table -->
                        <div class="bg-white rounded-lg shadow-sm overflow-hidden animate__animated animate__fadeInUp">
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Name
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Description
                                                </th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Products
                                                </th>
                                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                    Actions
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <?php while ($category = mysqli_fetch_assoc($result)): ?>
                                                <tr class="category-row animate__animated animate__fadeIn">
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <div class="flex items-center">
                                                            <div class="flex-shrink-0 h-10 w-10 rounded-md bg-blue-100 text-blue-800 flex items-center justify-center">
                                                                <i class="fas fa-tag"></i>
                                                            </div>
                                                            <div class="ml-3">
                                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($category['name']); ?></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4">
                                                        <div class="text-sm text-gray-500 max-w-xs truncate"><?php echo htmlspecialchars($category['description']); ?></div>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <div class="text-sm text-gray-500">
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                                <?php echo $category['product_count']; ?> products
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                        <div class="flex justify-end space-x-2">
                                                            <a href="categories.php?edit=<?php echo $category['id']; ?>" class="text-blue-600 hover:text-blue-900 transition-colors duration-200 btn-action" title="Edit Category">
                                                                <i class="fas fa-edit text-lg"></i>
                                                            </a>
                                                            <?php if ($category['product_count'] == 0): ?>
                                                                <form action="categories.php" method="post" class="inline" onsubmit="return confirmAction('delete', '<?php echo htmlspecialchars($category['name']); ?>')">
                                                                    <button type="submit" name="delete_category" value="<?php echo $category['id']; ?>" class="text-red-600 hover:text-red-900 transition-colors duration-200 btn-action" title="Delete Category">
                                                                        <i class="fas fa-trash text-lg"></i>
                                                                    </button>
                                                                </form>
                                                            <?php else: ?>
                                                                <span class="text-gray-400 cursor-not-allowed" title="Cannot delete category with products">
                                                                    <i class="fas fa-trash text-lg"></i>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="p-8 text-center animate__animated animate__fadeIn">
                                    <i class="fas fa-tags text-gray-300 text-5xl mb-4"></i>
                                    <h3 class="text-lg font-medium text-gray-900 mb-1">No categories found</h3>
                                    <p class="text-gray-500 mb-6">
                                        <?php if (!empty($search)): ?>
                                            No categories match your search criteria.
                                        <?php else: ?>
                                            There are no categories in the database yet.
                                        <?php endif; ?>
                                    </p>
                                    <?php if (!empty($search)): ?>
                                        <a href="categories.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 transition-colors duration-200">
                                            <i class="fas fa-undo mr-2"></i> Show all categories
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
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
                showModal('Confirm Deletion', `Are you sure you want to delete the category "${name}"? This action cannot be undone.`);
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
            if (form.querySelector('[name="delete_category"]')) {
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
            const rows = document.querySelectorAll('.category-row');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
            });
        });
    </script>
</body>
</html>