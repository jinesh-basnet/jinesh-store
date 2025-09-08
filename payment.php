<?php
session_start();
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Calculate total amount from cart
$cartQuery = "SELECT c.product_id, c.quantity, p.price 
              FROM cart c 
              JOIN products p ON c.product_id = p.id 
              WHERE c.user_id = ?";
$stmt = $conn->prepare($cartQuery);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$totalAmount = 0;
$cartItems = [];
while ($row = $result->fetch_assoc()) {
    $totalAmount += $row['price'] * $row['quantity'];
    $cartItems[] = $row;
}

if ($totalAmount <= 0) {
    die("Your cart is empty.");
}

// Generate a unique order id
$order_id = uniqid('ORD-');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>eSewa Payment Gateway</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
    body { font-family: "Inter", sans-serif; }
</style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">

<div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md border border-green-400">
    <div class="flex justify-center mb-6">
        <img src="https://placehold.co/120x40/4CAF50/ffffff?text=eSewa" alt="eSewa Logo" class="h-10 rounded-md">
    </div>

    <h1 class="text-2xl font-bold text-gray-800 mb-6 text-center">Complete your Payment</h1>

    <div class="mb-4">
        <label class="block text-gray-700 text-sm font-semibold mb-2">Amount to Pay (NPR)</label>
        <input type="text" value="<?= htmlspecialchars(number_format($totalAmount, 2)) ?>" readonly
               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500 text-lg font-bold text-center">
    </div>

    <form method="POST" action="process_payment.php" class="space-y-4">
        <input type="hidden" name="amount" value="<?= htmlspecialchars(number_format($totalAmount, 2)) ?>">
        <input type="hidden" name="order_id" value="<?= htmlspecialchars($order_id) ?>">

        <div>
            <label for="mobileNumber" class="block text-gray-700 text-sm font-semibold mb-2">eSewa Mobile No.</label>
            <input type="tel" name="mobile" id="mobileNumber" placeholder="98XXXXXXXX" pattern="[0-9]{10}" required
                   class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>

        <div>
            <label for="mpin" class="block text-gray-700 text-sm font-semibold mb-2">MPIN</label>
            <input type="password" name="mpin" id="mpin" maxlength="4" placeholder="****" required
                   class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>

        <button type="submit"
                class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-opacity-75 transition duration-300 ease-in-out transform hover:scale-105">
            Pay NPR <?= htmlspecialchars(number_format($totalAmount, 2)) ?>
        </button>
    </form>
</div>
</body>
</html>
