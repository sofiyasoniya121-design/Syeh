<?php
declare(strict_types=1);

function licensed_product_photo(array $product): ?array
{
    $photos = [
        'AE-GRC-1001' => [
            'image_url' => '/assets/images/category-photos/aashirvaad-atta-1kg.jpg',
            'legacy_image_url' => 'https://images.openfoodfacts.org/images/products/890/172/512/1723/front_en.5.400.jpg',
            'source_url' => 'https://world.openfoodfacts.org/product/8901725121723',
            'source_name' => 'Open Food Facts',
            'creator' => 'Open Food Facts contributors',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/3.0/',
            'license_name' => 'CC BY-SA 3.0',
        ],
    ];
    $sku = trim((string)($product['sku'] ?? ''));

    return $photos[$sku] ?? null;
}

function representative_category_photo(array $product): ?array
{
    $publicDomainLicense = 'https://commons.wikimedia.org/wiki/Commons:Licensing';
    $photos = [
        'atta & flour' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Wheat-flour.jpg',
            'creator' => 'هارون يحيى',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'biscuits, rusks & cookies' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Illuminated_wooden_shelf_with_many_glass_jars_containing_cookies_for_sale_in_Tokyo.jpg',
            'creator' => 'Basile Morin',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'bread, bakery & eggs' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Fresh_Scali_bread_loaf_from_Winter_Hill_Bakery.jpg',
            'creator' => 'Mmangan333',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'chips & wafers' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Potato-Chips.jpg',
            'creator' => 'Evan-Amos',
            'license' => 'Public domain',
            'license_url' => $publicDomainLicense,
        ],
        'cold drinks & juices' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Fruit_juices_in_bottles.jpg',
            'creator' => 'Challiyan',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'cooking oils & ghee' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:2022-05-30_21_06_43_A_bottle_of_Wesson_vegetable_oil_in_the_Mountainville_section_of_Ewing_Township,_Mercer_County,_New_Jersey.jpg',
            'creator' => 'Famartin',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'dairy, milk, curd & paneer' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Glass_Milk_Bottles.tif',
            'creator' => 'Pkgx',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'dal & pulses' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Bowl_of_lentil_soup_with_green_and_red_lentils.jpg',
            'creator' => 'Whoisjohngalt',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'detergent, dishwash & household cleaning' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Instructions_and_information_on_a_laundry_detergent_bottle_by_P%26G_Japan.jpg',
            'creator' => 'Dquai',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'dry fruits & nuts' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Liat_Portal_for_Foodie_Disorder_-_Mixed_nuts_and_dried_fruit.jpg',
            'creator' => 'HaJunkiyada',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'kurkure & puffs' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Ostbager.jpg',
            'creator' => 'Nordelch',
            'license' => 'CC BY 3.0',
            'license_url' => 'https://creativecommons.org/licenses/by/3.0',
        ],
        'namkeen & mixtures' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Bhakarwadi_Up-Close.jpg',
            'creator' => 'DL22YAY',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'noodles, pasta & instant food' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:-2022-01-14_Instant_noodles_%26_paster_packets,_Morrisons,_Cromer.JPG',
            'creator' => 'Kolforn',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'packaged water bottles' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Bottle_of_Water.jpg',
            'creator' => 'Jiafei Slay Queen',
            'license' => 'CC0',
            'license_url' => 'https://creativecommons.org/publicdomain/zero/1.0/deed.en',
        ],
        'rice & grains' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Uncooked_ST25_rice_on_bamboo_surface.jpg',
            'creator' => 'VinhNguyen.1257',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'sauces, ketchups & spreads' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Good_on_anything_-_Bottles_of_hot_sauce_and_ketchup_on_table_at_restaurant_in_New_Orleans.jpg',
            'creator' => 'Eric Lanning',
            'license' => 'CC BY 2.0',
            'license_url' => 'https://creativecommons.org/licenses/by/2.0',
        ],
        'shampoo, hair oil & personal care' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Dove_shampoo_bottle_in_black_background.jpg',
            'creator' => 'Ranjima np',
            'license' => 'CC0',
            'license_url' => 'https://creativecommons.org/publicdomain/zero/1.0/deed.en',
        ],
        'soaps, body wash & bathing essentials' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Handmade_soap.jpg',
            'creator' => 'Malene Thyssen',
            'license' => 'CC BY 2.5',
            'license_url' => 'https://creativecommons.org/licenses/by/2.5',
        ],
        'spices & masala' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Common_Indian_household_spices_in_a_bowl.jpg',
            'creator' => 'Pamri',
            'license' => 'Public domain',
            'license_url' => $publicDomainLicense,
        ],
        'sugar, salt & jaggery' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Sa-indian-gud.jpg',
            'creator' => 'Sanjay ach',
            'license' => 'CC BY-SA 3.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/3.0/',
        ],
        'tea, coffee & health drinks' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Tea-coffee_and_Green_tea_sets.jpg',
            'creator' => 'Yoshi Canopus',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
        'toothpaste & oral care' => [
            'source' => 'https://commons.wikimedia.org/wiki/File:Vitis_Dentaid_toothpaste_tube,_Hillegersberg,_Rotterdam_(2021)_02.jpg',
            'creator' => 'Donald Trung Quoc Don',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0',
        ],
    ];

    $category = strtolower(trim((string)($product['category'] ?? '')));
    $photo = $photos[$category] ?? null;
    if ($photo === null) {
        return null;
    }

    return [
        'url' => '/assets/images/category-photos/' . trim((string)preg_replace('/[^a-z0-9]+/', '-', $category), '-') . '.jpg',
        'source_url' => $photo['source'],
        'source_name' => 'Wikimedia Commons',
        'creator' => $photo['creator'],
        'license_url' => $photo['license_url'],
        'license_name' => $photo['license'],
    ];
}

