from pathlib import Path
import re
import shutil
from datetime import datetime

path = Path("public/menu.php")
if not path.exists():
    raise SystemExit("HATA: public/menu.php bulunamadi.")

source = path.read_text(encoding="utf-8")

# PHP tarafindaki sorgulari, degiskenleri ve SEO mantigini koru.
# Yalnizca mevcut style blogunu ve HTML sunum katmanini yeniden tasarla.

css = r"""
<style>
:root {
    color-scheme: dark;
    --bg: #09090f;
    --panel: #11101a;
    --panel-2: #171323;
    --panel-3: #1c172b;
    --border: #29253a;
    --border-hover: #51436e;
    --purple: #a78bfa;
    --purple-strong: #8b5cf6;
    --text: #f5f3ff;
    --muted: #aaa3ba;
    --soft: #777087;
    --success: #42c995;
    --radius: 17px;
    font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

* { box-sizing: border-box; }

html {
    min-width: 320px;
    scroll-behavior: smooth;
    background: var(--bg);
}

body {
    margin: 0;
    min-height: 100vh;
    color: var(--text);
    background:
        radial-gradient(ellipse at 50% -15%, rgba(88, 54, 145, .24), transparent 43%),
        radial-gradient(ellipse at 100% 35%, rgba(74, 48, 120, .09), transparent 34%),
        var(--bg);
    font-size: 14px;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
}

body, button, input { font-family: inherit; }
button, a { -webkit-tap-highlight-color: transparent; }
a { color: inherit; }

[hidden] { display: none !important; }

.menu-shell {
    width: min(1040px, calc(100% - 40px));
    margin: 0 auto;
    padding: 22px 0 45px;
}

/* Brand bar */
.top {
    min-height: 58px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 0 0 17px;
    border-bottom: 1px solid rgba(255,255,255,.07);
}

.brand {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #f5f3ff;
    font-size: 19px;
    font-weight: 850;
    letter-spacing: -.8px;
}

.brand::before {
    content: "";
    width: 9px;
    height: 9px;
    border-radius: 3px;
    background: var(--purple);
    box-shadow: 0 0 18px rgba(167,139,250,.75);
    transform: rotate(45deg);
}

.languages {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 5px;
}

.languages a {
    min-width: 37px;
    padding: 7px 9px;
    border: 1px solid transparent;
    border-radius: 8px;
    color: var(--muted);
    font-size: 10px;
    font-weight: 800;
    text-align: center;
    text-decoration: none;
    transition: .2s ease;
}

.languages a:hover,
.languages a.selected {
    border-color: rgba(167,139,250,.35);
    color: #e9ddff;
    background: rgba(139,92,246,.13);
}

/* Restaurant identity */
.restaurant-header {
    position: relative;
    display: grid;
    grid-template-columns: 104px minmax(0,1fr);
    align-items: center;
    gap: 24px;
    margin: 30px 0 34px;
    padding: 29px;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 22px;
    background:
        radial-gradient(ellipse at 90% 0%, rgba(139,92,246,.18), transparent 48%),
        linear-gradient(135deg, #171323, #100f18 75%);
    box-shadow: 0 22px 65px rgba(0,0,0,.22);
}

.restaurant-header::after {
    position: absolute;
    right: -70px;
    bottom: -125px;
    width: 260px;
    height: 260px;
    border: 1px solid rgba(167,139,250,.12);
    border-radius: 50%;
    content: "";
    pointer-events: none;
}

.restaurant-logo,
.restaurant-logo-placeholder {
    position: relative;
    z-index: 1;
    display: flex;
    width: 104px;
    height: 104px;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(167,139,250,.3);
    border-radius: 19px;
    background: linear-gradient(145deg, #29203e, #171323);
    color: var(--purple);
    object-fit: cover;
    font-size: 38px;
    font-weight: 850;
    box-shadow: 0 10px 30px rgba(0,0,0,.25);
}

.restaurant-copy { position: relative; z-index: 1; min-width: 0; }

.restaurant-eyebrow {
    margin: 0 0 7px;
    color: var(--purple);
    font-size: 10px;
    font-weight: 850;
    letter-spacing: 2px;
}

.restaurant-header h1 {
    margin: 0;
    color: var(--text);
    font-size: clamp(25px, 4vw, 37px);
    font-weight: 850;
    line-height: 1.15;
    letter-spacing: -1.5px;
    overflow-wrap: anywhere;
}

.restaurant-description {
    max-width: 680px;
    margin: 10px 0 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.75;
}

.restaurant-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 9px 18px;
    margin-top: 16px;
    color: #c4bbd5;
    font-size: 11px;
}

.restaurant-meta span,
.restaurant-meta a {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #c4bbd5;
    text-decoration: none;
}

.restaurant-meta span::before { content: "⌖"; color: var(--purple); }
.restaurant-meta a::before { content: "↗"; color: var(--purple); }

/* Menu heading and search */
.menu-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 15px;
    margin: 0 0 17px;
}

.menu-heading h2 {
    margin: 0;
    color: var(--text);
    font-size: 25px;
    font-weight: 820;
    letter-spacing: -.9px;
}

.product-count {
    padding: 6px 10px;
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--purple);
    background: rgba(139,92,246,.08);
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.search-box {
    position: relative;
    margin: 0 0 23px;
}

.search-box input {
    display: block;
    width: 100%;
    height: 49px;
    padding: 0 48px 0 17px;
    outline: none;
    border: 1px solid var(--border);
    border-radius: 11px;
    color: var(--text);
    background: rgba(17,16,26,.92);
    font-size: 13px;
    transition: .2s ease;
}

.search-box input::placeholder { color: var(--soft); }

.search-box input:focus {
    border-color: var(--purple-strong);
    box-shadow: 0 0 0 3px rgba(139,92,246,.12);
}

.search-icon {
    position: absolute;
    top: 50%;
    right: 17px;
    color: var(--purple);
    font-size: 22px;
    transform: translateY(-50%);
    pointer-events: none;
}

/* Main menu layout */
.menu-layout {
    display: grid;
    grid-template-columns: 220px minmax(0,1fr);
    align-items: start;
    gap: 23px;
}

.category-overview {
    position: sticky;
    top: 18px;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: rgba(17,16,26,.92);
}

.category-overview-label {
    margin: 3px 9px 10px;
    color: var(--soft);
    font-size: 9px;
    font-weight: 850;
    letter-spacing: 1.7px;
    text-transform: uppercase;
}

.category-grid {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.category-tile {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 9px;
    min-height: 43px;
    padding: 10px 11px;
    border: 1px solid transparent;
    border-radius: 9px;
    color: #b9b1c9;
    background: transparent;
    font-size: 12px;
    font-weight: 650;
    text-decoration: none;
    transition: .18s ease;
}

.category-tile::after {
    content: "›";
    color: #716987;
    font-size: 19px;
    line-height: 1;
}

.category-tile:hover {
    color: #fff;
    background: rgba(255,255,255,.035);
}

.category-tile.active {
    border-color: rgba(167,139,250,.24);
    color: #eee8ff;
    background: linear-gradient(100deg, rgba(139,92,246,.19), rgba(139,92,246,.06));
}

.category-tile.active::after { color: var(--purple); }

.menu-content {
    min-width: 0;
    padding: 21px;
    border: 1px solid var(--border);
    border-radius: 15px;
    background: linear-gradient(150deg, rgba(19,17,29,.98), rgba(14,13,21,.98));
    box-shadow: 0 16px 45px rgba(0,0,0,.15);
}

.category-section { min-width: 0; }

.category-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 16px;
    border-bottom: 1px solid var(--border);
}

.category-title-row h2 {
    margin: 0;
    color: var(--text);
    font-size: 21px;
    font-weight: 820;
    letter-spacing: -.7px;
    overflow-wrap: anywhere;
}

.category-title-row span {
    color: var(--soft);
    font-size: 10px;
    white-space: nowrap;
}

.category-description {
    margin: 13px 0 3px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
}

.category-empty,
.empty {
    margin-top: 15px;
    padding: 25px;
    border: 1px dashed var(--border-hover);
    border-radius: 11px;
    color: var(--muted);
    text-align: center;
}

/* Product rows */
.product-list { display: flex; flex-direction: column; }

.product-card {
    display: grid;
    grid-template-columns: 104px minmax(0,1fr);
    align-items: center;
    gap: 17px;
    min-width: 0;
    padding: 17px 0;
    border-bottom: 1px solid rgba(255,255,255,.065);
    cursor: pointer;
    transition: background .18s ease;
}

.product-card:last-child { border-bottom: 0; }
.product-card:hover .product-info h3 { color: var(--purple); }

.product-media {
    width: 104px;
    height: 91px;
    overflow: hidden;
    border: 1px solid var(--border);
    border-radius: 12px;
    background: linear-gradient(145deg, #211a31, #15121f);
}

.product-media img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .3s ease;
}

.product-card:hover .product-media img { transform: scale(1.045); }

.product-media-placeholder {
    display: flex;
    width: 100%;
    height: 100%;
    align-items: center;
    justify-content: center;
    color: rgba(167,139,250,.75);
    font-size: 27px;
    font-weight: 850;
}

.product-content { min-width: 0; }

.product-topline {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
}

.product-info { min-width: 0; }

.product-info h3 {
    margin: 0;
    color: #f1edfa;
    font-size: 14px;
    font-weight: 760;
    line-height: 1.4;
    transition: color .18s ease;
    overflow-wrap: anywhere;
}

.product-info p {
    display: -webkit-box;
    margin: 5px 0 0;
    overflow: hidden;
    color: #9991a9;
    font-size: 11px;
    line-height: 1.65;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.price {
    flex: 0 0 auto;
    padding: 6px 9px;
    border: 1px solid rgba(167,139,250,.23);
    border-radius: 8px;
    color: #d9caff;
    background: rgba(139,92,246,.10);
    font-size: 12px;
    font-weight: 850;
    white-space: nowrap;
}

.featured-badge {
    display: inline-flex;
    margin-bottom: 5px;
    color: #c5a9ff;
    font-size: 9px;
    font-weight: 850;
    letter-spacing: .4px;
}

/* Product detail */
.product-dialog {
    width: min(470px, calc(100% - 28px));
    max-width: 470px;
    max-height: min(88vh, 760px);
    padding: 0;
    overflow: auto;
    border: 1px solid var(--border-hover);
    border-radius: 18px;
    color: var(--text);
    background: #12101b;
    box-shadow: 0 25px 100px rgba(0,0,0,.65);
}

.product-dialog::backdrop { background: rgba(4,3,8,.82); backdrop-filter: blur(5px); }

.product-dialog-content { padding: 23px; }

.product-dialog-image {
    display: block;
    width: 100%;
    max-height: 240px;
    margin-bottom: 19px;
    border-radius: 12px;
    object-fit: cover;
}

.product-dialog-content h2 {
    margin: 0 0 9px;
    color: var(--text);
    font-size: 22px;
    font-weight: 830;
    line-height: 1.3;
}

.product-dialog-description,
.product-dialog-ingredients p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.75;
}

.product-dialog-content section { margin-top: 18px; }

.product-dialog-content section h3 {
    margin: 0 0 8px;
    color: var(--purple);
    font-size: 10px;
    font-weight: 850;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.product-dialog-content ul {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.product-dialog-content li {
    padding: 6px 9px;
    border: 1px solid var(--border);
    border-radius: 7px;
    color: #c9c0d8;
    background: var(--panel-2);
    font-size: 10px;
}

.product-dialog-price {
    margin-top: 17px;
    color: #d8c6ff;
    font-size: 19px;
    font-weight: 850;
}

.product-dialog-actions { margin-top: 22px; }

.product-dialog-close {
    width: 100%;
    min-height: 45px;
    border: 1px solid rgba(167,139,250,.4);
    border-radius: 9px;
    color: #f4edff;
    background: linear-gradient(110deg, #7045c7, #8b5cf6);
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
}

.contact {
    margin-top: 25px;
    padding: 22px;
    border: 1px solid var(--border);
    border-radius: 14px;
    background: var(--panel);
    text-align: center;
}

.contact h2 { margin: 0 0 5px; font-size: 16px; font-weight: 800; }
.contact p { color: var(--muted); font-size: 12px; }

.contact a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    margin-top: 5px;
    padding: 0 17px;
    border: 1px solid rgba(167,139,250,.35);
    border-radius: 8px;
    color: #eee6ff;
    background: rgba(139,92,246,.15);
    font-size: 11px;
    font-weight: 800;
    text-decoration: none;
}

.search-empty {
    display: none;
    margin-top: 15px;
    padding: 20px;
    border: 1px dashed var(--border-hover);
    border-radius: 10px;
    color: var(--muted);
    text-align: center;
}

.back-top {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 30;
    display: flex;
    width: 43px;
    height: 43px;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--border-hover);
    border-radius: 12px;
    color: var(--purple);
    background: rgba(17,16,26,.94);
    font-size: 20px;
    text-decoration: none;
    box-shadow: 0 8px 25px rgba(0,0,0,.3);
    backdrop-filter: blur(12px);
}

footer {
    padding: 22px 0 4px;
    color: var(--soft);
    font-size: 10px;
    text-align: center;
}

footer a {
    color: #c4b0ff;
    font-weight: 850;
    letter-spacing: .2px;
    text-decoration: none;
}

@media (max-width: 700px) {
    .menu-shell { width: min(100% - 28px, 560px); padding-top: 14px; }
    .restaurant-header { grid-template-columns: 76px minmax(0,1fr); gap: 16px; padding: 20px; margin: 21px 0 27px; border-radius: 17px; }
    .restaurant-logo, .restaurant-logo-placeholder { width: 76px; height: 76px; border-radius: 14px; font-size: 29px; }
    .restaurant-header h1 { font-size: 25px; }
    .restaurant-description { font-size: 12px; }
    .menu-layout { display: block; }
    .category-overview { position: static; margin-bottom: 12px; padding: 9px; overflow: hidden; }
    .category-overview-label { margin: 2px 7px 7px; }
    .category-grid { flex-direction: row; gap: 6px; overflow-x: auto; padding-bottom: 2px; scrollbar-width: none; }
    .category-grid::-webkit-scrollbar { display: none; }
    .category-tile { flex: 0 0 auto; min-height: 37px; padding: 8px 12px; border-color: var(--border); white-space: nowrap; font-size: 11px; }
    .category-tile::after { display: none; }
    .menu-content { padding: 16px; }
    .category-title-row h2 { font-size: 19px; }
}

@media (max-width: 430px) {
    .menu-shell { width: calc(100% - 22px); }
    .top { min-height: 49px; }
    .brand { font-size: 17px; }
    .languages { gap: 2px; }
    .languages a { min-width: 31px; padding: 6px 5px; font-size: 9px; }
    .restaurant-header { grid-template-columns: 62px minmax(0,1fr); gap: 13px; padding: 16px; }
    .restaurant-logo, .restaurant-logo-placeholder { width: 62px; height: 62px; border-radius: 12px; font-size: 24px; }
    .restaurant-header h1 { font-size: 22px; letter-spacing: -.8px; }
    .restaurant-eyebrow { font-size: 8px; }
    .restaurant-meta { gap: 7px 12px; font-size: 10px; }
    .menu-heading h2 { font-size: 22px; }
    .product-card { grid-template-columns: 83px minmax(0,1fr); gap: 11px; padding: 14px 0; }
    .product-media { width: 83px; height: 79px; border-radius: 9px; }
    .product-info h3 { font-size: 12px; }
    .product-info p { font-size: 10px; -webkit-line-clamp: 2; }
    .price { padding: 5px 7px; font-size: 10px; }
    .product-topline { gap: 7px; }
    .menu-content { padding: 13px; }
    .category-title-row h2 { font-size: 17px; }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        scroll-behavior: auto !important;
        transition-duration: .01ms !important;
    }
}
</style>
"""

