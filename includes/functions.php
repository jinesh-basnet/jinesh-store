<?php
require_once 'config.php';

/**
 * Generate a URL for use in the application
 * 
 * @param string $path The path relative to the base URL
 * @return string The complete URL
 */
function url($path = '') {
    // Remove leading slash if present
    if (substr($path, 0, 1) === '/') {
        $path = substr($path, 1);
    }
    return BASE_URL . '/' . $path;
}

/**
 * Generate an image URL
 * 
 * @param string $path The path relative to the images directory
 * @return string The complete image URL
 */
function image_url($path = '') {
    // Remove leading slash if present
    if (substr($path, 0, 1) === '/') {
        $path = substr($path, 1);
    }
    return url('images/' . $path);
}

/**
 * Generate an asset URL (CSS, JS, etc.)
 * 
 * @param string $path The path relative to the assets directory
 * @return string The complete asset URL
 */
function asset_url($path = '') {
    // Remove leading slash if present
    if (substr($path, 0, 1) === '/') {
        $path = substr($path, 1);
    }
    return url('assets/' . $path);
}

/**
 * Generate a URL with query parameters
 * 
 * @param string $path The path relative to the base URL
 * @param array $params The query parameters to append
 * @return string The complete URL with query parameters
 */
function url_with_params($path = '', $params = []) {
    $url = url($path);
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    return $url;
}

/**
 * Redirect to a URL
 * 
 * @param string $path The path to redirect to
 * @param array $params Optional query parameters
 */
function redirect($path = '', $params = []) {
    $url = url_with_params($path, $params);
    header("Location: " . $url);
    exit;
}

/**
 * Get recommended products using content-based similarity and co-occurrence.
 * - Content-based: same category, name/description token match
 * - Co-occurrence: products appearing in the same orders as this product
 *
 * @param mysqli $conn
 * @param int $productId
 * @param int $limit
 * @return mysqli_result|false
 */
function get_recommended_products(mysqli $conn, int $productId, int $limit = 8) {
    $productIdEsc = (int)$productId;

    // Fetch base product
    $baseQ = mysqli_query($conn, "SELECT id, name, description, category_id FROM products WHERE id = {$productIdEsc} LIMIT 1");
    if (!$baseQ || mysqli_num_rows($baseQ) === 0) {
        return false;
    }
    $base = mysqli_fetch_assoc($baseQ);
    $name = mysqli_real_escape_string($conn, $base['name']);
    $categoryId = (int)$base['category_id'];

    // Build a lightweight relevance combining content and co-occurrence
    $sql = "
        SELECT p.*, c.name AS category_name,
               (
                 (CASE WHEN p.category_id = {$categoryId} THEN 1 ELSE 0 END) * 2 +
                 (CASE WHEN p.name LIKE '%{$name}%' THEN 1 ELSE 0 END)
               )
               + IFNULL(co.co_score, 0) AS rec_score
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN (
            SELECT oi2.product_id, COUNT(*) AS co_score
            FROM order_items oi
            JOIN order_items oi2 ON oi.order_id = oi2.order_id AND oi2.product_id <> oi.product_id
            WHERE oi.product_id = {$productIdEsc}
            GROUP BY oi2.product_id
        ) co ON co.product_id = p.id
        WHERE p.id <> {$productIdEsc}
        ORDER BY rec_score DESC, p.created_at DESC
        LIMIT {$limit}
    ";

    return mysqli_query($conn, $sql);
}

/**
 * Forecast demand via simple exponential smoothing over weekly delivered order quantities.
 * Returns an array with forecast and recent stats.
 *
 * @param mysqli $conn
 * @param int $productId
 * @param float $alpha Smoothing factor (0-1)
 * @param int $weeks Number of past weeks to consider (fallback if sparse)
 * @return array{forecast:float, history:array<int,int>, last_week:int}
 */
function forecast_demand_exponential_smoothing(mysqli $conn, int $productId, float $alpha = 0.3, int $weeks = 12): array {
    $productIdEsc = (int)$productId;
    $alpha = max(0.01, min($alpha, 0.99));

    $q = mysqli_query($conn, "
        SELECT YEARWEEK(o.created_at, 1) AS yw, SUM(oi.quantity) AS qty
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        WHERE oi.product_id = {$productIdEsc} AND o.order_status = 'delivered'
        GROUP BY YEARWEEK(o.created_at, 1)
        ORDER BY yw ASC
        LIMIT 52
    ");

    $history = [];
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $history[] = (int)$row['qty'];
        }
    }

    // Pad with zeros if no data
    if (empty($history)) {
        $history = array_fill(0, $weeks, 0);
    }

    // Truncate to last N weeks
    if (count($history) > $weeks) {
        $history = array_slice($history, -$weeks);
    }

    // Exponential smoothing
    $forecast = (float)$history[0];
    foreach ($history as $obs) {
        $forecast = $alpha * $obs + (1 - $alpha) * $forecast;
    }

    $lastWeek = end($history);
    return [
        'forecast' => round($forecast, 2),
        'history' => $history,
        'last_week' => (int)$lastWeek,
    ];
}

/**
 * Suggest a price using simple hooks: raise price when demand >> stock, drop if slow.
 * Caps movement within bounds to avoid jumps.
 *
 * @param float $currentPrice
 * @param float $forecastUnits
 * @param int $stock
 * @param float $maxChangePct Max absolute change per update (e.g., 0.15 = 15%)
 * @return float Suggested price
 */
function suggest_dynamic_price(float $currentPrice, float $forecastUnits, int $stock, float $maxChangePct = 0.15): float {
    if ($currentPrice <= 0) return $currentPrice;
    $stock = max(0, $stock);

    // Demand-to-stock ratio
    $ratio = $stock > 0 ? ($forecastUnits / $stock) : ($forecastUnits > 0 ? 2.0 : 0.0);

    // Target multiplier
    $multiplier = 1.0;
    if ($ratio >= 1.5) {          // hot demand
        $multiplier = 1.10;       // +10%
    } elseif ($ratio >= 1.0) {
        $multiplier = 1.05;       // +5%
    } elseif ($ratio <= 0.4) {    // slow
        $multiplier = 0.95;       // -5%
    } elseif ($ratio <= 0.2) {
        $multiplier = 0.90;       // -10%
    }

    $suggested = $currentPrice * $multiplier;

    // Clamp within maxChangePct
    $minAllowed = $currentPrice * (1 - $maxChangePct);
    $maxAllowed = $currentPrice * (1 + $maxChangePct);
    $suggested = max($minAllowed, min($maxAllowed, $suggested));

    // Round to 0.50 step for nicer prices
    $suggested = round($suggested * 2) / 2;
    return max(0.5, $suggested);
} 