function product_image_srcset(string $imageUrl): string
{
    $basePath = product_image_upload_path($imageUrl);
    if ($basePath === null || !is_file($basePath)) {
        return '';
    }

    $candidates = [];
    foreach ([320, 640, 960] as $width) {
        $variantPath = product_image_upload_variant_path($imageUrl, $width);
        if ($variantPath !== null && is_file($variantPath)) {
            $variantUrl = preg_replace('/\.webp\z/', '-' . $width . '.webp', $imageUrl);
            $candidates[] = $variantUrl . ' ' . $width . 'w';
        }
    }

    $imageInfo = @getimagesize($basePath);
    if ($imageInfo !== false && (int)$imageInfo[0] > 0) {
        $candidates[] = $imageUrl . ' ' . (int)$imageInfo[0] . 'w';
    }

    return implode(', ', $candidates);
}

function product_image_details(array $product): array
{
    $imageUrl = trim((string)($product['image_url'] ?? ''));
    if (product_image_is_hidden_reference($imageUrl)) {
        return [
            'url' => '',
            'srcset' => '',
            'attribution' => null,
            'representative' => false,
            'hidden' => true,
        ];
    }
    $imagePath = strtolower((string)(parse_url($imageUrl, PHP_URL_PATH) ?: ''));
    $isPlaceholder = $imageUrl === ''
        || str_contains($imageUrl, 'product-fallback.svg')
        || basename($imagePath) === 'product-image.php';
    $licensedPhoto = licensed_product_photo($product);
    if ($licensedPhoto !== null) {
        if ($isPlaceholder || in_array($imageUrl, [$licensedPhoto['image_url'], $licensedPhoto['legacy_image_url'] ?? ''], true)) {
            return [
                'url' => $licensedPhoto['image_url'],
                'srcset' => '',
                'attribution' => $licensedPhoto,
                'representative' => false,
                'hidden' => false,
            ];
        }
    }

    if ($isPlaceholder) {
        $categoryPhoto = representative_category_photo($product);
        if ($categoryPhoto !== null) {
            return [
                'url' => $categoryPhoto['url'],
                'srcset' => '',
                'attribution' => $categoryPhoto,
                'representative' => true,
                'hidden' => false,
            ];
        }
    }

    $url = $imageUrl !== '' ? $imageUrl : '/assets/images/product-fallback.svg';
    return [
        'url' => $url,
        'srcset' => product_image_srcset($url),
        'attribution' => null,
        'representative' => false,
        'hidden' => false,
    ];
}

function normalize_product_image_gallery(string $galleryInput, string $primaryImage = ''): ?string
{
    $urls = [];
    foreach (preg_split('/\R/', $galleryInput) ?: [] as $candidate) {
        $candidate = trim($candidate);
        if ($candidate === '') {
            continue;
        }
        validate_product_image_reference($candidate);
        if (!in_array($candidate, $urls, true)) {
            $urls[] = $candidate;
        }
        if (count($urls) >= 8) {
            break;
        }
    }
    $primaryImage = trim($primaryImage);
    if ($primaryImage !== '' && !product_image_is_hidden_reference($primaryImage) && !in_array($primaryImage, $urls, true)) {
        array_unshift($urls, $primaryImage);
    }
    $urls = array_slice($urls, 0, 8);
    return $urls ? json_encode($urls, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) : null;
}

function product_gallery_urls(array $product): array
{
    $gallery = json_decode((string)($product['image_gallery_json'] ?? ''), true);
    if (!is_array($gallery)) {
        $gallery = [];
    }
    $urls = [];
    foreach ($gallery as $candidate) {
        $candidate = trim((string)$candidate);
        if ($candidate === '' || product_image_is_hidden_reference($candidate)) {
            continue;
        }
        if (!in_array($candidate, $urls, true)) {
            $urls[] = $candidate;
        }
        if (count($urls) >= 8) {
            break;
        }
    }
    $primary = product_image_details($product);
    if (!$primary['hidden'] && $primary['url'] !== '' && !in_array($primary['url'], $urls, true)) {
        array_unshift($urls, $primary['url']);
    }
    return array_slice($urls, 0, 8);
}

function product_description_for_display(array $product, array $imageDetails): string
{
    $description = trim((string)($product['description'] ?? ''));
    if (!empty($imageDetails['attribution'])) {
        $description = str_replace(
            'Product photo pending; the storefront uses a generic illustration, not a photo of the actual pack.',
            '',
            $description
        );
    }

    return trim($description);
}
