<?php
declare(strict_types=1);

foreach (['Database', 'ProductRepository', 'SimilarProducts', 'SalesReport', 'View'] as $class) {
    require_once __DIR__ . "/../src/$class.php";
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($path === '/health') {
    header('Content-Type: text/plain');
    echo 'ok';
    return;
}

$db = Database::connection();
$products = new ProductRepository($db);
$categories = $products->categories();
$cards = fn (array $items): string => '<div class="grid">' . implode('', array_map([View::class, 'card'], $items)) . '</div>';

if ($path === '/') {
    echo View::page('Gear for the long way round', $categories, $cards($products->featured(12)));
    return;
}

if (preg_match('#^/category/([a-z-]+)$#', $path, $m) && $category = $products->category($m[1])) {
    echo View::page($category['name'], $categories, $cards($products->inCategory((int) $category['id'], 24)));
    return;
}

if (preg_match('#^/product/(\d+)$#', $path, $m) && $product = $products->find((int) $m[1])) {
    $body = '<p>' . View::e($product['description']) . '</p><p><strong>$' . number_format((float) $product['price'], 2) . '</strong></p>';
    $body .= '<h2>Reviews</h2>';
    foreach ($products->reviews((int) $product['id'], 5) as $review) {
        $body .= sprintf('<p>%s <span class="meta">%s, %d / 5</span></p>', View::e($review['body']), View::e($review['author']), $review['rating']);
    }
    $body .= '<h2>Similar products</h2>' . $cards((new SimilarProducts($products))->for($product, 6));
    echo View::page($product['name'], $categories, $body);
    return;
}

if ($path === '/reports/sales') {
    $names = array_column($categories, 'name');
    $body = '<table><tr><th>Month</th>' . implode('', array_map(fn ($n) => '<th>' . View::e($n) . '</th>', $names)) . '</tr>';
    foreach ((new SalesReport($db))->revenueByMonth() as $month => $row) {
        $body .= "<tr><th>$month</th>";
        foreach ($names as $name) {
            $body .= '<td>' . number_format((float) ($row[$name] ?? 0)) . '</td>';
        }
        $body .= '</tr>';
    }
    echo View::page('Sales by category', $categories, $body . '</table>');
    return;
}

http_response_code(404);
echo View::page('Page not found', $categories, '<p>Try one of the categories above.</p>');
