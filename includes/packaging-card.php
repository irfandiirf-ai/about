<?php
declare(strict_types=1);

/**
 * Product Packaging Showcase Card Partial
 * Expects $proj (project row array) and optional $cardDelay (int ms).
 */
$cardDelay = $cardDelay ?? 0;
$rootDir = dirname(__DIR__);

$rawImages = [];
if (!empty($proj['image_path']) && !is_pdf_file($proj['image_path']) && file_exists($rootDir . '/' . $proj['image_path'])) {
    $rawImages[] = (string) $proj['image_path'];
}
foreach (parse_gallery_images($proj['gallery_images'] ?? '[]') as $gPath) {
    if (file_exists($rootDir . '/' . $gPath)) {
        $rawImages[] = $gPath;
    }
}
$productImages = array_values(array_unique($rawImages));
$projPdf = !empty($proj['image_path']) && is_pdf_file($proj['image_path']) && file_exists($rootDir . '/' . $proj['image_path'])
    ? (string) $proj['image_path']
    : '';
?>
<article class="project-card project-packaging-card glass-card" data-category="<?= e($proj['category']) ?>" data-scroll="up" style="--delay: <?= (int) $cardDelay ?>ms">
    <div class="packaging-stage">
        <?php if (!empty($productImages)): ?>
            <button
                type="button"
                class="packaging-stage-trigger"
                data-lightbox-src="<?= e($productImages[0]) ?>"
                data-lightbox-title="<?= e($proj['title']) ?>"
                aria-label="Zoom <?= e($proj['title']) ?> product photo"
            >
                <img
                    src="<?= e($productImages[0]) ?>"
                    alt="<?= e($proj['title']) ?> product packaging"
                    class="packaging-stage-img"
                    loading="lazy"
                >
            </button>
            <?php if (count($productImages) > 1): ?>
                <span class="packaging-count-pill mono-inline"><?= count($productImages) ?> photos</span>
            <?php endif; ?>
        <?php elseif ($projPdf !== ''): ?>
            <a href="<?= e($projPdf) ?>" target="_blank" rel="noopener noreferrer" class="project-pdf-thumb" data-pdf-preview data-pdf-title="<?= e($proj['title']) ?>" aria-label="<?= e($proj['title']) ?>">
                <canvas class="pdf-canvas" data-pdf-src="<?= e($projPdf) ?>"></canvas>
            </a>
        <?php else: ?>
            <div class="packaging-empty-stage">
                <div class="packaging-empty-icon">
                    <?= brand_icon('packaging', 'brand-svg-icon') ?>
                </div>
                <strong><?= e($proj['title']) ?></strong>
                <span>Product Gallery</span>
            </div>
        <?php endif; ?>
    </div>

    <?php if (count($productImages) > 1): ?>
        <div class="packaging-thumbs" role="group" aria-label="<?= e($proj['title']) ?> product photos">
            <?php foreach ($productImages as $idx => $imgSrc): ?>
                <button
                    type="button"
                    class="packaging-thumb-btn <?= $idx === 0 ? 'is-active' : '' ?>"
                    data-packaging-thumb="<?= e($imgSrc) ?>"
                    aria-label="View product photo <?= $idx + 1 ?>"
                >
                    <img src="<?= e($imgSrc) ?>" alt="<?= e($proj['title']) ?> photo <?= $idx + 1 ?>" loading="lazy">
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="project-body">
        <div class="project-meta">
            <span class="meta-label-with-icon"><?= brand_icon_for_category($proj['category'], 'brand-svg-icon is-xs') ?> <?= e($proj['category']) ?></span>
            <?php if (!empty($proj['year'])): ?>
                <span class="mono-inline"><?= e($proj['year']) ?></span>
            <?php endif; ?>
        </div>
        <h3><?= e($proj['title']) ?></h3>
        <?php if (!empty($proj['subtitle'])): ?>
            <p class="project-sub"><?= e($proj['subtitle']) ?></p>
        <?php endif; ?>
        <?php if (!empty($proj['description'])): ?>
            <p class="project-desc"><?= e($proj['description']) ?></p>
        <?php endif; ?>
        <?php if ($projPdf !== ''): ?>
            <div class="project-footer">
                <a href="<?= e($projPdf) ?>" target="_blank" rel="noopener noreferrer" class="project-link" data-pdf-preview data-pdf-title="<?= e($proj['title']) ?>">
                    <span>Open PDF</span>
                    <span>↗</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</article>
