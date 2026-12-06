<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$pdo = get_db();
$profile = $pdo->query("SELECT * FROM profile WHERE id = 1")->fetch() ?: [];
$projects = $pdo->query("SELECT * FROM projects ORDER BY sort_order ASC, year DESC, id DESC")->fetchAll();

$preferredCategories = ['Website', 'Product Packaging', 'Video Editing'];
$projectCategories = [];
foreach ($preferredCategories as $cat) {
    foreach ($projects as $p) {
        if (strcasecmp($p['category'], $cat) === 0 && !in_array($p['category'], $projectCategories, true)) {
            $projectCategories[] = $p['category'];
        }
    }
}
foreach ($projects as $p) {
    if (!in_array($p['category'], $projectCategories, true)) {
        $projectCategories[] = $p['category'];
    }
}

$featuredProjects = array_values(array_filter($projects, static fn(array $p): bool => (int) $p['featured'] === 1));
if (count($featuredProjects) === 0) {
    $featuredProjects = array_slice($projects, 0, 5);
}

$activePage = 'projects';
$pageTitle = 'Selected Work';
$pageDescription = 'Websites, product packaging designs, and video editing work by ' . ($profile['full_name'] ?? 'Irfandi Abdillah') . '.';
require __DIR__ . '/includes/header.php';
?>

<!-- PAGE HEADER -->
<section class="page-intro">
    <div class="container page-intro-grid" data-scroll="up">
        <div>
            <span class="section-eyebrow">Archive &amp; Live Work</span>
            <h1>Projects</h1>
            <p>Automotive dealer websites under MAS Group, retail and automotive packaging designs, and corporate video editing.</p>
        </div>
    </div>
</section>

<?php if (!empty($featuredProjects)): ?>
    <?php
        $deckProjects = $featuredProjects;
        $deckFallbackHref = '#projectsGrid';
        require __DIR__ . '/includes/project-deck.php';
    ?>
<?php endif; ?>

<section class="section-pad section-divider">
    <div class="container">
        <!-- Filter Bar -->
        <div class="filter-bar-wrap" data-scroll="up">
            <span class="section-eyebrow" style="margin-bottom: 0;">Directory (<?= count($projects) ?>)</span>
            <div class="sliding-tabs glass-surface" id="projectFilterTabs" role="tablist" aria-label="Filter projects by category">
                <div class="sliding-pill-indicator" id="slidingPillIndicator" aria-hidden="true"></div>
                <button type="button" class="filter-tab active" data-filter="all" role="tab" aria-selected="true">
                    All <span class="tab-count"><?= count($projects) ?></span>
                </button>
                <?php foreach ($projectCategories as $cat): ?>
                    <?php $catCount = count(array_filter($projects, static fn(array $p): bool => $p['category'] === $cat)); ?>
                    <button type="button" class="filter-tab" data-filter="<?= e($cat) ?>" role="tab" aria-selected="false">
                        <?= brand_icon_for_category($cat, 'brand-svg-icon is-xs') ?>
                        <span><?= e($cat) ?></span>
                        <span class="tab-count"><?= $catCount ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Projects Grid -->
        <div class="projects-grid" id="projectsGrid">
            <?php foreach ($projects as $i => $proj): ?>
                <?php
                    $isPackaging = stripos((string) ($proj['category'] ?? ''), 'packaging') !== false;
                    if ($isPackaging) {
                        $cardDelay = ($i % 3) * 85;
                        require __DIR__ . '/includes/packaging-card.php';
                        continue;
                    }
                    $projFileExists = !empty($proj['image_path']) && file_exists(__DIR__ . '/' . $proj['image_path']);
                    $projIsPdf = $projFileExists && is_pdf_file($proj['image_path']);
                ?>
                <article class="project-card glass-card" data-category="<?= e($proj['category']) ?>" data-scroll="up" style="--delay: <?= ($i % 3) * 85 ?>ms">
                    <div class="project-preview">
                        <?php if ($projFileExists): ?>
                            <?php if ($projIsPdf): ?>
                                <a href="<?= e($proj['image_path']) ?>" target="_blank" rel="noopener noreferrer" class="project-pdf-thumb" aria-label="<?= e($proj['title']) ?>">
                                    <canvas class="pdf-canvas" data-pdf-src="<?= e($proj['image_path']) ?>"></canvas>
                                </a>
                            <?php else: ?>
                                <img src="<?= e($proj['image_path']) ?>" alt="<?= e($proj['title']) ?>" loading="lazy">
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="project-placeholder">
                                <div class="placeholder-top-meta">
                                    <span class="meta-label-with-icon"><?= brand_icon_for_category($proj['category'], 'brand-svg-icon is-xs') ?> <?= e($proj['category']) ?></span>
                                    <span><?= e($proj['year']) ?></span>
                                </div>
                                <div class="placeholder-brand">
                                    <strong><?= e($proj['title']) ?></strong>
                                    <?php if (!empty($proj['project_url'])): ?>
                                        <small><?= e((string) parse_url($proj['project_url'], PHP_URL_HOST)) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="project-body">
                        <h3 class="project-title"><?= e($proj['title']) ?></h3>
                        <?php if (!empty($proj['subtitle'])): ?>
                            <p class="project-subtitle"><?= e($proj['subtitle']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($proj['description'])): ?>
                            <p class="project-desc"><?= e($proj['description']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($proj['project_url']) || $projIsPdf): ?>
                            <div class="project-footer" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                <?php if (!empty($proj['project_url'])): ?>
                                    <a href="<?= e($proj['project_url']) ?>" target="_blank" rel="noopener noreferrer" class="project-link">
                                        <span><?= e((string) parse_url($proj['project_url'], PHP_URL_HOST) ?: 'Open link') ?></span>
                                        <span>↗</span>
                                    </a>
                                <?php endif; ?>
                                <?php if ($projIsPdf): ?>
                                    <a href="<?= e($proj['image_path']) ?>" target="_blank" rel="noopener noreferrer" class="project-link" data-pdf-preview data-pdf-title="<?= e($proj['title']) ?>">
                                        <span>Open PDF</span>
                                        <span>↗</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
