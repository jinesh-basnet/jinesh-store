<?php
session_start();
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check POST data from payment.php
if (isset($_POST['amount']) && isset($_POST['order_id']) && isset($_POST['mobile']) && isset($_POST['mpin'])) {
    $amount = floatval($_POST['amount']);
    $order_id = $_POST['order_id'];
    $mobile = $_POST['mobile'];
    $mpin = $_POST['mpin'];

    // Basic validation
    if ($amount <= 0 || strlen($mobile) != 10 || strlen($mpin) != 4) {
        $_SESSION['cart_message'] = "Invalid payment details!";
        header("Location: cart.php");
        exit();
    }

    // 1. Get cart items
    $cartQuery = "SELECT * FROM cart WHERE user_id = ?";
    $stmt = $conn->prepare($cartQuery);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        $_SESSION['cart_message'] = "Your cart is empty!";
        header("Location: cart.php");
        exit();
    }

    // 2. Insert into orders table
    $payment_method = 'esewa';
    $payment_status = 'completed';
    $shipping_address = 'User Address'; // Replace with your actual logic
    $contact_phone = $mobile;

    $stmt1 = $conn->prepare("INSERT INTO orders (user_id, total_amount, payment_method, payment_status, transaction_id, shipping_address, contact_phone) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt1->bind_param("idsssss", $user_id, $amount, $payment_method, $payment_status, $order_id, $shipping_address, $contact_phone);
    $stmt1->execute();
    $inserted_order_id = $stmt1->insert_id;

    // 3. Insert order items
    while ($row = $result->fetch_assoc()) {
        $product_id = $row['product_id'];
        $quantity = $row['quantity'];

        // Get product price
        $priceQuery = $conn->prepare("SELECT price FROM products WHERE id = ?");
        $priceQuery->bind_param("i", $product_id);
        $priceQuery->execute();
        $priceResult = $priceQuery->get_result();
        $priceRow = $priceResult->fetch_assoc();
        $total_price = $priceRow['price'] * $quantity;

        $stmt2 = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt2->bind_param("iiid", $inserted_order_id, $product_id, $quantity, $total_price);
        $stmt2->execute();
    }

    // 4. Clear the cart
    $clearQuery = "DELETE FROM cart WHERE user_id = ?";
    $stmt3 = $conn->prepare($clearQuery);
    $stmt3->bind_param("i", $user_id);
    $stmt3->execute();

    $_SESSION['cart_message'] = "Payment successful! Your cart has been cleared.";
    header("Location: checkout.php");
    exit();

} else {
    $_SESSION['cart_message'] = "Invalid payment response!";
    header("Location: cart.php");
    exit();
}
?>
w