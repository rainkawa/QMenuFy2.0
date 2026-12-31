<?php

declare(strict_types=1);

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
$check = file_get_contents($checkPath);

$checks = [
    'Native dialog API is used when available' =>
        str_contains($menu, "typeof dialog.showModal === 'function'"),

    'Fallback dialog CSS exists' =>
        str_contains($menu, '.product-dialog.is-fallback-open {'),

    'Fallback dialog is displayed above page content' =>
        str_contains($menu, 'z-index: 1000;'),

    'Fallback dialog uses fixed positioning' =>
        str_contains($menu, 'position: fixed;'),

    'Fallback dialog has a visible backdrop effect' =>
        str_contains($menu, '0 0 0 100vmax rgba(4,3,8,.82)'),

    'Fallback dialog receives accessible dialog role' =>
        str_contains($menu, "dialog.setAttribute('role', 'dialog')"),

    'Fallback dialog announces modal state' =>
        str_contains($menu, "dialog.setAttribute('aria-modal', 'true')"),

    'Fallback dialog focuses its close button' =>
        str_contains($menu, 'closeButton.focus();'),

    'Shared dialog close function exists' =>
        str_contains($menu, 'function closeProductDialog()'),

    'Fallback dialog removes open state when closed' =>
        str_contains($menu, "dialog.removeAttribute('open')"),

    'Fallback dialog removes its fallback class when closed' =>
        str_contains($menu, "dialog.classList.remove('is-fallback-open')"),

    'Close button uses shared close function' =>
        str_contains($menu, 'closeProductDialog();'),

    'Clicking dialog backdrop closes the dialog' =>
        str_contains($menu, 'if (event.target === dialog)'),

    'Escape key closes fallback dialog' =>
        str_contains($menu, "event.key === 'Escape'"),

    'Escape handling is limited to fallback dialog' =>
        str_contains($menu, "dialog.classList.contains('is-fallback-open')"),

    'Focus returns to the product that opened the dialog' =>
        str_contains($menu, 'lastTrigger.focus();'),

    'Search normalization checks normalize support' =>
        str_contains($menu, "typeof result.normalize === 'function'"),

    'Search normalization has a lowercase fallback' =>
        str_contains($menu, "String(value || '').toLocaleLowerCase()"),

    'Search matching uses indexOf compatibility fallback' =>
        str_contains($menu, 'content.indexOf(query) !== -1'),

    'Allergen list avoids replaceChildren dependency' =>
        str_contains($menu, 'while (allergenList.firstChild)') &&
        !str_contains($menu, 'allergenList.replaceChildren()'),

    'Diet list avoids replaceChildren dependency' =>
        str_contains($menu, 'while (dietList.firstChild)') &&
        !str_contains($menu, 'dietList.replaceChildren()'),

    'Product keyboard activation remains available' =>
        str_contains($menu, "event.key === 'Enter' || event.key === ' '"),

    'Product detail content remains text-only' =>
        str_contains($menu, 'title.textContent = card.dataset.name'),

    'Public menu search remains available' =>
        str_contains($menu, "search.addEventListener('input'"),

    'Reduced motion preference remains supported' =>
        str_contains($menu, '@media (prefers-reduced-motion: reduce)'),

    'Browser compatibility test is registered in system check' =>
        str_contains($check, "'Browser compatibility test' => 'bin/test-browser-compatibility.php'"),
];

$passed = 0;
$failed = 0;

echo "========================================\n";
echo " QMenuFy BROWSER COMPATIBILITY TEST\n";
echo "========================================\n";

foreach ($checks as $name => $result) {
    echo ($result ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;

    if ($result) {
        $passed++;
    } else {
        $failed++;
    }
}

echo "----------------------------------------\n";
echo "{$passed}/" . count($checks) . " passed.\n";

if ($failed > 0) {
    exit(1);
}

echo "BROWSER COMPATIBILITY TEST PASSED.\n";
