<?php
require_once __DIR__ . '/../product-images.php';

$categories = [
    'atta & flour',
    'biscuits, rusks & cookies',
    'bread, bakery & eggs',
    'chips & wafers',
    'cold drinks & juices',
    'cooking oils & ghee',
    'dairy, milk, curd & paneer',
    'dal & pulses',
    'detergent, dishwash & household cleaning',
    'dry fruits & nuts',
    'kurkure & puffs',
    'namkeen & mixtures',
    'noodles, pasta & instant food',
    'packaged water bottles',
    'rice & grains',
    'sauces, ketchups & spreads',
    'shampoo, hair oil & personal care',
    'soaps, body wash & bathing essentials',
    'spices & masala',
    'sugar, salt & jaggery',
    'tea, coffee & health drinks',
    'toothpaste & oral care',
];
$photoCredits = [];
foreach ($categories as $category) {
    $photo = representative_category_photo(['category' => $category]);
    if ($photo !== null) {
        $photoCredits[] = ['title' => $category, 'photo' => $photo];
    }
}
$productPhoto = licensed_product_photo(['sku' => 'AE-GRC-1001']);
if ($productPhoto !== null) {
    $photoCredits[] = ['title' => 'Licensed product photo — AE-GRC-1001', 'photo' => $productPhoto];
}
?>
<?php $imageCreditsContentHtml = site_content_blocks_html(site_content_public_blocks($pdo, 'image-credits') ?? []); ?>
<section class="page-head"><div class="container"><p class="section-label">Photo attribution</p><h1>Image credits</h1></div></section>
<section class="section"><div class="container">
    <?php if ($imageCreditsContentHtml !== ''): ?><div class="auth-content-blocks"><?= $imageCreditsContentHtml ?></div><?php endif; ?>
    <p>Category photos are representative images and may not show the exact product, brand or pack. Photos are hosted locally by Alien Enterprise. Original sources and license details are listed below.</p>
    <div class="table-wrap"><table><thead><tr><th>Image</th><th>Creator</th><th>Source</th><th>License</th></tr></thead><tbody>
    <?php foreach ($photoCredits as $credit): $photo = $credit['photo']; ?>
        <tr>
            <td><?= esc(ucwords($credit['title'])) ?></td>
            <td><?= esc($photo['creator']) ?></td>
            <td><a href="<?= esc($photo['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= esc($photo['source_name']) ?></a></td>
            <td><a href="<?= esc($photo['license_url']) ?>" target="_blank" rel="noopener noreferrer"><?= esc($photo['license_name']) ?></a></td>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div></section>
