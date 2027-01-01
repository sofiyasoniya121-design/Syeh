<?php
declare(strict_types=1);

function product_duplicate_review_candidates(PDO $pdo, int $limit = 50): array
{
    $limit = max(1, min(200, $limit));
    $stmt = $pdo->query(
        "SELECT MIN(p.name) AS product_name,MIN(p.category) AS category,
                MIN(COALESCE(p.brand,'')) AS brand,MIN(COALESCE(p.unit,'')) AS unit,
                COUNT(*) AS listing_count,COUNT(DISTINCT p.vendor_id) AS seller_count
         FROM products p
         WHERE p.status IN ('pending','approved') AND p.deleted_at IS NULL
         GROUP BY LOWER(TRIM(REGEXP_REPLACE(p.name, '[[:space:]]+', ' '))),
                  LOWER(TRIM(REGEXP_REPLACE(p.category, '[[:space:]]+', ' '))),
                  LOWER(TRIM(REGEXP_REPLACE(COALESCE(p.brand,''), '[[:space:]]+', ' '))),
                  LOWER(TRIM(REGEXP_REPLACE(COALESCE(p.unit,''), '[[:space:]]+', ' ')))
         HAVING COUNT(DISTINCT p.vendor_id)>1
         ORDER BY seller_count DESC,listing_count DESC,product_name
         LIMIT {$limit}"
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
