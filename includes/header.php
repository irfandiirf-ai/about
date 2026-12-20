<?php
declare(strict_types=1);

if (!isset($pdo)) {
    require_once __DIR__ . '/../config/database.php';
    $pdo = get_db();
}
require_once __DIR__ . '/brand-icons.php';

$profile = $profile ?? ($pdo->query("SELECT * FROM profile WHERE id = 1")->fetch() ?: []);
$activePage = $activePage ?? 'home';
$pageTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' — ' . ($profile['full_name'] ?? 'Irfandi Abdillah')
    : ($profile['full_name'] ?? 'Irfandi Abdillah') . ' — Academic & Work Portfolio';
$pageDescription = $pageDescription ?? (($profile['full_name'] ?? 'Irfandi Abdillah') . ' — ' . ($profile['headline'] ?? ''));

$nameParts = preg_split('/\s+/', trim($profile['full_name'] ?? 'Irfandi Abdillah')) ?: ['I', 'A'];
$initials = mb_strtoupper(mb_substr($nameParts[0] ?? 'I', 0, 1) . mb_substr($nameParts[1] ?? 'A', 0, 1));
$shortBrandName = $nameParts[0] ?? 'Irfandi';

$notchItems = [
    ['id' => 'home', 'label' => 'Overview', 'href' => 'index.php', 'icon' => 'overview'],
    ['id' => 'about', 'label' => 'Experience', 'href' => 'about.php', 'icon' => 'experience'],
    ['id' => 'research', 'label' => 'Research', 'href' => 'research.php', 'icon' => 'research'],
    ['id' => 'projects', 'label' => 'Work', 'href' => 'projects.php', 'icon' => 'projects'],
    ['id' => 'mini-projects', 'label' => 'Mini Projects', 'href' => 'mini-projects.php', 'icon' => 'mini-projects'],
    ['id' => 'blog', 'label' => 'Blog', 'href' => 'blog.php', 'icon' => 'blog'],
    ['id' => 'contact', 'label' => 'Contact', 'href' => 'contact.php', 'icon' => 'contact'],
];

$activeItem = $notchItems[0];
foreach ($notchItems as $item) {
    if ($item['id'] === $activePage) {
        $activeItem = $item;
        break;
    }
}

if (!function_exists('notch_lucide_icon')) {
    function notch_lucide_icon(string $name, string $class = 'notch-icon'): string
    {
        $paths = match ($name) {
            'overview' => '<rect width="7" height="9" x="3" y="3" rx="1"></rect><rect width="7" height="5" x="14" y="3" rx="1"></rect><rect width="7" height="9" x="14" y="12" rx="1"></rect><rect width="7" height="5" x="3" y="16" rx="1"></rect>',
            'experience' => '<rect width="20" height="14" x="2" y="7" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>',
            'research' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>',
            'projects' => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"></path><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"></path><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"></path>',
            'mini-projects' => '<polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline>',
            'blog' => '<path d="M12 20h9"></path><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"></path>',
            'contact' => '<rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>',
            'command' => '<path d="M15 6v12a3 3 0 1 0 3-3H6a3 3 0 1 0 3 3V6a3 3 0 1 0-3 3h12a3 3 0 1 0-3-3"></path>',
            'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle>',
            'chevron-down' => '<path d="m6 9 6 6 6-6"></path>',
            'check' => '<path d="M20 6 9 17l-5-5"></path>',
            default => '<circle cx="12" cy="12" r="4"></circle>',
        };

        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
    }

    function notch_left_wing(): string
    {
        return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none" shape-rendering="geometricPrecision" class="notch-wing notch-wing-left"><path d="M 0 0 C 11.046 0 20 8.954 20 20 H 21 V -1 H 0 Z" fill="currentColor"/></svg>';
    }

    function notch_right_wing(): string
    {
        return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none" shape-rendering="geometricPrecision" class="notch-wing notch-wing-right"><path d="M 20 0 C 8.954 0 0 8.954 0 20 H -1 V -1 H 20 Z" fill="currentColor"/></svg>';
    }

    function notch_corner_left_wing(bool $bottom = false): string
    {
        $d = $bottom
            ? 'M -1 21 H 20 V 20 C 8.954 20 0 11.046 0 0 H -1 Z'
            : 'M -1 -1 H 20 V 0 C 8.954 0 0 8.954 0 20 H -1 Z';
        $cls = $bottom ? 'notch-wing notch-corner-bl' : 'notch-wing notch-corner-tl';
        return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none" shape-rendering="geometricPrecision" class="' . $cls . '"><path d="' . $d . '" fill="currentColor"/></svg>';
    }

    function notch_corner_right_wing(bool $bottom = false): string
    {
        $d = $bottom
            ? 'M 21 21 H 0 V 20 C 11.046 20 20 11.046 20 0 H 21 Z'
            : 'M 21 -1 H 0 V 0 C 11.046 0 20 8.954 20 20 H 21 Z';
        $cls = $bottom ? 'notch-wing notch-corner-br' : 'notch-wing notch-corner-tr';
        return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none" shape-rendering="geometricPrecision" class="' . $cls . '"><path d="' . $d . '" fill="currentColor"/></svg>';
    }
}

