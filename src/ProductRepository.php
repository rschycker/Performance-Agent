<?php
declare(strict_types=1);

final class ProductRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function categories(): array
    {
        return $this->db->query('SELECT id, slug, name FROM categories ORDER BY name')->fetchAll();
    }

    public function category(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT id, slug, name FROM categories WHERE slug = ?');
        $stmt->execute([$slug]);

        return $stmt->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category, c.slug AS category_slug
             FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?'
        );
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM products')->fetchAll();
    }

    public function featured(int $limit): array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE featured = 1 ORDER BY id LIMIT ' . $limit);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function inCategory(int $categoryId, int $limit): array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE category_id = ? ORDER BY name, id LIMIT ' . $limit);
        $stmt->execute([$categoryId]);
        $products = $stmt->fetchAll();

        foreach ($products as &$product) {
            $product['rating'] = $this->rating((int) $product['id']);
            $product['latest_review'] = $this->reviews((int) $product['id'], 1)[0] ?? null;
        }

        return $products;
    }

    public function rating(int $productId): array
    {
        $stmt = $this->db->prepare('SELECT AVG(rating) AS average, COUNT(*) AS total FROM reviews WHERE product_id = ?');
        $stmt->execute([$productId]);

        return $stmt->fetch();
    }

    public function reviews(int $productId, int $limit): array
    {
        $stmt = $this->db->prepare(
            'SELECT author, rating, body, created_at FROM reviews
             WHERE product_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . $limit
        );
        $stmt->execute([$productId]);

        return $stmt->fetchAll();
    }
}
