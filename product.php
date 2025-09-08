<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
session_start();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('index.php');
}
$product_id = (int)$_GET['id'];

// Fetch product
$pq = mysqli_query($conn, "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = {$product_id} LIMIT 1");
if (!$pq || mysqli_num_rows($pq) === 0) {
    redirect('index.php');
}
$product = mysqli_fetch_assoc($pq);

// Recommendations
$recs = get_recommended_products($conn, $product_id, 8);

// Forecast + dynamic price suggestion (info only)
$forecast = forecast_demand_exponential_smoothing($conn, $product_id, 0.3, 12);
$suggestedPrice = suggest_dynamic_price((float)$product['price'], (float)$forecast['forecast'], (int)$product['stock_quantity'], 0.15);

require_once 'includes/header.php';
?>

<body class="bg-gray-50 text-gray-800 antialiased font-sans">
    <header class="sticky top-0 z-40 bg-white shadow border-b border-gray-200">
        <div class="container mx-auto px-4 py-4 flex items-center justify-between">
            <a href="<?php echo url('index.php'); ?>" class="text-2xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-purple-600">Jinesh <span class="text-orange-500">Groceries</span></a>
            <a href="<?php echo url('cart.php'); ?>" class="text-blue-600"><i class="fas fa-shopping-cart"></i></a>
        </div>
    </header>

    <main class="container mx-auto px-4 py-8">
        <nav class="text-sm text-gray-500 mb-6"><a href="<?php echo url('index.php'); ?>" class="hover:text-blue-600">Home</a> <span class="mx-2">/</span> <span><?php echo htmlspecialchars($product['name']); ?></span></nav>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="bg-white rounded-xl shadow overflow-hidden">
                <img src="<?php echo url($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy" decoding="async" class="w-full h-auto object-cover" />
            </div>
            <div>
                <h1 class="text-3xl font-bold mb-2"><?php echo htmlspecialchars($product['name']); ?></h1>
                <div class="mb-3">
                    <span class="inline-block bg-blue-100 text-blue-800 text-xs px-3 py-1 rounded-full font-medium"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></span>
                </div>
                <div class="flex items-end space-x-3 mb-4">
                    <div class="text-3xl font-extrabold text-blue-600">₹<?php echo number_format($product['price'], 2); ?></div>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && $suggestedPrice !== (float)$product['price']): ?>
                        <div class="text-sm text-gray-500">Suggested: <span class="text-emerald-600 font-semibold">₹<?php echo number_format($suggestedPrice, 2); ?></span></div>
                    <?php endif; ?>
                </div>
                <div class="text-sm text-gray-500 mb-4">Stock: <?php echo (int)$product['stock_quantity']; ?></div>
                <p class="text-gray-700 leading-relaxed mb-6"><?php echo nl2br(htmlspecialchars($product['description'] ?? '')); ?></p>

                <form action="<?php echo url('add_to_cart.php'); ?>" method="post" class="flex space-x-3">
                    <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                    <input type="number" min="1" value="1" name="quantity" class="w-24 px-3 py-2 border rounded-lg" />
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white px-6 py-2 rounded-lg font-medium">Add to Cart</button>
                </form>

                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <div class="mt-6 p-4 bg-gray-100 rounded-lg text-sm text-gray-700">
                        <div class="font-semibold mb-2">Demand forecast (weekly): <?php echo number_format($forecast['forecast'], 2); ?> units</div>
                        <div>Last week: <?php echo (int)$forecast['last_week']; ?> units</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($recs && mysqli_num_rows($recs) > 0): ?>
        <section class="mt-12">
            <h2 class="text-2xl font-bold mb-4">You may also like</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <?php while($rec = mysqli_fetch_assoc($recs)): ?>
                    <a href="<?php echo url_with_params('product.php', ['id' => $rec['id']]); ?>" class="block bg-white rounded-xl shadow hover:shadow-lg transition overflow-hidden">
                        <div class="h-48 bg-gray-100 overflow-hidden">
                            <img src="<?php echo url($rec['image_url']); ?>" alt="<?php echo htmlspecialchars($rec['name']); ?>" loading="lazy" decoding="async" class="w-full h-full object-cover" />
                        </div>
                        <div class="p-4">
                            <div class="text-sm text-gray-500 mb-1"><?php echo htmlspecialchars($rec['category_name'] ?? ''); ?></div>
                            <div class="font-semibold text-gray-800 line-clamp-2 mb-1"><?php echo htmlspecialchars($rec['name']); ?></div>
                            <div class="text-blue-600 font-bold">₹<?php echo number_format($rec['price'], 2); ?></div>
                        </div>
                    </a>
                <?php endwhile; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>

<?php require_once 'includes/footer.php'; ?>
