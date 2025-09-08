<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    redirect('index.php');
}

$error = '';

// Process login form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    
    if (empty($username) || empty($password)) {
        $error = "Username/Email and password are required.";
    } else {
        $query = "SELECT * FROM users WHERE username = '$username' OR email = '$username'";
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                
                if (isset($_POST['remember'])) {
                    // Set a long-lived cookie for 'remember me' functionality
                    $cookie_name = "kc_store_remember_me";
                    $cookie_value = base64_encode($user['id'] . "::" . hash('sha256', $user['username'] . $user['password']));
                    setcookie($cookie_name, $cookie_value, time() + (86400 * 30), "/");
                }

                if ($user['role'] == 'admin') {
                    redirect('admin/dashboard.php');
                } else {
                    $redirect_url = isset($_SESSION['redirect_url']) ? $_SESSION['redirect_url'] : 'index.php';
                    unset($_SESSION['redirect_url']);
                    redirect($redirect_url);
                }
            } else {
                $error = "Invalid username/email or password.";
            }
        } else {
            $error = "Invalid username/email or password.";
        }
    }
}

// Include the header
require_once 'includes/header.php';
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
    
    body {
        font-family: 'Inter', sans-serif;
    }
    
    .gentle-bg {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        min-height: 100vh;
    }
    
    .card-shadow {
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        transition: box-shadow 0.3s ease;
    }
    
    .card-shadow:hover {
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
    }
    
    .input-field {
        transition: all 0.2s ease;
        border: 2px solid #e2e8f0;
    }
    
    .input-field:focus {
        outline: none;
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        transition: all 0.2s ease;
    }
    
    .btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 8px 20px rgba(99, 102, 241, 0.3);
    }
    
    .fade-in {
        animation: fadeIn 0.5s ease-out;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<body class="gentle-bg text-gray-700 antialiased font-sans">

    <!-- Clean Navigation Bar -->
    <header class="bg-white border-b border-gray-100 sticky top-0 z-50"> 
        <div class="container mx-auto px-6">
            <div class="flex justify-between items-center py-4">
                <a href="<?php echo url('index.php'); ?>" class="text-2xl font-bold text-gray-800">
                    Jinesh <span class="text-indigo-600">Groceries</span>
                </a>
                <nav class="flex items-center space-x-4">
                    <a href="<?php echo url('index.php'); ?>" class="text-gray-600 hover:text-indigo-600 font-medium transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Store
                    </a>
                    <a href="<?php echo url('register.php'); ?>" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-medium hover:bg-indigo-700 transition-colors">
                        Register
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Simple Login Form Section -->
    <main class="flex-grow flex items-center justify-center py-12 px-4">
        <div class="w-full max-w-md fade-in">
            <div class="bg-white rounded-xl card-shadow overflow-hidden">
                <!-- Gentle Header -->
                <div class="bg-gradient-to-r from-indigo-500 to-purple-600 p-6 text-center">
                    <div class="w-12 h-12 mx-auto mb-3 bg-white/20 rounded-full flex items-center justify-center">
                        <i class="fas fa-sign-in-alt text-white"></i>
                    </div>
                    <h1 class="text-xl font-semibold text-white">Welcome Back</h1>
                    <p class="text-white/90 text-sm mt-1">Sign in to your account</p>
                </div>
                
                <div class="p-6">
                    <?php if (!empty($error)): ?>
                        <div class="bg-red-50 border border-red-200 text-red-700 p-3 mb-4 rounded-lg flex items-center" role="alert">
                            <i class="fas fa-exclamation-triangle mr-2 text-red-500"></i>
                            <span class="text-sm"><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?php echo url('login.php'); ?>" method="post" class="space-y-4">
                        <div>
                            <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Username or Email</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-user text-gray-400"></i>
                                </div>
                                <input type="text" name="username" id="username" class="input-field w-full pl-10 pr-4 py-3 border rounded-lg" 
                                       placeholder="Enter username or email" required
                                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-lock text-gray-400"></i>
                                </div>
                                <input type="password" name="password" id="password" class="input-field w-full pl-10 pr-4 py-3 border rounded-lg" 
                                       placeholder="Enter password" required>
                            </div>
                        </div>
                        
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center">
                                <input type="checkbox" name="remember" id="remember" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                                <label for="remember" class="ml-2 text-gray-600">Remember me</label>
                            </div>
                            <a href="#" class="text-indigo-600 hover:text-indigo-800 hover:underline">Forgot password?</a>
                        </div>
                        
                        <div class="pt-2">
                            <button type="submit" class="w-full btn-primary text-white py-3 px-4 rounded-lg font-medium">
                                Sign In
                            </button>
                        </div>
                    </form>
                    
                    <div class="mt-6">
                        <div class="relative">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-gray-200"></div>
                            </div>
                            <div class="relative flex justify-center text-sm">
                                <span class="px-3 bg-white text-gray-500">New to General Online Groceries?</span>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <a href="<?php echo url('register.php'); ?>" class="block w-full text-center bg-gray-50 border border-gray-200 rounded-lg py-2.5 px-4 font-medium text-gray-700 hover:bg-gray-100 hover:border-gray-300 transition-colors">
                                Create Account
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Simple Footer -->
    <footer class="bg-white border-t border-gray-100 py-6 text-sm text-gray-600">
        <div class="container mx-auto px-4 text-center">
            <p class="font-medium">© <?php echo date('Y'); ?> General Online Groceries. All rights reserved.</p>
            <p class="mt-1 text-gray-500">Your trusted grocery store</p>
            <div class="flex justify-center space-x-4 mt-3">
                <a href="#" class="text-gray-400 hover:text-indigo-600 transition-colors">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="#" class="text-gray-400 hover:text-indigo-600 transition-colors">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" class="text-gray-400 hover:text-indigo-600 transition-colors">
                    <i class="fab fa-instagram"></i>
                </a>
            </div>
        </div>
    </footer>
    
    <script>
        // Simple password toggle
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('password-toggle');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        // Simple loading state
        document.querySelector('form').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Signing In...';
            submitBtn.disabled = true;
        });
    </script>
    
<?php require_once 'includes/footer.php'; ?>