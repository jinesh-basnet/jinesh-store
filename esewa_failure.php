<?php
require_once 'includes/db.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['esewa_order_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = $_SESSION['esewa_order_id'];
$user_id = $_SESSION['user_id'];

// Update order status to failed
$update_query = "UPDATE orders SET payment_status = 'failed' WHERE id = '$order_id' AND user_id = '$user_id'";
mysqli_query($conn, $update_query);

// Set failure message
$_SESSION['order_message'] = "Payment was not successful. Your order status has been updated to payment failed.";

// Clean up session variables
unset($_SESSION['esewa_order_id']);
unset($_SESSION['esewa_params']);

// Redirect to order confirmation page
header("Location: order_confirmation.php?order_id=$order_id");
exit();
?> 