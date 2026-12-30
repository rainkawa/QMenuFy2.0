<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$admin = file_get_contents($root . '/public/admin/products.php');
$menu = file_get_contents($root . '/public/menu.php');
$check = file_get_contents($root . '/bin/check.php');
$migration = file_get_contents(
    $root . '/database/migrations/20261230_060000_add_product_ingredients.php'
);

$checks = [];

$test = static function (string $name, bool $passed) use (&$checks): void {
    $checks[] = [$name, $passed];
    echo '[' . ($passed ? 'PASS' : 'FAIL') . '] ' . $name . PHP_EOL;
};

$test('Migration adds nullable ingredients column',
    str_contains($migration, 'ADD COLUMN ingredients TEXT NULL'));

$test('Ingredients are read from POST',
    str_contains($admin, "\$_POST['ingredients'] ?? ''"));

$test('Ingredients maximum length is validated',
    str_contains($admin, 'mb_strlen($ingredients) > 3000'));

$test('New product form has ingredients field',
    str_contains($admin, 'id="new-ingredients"'));

$test('Edit product form has ingredients field',
    substr_count($admin, 'name="ingredients"') >= 2);

$test('Product creation persists ingredients',
    preg_match('/INSERT INTO products[\s\S]{0,1200}ingredients/', $admin) === 1);

$test('Product update persists ingredients',
    str_contains($admin, 'ingredients = :ingredients'));

$test('Ingredients are bound on save',
    str_contains($admin, "'ingredients' => \$ingredients !== '' ? \$ingredients : null"));

$test('Product duplication reads ingredients',
    preg_match('/SELECT[\s\S]{0,700}ingredients[\s\S]{0,500}FROM products/', $admin) === 1);

$test('Product duplication inserts ingredients',
    preg_match('/INSERT INTO products[\s\S]{0,1200}ingredients/', $admin) === 1);

$test('Admin product query loads ingredients',
    str_contains($admin, 'p.ingredients'));

$test('Admin product search includes ingredients',
    preg_match('/description[\s\S]{0,300}ingredients/', $admin) === 1);

$test('Public product query loads ingredients',
    str_contains($menu, 'p.ingredients,'));

$test('Product card exposes ingredients',
    str_contains($menu, 'data-ingredients="<?= menu_e($product[\'ingredients\'] ?? \'\') ?>"'));

$test('Public search includes ingredients',
    str_contains($menu, "(\$product['ingredients'] ?? '')"));

$test('Product details include ingredients section',
    str_contains($menu, 'id="product-dialog-ingredients-section"'));

$test('Ingredients render as text, not HTML',
    str_contains($menu, 'ingredientsText.textContent = card.dataset.ingredients ||'));

$test('Empty ingredients are hidden',
    str_contains($menu, 'ingredientsSection.hidden ='));

$test('Albanian heading exists',
    str_contains($menu, "'ingredients' => 'Përbërësit'"));

$test('English heading exists',
    str_contains($menu, "'ingredients' => 'Ingredients'"));

$test('Turkish heading exists',
    str_contains($menu, "'ingredients' => 'İçindekiler'"));

$test('German heading exists',
    str_contains($menu, "'ingredients' => 'Zutaten'"));

$test('Allergens feature remains',
    str_contains($menu, 'product-dialog-allergens-section'));

$test('Diet labels feature remains',
    str_contains($menu, 'product-dialog-diet-section'));

$test('Featured products feature remains',
    str_contains($menu, 'p.is_featured'));

$test('Feature test is registered',
    str_contains($check, "'Product ingredients test' => 'bin/test-product-ingredients.php'"));

$passed = count(array_filter($checks, static fn (array $item): bool => $item[1]));
$failed = count($checks) - $passed;

echo PHP_EOL . $passed . '/' . count($checks) . ' passed.' . PHP_EOL;

exit($failed === 0 ? 0 : 1);
