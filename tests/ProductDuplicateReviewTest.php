<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/product-duplicate-review.php';

class ProductDuplicateReviewTestStatement extends PDOStatement
{
    public function __construct(private array $rows) {}

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->rows;
    }
}

class ProductDuplicateReviewTestPDO extends PDO
{
    public string $queryText = '';

    public function __construct(private array $rows) {}

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $this->queryText = $query;
        return new ProductDuplicateReviewTestStatement($this->rows);
    }
}

$candidate = [
    'product_name' => 'Wheat Flour 5 kg',
    'category' => 'Atta & Flour',
    'listing_count' => 2,
    'seller_count' => 2,
];
$pdo = new ProductDuplicateReviewTestPDO([$candidate]);
$results = product_duplicate_review_candidates($pdo, 500);
if ($results !== [$candidate]
    || !str_contains($pdo->queryText, "p.status IN ('pending','approved')")
    || !str_contains($pdo->queryText, "p.deleted_at IS NULL")
    || !str_contains($pdo->queryText, "REGEXP_REPLACE(p.name, '[[:space:]]+', ' ')")
    || !str_contains($pdo->queryText, "REGEXP_REPLACE(p.category, '[[:space:]]+', ' ')")
    || !str_contains($pdo->queryText, "MIN(COALESCE(p.brand,'')) AS brand")
    || !str_contains($pdo->queryText, "MIN(COALESCE(p.unit,'')) AS unit")
    || !str_contains($pdo->queryText, 'HAVING COUNT(DISTINCT p.vendor_id)>1')
    || !str_contains($pdo->queryText, 'LIMIT 200')
    || str_contains(strtoupper($pdo->queryText), 'UPDATE ')
    || str_contains(strtoupper($pdo->queryText), 'DELETE ')) {
    throw new RuntimeException('Duplicate review must only identify active cross-seller exact matches for manual review.');
}

fwrite(STDOUT, "Product duplicate review checks passed.\n");
