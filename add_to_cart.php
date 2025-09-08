<?php
require_once 'includes/db.php';
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    // Store the product_id and return URL in session to redirect back after login
    if (isset($_POST['product_id'])) {
        $_SESSION['pending_cart_add'] = $_POST['product_id'];
        $_SESSION['return_url'] = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
    }
    
    header("Location: login.php");
    exit();
}

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['product_id'])) {
    $user_id = $_SESSION['user_id'];
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    if (!is_numeric($_POST['product_id'])) {
        $_SESSION['cart_message'] = "Invalid product.";
        $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
        header("Location: $redirect");
        exit();
    }
    
    // Make sure quantity is at least 1
    if ($quantity < 1) {
        $quantity = 1;
    }
    // Upper bound to avoid absurd numbers
    if ($quantity > 1000) {
        $quantity = 1000;
    }
    
    // Check if product exists
    $product_query = "SELECT * FROM products WHERE id = '$product_id'";
    $product_result = mysqli_query($conn, $product_query);
    
    if (mysqli_num_rows($product_result) > 0) {
        $product = mysqli_fetch_assoc($product_result);
        
        // Check if product is already in the cart
        $cart_query = "SELECT * FROM cart WHERE user_id = '$user_id' AND product_id = '$product_id'";
        $cart_result = mysqli_query($conn, $cart_query);
        
        if (mysqli_num_rows($cart_result) > 0) {
            // Update quantity if product already in cart
            $cart_item = mysqli_fetch_assoc($cart_result);
            $new_quantity = $cart_item['quantity'] + $quantity;
            
            // Make sure quantity doesn't exceed stock
            if ($new_quantity > $product['stock_quantity']) {
                $new_quantity = $product['stock_quantity'];
            }
            
            $update_query = "UPDATE cart SET quantity = '$new_quantity', updated_at = CURRENT_TIMESTAMP 
                             WHERE user_id = '$user_id' AND product_id = '$product_id'";
            mysqli_query($conn, $update_query);
        } else {
            // Add new item to cart
            // Make sure quantity doesn't exceed stock
            if ($quantity > $product['stock_quantity']) {
                $quantity = $product['stock_quantity'];
            }
            if ($product['stock_quantity'] <= 0) {
                $_SESSION['cart_message'] = "Product is out of stock.";
                $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
                header("Location: $redirect");
                exit();
            }
            
            $insert_query = "INSERT INTO cart (user_id, product_id, quantity) 
                             VALUES ('$user_id', '$product_id', '$quantity')";
            mysqli_query($conn, $insert_query);
        }
        
        // Set success message
        $_SESSION['cart_message'] = "Product added to cart successfully!";
    } else {
        // Error message if product doesn't exist
        $_SESSION['cart_message'] = "Error: Product not found.";
    }
    
    // Redirect back to the page where the request came from
    $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
    header("Location: $redirect");
    exit();
} else {
    // Redirect to home page if accessed directly
    header("Location: index.php");
    exit();
}
?> 