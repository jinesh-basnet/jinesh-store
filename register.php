<?php
require_once 'includes/db.php';
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

// Store submitted values to repopulate form
$form_data = [
    'username' => '',
    'email' => '',
    'full_name' => '',
    'address' => '',
    'phone' => ''
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and store submitted data
    $form_data['username'] = isset($_POST['username']) ? trim($_POST['username']) : '';
    $form_data['email'] = isset($_POST['email']) ? trim($_POST['email']) : '';
    $form_data['full_name'] = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $form_data['address'] = isset($_POST['address']) ? trim($_POST['address']) : '';
    $form_data['phone'] = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    
    $username = mysqli_real_escape_string($conn, $form_data['username']);
    $email = mysqli_real_escape_string($conn, $form_data['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password']);
    $full_name = mysqli_real_escape_string($conn, $form_data['full_name']);
    $address = mysqli_real_escape_string($conn, $form_data['address']);
    $phone = mysqli_real_escape_string($conn, $form_data['phone']);

    if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($full_name) || empty($address) || empty($phone)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!preg_match('/^[a-zA-Z][a-zA-Z0-9._%+-]*@gmail\.com$/', $email)) {
        $error = "Email must start with a letter, contain at least one number, and end with @gmail.com.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
        $error = "Username must be 3-20 characters long and can only contain letters, numbers, and underscores.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = "Password must contain both letters and numbers.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Phone number must be exactly 10 digits.";
    } elseif (!preg_match('/^[a-zA-Z\s]{3,}$/', $full_name) || preg_match_all('/[a-zA-Z]/', $full_name) < 3) {
        $error = "Full name must have at least 3 alphabet letters.";
    } else {
        $check_query = "SELECT id, username, email FROM users WHERE username = '$username' OR email = '$email' LIMIT 1";
        $result = mysqli_query($conn, $check_query);
        if ($result === false) {
            $error = "Registration failed due to a server error. Please try again later. Error: " . mysqli_error($conn);
        } else {
        
        if (mysqli_num_rows($result) > 0) {
            $existing_user = mysqli_fetch_assoc($result);
            if (strtolower($existing_user['username']) === strtolower($username)) {
                 $error = "Username already exists. Please choose a different one.";
            } elseif (strtolower($existing_user['email']) === strtolower($email)) {
                 $error = "Email address is already registered. Please use a different one or login.";
            } else {
                 $error = "Username or email already exists.";
            }
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_query = "INSERT INTO users (username, email, password, full_name, address, phone, role) 
                            VALUES ('$username', '$email', '$hashed_password', '$full_name', '$address', '$phone', 'user')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success = "Registration successful! You can now login.";
                // Clear form data on success
                $form_data = array_fill_keys(array_keys($form_data), ''); 
            } else {
                $error = "Registration failed due to a server error. Please try again later. Error: " . mysqli_error($conn);
            }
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
    <title>Create Account - Jinesh Groceries</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<style>
    body {
        font-family: 'Inter', sans-serif;
        overflow-x: hidden;
    }
    
    .animated-bg {
        background: linear-gradient(-45deg, #f8fafc, #e0f2fe, #f0fdf4, #ffedd5);
        background-size: 400% 400%;
        animation: gradientShift 15s ease infinite;
        min-height: 100vh;
    }
    
    @keyframes gradientShift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }
    
    .card-shadow {
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
        transition: all 0.4s ease;
        border: 1px solid rgba(255, 255, 255, 0.5);
        backdrop-filter: blur(10px);
        background: rgba(255, 255, 255, 0.9);
    }
    
    .card-shadow:hover {
        box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.2);
        transform: translateY(-5px);
    }
    
    .input-field {
        transition: all 0.3s ease;
        border: 2px solid #e2e8f0;
        background: rgba(255, 255, 255, 0.8);
    }
    
    .input-field:focus {
        outline: none;
        border-color: #4ade80;
        box-shadow: 0 0 0 4px rgba(74, 222, 128, 0.15);
        background: white;
        transform: scale(1.02);
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #4ade80 0%, #3b82f6 100%);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .btn-primary::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: 0.5s;
    }
    
    .btn-primary:hover::before {
        left: 100%;
    }
    
    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 25px rgba(74, 222, 128, 0.3);
    }
    
    .fade-in {
        animation: fadeIn 0.8s ease-out;
    }
    
    .slide-in {
        animation: slideIn 0.8s ease-out;
    }
    
    .bounce-in {
        animation: bounceIn 0.8s ease-out;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    @keyframes slideIn {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes bounceIn {
        0% { opacity: 0; transform: scale(0.8); }
        50% { opacity: 1; transform: scale(1.05); }
        100% { opacity: 1; transform: scale(1); }
    }
    
    .floating {
        animation: floating 6s ease-in-out infinite;
    }
    
    @keyframes floating {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-15px); }
        100% { transform: translateY(0px); }
    }
    
    .pulse {
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(74, 222, 128, 0.4); }
        70% { box-shadow: 0 0 0 15px rgba(74, 222, 128, 0); }
        100% { box-shadow: 0 0 0 0 rgba(74, 222, 128, 0); }
    }
    
    .icon-float {
        animation: iconFloat 4s ease-in-out infinite;
    }
    
    @keyframes iconFloat {
        0%, 100% { transform: translateY(0) rotate(0deg); }
        33% { transform: translateY(-8px) rotate(3deg); }
        66% { transform: translateY(-4px) rotate(-3deg); }
    }
    
    .success-checkmark {
        width: 80px;
        height: 80px;
        margin: 0 auto;
        position: relative;
    }
    
    .success-checkmark .check-icon {
        width: 80px;
        height: 80px;
        position: relative;
        border-radius: 50%;
        box-sizing: content-box;
        border: 4px solid #4ade80;
        background-color: #fff;
        animation: fill .4s ease-in-out .4s forwards, scale .3s ease-in-out .9s both;
    }
    
    .success-checkmark .check-icon::before {
        top: 3px;
        left: -2px;
        transform: rotate(45deg);
        transform-origin: 100% 50%;
        border-radius: 100px 0 0 100px;
        animation: rotate-circle 4.25s ease-in;
    }
    
    .success-checkmark .check-icon::after {
        content: '';
        display: block;
        position: absolute;
        left: 22px;
        top: 38px;
        height: 25px;
        width: 12px;
        border: solid #4ade80;
        border-width: 0 4px 4px 0;
        transform: rotate(45deg);
        opacity: 0;
        animation: checkmark 0.4s ease-in-out 0.8s forwards;
    }
    
    @keyframes rotate-circle {
        0% { transform: rotate(-45deg); }
        5% { transform: rotate(-45deg); }
        12% { transform: rotate(-405deg); }
        100% { transform: rotate(-405deg); }
    }
    
    @keyframes checkmark {
        0% { opacity: 0; transform: scale(0) rotate(45deg); }
        100% { opacity: 1; transform: scale(1) rotate(45deg); }
    }
    
    .grocery-icon {
        position: absolute;
        opacity: 0.1;
        z-index: 0;
    }
    
    .icon-1 {
        top: 10%;
        left: 5%;
        font-size: 3rem;
        color: #4ade80;
        animation: floating 8s ease-in-out infinite 1s;
    }
    
    .icon-2 {
        top: 15%;
        right: 5%;
        font-size: 2.5rem;
        color: #3b82f6;
        animation: floating 7s ease-in-out infinite 2s;
    }
    
    .icon-3 {
        bottom: 20%;
        left: 7%;
        font-size: 2.8rem;
        color: #f59e0b;
        animation: floating 9s ease-in-out infinite 3s;
    }
    
    .icon-4 {
        bottom: 15%;
        right: 8%;
        font-size: 3.2rem;
        color: #ef4444;
        animation: floating 10s ease-in-out infinite 4s;
    }
    
    .form-group {
        position: relative;
        z-index: 1;
    }
