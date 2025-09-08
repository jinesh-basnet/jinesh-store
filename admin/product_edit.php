<?php
require_once '../includes/db.php';
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Check if product ID is provided
if (!isset($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = mysqli_real_escape_string($conn, $_GET['id']);

// Get categories for the form
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Initialize variables
$errors = [];
$success = false;

// Create images directory if it doesn't exist
$product_images_dir = "../images/products";
if (!file_exists($product_images_dir)) {
    mkdir($product_images_dir, 0777, true);
}

// Fetch product data
$product_query = "SELECT * FROM products WHERE id = '$product_id'";
$product_result = mysqli_query($conn, $product_query);

if (mysqli_num_rows($product_result) == 0) {
    header("Location: products.php");
    exit();
}

$product = mysqli_fetch_assoc($product_result);
$name = $product['name'];
$description = $product['description'];
$price = $product['price'];
$stock_quantity = $product['stock_quantity'];
$category_id = $product['category_id'];
$current_image_url = $product['image_url'];

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize inputs
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = (float)$_POST['price'];
    $stock_quantity = (int)$_POST['stock_quantity'];
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    
    // Validate inputs
    if (empty($name)) {
        $errors[] = "Product name is required";
    }
    
    if (empty($description)) {
        $errors[] = "Product description is required";
    }
    
    if (empty($price) || $price <= 0) {
        $errors[] = "Product price must be greater than zero";
    }
    
    if ($stock_quantity < 0) {
        $errors[] = "Stock quantity cannot be negative";
    }
    
    // Handle image upload
    $image_url = $current_image_url; // Keep existing image by default
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            $errors[] = "Only JPG, PNG, GIF, and WEBP images are allowed";
        } elseif ($_FILES['image']['size'] > $max_size) {
            $errors[] = "Image size should be less than 5MB";
        } else {
            // Generate a unique filename
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
            $upload_path = $product_images_dir . '/' . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image_url = "images/products/" . $file_name;
                
                // Delete old image if it exists and is not the default image
                if ($current_image_url != "images/products/default.jpg" && file_exists("../" . $current_image_url)) {
                    unlink("../" . $current_image_url);
                }
            } else {
                $errors[] = "Failed to upload image";
            }
        }
    }
    
    // If no errors, update the product
    if (empty($errors)) {
        $query = "UPDATE products SET 
                  name = '$name', 
                  description = '$description', 
                  price = '$price', 
                  stock_quantity = '$stock_quantity', 
                  image_url = '$image_url', 
                  category_id = " . ($category_id ? "'$category_id'" : "NULL") . ",
                  updated_at = CURRENT_TIMESTAMP
                  WHERE id = '$product_id'";
        
        if (mysqli_query($conn, $query)) {
            $success = true;
            $current_image_url = $image_url; // Update current image URL
        } else {
            $errors[] = "Error: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - KC Store</title>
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
                <a href="products.php" class="flex items-center py-3 px-4 bg-gray-700 text-white">
                    <i class="fas fa-box mr-3"></i> Products
                </a>
                <a href="orders.php" class="flex items-center py-3 px-4 text-gray-300 hover:bg-gray-700 hover:text-white">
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
                        <h2 class="text-xl font-semibold">Edit Product</h2>
                    </div>
                    <div>
                        <a href="products.php" class="text-gray-600 hover:text-gray-900">
                            <i class="fas fa-arrow-left mr-1"></i> Back to Products
                        </a>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 overflow-y-auto bg-gray-100 p-4">
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <div class="flex">
                            <div class="py-1"><i class="fas fa-check-circle mr-2"></i></div>
                            <div>
                                <p>Product updated successfully!</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <div class="flex">
                            <div class="py-1"><i class="fas fa-exclamation-circle mr-2"></i></div>
                            <div>
                                <p class="font-bold">Please fix the following errors:</p>
                                <ul class="list-disc ml-5">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form action="product_edit.php?id=<?php echo $product_id; ?>" method="post" enctype="multipart/form-data" class="bg-white rounded-lg shadow-sm p-6">
                    <div class="mb-6">
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Product Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($name); ?>" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    
                    <div class="mb-6">
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description <span class="text-red-500">*</span></label>
                        <textarea name="description" id="description" rows="4" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required><?php echo htmlspecialchars($description); ?></textarea>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label for="price" class="block text-sm font-medium text-gray-700 mb-1">Price (₹) <span class="text-red-500">*</span></label>
                            <input type="number" name="price" id="price" value="<?php echo htmlspecialchars($price); ?>" step="0.01" min="0" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        
                        <div>
                            <label for="stock_quantity" class="block text-sm font-medium text-gray-700 mb-1">Stock Quantity <span class="text-red-500">*</span></label>
                            <input type="number" name="stock_quantity" id="stock_quantity" value="<?php echo htmlspecialchars($stock_quantity); ?>" min="0" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>
                    </div>
                    
                    <div class="mb-6">
                        <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                        <select name="category_id" id="category_id" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Category</option>
                            <?php 
                            // Reset pointer to beginning
                            mysqli_data_seek($categories_result, 0);
                            while ($category = mysqli_fetch_assoc($categories_result)): 
                            ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo ($category_id == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-6">
                        <label for="image" class="block text-sm font-medium text-gray-700 mb-1">Product Image</label>
                        <div class="flex items-center mb-2">
                            <img src="../<?php echo $current_image_url; ?>" alt="Current Product Image" class="w-20 h-20 object-cover rounded border mr-4">
                            <span class="text-sm text-gray-600">Current image</span>
                        </div>
                        <input type="file" name="image" id="image" accept="image/*" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <p class="text-sm text-gray-500 mt-1">Leave empty to keep the current image. Recommended size: 800x800 pixels. Max file size: 5MB</p>
                        <div id="image-preview" class="mt-2 hidden">
                            <img id="preview" src="#" alt="Preview" class="h-40 object-cover rounded border">
                        </div>
                    </div>
                    
                    <div class="flex justify-end">
                        <a href="products.php" class="bg-gray-500 hover:bg-gray-600 text-white py-2 px-4 rounded-lg mr-2">
                            Cancel
                        </a>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg">
                            <i class="fas fa-save mr-1"></i> Update Product
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <!-- Mobile Sidebar Toggle -->
    <script>
        const sidebarButton = document.querySelector('.md\\:hidden');
        const sidebar = document.querySelector('.bg-gray-800');
        
        sidebarButton.addEventListener('click', () => {
            sidebar.classList.toggle('hidden');
        });
        
        // Image preview
        const imageInput = document.getElementById('image');
        const imagePreview = document.getElementById('image-preview');
        const preview = document.getElementById('preview');
        
        imageInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    imagePreview.classList.remove('hidden');
                }
                reader.readAsDataURL(file);
            } else {
                imagePreview.classList.add('hidden');
            }
        });
    </script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 