<?php
require_once 'includes/db.php';
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$cart_total = 0;
$success = '';

// Fetch user info
$user_query = "SELECT * FROM users WHERE id = '$user_id'";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Fetch cart items
$cart_query = "SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.image_url, p.stock_quantity 
               FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = '$user_id'";
$cart_result = mysqli_query($conn, $cart_query);

// Check if cart is empty
if (mysqli_num_rows($cart_result) == 0) {
    header("Location: cart.php");
    exit();
}

// Calculate cart total and store items for later
$cart_items = [];
while ($item = mysqli_fetch_assoc($cart_result)) {
    $cart_total += $item['price'] * $item['quantity'];
    $cart_items[] = $item;
}

// Process checkout form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['payment_method'])) {
        $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
        $shipping_address = mysqli_real_escape_string($conn, $_POST['shipping_address']);
        $contact_phone = mysqli_real_escape_string($conn, $_POST['contact_phone']);
        
        // Validate form data
        if (empty($shipping_address) || empty($contact_phone)) {
            $error = "Shipping address and contact phone are required.";
        } elseif (!in_array($payment_method, ['cash','esewa'], true)) {
            $error = "Invalid payment method.";
        } elseif (!preg_match('/^[0-9]{7,15}$/', $contact_phone)) {
            $error = "Contact phone must be 7-15 digits.";
        } else {
            // Ensure all cart items still have sufficient stock at checkout time
            foreach ($cart_items as $ci) {
                if ((int)$ci['stock_quantity'] < (int)$ci['quantity']) {
                    $error = "Insufficient stock for product: " . htmlspecialchars($ci['name']);
                    break;
                }
            }
        }

        if (empty($error)) {
            // Create transaction uuid
            $transaction_uuid = date('Ymd-His') . '-' . rand(1000, 9999);
            
            // Insert order into database
            $insert_order_query = "INSERT INTO orders (user_id, total_amount, payment_method, payment_status, 
                                   transaction_id, shipping_address, contact_phone) 
                                   VALUES ('$user_id', '$cart_total', '$payment_method', 'pending', 
                                   '$transaction_uuid', '$shipping_address', '$contact_phone')";
            
            if (mysqli_query($conn, $insert_order_query)) {
                $order_id = mysqli_insert_id($conn);
                
                // Insert order items
                foreach ($cart_items as $item) {
                    $product_id = $item['product_id'];
                    $quantity = $item['quantity'];
                    $price = $item['price'];
                    
                    $insert_item_query = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                                         VALUES ('$order_id', '$product_id', '$quantity', '$price')";
                    mysqli_query($conn, $insert_item_query);
                }
                
                // Clear user's cart
                $clear_cart_query = "DELETE FROM cart WHERE user_id = '$user_id'";
                mysqli_query($conn, $clear_cart_query);
                
                // Handle payment method
                if ($payment_method == 'cash') {
                    // Cash on delivery - redirect to order confirmation
                    $_SESSION['order_message'] = "Order placed successfully! Your order ID is #$order_id.";
                    header("Location: order_confirmation.php?order_id=$order_id");
                    exit();
                } else if ($payment_method == 'esewa') {
                    // Esewa payment - prepare signature and form data
                    $_SESSION['esewa_order_id'] = $order_id;
                    
                    // Calculate tax amount (for example, 10% of total)
                    $tax_amount = round($cart_total * 0.1, 2);
                    $amount = round($cart_total - $tax_amount, 2);
                    $total_amount = $cart_total;
                    
                    // Store parameters in session for callback processing
                    $_SESSION['esewa_params'] = [
                        'order_id' => $order_id,
                        'transaction_uuid' => $transaction_uuid,
                        'amount' => $amount,
                        'tax_amount' => $tax_amount,
                        'total_amount' => $total_amount
                    ];
                    
                    // Generate HMAC signature
                    $string_to_hash = "total_amount=$total_amount,transaction_uuid=$transaction_uuid,product_code=" . ESEWA_MERCHANT_ID;
                    $signature = base64_encode(hash_hmac('sha256', $string_to_hash, ESEWA_SECRET_KEY, true));
                    
                    // Store data for form submission
                    $_SESSION['esewa_form_data'] = [
                        'merchant_id' => ESEWA_MERCHANT_ID,
                        'transaction_uuid' => $transaction_uuid,
                        'amount' => $amount,
                        'tax_amount' => $tax_amount,
                        'total_amount' => $total_amount,
                        'product_code' => ESEWA_MERCHANT_ID,
                        'signature' => $signature
                    ];
                    
                    // Redirect to eSewa payment
                    header("Location: https://esewa.com.np/epay/main");
                    exit();
                }
            } else {
                $error = "Error creating order: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Jinesh Groceries</title>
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

.input-field {
    transition: all 0.2s ease;
    border: 2px solid #e5e7eb;
}

.input-field:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.checkout-card {
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.checkout-card:hover {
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
                    Jinesh Online <span class="text-orange-500">Groceries</span>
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
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-800 mb-4">Checkout</h1>
            <div class="w-24 h-1 bg-gradient-to-r from-blue-600 to-purple-600 mx-auto rounded-full"></div>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                <i class="fas fa-exclamation-circle mr-2 text-red-500"></i>
                <span class="font-medium"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                <i class="fas fa-check-circle mr-2 text-green-500"></i>
                <span class="font-medium"><?php echo $success; ?></span>
            </div>
        <?php endif; ?>
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="checkout-card bg-white rounded-2xl shadow-lg p-6 mb-6 sticky top-24">
                    <h2 class="text-xl font-bold mb-4 text-gray-800">Order Summary</h2>
                    
                    <div class="max-h-64 overflow-y-auto mb-4">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="flex items-center mb-3 pb-3 border-b border-gray-100">
                                <img src="<?php echo $item['image_url']; ?>" alt="<?php echo $item['name']; ?>" class="w-12 h-12 object-cover rounded-lg">
                                <div class="ml-3 flex-grow">
                                    <p class="text-gray-800 font-medium"><?php echo $item['name']; ?></p>
                                    <div class="flex justify-between">
                                        <p class="text-gray-600 text-sm"><?php echo $item['quantity']; ?> x ₹<?php echo number_format($item['price'], 2); ?></p>
                                        <p class="text-gray-800 font-medium">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="border-t border-b border-gray-100 py-4 mb-4">
                        <div class="flex justify-between mb-2 text-gray-600">
                            <span>Subtotal</span>
                            <span>₹<?php echo number_format($cart_total, 2); ?></span>
                        </div>
                        <div class="flex justify-between mb-2 text-gray-600">
                            <span>Shipping</span>
                            <span class="text-green-600 font-medium">Free</span>
                        </div>
                    </div>
                    
                    <div class="flex justify-between mb-4">
                        <span class="text-lg font-bold text-gray-800">Total</span>
                        <span class="text-lg font-bold text-blue-600">₹<?php echo number_format($cart_total, 2); ?></span>
                    </div>
                    
                    <a href="cart.php" class="text-blue-600 hover:text-blue-800 font-medium transition-colors block text-center">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Cart
                    </a>
                </div>
            </div>
            
            <!-- Checkout Form -->
            <div class="lg:col-span-2">
                <div class="checkout-card bg-white rounded-2xl shadow-lg p-6">
                    <h2 class="text-xl font-bold mb-6 text-gray-800">Shipping Information</h2>
                    
                    <form action="checkout.php" method="post" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="full_name" class="block text-gray-700 mb-2 font-medium">Full Name</label>
                                <input type="text" name="full_name" id="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                       class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" required>
                            </div>
                            
                            <div>
                                <label for="email" class="block text-gray-700 mb-2 font-medium">Email</label>
                                <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" 
                                       class="w-full px-4 py-3 bg-gray-100 border border-gray-300 rounded-lg focus:outline-none" readonly>
                                <p class="text-xs text-gray-500 mt-1">Email cannot be changed</p>
                            </div>
                        </div>
                        
                        <div>
                            <label for="shipping_address" class="block text-gray-700 mb-2 font-medium">Shipping Address *</label>
                            <textarea name="shipping_address" id="shipping_address" rows="3" 
                                      class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" 
                                      placeholder="Enter your complete shipping address" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div>
                            <label for="contact_phone" class="block text-gray-700 mb-2 font-medium">Contact Phone *</label>
                            <input type="tel" name="contact_phone" id="contact_phone" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                   class="input-field w-full px-4 py-3 rounded-lg focus:outline-none" 
                                   placeholder="Enter your contact phone number" required>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 mb-3 font-medium">Payment Method *</label>
                            <div class="space-y-3">
                                <label class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                                    <input type="radio" name="payment_method" value="cash" class="mr-3 text-blue-600" checked>
                                    <div>
                                        <div class="font-medium text-gray-800">Cash on Delivery</div>
                                        <div class="text-sm text-gray-500">Pay when you receive your order</div>
                                    </div>
                                </label>
                                
                                <label class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                                    <input type="radio" name="payment_method" value="esewa" class="mr-3 text-blue-600">
                                    <div>
                                        <div class="font-medium text-gray-800">eSewa Payment</div>
                                        <div class="text-sm text-gray-500">Secure online payment</div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="pt-6 border-t border-gray-100">
                           <button type="button" 
                                    onclick="window.location.href='payment.php';"
                                    class="btn-primary w-full py-4 text-white font-semibold rounded-lg text-lg">
                                <i class="fas fa-credit-card mr-2"></i> Place Order
                            </button>

                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add some interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Payment method selection styling
            const paymentLabels = document.querySelectorAll('input[name="payment_method"]');
            paymentLabels.forEach(radio => {
                radio.addEventListener('change', function() {
                    // Remove active class from all labels
                    document.querySelectorAll('input[name="payment_method"]').forEach(r => {
                        r.closest('label').classList.remove('border-blue-500', 'bg-blue-50');
                        r.closest('label').classList.add('border-gray-200');
                    });
                    
                    // Add active class to selected label
                    if (this.checked) {
                        this.closest('label').classList.remove('border-gray-200');
                        this.closest('label').classList.add('border-blue-500', 'bg-blue-50');
                    }
                });
            });
            
            // Initialize first payment method as active
            const firstPayment = document.querySelector('input[name="payment_method"]:checked');
            if (firstPayment) {
                firstPayment.closest('label').classList.remove('border-gray-200');
                firstPayment.closest('label').classList.add('border-blue-500', 'bg-blue-50');
            }
        });
    </script>

</body>
</html> 