</style>

<body class="animated-bg text-gray-800 antialiased font-sans relative">

    <!-- Floating Grocery Icons -->
    <i class="fas fa-apple-alt grocery-icon icon-1"></i>
    <i class="fas fa-carrot grocery-icon icon-2"></i>
    <i class="fas fa-lemon grocery-icon icon-3"></i>
    <i class="fas fa-cheese grocery-icon icon-4"></i>

    <!-- Clean Navigation Bar -->
    <header class="bg-white/80 backdrop-blur-md border-b border-gray-100 sticky top-0 z-50 slide-in">
        <div class="container mx-auto px-6">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-shopping-basket text-emerald-500 mr-2"></i>
                    Jinesh <span class="text-emerald-500">Groceries</span>
                </a>
                <nav class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-600 hover:text-emerald-600 font-medium transition-colors duration-300 flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Store
                    </a>
                    <a href="login.php" class="px-4 py-2 bg-emerald-500 text-white rounded-lg text-sm font-medium hover:bg-emerald-600 transition-colors duration-300 shadow-md hover:shadow-lg">
                        Login
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Registration Form Section -->
    <main class="flex-grow flex items-center justify-center py-12 px-4">
        <div class="w-full max-w-2xl bounce-in">
            <div class="bg-white/90 backdrop-blur-lg rounded-2xl card-shadow overflow-hidden">
                <!-- Gentle Header -->
                <div class="bg-gradient-to-r from-emerald-500 to-blue-500 p-8 text-center relative overflow-hidden">
                    <div class="absolute inset-0 bg-white/10"></div>
                    <div class="relative z-10">
                        <div class="w-16 h-16 mx-auto mb-4 bg-white/20 rounded-full flex items-center justify-center pulse">
                            <i class="fas fa-user-plus text-white text-2xl icon-float"></i>
                        </div>
                        <h1 class="text-2xl font-bold text-white">Join Jinesh Groceries</h1>
                        <p class="text-white/90 text-sm mt-2">Create your account to start shopping for fresh groceries</p>
                    </div>
                </div>
                
                <div class="p-8 relative">
                    <?php if (!empty($error)): ?>
                        <div class="bg-red-50 border border-red-200 text-red-700 p-4 mb-6 rounded-lg flex items-center slide-in" role="alert">
                            <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                            <span class="text-sm"><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    <?php endif; ?>
                
                    <?php if (!empty($success)): ?>
                        <div class="bg-green-50 border border-green-200 text-green-700 p-6 mb-6 rounded-lg bounce-in" role="alert">
                            <div class="flex flex-col items-center text-center">
                                <div class="success-checkmark mb-4">
                                    <div class="check-icon"></div>
                                </div>
                                <h3 class="font-bold text-lg mb-2"><?php echo htmlspecialchars($success); ?></h3>
                                <a href="login.php" class="inline-flex items-center font-medium text-emerald-600 hover:text-emerald-800 hover:underline mt-3 transition-colors duration-300">
                                    Click here to Login <i class="fas fa-arrow-right ml-2 transition-transform duration-300 hover:translate-x-1"></i>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (empty($success)): // Only show form if not successful ?>
                    <form action="register.php" method="post" class="space-y-6 form-group">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="username" class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                    <i class="fas fa-user-circle text-emerald-500 mr-2"></i>
                                    Username <span class="text-red-500 ml-1">*</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-at text-gray-400"></i>
                                    </div>
                                    <input type="text" name="username" id="username" class="input-field w-full pl-10 pr-4 py-3.5 border rounded-xl" 
                                           placeholder="Choose a username (3-20 chars)" required
                                           pattern="[a-zA-Z0-9_]{3,20}"
                                           title="Username must be 3-20 characters and can only contain letters, numbers, and underscores"
                                           value="<?php echo htmlspecialchars($form_data['username']); ?>">
                                </div>
                                <p class="text-xs text-gray-500 mt-2 flex items-center">
                                    <i class="fas fa-info-circle mr-1 text-emerald-500"></i>
                                    3-20 characters, letters, numbers, and underscores only
                                </p>
                            </div>
                            
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                    <i class="fas fa-envelope text-emerald-500 mr-2"></i>
                                    Email Address <span class="text-red-500 ml-1">*</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-envelope text-gray-400"></i>
                                    </div>
                                    <input type="email" name="email" id="email" class="input-field w-full pl-10 pr-4 py-3.5 border rounded-xl" 
                                           placeholder="you@gmail.com" required
                                           pattern="[a-zA-Z][a-zA-Z0-9._%+-]*@gmail\.com"
                                           title="Email must start with a letter, contain at least one number, and end with @gmail.com"
                                           value="<?php echo htmlspecialchars($form_data['email']); ?>">
                                </div>
                                <p class="text-xs text-gray-500 mt-2 flex items-center">
                                    <i class="fas fa-info-circle mr-1 text-emerald-500"></i>
                                    Must start with a letter, contain a number, and be @gmail.com
                                </p>
                            </div>
                        </div>
                        
                        <div>
                            <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-signature text-emerald-500 mr-2"></i>
                                Full Name <span class="text-red-500 ml-1">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-user text-gray-400"></i>
                                </div>
                                <input type="text" name="full_name" id="full_name" class="input-field w-full pl-10 pr-4 py-3.5 border rounded-xl" 
                                       placeholder="Enter your full name (min 3 letters)" required
                                       pattern="[a-zA-Z\s]{3,}"
                                       title="Full name must have at least 3 alphabet letters"
                                       value="<?php echo htmlspecialchars($form_data['full_name']); ?>">
                            </div>
                            <p class="text-xs text-gray-500 mt-2 flex items-center">
                                <i class="fas fa-info-circle mr-1 text-emerald-500"></i>
                                Must contain at least 3 alphabet letters
                            </p>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                    <i class="fas fa-lock text-emerald-500 mr-2"></i>
                                    Password <span class="text-red-500 ml-1">*</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-key text-gray-400"></i>
                                    </div>
                                    <input type="password" name="password" id="password" class="input-field w-full pl-10 pr-4 py-3.5 border rounded-xl" 
                                           placeholder="Min. 8 characters" required>
                                </div>
                                <p class="text-xs text-gray-500 mt-2 flex items-center">
                                    <i class="fas fa-info-circle mr-1 text-emerald-500"></i>
                                    Min. 8 characters, with letters and numbers
                                </p>
                            </div>
                            
                            <div>
                                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                    <i class="fas fa-check-double text-emerald-500 mr-2"></i>
                                    Confirm Password <span class="text-red-500 ml-1">*</span>
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-redo text-gray-400"></i>
                                    </div>
                                    <input type="password" name="confirm_password" id="confirm_password" class="input-field w-full pl-10 pr-4 py-3.5 border rounded-xl" 
                                           placeholder="Re-enter password" required>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label for="address" class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-map-marker-alt text-emerald-500 mr-2"></i>
                                Shipping Address <span class="text-red-500 ml-1">*</span>
                            </label>
                            <textarea name="address" id="address" rows="3" class="input-field w-full px-4 py-3.5 border rounded-xl resize-none" 
                                      placeholder="Your street, city, postal code" required><?php echo htmlspecialchars($form_data['address']); ?></textarea>
                        </div>
                        
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-2 flex items-center">
                                <i class="fas fa-mobile-alt text-emerald-500 mr-2"></i>
                                Phone Number <span class="text-red-500 ml-1">*</span>
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-phone text-gray-400"></i>
                                </div>
                                <input type="tel" name="phone" id="phone" class="input-field w-full pl-10 pr-4 py-3.5 border rounded-xl" 
                                       placeholder="10 digits (e.g., 9800000000)" 
                                       pattern="[0-9]{10}"
                                       title="Phone number must be exactly 10 digits"
                                       required
                                       value="<?php echo htmlspecialchars($form_data['phone']); ?>">
                            </div>
                            <p class="text-xs text-gray-500 mt-2 flex items-center">
                                <i class="fas fa-info-circle mr-1 text-emerald-500"></i>
                                10 digits only, no spaces or dashes
                            </p>
                        </div>
                        
                        <div class="pt-4">
                            <button type="submit" class="w-full btn-primary text-white py-4 px-4 rounded-xl font-medium text-lg">
                                <i class="fas fa-user-plus mr-2"></i>
                                Create My Account
                            </button>
                        </div>
                    </form>
                    <?php endif; ?>
                    
                    <div class="mt-8">
                        <div class="relative">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-gray-200"></div>
                            </div>
                            <div class="relative flex justify-center text-sm">
                                <span class="px-3 bg-white text-gray-500">Already have an account?</span>
                            </div>
                        </div>
                        
                        <div class="mt-5">
                            <a href="login.php" class="block w-full text-center bg-white border border-emerald-200 rounded-xl py-3.5 px-4 font-medium text-emerald-700 hover:bg-emerald-50 hover:border-emerald-300 transition-all duration-300 transform hover:-translate-y-0.5 shadow-sm hover:shadow-md">
                                <i class="fas fa-sign-in-alt mr-2"></i>
                                Sign In Instead
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Simple Footer -->
    <footer class="bg-white/80 backdrop-blur-md border-t border-gray-100 py-8 text-sm text-gray-600 mt-12 slide-in">
        <div class="container mx-auto px-4 text-center">
            <p class="font-medium">© <?php echo date('Y'); ?> Jinesh Groceries. All rights reserved.</p>
            <p class="mt-1 text-gray-500">Your trusted grocery store for fresh products</p>
            <div class="flex justify-center space-x-5 mt-4">
                <a href="#" class="text-gray-400 hover:text-emerald-500 transition-colors duration-300 transform hover:-translate-y-1">
                    <i class="fab fa-facebook-f text-lg"></i>
                </a>
                <a href="#" class="text-gray-400 hover:text-emerald-500 transition-colors duration-300 transform hover:-translate-y-1">
                    <i class="fab fa-twitter text-lg"></i>
                </a>
                <a href="#" class="text-gray-400 hover:text-emerald-500 transition-colors duration-300 transform hover:-translate-y-1">
                    <i class="fab fa-instagram text-lg"></i>
                </a>
                <a href="#" class="text-gray-400 hover:text-emerald-500 transition-colors duration-300 transform hover:-translate-y-1">
                    <i class="fab fa-linkedin-in text-lg"></i>
                </a>
            </div>
        </div>
    </footer>
    
    <script>
        // Simple loading state
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating Account...';
            submitBtn.disabled = true;
        });
        
        // Password strength indicator
        document.getElementById('password')?.addEventListener('input', function() {
            const password = this.value;
            const strengthIndicator = document.getElementById('strength-indicator');
            
            if (password.length >= 8 && /[A-Za-z]/.test(password) && /[0-9]/.test(password)) {
                if (strengthIndicator) {
                    strengthIndicator.textContent = 'Strong password ✓';
                    strengthIndicator.className = 'text-xs text-green-600 mt-1';
                }
            }
        });

        // Password match validation
        document.getElementById('confirm_password')?.addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.style.borderColor = '#ef4444';
            } else {
                this.style.borderColor = '#e2e8f0';
            }
        });

        // Phone number formatting
        document.getElementById('phone')?.addEventListener('input', function(e) {
            // Remove any non-digit characters
            this.value = this.value.replace(/\D/g, '');
            
            // Limit to 10 digits
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });

        // Email validation to ensure it contains at least one number
        document.getElementById('email')?.addEventListener('input', function() {
            const email = this.value;
            const emailRegex = /^[a-zA-Z][a-zA-Z0-9._%+-]*@gmail\.com$/;
            
            if (email && emailRegex.test(email) && !/\d/.test(email)) {
                this.setCustomValidity('Email must contain at least one number');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Add subtle animations to form elements on page load
        document.addEventListener('DOMContentLoaded', function() {
            const formElements = document.querySelectorAll('.input-field');
            formElements.forEach((element, index) => {
                element.style.animationDelay = `${index * 0.1}s`;
                element.classList.add('slide-in');
            });
        });
    </script>
    
</body>
</html>