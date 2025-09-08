<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
session_start();

// Fetch categories for the navbar
$categoryQuery = "SELECT * FROM categories";
$categoryResultGlobal = mysqli_query($conn, $categoryQuery); 

// Fetch products
$limit = 8; 
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          ORDER BY p.created_at DESC 
          LIMIT $limit";

$pageTitle = "Featured Products";

// Handle category filter
if (isset($_GET['category'])) {
    $category_id = mysqli_real_escape_string($conn, $_GET['category']);
    $query = "SELECT p.*, c.name as category_name 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE p.category_id = $category_id
              ORDER BY p.created_at DESC";
    // Fetch category name for the title
    $catNameQuery = "SELECT name FROM categories WHERE id = $category_id";
    $catNameResult = mysqli_query($conn, $catNameQuery);
    if ($catNameRow = mysqli_fetch_assoc($catNameResult)) {
        $pageTitle = htmlspecialchars($catNameRow['name']);
    } else {
        $pageTitle = "Products";
    }
}

// Handle search
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $query = "SELECT 
                p.*, 
                c.name as category_name,
                (
                  (CASE 
                     WHEN p.name LIKE '" . $search . "%' THEN 100
                     WHEN p.name LIKE '%" . $search . "%' THEN 80
                     ELSE 0
                   END)
                  +
                  (CASE 
                     WHEN p.description LIKE '%" . $search . "%' THEN 20
                     ELSE 0
                   END)
                ) AS relevance
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.id 
              WHERE p.name LIKE '%" . $search . "%' OR p.description LIKE '%" . $search . "%'
              ORDER BY relevance DESC, p.created_at DESC";
    $pageTitle = "Search Results for \"".htmlspecialchars($_GET['search'])."\"";
}

$result = mysqli_query($conn, $query);

// Include the header
require_once 'includes/header.php';
?>

<style>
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

.add-to-cart-btn {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    transition: all 0.3s ease;
}

