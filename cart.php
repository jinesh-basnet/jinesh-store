<?php
require_once 'includes/db.php';
session_start();

// Initialize cart total
$cart_total = 0;

// Fetch user's cart items if logged in
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Process cart actions
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Update quantity
        if (isset($_POST['update'])) {
            foreach ($_POST['quantity'] as $cart_id => $quantity) {
                $cart_id = mysqli_real_escape_string($conn, $cart_id);
                $quantity = (int)$quantity;
                if ($quantity > 0) {
                    $update_query = "UPDATE cart SET quantity = '$quantity', updated_at = CURRENT_TIMESTAMP WHERE id = '$cart_id' AND user_id = '$user_id'";
                    mysqli_query($conn, $update_query);
                }
            }
            $_SESSION['cart_message'] = "Cart updated successfully!";
        }
        
        // Remove item
        if (isset($_POST['remove'])) {
            $cart_id = mysqli_real_escape_string($conn, $_POST['remove']);
            $delete_query = "DELETE FROM cart WHERE id = '$cart_id' AND user_id = '$user_id'";
            mysqli_query($conn, $delete_query);
            $_SESSION['cart_message'] = "Item removed from cart!";
        }
        
        // Clear cart
        if (isset($_POST['clear'])) {
            $clear_query = "DELETE FROM cart WHERE user_id = '$user_id'";
            mysqli_query($conn, $clear_query);
            $_SESSION['cart_message'] = "Cart cleared successfully!";
        }
        
        // Refresh the page to show updated cart
        header("Location: cart.php");
        exit();
    }
    
    // Fetch cart items
    $cart_query = "SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.image_url, p.stock_quantity 
                   FROM cart c 
                   JOIN products p ON c.product_id = p.id 
                   WHERE c.user_id = '$user_id'";
    $cart_result = mysqli_query($conn, $cart_query);
    
    // Calculate cart total
    if (mysqli_num_rows($cart_result) > 0) {
        while ($item = mysqli_fetch_assoc($cart_result)) {
            $cart_total += $item['price'] * $item['quantity'];
        }
        
        // Reset pointer to beginning
        mysqli_data_seek($cart_result, 0);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Jinesh Groceries</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<style>
/* Custom styles for enhanced UI */
.hero-gradient {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.product-card {
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

.product-image {
    transition: transform 0.3s ease;
}

.product-card:hover .product-image {
    transform: scale(1.05);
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

.btn-danger {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    transition: all 0.3s ease;
}

.btn-danger:hover {
    background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
    transform: translateY(-2px);
}

.search-input:focus {
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.cart-item {
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.cart-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}
</style>

<body class="bg-gray-50 text-gray-800 antialiased font-sans">

    <!-- Navigation Bar -->
    <header class="sticky top-0 z-50 bg-white shadow-lg border-b border-gray-200">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-purple-600">
                    Jinesh <span>Groceries</span>
                </a>
                
                <nav class="flex items-center space-x-4 text-sm">
                    <a href="index.php" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Home">
                        <i class="fas fa-home text-lg"></i> <span class="text-xs hidden sm:inline">Home</span>
                    </a>
                    <a href="profile.php" class="hover:text-blue-600 flex flex-col items-center transition-colors duration-200" title="Profile">
                        <i class="fas fa-user text-lg"></i> <span class="text-xs hidden sm:inline">Profile</span>
                    </a>
                    <a href="cart.php" class="text-blue-600 flex flex-col items-center relative transition-colors duration-200" title="Cart">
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
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-800 mb-4">Shopping Cart</h1>
            <div class="w-24 h-1 bg-gradient-to-r from-blue-600 to-purple-600 mx-auto rounded-full"></div>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['cart_message'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                <i class="fas fa-check-circle mr-2 text-green-500"></i>
                <span class="font-medium"><?php 
                echo $_SESSION['cart_message']; 
                unset($_SESSION['cart_message']); 
                ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['user_id']) && mysqli_num_rows($cart_result) > 0): ?>
            <form action="cart.php" method="post">
                <div class="bg-white rounded-2xl shadow-lg overflow-hidden mb-6">
                    <!-- Cart Items -->
                    <div class="divide-y divide-gray-100">
                        <?php while ($item = mysqli_fetch_assoc($cart_result)): ?>
                            <div class="cart-item p-6 hover:bg-gray-50 transition-colors">
                                <div class="flex items-center space-x-4">
                                    <!-- Product Image -->
                                    <div class="flex-shrink-0">
                                        <img src="<?php echo $item['image_url']; ?>" 
                                             alt="<?php echo $item['name']; ?>" 
                                             class="w-20 h-20 object-cover rounded-lg product-image">
                                    </div>
                                    
                                    <!-- Product Details -->
                                    <div class="flex-1 min-w-0">
                                        <h3 class="text-lg font-semibold text-gray-800 mb-1"><?php echo $item['name']; ?></h3>
                                        <p class="text-sm text-gray-500 mb-2">
                                            <?php if ($item['stock_quantity'] > 0): ?>
                                                <span class="text-green-600">✓ In Stock (<?php echo $item['stock_quantity']; ?> available)</span>
                                            <?php else: ?>
                                                <span class="text-red-600">⚠ Out of Stock</span>
                                            <?php endif; ?>
                                        </p>
                                        <p class="text-lg font-semibold text-blue-600">₹<?php echo number_format($item['price'], 2); ?></p>
                                    </div>
                                    
                                    <!-- Quantity Controls -->
                                    <div class="flex items-center space-x-3">
                                        <div class="flex items-center">
                                            <label for="quantity_<?php echo $item['id']; ?>" class="sr-only">Quantity</label>
                                            <input type="number" 
                                                   name="quantity[<?php echo $item['id']; ?>]" 
                                                   id="quantity_<?php echo $item['id']; ?>" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" 
                                                   max="<?php echo $item['stock_quantity']; ?>"
                                                   class="w-16 px-3 py-2 border border-gray-300 rounded-lg text-center focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                        </div>
                                        
                                        <!-- Remove Button -->
                                        <button type="submit" 
                                                name="remove" 
                                                value="<?php echo $item['id']; ?>"
                                                class="text-red-600 hover:text-red-800 transition-colors"
                                                onclick="return confirm('Are you sure you want to remove this item?')">
                                            <i class="fas fa-trash text-lg"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <!-- Cart Actions -->
                    <div class="bg-gray-50 p-6">
                        <div class="flex flex-col sm:flex-row justify-between items-center space-y-4 sm:space-y-0 sm:space-x-4">
                            <div class="flex space-x-3">
                                <button type="submit" name="update" class="btn-primary px-6 py-3 text-white font-semibold rounded-lg">
                                    <i class="fas fa-sync-alt mr-2"></i> Update Cart
                                </button>
                                <button type="submit" 
                                        name="clear" 
                                        class="btn-danger px-6 py-3 text-white font-semibold rounded-lg"
                                        onclick="return confirm('Are you sure you want to clear your cart?')">
                                    <i class="fas fa-trash mr-2"></i> Clear Cart
                                </button>
                            </div>
                            
                            <div class="text-right">
                                <p class="text-2xl font-bold text-gray-800">Total: ₹<?php echo number_format($cart_total, 2); ?></p>
                                <p class="text-sm text-gray-500">Free shipping on all orders</p>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            
            <!-- Checkout Section -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <div class="text-center">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Ready to Checkout?</h2>
                    <p class="text-gray-600 mb-6">Complete your purchase and get your groceries delivered to your doorstep.</p>
                    <a href="checkout.php" class="btn-primary inline-block px-8 py-3 text-white font-semibold rounded-lg">
                        <i class="fas fa-credit-card mr-2"></i> Proceed to Checkout
                    </a>
                </div>
            </div>
            
        <?php else: ?>
            <!-- Empty Cart State -->
            <div class="text-center py-16">
                <div class="max-w-md mx-auto">
                    <div class="w-32 h-32 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-shopping-cart text-4xl text-gray-400"></i>
                    </div>
                    <h3 class="text-2xl font-semibold text-gray-700 mb-4">Your cart is empty</h3>
                    <p class="text-gray-500 mb-8">Looks like you haven't added any products to your cart yet. Start shopping to fill it up!</p>
                    <a href="index.php" class="btn-primary inline-block px-8 py-3 text-white font-semibold rounded-lg">
                        <i class="fas fa-shopping-bag mr-2"></i> Start Shopping
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Continue Shopping Section -->
        <?php if (isset($_SESSION['user_id']) && mysqli_num_rows($cart_result) > 0): ?>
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
            // Auto-hide success messages after 5 seconds
            const messages = document.querySelectorAll('.bg-green-100');
            messages.forEach(message => {
                setTimeout(() => {
                    message.style.transition = 'opacity 0.5s ease';
                    message.style.opacity = '0';
                    setTimeout(() => message.remove(), 500);
                }, 5000);
            });
            
            // Quantity input validation
            const quantityInputs = document.querySelectorAll('input[type="number"]');
            quantityInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const value = parseInt(this.value);
                    const max = parseInt(this.getAttribute('max'));
                    const min = parseInt(this.getAttribute('min'));
                    
                    if (value < min) this.value = min;
                    if (value > max) this.value = max;
                });
            });
        });
    </script>

</body>
</html>