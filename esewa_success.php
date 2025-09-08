<?php
require_once 'includes/db.php';
require_once 'includes/config.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['esewa_order_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = $_SESSION['esewa_order_id'];
$user_id = $_SESSION['user_id'];

// Verify and process the eSewa response
if (isset($_GET['data'])) {
    // Decode base64 response
    $decodedData = base64_decode($_GET['data']);
    $responseData = json_decode($decodedData, true);
    
    if ($responseData && isset($responseData['status']) && $responseData['status'] === 'COMPLETE') {
        // Extract response data
        $transaction_code = isset($responseData['transaction_code']) ? $responseData['transaction_code'] : '';
        $status = $responseData['status'];
        $total_amount = isset($responseData['total_amount']) ? $responseData['total_amount'] : 0;
        $transaction_uuid = isset($responseData['transaction_uuid']) ? $responseData['transaction_uuid'] : '';
        $product_code = isset($responseData['product_code']) ? $responseData['product_code'] : '';
        
        // Verify if transaction_uuid matches what we have in our order database
        $verify_order_query = "SELECT * FROM orders WHERE id = '$order_id' AND user_id = '$user_id' AND transaction_id = '$transaction_uuid'";
        $verify_result = mysqli_query($conn, $verify_order_query);
        
        if (mysqli_num_rows($verify_result) > 0) {
            $order = mysqli_fetch_assoc($verify_result);
            
            // Verify signature if it exists
            if (isset($responseData['signature']) && isset($responseData['signed_field_names'])) {
                $signed_field_names = $responseData['signed_field_names'];
                $signature = $responseData['signature'];
                
                // Build the string to hash for verification
                $field_names = explode(',', $signed_field_names);
                $string_to_hash = '';
                
                foreach ($field_names as $field) {
                    if (isset($responseData[$field])) {
                        if (!empty($string_to_hash)) {
                            $string_to_hash .= ',';
                        }
                        $string_to_hash .= "$field=" . $responseData[$field];
                    }
                }
                
                // Generate HMAC signature
                $generated_signature = base64_encode(hash_hmac('sha256', $string_to_hash, ESEWA_SECRET_KEY, true));
                
                // Compare signatures
                if ($generated_signature === $signature) {
                    // Verified, update order status
                    $update_query = "UPDATE orders SET 
                                    payment_status = 'completed', 
                                    order_status = 'processing',
                                    transaction_id = CONCAT(transaction_id, ' | ', '$transaction_code')
                                    WHERE id = '$order_id'";
                    mysqli_query($conn, $update_query);
                    
                    // Set success message
                    $_SESSION['order_message'] = "Payment successful! Your order is now being processed.";
                } else {
                    // Invalid signature
                    $_SESSION['order_message'] = "Warning: Payment verification failed. Please contact support.";
                }
            } else {
                // No signature to verify, but transaction status is complete
                $update_query = "UPDATE orders SET 
                                payment_status = 'completed', 
                                order_status = 'processing',
                                transaction_id = CONCAT(transaction_id, ' | ', '$transaction_code')
                                WHERE id = '$order_id'";
                mysqli_query($conn, $update_query);
                
                // Set success message
                $_SESSION['order_message'] = "Payment successful! Your order is now being processed.";
            }
        } else {
            // Order not found or doesn't match
            $_SESSION['order_message'] = "Error: Order verification failed. Please contact support.";
        }
    } else {
        // Invalid or unsuccessful response
        $_SESSION['order_message'] = "Payment was not successful. Please try again or choose a different payment method.";
    }
} else {
    // No data received
    $_SESSION['order_message'] = "Error: No payment data received. Please contact support.";
}

// Clean up session variables
unset($_SESSION['esewa_order_id']);
unset($_SESSION['esewa_params']);

// Redirect to order confirmation page
header("Location: order_confirmation.php?order_id=$order_id");
exit();
?> 