<?php
declare(strict_types=1);

final class SalesReport
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<string, array<string, float>> month => category => revenue */
    public function revenueByMonth(): array
    {
        $lines = $this->db->query(
            'SELECT o.*, p.name AS product, p.description, c.name AS category
             FROM order_lines o
             JOIN products p ON p.id = o.product_id
             JOIN categories c ON c.id = p.category_id'
        )->fetchAll();

        $report = [];
        foreach ($lines as $line) {
            $month = (new DateTimeImmutable($line['ordered_at']))->format('Y-m');
            $report[$month][$line['category']] ??= 0.0;
            $report[$month][$line['category']] += $line['quantity'] * $line['unit_price'];
        }
        krsort($report);

        return $report;
    }
}