# Style blogunu guvenli sekilde degistir.
pattern = re.compile(r"<style\b[^>]*>.*?</style>", re.I | re.S)
matches = list(pattern.finditer(source))
if len(matches) != 1:
    raise SystemExit(f"HATA: Bir adet style blogu bekleniyordu, bulunan: {len(matches)}. Dosya degistirilmedi.")

updated = pattern.sub(css.strip(), source, count=1)

# Eski menu gruplari bolumunu yeni iki kolonlu menu yapisina al.
start_marker = '        <section class="category-overview" aria-label="Menu categories">'
end_marker = '        <div class="search-empty" id="search-empty">'

start = updated.find(start_marker)
end = updated.find(end_marker, start)

if start < 0 or end < 0:
    raise SystemExit("HATA: Kategori HTML bolumu beklenen yapida degil. Dosya degistirilmedi.")

new_markup = r'''        <div class="menu-layout">
            <section class="category-overview" aria-label="Menu categories">
                <p class="category-overview-label">Categories</p>
                <div class="category-grid" role="tablist">
                    <?php foreach ($groups as $index => $group): ?>
                        <a
                            class="category-tile<?= $index === array_key_first($groups) ? ' active' : '' ?>"
                            href="#<?= menu_e($group['id']) ?>"
                            data-category-link
                            role="tab"
                            aria-selected="<?= $index === array_key_first($groups) ? 'true' : 'false' ?>"
                        ><?= menu_e($group['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="menu-content" id="menu-groups">
                <?php $firstGroup = true; ?>
                <?php foreach ($groups as $group): ?>
                    <section
                        class="category-section<?= $firstGroup ? ' active' : '' ?>"
                        id="<?= menu_e($group['id']) ?>"
                        data-category
                        <?= $firstGroup ? '' : 'hidden' ?>
                    >
                        <div class="category-title-row">
                            <h2><?= menu_e($group['name']) ?></h2>
                            <span><?= count($group['products']) ?> <?= menu_e($t['products']) ?></span>
                        </div>

                        <?php if (!empty($group['description'])): ?>
                            <p class="category-description">
                                <?= nl2br(menu_e($group['description'])) ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!$group['products']): ?>
                            <div class="category-empty">
                                <?php
                                $emptyText = [
                                    'sq' => 'Nuk ka produkte në këtë kategori.',
                                    'en' => 'No products in this category yet.',
                                    'tr' => 'Bu kategoride henüz ürün yok.',
                                    'de' => 'Noch keine Produkte in dieser Kategorie.',
                                ];
                                ?>
                                <?= menu_e($emptyText[$language] ?? $emptyText['en']) ?>
                            </div>
                        <?php else: ?>
                            <div class="product-list">
                                <?php foreach ($group['products'] as $product): ?>
                                    <?php
                                    $formattedPrice = number_format(
                                        (float) $product['price'],
                                        $priceDecimals,
                                        $priceSeparators['decimal'],
                                        $priceSeparators['thousands']
                                    );

                                    $displayPrice = ($restaurant['currency_position'] ?? 'after') === 'before'
                                        ? $currencySymbol . ' ' . $formattedPrice
                                        : $formattedPrice . ' ' . $currencySymbol;

                                    $hasImage = !empty($restaurant['show_product_images'])
                                        && !empty($product['image_path']);
                                    ?>
                                    <article
                                        class="product-card"
                                        data-product
                                        role="button"
                                        tabindex="0"
                                        aria-haspopup="dialog"
                                        data-name="<?= menu_e($product['name']) ?>"
                                        data-description="<?= menu_e($product['description'] ?? '') ?>"
                                        data-ingredients="<?= menu_e($product['ingredients'] ?? '') ?>"
                                        data-price="<?= menu_e($displayPrice) ?>"
                                        data-allergens="<?= menu_e(implode(',', $product['allergens'] ?? [])) ?>"
                                        data-diet-labels="<?= menu_e(implode(',', $product['diet_labels'] ?? [])) ?>"
                                        data-image="<?= menu_e($hasImage ? (string) $product['image_path'] : '') ?>"
                                        data-search="<?= menu_e(mb_strtolower(
                                            $product['name'] . ' ' .
                                            ($product['description'] ?? '') . ' ' .
                                            ($product['ingredients'] ?? ''),
                                            'UTF-8'
                                        )) ?>"
                                    >
                                        <?php if ($hasImage): ?>
                                            <div class="product-media">
                                                <img
                                                    src="<?= menu_e($product['image_path']) ?>"
                                                    alt="<?= menu_e($product['name']) ?>"
                                                    loading="lazy"
                                                    decoding="async"
                                                >
                                            </div>
                                        <?php endif; ?>

                                        <div class="product-content">
                                            <div class="product-topline">
                                                <div class="product-info">
                                                    <?php if ((int) $product['is_featured'] === 1): ?>
                                                        <span class="featured-badge">
                                                            ★ <?= menu_e($featuredLabels[$language]) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <h3><?= menu_e($product['name']) ?></h3>
                                                    <?php if (!empty($product['description'])): ?>
                                                        <p><?= menu_e($product['description']) ?></p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="price"><?= menu_e($displayPrice) ?></div>
                                            </div>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                    <?php $firstGroup = false; ?>
                <?php endforeach; ?>
            </div>
        </div>

'''