$fontPresets = get_font_presets();
$defaultFont = $profile['font_preset'] ?? 'editorial';
if (!isset($fontPresets[$defaultFont])) {
    $defaultFont = 'editorial';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-font="<?= e($defaultFont) ?>" data-default-font="<?= e($defaultFont) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('portfolio_theme');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
                var savedFont = localStorage.getItem('portfolio_font');
                var validFonts = ['editorial', 'swiss', 'scholar', 'studio', 'tech'];
                if (savedFont && validFonts.indexOf(savedFont) !== -1) {
                    document.documentElement.setAttribute('data-font', savedFont);
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;1,6..72,400&family=Outfit:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="has-notch-nav">
    <!-- Soft Atmospheric Light Refractions -->
    <div class="ambient-canvas" aria-hidden="true">
        <div class="ambient-orb orb-primary" data-parallax="0.14"></div>
        <div class="ambient-orb orb-secondary" data-parallax="-0.1"></div>
    </div>

    <!-- Top Reading Progress Line -->
    <div class="scroll-progress-track" aria-hidden="true">
        <div class="scroll-progress-bar" id="scrollProgressBar"></div>
    </div>

    <!-- ===================================================================
         ADAPTIVE NOTCH NAVIGATION BAR & VIEWPORT BEZEL FRAME
         =================================================================== -->
    <div class="notch-viewport-frame" aria-hidden="true">
        <div class="frame-edge frame-top"></div>
        <div class="frame-edge frame-bottom"></div>
        <div class="frame-edge frame-left"></div>
        <div class="frame-edge frame-right"></div>
        <!-- Viewport Corner Fillets -->
        <div class="frame-tablet-corners">
            <?= notch_corner_left_wing(false) ?>
            <?= notch_corner_right_wing(false) ?>
        </div>
        <div class="frame-bottom-corners">
            <?= notch_corner_left_wing(true) ?>
            <?= notch_corner_right_wing(true) ?>
        </div>
    </div>

    <!-- Mobile / Tablet Dropdown Backdrop Overlay -->
    <div class="notch-dropdown-backdrop" id="notchBackdrop" aria-hidden="true"></div>

    <!-- 1. Desktop Left Logo Notch (>= 1280px) -->
    <aside class="notch-surface notch-desktop-logo" aria-label="Brand logo notch">
        <a href="index.php" class="notch-logo-slot">
            <span class="notch-logo-badge"><?= e($initials) ?></span>
            <span class="notch-logo-name"><?= e($profile['full_name']) ?></span>
        </a>
        <?= notch_right_wing() ?>
        <?= notch_corner_left_wing(false) ?>
    </aside>

    <!-- 2. Desktop Center Menu Notch (>= 1280px) -->
    <header class="notch-surface notch-desktop-center" aria-label="Main navigation">
        <?= notch_left_wing() ?>
        <?= notch_right_wing() ?>

        <nav class="notch-items-row" id="notchDesktopNav" aria-label="Primary pages">
            <span class="notch-active-pill" id="notchActivePill" aria-hidden="true"></span>
            <?php foreach ($notchItems as $item): ?>
                <?php $isActive = ($item['id'] === $activePage); ?>
                <a
                    href="<?= e($item['href']) ?>"
                    data-notch-id="<?= e($item['id']) ?>"
                    class="notch-item <?= $isActive ? 'is-active' : '' ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                >
                    <span class="notch-item-inner">
                        <?= notch_lucide_icon($item['icon'], 'notch-item-icon') ?>
                        <span><?= e($item['label']) ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </nav>
    </header>

    <!-- 3. Desktop Right Action Notch (>= 1280px) -->
    <aside class="notch-surface notch-desktop-right" aria-label="Actions notch">
        <?= notch_left_wing() ?>
        <?= notch_corner_right_wing(false) ?>

        <div class="notch-actions-slot">
            <button type="button" class="notch-icon-circle font-picker-trigger" aria-label="Switch font style" title="Change Typography">
                <span class="notch-aa-label">Aa</span>
            </button>

            <button type="button" class="notch-icon-circle theme-toggle-trigger" aria-label="Switch theme" title="Light / Dark mode">
                <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                </svg>
                <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
            </button>

            <a href="admin.php" class="notch-admin-link" title="Admin Dashboard">
                <span>Admin</span>
                <?= notch_lucide_icon('user', 'notch-admin-icon') ?>
            </a>
        </div>
    </aside>

    <!-- 4. Tablet & Mobile Compact Notch Island (< 1280px) -->
    <div class="notch-surface notch-compact-island" id="notchCompactIsland">
        <?= notch_left_wing() ?>
        <?= notch_right_wing() ?>

        <div class="notch-compact-bar">
            <a href="index.php" class="notch-logo-slot">
                <span class="notch-logo-badge"><?= e($initials) ?></span>
                <span class="notch-logo-name-sm"><?= e($shortBrandName) ?></span>
            </a>

            <button
                type="button"
                class="notch-dropdown-trigger"
                id="notchDropdownTrigger"
                aria-expanded="false"
                aria-haspopup="listbox"
                aria-label="Toggle navigation menu"
            >
                <?= notch_lucide_icon($activeItem['icon'], 'notch-trigger-icon') ?>
                <span><?= e($activeItem['label']) ?></span>
                <?= notch_lucide_icon('chevron-down', 'notch-chevron') ?>
            </button>

            <div class="notch-actions-slot">
                <button type="button" class="notch-icon-circle font-picker-trigger" aria-label="Switch font style" title="Change Typography">
                    <span class="notch-aa-label">Aa</span>
                </button>
                <button type="button" class="notch-icon-circle theme-toggle-trigger" aria-label="Switch theme" title="Light / Dark mode">
                    <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                    </svg>
                    <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                </button>
                <a href="admin.php" class="notch-admin-link" aria-label="Admin Dashboard" title="Admin">
                    <?= notch_lucide_icon('user', 'notch-admin-icon') ?>
                </a>
            </div>
        </div>

        <!-- Expandable Dropdown Drawer -->
        <div class="notch-dropdown-drawer" id="notchDropdownDrawer" role="listbox" aria-label="Navigation options">
            <div class="notch-dropdown-inner">
                <div class="notch-dropdown-list">
                    <?php foreach ($notchItems as $item): ?>
                        <?php $isSelected = ($item['id'] === $activePage); ?>
                        <a
                            href="<?= e($item['href']) ?>"
                            role="option"
                            aria-selected="<?= $isSelected ? 'true' : 'false' ?>"
                            class="notch-dropdown-item <?= $isSelected ? 'is-selected' : '' ?>"
                        >
                            <span class="notch-dropdown-item-left">
                                <?= notch_lucide_icon($item['icon'], 'notch-dropdown-icon') ?>
                                <span><?= e($item['label']) ?></span>
                            </span>
                            <?php if ($isSelected): ?>
                                <?= notch_lucide_icon('check', 'notch-check-icon') ?>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Font Switcher Popover -->
    <div class="font-picker-popover glass-surface" id="fontPickerPopover" role="dialog" aria-label="Choose font style" hidden>
        <div class="font-picker-header">
            <span>Typography Style</span>
            <small>5 Alternatives</small>
        </div>
        <div class="font-picker-options">
            <?php foreach ($fontPresets as $presetKey => $presetMeta): ?>
                <button
                    type="button"
                    class="font-option-btn"
                    data-font-choice="<?= e($presetKey) ?>"
                >
                    <span class="font-option-sample" data-sample="<?= e($presetKey) ?>">Aa</span>
                    <span class="font-option-info">
                        <strong><?= e($presetMeta['label']) ?></strong>
                        <small><?= e($presetMeta['pair']) ?></small>
                    </span>
                    <span class="font-option-check" aria-hidden="true">✓</span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <main class="page-shell">
