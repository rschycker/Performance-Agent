<?php
declare(strict_types=1);

final class SimilarProducts
{
    public function __construct(private ProductRepository $products)
    {
    }

    public function for(array $product, int $limit): array
    {
        $scored = [];
        foreach ($this->products->all() as $candidate) {
            if ($candidate['id'] === $product['id']) {
                continue;
            }
            $scored[] = ['score' => $this->score($product, $candidate), 'product' => $candidate];
        }

        usort($scored, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return array_column(array_slice($scored, 0, $limit), 'product');
    }

    private function score(array $a, array $b): float
    {
        similar_text($a['description'], $b['description'], $textScore);
        $wordsA = $this->words($a['name'] . ' ' . $a['description']);
        $wordsB = $this->words($b['name'] . ' ' . $b['description']);
        $shared = count(array_intersect($wordsA, $wordsB));

        return $textScore + $shared + ($a['category_id'] === $b['category_id'] ? 25 : 0);
    }

    private function words(string $text): array
    {
        return array_unique(preg_split('/\W+/', strtolower($text), -1, PREG_SPLIT_NO_EMPTY));
    }
}
