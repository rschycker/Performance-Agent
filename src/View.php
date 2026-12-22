<?php
declare(strict_types=1);

final class View
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES);
    }

    public static function card(array $p): string
    {
        $rating = isset($p['rating'])
            ? sprintf('<p class="meta">%.1f / 5 from %d reviews</p>', $p['rating']['average'], $p['rating']['total'])
            : '';
        $quote = !empty($p['latest_review']) ? '<p class="quote">' . self::e($p['latest_review']['body']) . '</p>' : '';

        return sprintf(
            '<a class="card" href="/product/%d"><h3>%s</h3>%s%s<strong>$%s</strong></a>',
            $p['id'], self::e($p['name']), $rating, $quote, number_format((float) $p['price'], 2)
        );
    }

    public static function page(string $title, array $categories, string $body): string
    {
        $nav = '';
        foreach ($categories as $c) {
            $nav .= sprintf('<a href="/category/%s">%s</a>', self::e($c['slug']), self::e($c['name']));
        }
        $title = self::e($title);

        return <<<HTML
        <!doctype html><html lang="en"><head><meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1"><title>$title - Northpeak Outfitters</title>
        <link rel="stylesheet" href="/style.css"></head><body>
        <header><a class="brand" href="/">Northpeak Outfitters</a><a href="/reports/sales">Sales report</a></header>
        <nav>$nav</nav><main><h1>$title</h1>$body</main></body></html>
        HTML;
    }
}
