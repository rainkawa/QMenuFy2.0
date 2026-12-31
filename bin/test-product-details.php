<?php

declare(strict_types=1);

echo "========================================\n";
echo " QMenuFy PRODUCT DETAILS TEST\n";
echo "========================================\n";

$root = dirname(__DIR__);
$menuPath = $root . '/public/menu.php';
$checkPath = $root . '/bin/check.php';

foreach ([$menuPath, $checkPath] as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[FAIL] Missing file: {$file}\n");
        exit(1);
    }
}

$menu = file_get_contents($menuPath);
$systemCheck = file_get_contents($checkPath);

$checks = [
    'Product detail dialog exists' =>
        str_contains($menu, 'id="product-dialog"'),

    'Dialog has an accessible title' =>
        str_contains($menu, 'aria-labelledby="product-dialog-title"'),

    'Product cards can open details' =>
        str_contains($menu, 'aria-haspopup="dialog"') &&
        str_contains($menu, 'data-product'),

    'Product name is passed safely to the dialog' =>
        str_contains($menu, 'data-name="<?= menu_e($product[\'name\']) ?>"'),

    'Product description is passed safely to the dialog' =>
        str_contains($menu, 'data-description="<?= menu_e($product[\'description\'] ?? \'\') ?>"'),

    'Formatted product price is passed to the dialog' =>
        str_contains($menu, 'data-price="<?= menu_e($displayPrice) ?>"'),

    'Product image respects restaurant image setting' =>
        str_contains($menu, "'show_product_images'") &&
        str_contains($menu, 'data-image='),

    'Product detail image element exists' =>
        str_contains($menu, 'id="product-dialog-image"'),

    'Empty product descriptions are hidden' =>
        str_contains($menu, 'description.hidden = description.textContent.trim() === \'\''),

    'Products without images are supported' =>
        str_contains($menu, 'image.removeAttribute(\'src\')'),

    'Dialog opens with native modal behavior' =>
        str_contains($menu, 'dialog.showModal()'),

    'Dialog has a close button' =>
        str_contains($menu, 'id="product-dialog-close"'),

    'Backdrop click closes the dialog' =>
        str_contains($menu, 'if (event.target === dialog)'),

    'Keyboard activation supports Enter and Space' =>
        str_contains($menu, "event.key === 'Enter'") &&
        str_contains($menu, "event.key === ' '"),

    'Focus returns to the product after closing' =>
        str_contains($menu, 'lastTrigger.focus()'),

    'Dialog content uses textContent instead of HTML injection' =>
        str_contains($menu, 'title.textContent = card.dataset.name') &&
        str_contains($menu, 'description.textContent = card.dataset.description'),

    'Albanian detail labels exist' =>
        str_contains($menu, "'details' => 'Detajet e produktit'") &&
        str_contains($menu, "'close' => 'Mbyll'"),

    'English detail labels exist' =>
        str_contains($menu, "'details' => 'Product details'") &&
        str_contains($menu, "'close' => 'Close'"),

    'Turkish detail labels exist' =>
        str_contains($menu, "'details' => 'Ürün detayları'") &&
        str_contains($menu, "'close' => 'Kapat'"),

    'German detail labels exist' =>
        str_contains($menu, "'details' => 'Produktdetails'") &&
        str_contains($menu, "'close' => 'Schließen'"),

    'Dialog styles are responsive' =>
        str_contains($menu, 'width: min(470px, calc(100% - 28px))'),

    'Product details test is registered in system check' =>
        str_contains(
            $systemCheck,
            "'Product details test' => 'bin/test-product-details.php'"
        ),
];

$failed = false;

foreach ($checks as $name => $passed) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if (!$passed) {
        $failed = true;
    }
}

echo "----------------------------------------\n";

if ($failed) {
    echo "PRODUCT DETAILS TEST FAILED.\n";
    exit(1);
}

echo "RESULT: " . count($checks) . "/" . count($checks) . " PASSED\n";
