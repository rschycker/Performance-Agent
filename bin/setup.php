<?php
declare(strict_types=1);

require __DIR__ . '/../src/Database.php';

$db = Database::connection();
foreach ([
    'CREATE TABLE IF NOT EXISTS categories (id INT PRIMARY KEY, slug VARCHAR(40) UNIQUE, name VARCHAR(60))',
    'CREATE TABLE IF NOT EXISTS products (id INT PRIMARY KEY, category_id INT NOT NULL, name VARCHAR(120), description TEXT,
        price DECIMAL(8,2), featured TINYINT NOT NULL DEFAULT 0)',
    'CREATE TABLE IF NOT EXISTS reviews (id INT PRIMARY KEY, product_id INT NOT NULL, author VARCHAR(40), rating TINYINT,
        body VARCHAR(255), created_at DATETIME)',
    'CREATE TABLE IF NOT EXISTS order_lines (id INT PRIMARY KEY, product_id INT NOT NULL, quantity INT,
        unit_price DECIMAL(8,2), ordered_at DATETIME)',
] as $sql) {
    $db->exec($sql);
}

if ((int) $db->query('SELECT COUNT(*) FROM categories')->fetchColumn() > 0) {
    echo "Catalogue already loaded.\n";
    return;
}

mt_srand(42);
$pick = fn (array $values) => $values[mt_rand(0, count($values) - 1)];
$insert = function (string $table, int $columns, iterable $rows) use ($db): void {
    $flush = function (array $batch) use ($db, $table, $columns): void {
        $marks = '(' . implode(',', array_fill(0, $columns, '?')) . ')';
        $db->prepare("INSERT INTO $table VALUES " . implode(',', array_fill(0, count($batch), $marks)))
            ->execute(array_merge(...$batch));
    };
    $batch = [];
    foreach ($rows as $row) {
        $batch[] = $row;
        if (count($batch) === 500) {
            $flush($batch);
            $batch = [];
        }
    }
    if ($batch) {
        $flush($batch);
    }
};

$categories = ['tents' => 'Tents', 'sleeping-bags' => 'Sleeping bags', 'backpacks' => 'Backpacks', 'footwear' => 'Footwear',
    'jackets' => 'Jackets', 'stoves' => 'Stoves', 'climbing' => 'Climbing', 'lighting' => 'Lighting'];
$nouns = ['Tent', 'Sleeping bag', 'Backpack', 'Trail boot', 'Shell jacket', 'Camp stove', 'Harness', 'Headlamp'];
$adjectives = ['Alpine', 'Ridge', 'Summit', 'Timberline', 'Glacier', 'Canyon', 'Basecamp', 'Meadow', 'Granite', 'Storm'];
$phrases = ['Built for long days above the treeline.', 'Packs down small and dries quickly.', 'Reinforced where wear shows first.',
    'Tested through a full winter season.', 'Light enough to forget you are carrying it.', 'Made from recycled ripstop fabric.',
    'Easy to repair in the field.', 'Keeps its shape after years of use.', 'Designed for wet and windy conditions.',
    'A dependable choice for a first expedition.'];
$bodies = ['Held up well on a week-long trip.', 'Lighter than I expected.', 'Good value for the price.', 'Sizing runs a little small.',
    'Survived a serious storm.', 'Would buy it again.', 'Took a while to break in.', 'My new favourite piece of kit.'];
$authors = ['Sam', 'Alex', 'Robin', 'Jamie', 'Casey', 'Morgan', 'Taylor', 'Jordan'];
$now = time();
$date = fn (int $days): string => date('Y-m-d H:i:s', $now - mt_rand(0, $days * 86400));

$rows = [];
foreach (array_keys($categories) as $i => $slug) {
    $rows[] = [$i + 1, $slug, $categories[$slug]];
}

$db->beginTransaction();
$insert('products', 6, (function () use ($pick, $nouns, $adjectives, $phrases) {
    for ($id = 1; $id <= 480; $id++) {
        $c = ($id - 1) % 8;
        $description = implode(' ', array_map(fn () => $pick($phrases), range(1, 5)));
        yield [$id, $c + 1, $pick($adjectives) . ' ' . $nouns[$c] . ' ' . mt_rand(10, 99), $description, mt_rand(1900, 49900) / 100, $id % 40 === 0 ? 1 : 0];
    }
})());
$insert('reviews', 6, (function () use ($pick, $authors, $bodies, $date) {
    for ($id = 1; $id <= 60000; $id++) {
        yield [$id, mt_rand(1, 480), $pick($authors), mt_rand(2, 5), $pick($bodies), $date(700)];
    }
})());
$insert('order_lines', 5, (function () use ($date) {
    for ($id = 1; $id <= 40000; $id++) {
        yield [$id, mt_rand(1, 480), mt_rand(1, 3), mt_rand(1900, 49900) / 100, $date(360)];
    }
})());
$insert('categories', 3, $rows);
$db->commit();
echo "Catalogue loaded.\n";