updated = updated[:start] + new_markup + updated[end:]

# JS kategori secimi: mobil/masaustu ayni sekilde calisir.
# Arama yapilirken sadece eslesen kategoriler gorunur.
js_start = updated.find('(function () {', updated.find('id="search-empty"'))
js_end = updated.find('</script>', js_start)

if js_start < 0 or js_end < 0:
    raise SystemExit("HATA: Menu JavaScript blogu bulunamadi. Dosya degistirilmedi.")

new_js = r'''(function () {
    'use strict';

    const search = document.getElementById('menu-search');
    const products = Array.from(document.querySelectorAll('[data-product]'));
    const categories = Array.from(document.querySelectorAll('[data-category]'));
    const links = Array.from(document.querySelectorAll('[data-category-link]'));
    const count = document.getElementById('product-count');
    const empty = document.getElementById('search-empty');

    const productLabel = <?= json_encode(
        $t['products'],
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    function normalize(value) {
        let result = String(value || '').toLocaleLowerCase();
        if (typeof result.normalize === 'function') {
            result = result.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        return result.trim();
    }

    function activateCategory(id, updateHash) {
        let selected = false;

        categories.forEach(function (category) {
            const active = category.id === id;
            category.classList.toggle('active', active);
            category.hidden = !active;
            if (active) selected = true;
        });

        links.forEach(function (link) {
            const active = link.getAttribute('href') === '#' + id;
            link.classList.toggle('active', active);
            link.setAttribute('aria-selected', active ? 'true' : 'false');
            if (active) {
                link.setAttribute('aria-current', 'true');
                link.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest',
                    inline: 'center'
                });
            } else {
                link.removeAttribute('aria-current');
            }
        });

        if (selected && updateHash && history.replaceState) {
            history.replaceState(null, '', '#' + id);
        }
        return selected;
    }

    links.forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            const id = (link.getAttribute('href') || '').slice(1);
            if (search && search.value.trim() !== '') {
                search.value = '';
                filterProducts();
            }
            activateCategory(id, true);
        });
    });

    function filterProducts() {
        const query = normalize(search ? search.value : '');
        let visibleCount = 0;

        products.forEach(function (product) {
            const content = normalize(product.getAttribute('data-search') || '');
            const visible = content.indexOf(query) !== -1;
            product.hidden = !visible;
            if (visible) visibleCount++;
        });

        categories.forEach(function (category) {
            const matching = Array.from(
                category.querySelectorAll('[data-product]')
            ).some(function (item) {
                return !item.hidden;
            });
            category.dataset.hasMatches = matching ? '1' : '0';
        });

        links.forEach(function (link) {
            const id = (link.getAttribute('href') || '').slice(1);
            const category = document.getElementById(id);
            link.hidden = query !== '' &&
                !(category && category.dataset.hasMatches === '1');
        });

        if (query !== '') {
            const firstMatch = categories.find(function (category) {
                return category.dataset.hasMatches === '1';
            });
            if (firstMatch) {
                activateCategory(firstMatch.id, false);
            } else {
                categories.forEach(function (category) {
                    category.hidden = true;
                });
            }
        } else if (categories.length) {
            const current = categories.find(function (category) {
                return category.classList.contains('active');
            });
            activateCategory(current ? current.id : categories[0].id, false);
        }

        if (count) count.textContent = visibleCount + ' ' + productLabel;
        if (empty) empty.style.display =
            query !== '' && visibleCount === 0 ? 'block' : 'none';
    }

    if (search) search.addEventListener('input', filterProducts);

    const initialHash = decodeURIComponent(location.hash.slice(1));
    if (initialHash && activateCategory(initialHash, false)) {
        // Valid category hash.
    } else if (categories.length) {
        activateCategory(categories[0].id, false);
    }
})();
'''

updated = updated[:js_start] + new_js + updated[js_end:]

# Once style block is replaced, old colors must not remain in active CSS.
if "menu-layout" not in updated or "category-overview-label" not in updated:
    raise SystemExit("HATA: Yeni tasarim yapisi dogrulanamadi. Dosya degistirilmedi.")

backup = path.with_name(
    "menu.php.backup-" + datetime.now().strftime("%Y%m%d-%H%M%S")
)
shutil.copy2(path, backup)
path.write_text(updated, encoding="utf-8")

print("OK: public/menu.php bastan tasarlandi.")
print(f"Yedek: {backup}")
print("Korunanlar: PHP sorgulari, ceviriler, fiyatlar, SEO, urun detaylari, alerjenler.")