.add-to-cart-btn:hover {
    background: linear-gradient(135deg, #f5576c 0%, #f093fb 100%);
    transform: translateY(-2px);
}

.category-link {
    transition: all 0.3s ease;
    border-bottom: 2px solid transparent;
}

.category-link:hover,
.category-link.active {
    border-bottom-color: #f093fb;
    color: #667eea;
}

.search-input:focus {
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}
</style>

<body class="bg-gray-50 text-gray-800 antialiased font-sans">

    <!-- Navigation Bar -->
    <header class="sticky top-0 z-50 bg-white shadow-lg border-b border-gray-200">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="<?php echo url('index.php'); ?>" class="text-3xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-purple-600">
                    Jinesh <span class="text-orange-500">Groceries</span>
                </a>
                
                <form action="<?php echo url('index.php'); ?>" method="GET" class="hidden md:flex items-center w-full max-w-lg mx-auto">
                    <input type="text" name="search" placeholder="Search for products, brands and more" 
                           class="search-input w-full px-5 py-3 text-sm text-gray-700 bg-gray-100 border border-gray-300 rounded-l-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white px-5 py-3 rounded-r-lg text-sm font-medium transition-all duration-200">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
                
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
            
            <!-- Mobile Search Form -->
            <form action="<?php echo url('index.php'); ?>" method="GET" class="md:hidden flex items-center w-full pb-4 pt-2">
                <input type="text" name="search" placeholder="Search products..." 
                       class="search-input w-full px-4 py-3 text-sm text-gray-700 bg-gray-100 border border-gray-300 rounded-l-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200"
                       value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button type="submit" class="bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white px-4 py-3 rounded-r-md text-sm font-medium transition-all duration-200">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>
        
        <!-- Categories Menu -->
        <nav class="bg-white border-b border-gray-200">
            <div class="container mx-auto px-4 py-3 overflow-x-auto whitespace-nowrap">
                <div class="flex justify-center space-x-8">
                    <a href="<?php echo url('index.php'); ?>" class="category-link pb-2 text-sm font-medium <?php echo !isset($_GET['category']) ? 'active text-blue-600' : 'text-gray-600 hover:text-blue-600'; ?>">
                        All Products
                    </a>
                    <?php mysqli_data_seek($categoryResultGlobal, 0); ?>
                    <?php while($category = mysqli_fetch_assoc($categoryResultGlobal)): ?>
                        <a href="<?php echo url_with_params('index.php', ['category' => $category['id']]); ?>" 
                           class="category-link pb-2 text-sm font-medium <?php echo (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'active text-blue-600' : 'text-gray-600 hover:text-blue-600'; ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <?php if(!isset($_GET['category']) && !isset($_GET['search'])): // Show hero only on main page ?>
    <section class="hero-gradient h-96 md:h-[500px] flex items-center justify-center text-center mb-16 relative overflow-hidden">
        <div class="absolute inset-0 bg-black opacity-20"></div>
        <div class="relative z-10 max-w-4xl px-4">
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold text-white mb-6 leading-tight">
                Get & Grab Your Groceries
            </h1>
            <p class="text-xl text-white mb-10 leading-relaxed max-w-2xl mx-auto">
                Fresh groceries delivered to your doorstep.
            </p>
            <a href="#products" class="inline-block bg-white text-blue-600 font-semibold px-10 py-4 rounded-full text-lg shadow-xl hover:bg-gray-50 hover:shadow-2xl transform hover:-translate-y-1 transition-all duration-300">
                Shop Now
            </a>
        </div>
    </section>
    <?php endif; ?>

    <!-- Products Section -->
    <section id="products" class="container mx-auto px-4 py-12 min-h-screen">
        <div class="text-center mb-12">
            <h2 class="text-3xl sm:text-4xl font-bold text-gray-800 mb-4"><?php echo $pageTitle; ?></h2>
            <div class="w-24 h-1 bg-gradient-to-r from-blue-600 to-purple-600 mx-auto rounded-full"></div>
        </div>
        
        <?php if(mysqli_num_rows($result) > 0): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-8">
                <?php while($product = mysqli_fetch_assoc($result)): ?>
                    <div class="product-card bg-white rounded-2xl overflow-hidden">
                        <a href="<?php echo url_with_params('product.php', ['id' => $product['id']]); ?>" class="block">
                            <div class="relative overflow-hidden bg-gray-100 h-64">
                                <img src="<?php echo url($product['image_url']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                     loading="lazy" decoding="async"
                                     class="product-image w-full h-full object-cover">
                            </div>
                        </a>
                        <div class="p-6">
                            <div class="mb-3">
                                <span class="inline-block bg-blue-100 text-blue-800 text-xs px-3 py-1 rounded-full font-medium">
                                    <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                </span>
                            </div>
                            <a href="<?php echo url_with_params('product.php', ['id' => $product['id']]); ?>" class="block">
                                <h3 class="text-xl font-semibold text-gray-800 mb-3 line-clamp-2">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </h3>
                            </a>
                            <div class="flex items-center justify-between mb-6">
                                <span class="text-2xl font-bold text-blue-600">
                                    ₹<?php echo number_format($product['price'], 2); ?>
                                </span>
                                <span class="text-sm text-gray-500">
                                    Stock: <?php echo $product['stock_quantity']; ?>
                                </span>
                            </div>
                            <form action="<?php echo url('add_to_cart.php'); ?>" method="post" class="w-full">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <input type="hidden" name="redirect" value="<?php echo $_SERVER['REQUEST_URI']; ?>">
                                <button type="submit" class="add-to-cart-btn w-full py-3 px-4 text-white font-semibold rounded-xl flex items-center justify-center">
                                    <i class="fas fa-shopping-cart mr-2"></i> Add to Cart
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-16">
                <div class="max-w-md mx-auto">
                    <div class="w-32 h-32 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas a-box-open text-4xl text-gray-400"></i>
                    </div>
                    <h3 class="text-2xl font-semibold text-gray-700 mb-4">No products found</h3>
                    <p class="text-gray-500 mb-8">We couldn't find any products matching your criteria. Try adjusting your search or browse all products.</p>
                    <a href="<?php echo url('index.php'); ?>" class="btn-primary inline-block px-8 py-3 text-white font-semibold rounded-xl">
                        Browse All Products
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </section>

<?php require_once 'includes/footer.php'; ?>