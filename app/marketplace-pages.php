<?php
function marketplace_image(string $name, string $category): string {
    $seed = rawurlencode($name . ' ' . $category);
    return 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=85';
}
