<?php
declare(strict_types=1);

/**
 * Scroll-Stacking Project Deck Partial
 * Expects $deckProjects (array of project rows).
 * Optional $deckFallbackHref (string, default '#projectsGrid').
 */

$deckProjects = $deckProjects ?? [];
$deckFallbackHref = $deckFallbackHref ?? 'projects.php';
$deckCount = count($deckProjects);

if ($deckCount === 0) {
    return;
}

if (!function_exists('deck_host_label')) {
    function deck_host_label(array $proj): string
    {
        $url = trim((string) ($proj['project_url'] ?? ''));
        if ($url !== '') {
            $clean = preg_replace('#^https?://#i', '', $url) ?? $url;
            return rtrim($clean, '/');
        }
        $parts = array_filter([
            trim((string) ($proj['category'] ?? '')),
            trim((string) ($proj['year'] ?? '')),
        ]);
        return implode(' · ', $parts) ?: 'Selected Work';
    }

    function deck_brand_palette(int $index, array $proj): array
    {
        $titleLower = strtolower((string) ($proj['title'] ?? ''));
        $catLower = strtolower((string) ($proj['category'] ?? ''));

        if (str_contains($titleLower, 'lepas')) {
            return ['accent' => '#1D4ED8', 'bg1' => '#0b1933', 'bg2' => '#17376e', 'glow' => 'rgba(96, 165, 250, 0.32)', 'kicker' => 'PREMIUM AUTOMOTIVE DEALER NETWORK'];
        }
        if (str_contains($titleLower, 'chery')) {
            return ['accent' => '#0F295C', 'bg1' => '#0f172a', 'bg2' => '#1e3a5f', 'glow' => 'rgba(56, 189, 248, 0.25)', 'kicker' => 'OFFICIAL DEALER DIGITAL PLATFORM'];
        }
        if (str_contains($titleLower, 'omoda')) {
            return ['accent' => '#0369A1', 'bg1' => '#081426', 'bg2' => '#0f3352', 'glow' => 'rgba(56, 189, 248, 0.34)', 'kicker' => 'CROSSOVER & SUV SHOWCASE'];
        }
        if (str_contains($titleLower, 'icar')) {
            return ['accent' => '#2563EB', 'bg1' => '#091a38', 'bg2' => '#1d4ed8', 'glow' => 'rgba(147, 197, 253, 0.35)', 'kicker' => 'BATTERY ELECTRIC VEHICLE LINEUP'];
        }
        if (str_contains($catLower, 'packaging')) {
            return ['accent' => '#1E3A8A', 'bg1' => '#10203d', 'bg2' => '#243f73', 'glow' => 'rgba(125, 211, 252, 0.26)', 'kicker' => 'COMMERCIAL PACKAGING DESIGN'];
        }
        if (str_contains($catLower, 'video')) {
            return ['accent' => '#1D4ED8', 'bg1' => '#090f1d', 'bg2' => '#1a2d52', 'glow' => 'rgba(96, 165, 250, 0.28)', 'kicker' => 'CORPORATE FILM PRODUCTION'];
        }

        $accents = ['#1F57C3', '#0E2456', '#0284C7', '#1E40AF'];
        return [
            'accent' => $accents[$index % count($accents)],
            'bg1' => '#0c1930',
            'bg2' => '#1b3566',
            'glow' => 'rgba(96, 165, 250, 0.28)',
            'kicker' => strtoupper((string) ($proj['category'] ?? 'SELECTED PROJECT')),
        ];
    }
}
?>

<section
    class="project-deck"
    data-project-deck
    style="--deck-count: <?= $deckCount ?>;"
    aria-label="Selected Work Deck"
>
    <div class="project-deck-stage">
        <?php foreach ($deckProjects as $i => $proj): ?>
            <?php
                $palette = deck_brand_palette($i, $proj);
                $hasImage = !empty($proj['image_path']) && file_exists(BASE_PATH . DIRECTORY_SEPARATOR . $proj['image_path']);
                $isPdfMedia = $hasImage && is_pdf_file($proj['image_path']);
                $hasExternalUrl = !empty($proj['project_url']);
                $targetHref = $hasExternalUrl ? $proj['project_url'] : ($isPdfMedia ? $proj['image_path'] : $deckFallbackHref);
                $openNewTab = $hasExternalUrl || $isPdfMedia;
                $hostDisplay = $hasExternalUrl ? deck_host_label($proj) : ($isPdfMedia ? 'PDF Document · ' . ($proj['year'] ?: 'Open') : deck_host_label($proj));
                $cardNum = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
                $totalNum = str_pad((string) $deckCount, 2, '0', STR_PAD_LEFT);
            ?>
            <article
                class="deck-card-item"
                data-deck-card="<?= $i ?>"
                aria-label="<?= e($proj['title']) ?>: <?= e($proj['description'] ?: $proj['subtitle']) ?>"
                style="z-index: <?= $i + 1 ?>; --card-accent: <?= e($palette['accent']) ?>;"
            >
                <div class="deck-card-shell">
                    <?php if ($hasImage && !$isPdfMedia): ?>
                        <img
                            src="<?= e($proj['image_path']) ?>"
                            alt="<?= e($proj['title']) ?> preview"
                            loading="<?= $i < 2 ? 'eager' : 'lazy' ?>"
                            decoding="async"
                            class="deck-card-media"
                        >
                    <?php elseif ($isPdfMedia): ?>
                        <canvas
                            class="deck-card-media pdf-canvas deck-pdf-canvas"
                            data-pdf-src="<?= e($proj['image_path']) ?>"
                            aria-label="<?= e($proj['title']) ?>"
                        ></canvas>
                    <?php else: ?>
                        <!-- Full-Bleed 16:9 Live Preview Canvas when no screenshot is uploaded yet -->
                        <div
                            class="deck-card-media deck-generated-canvas"
                            style="--canvas-bg1: <?= e($palette['bg1']) ?>; --canvas-bg2: <?= e($palette['bg2']) ?>; --canvas-glow: <?= e($palette['glow']) ?>;"
                        >
                            <div class="canvas-topbar">
                                <span class="canvas-brand-pill"><?= e($proj['title']) ?></span>
                                <div class="canvas-nav-mock" aria-hidden="true">
                                    <span>Overview</span>
                                    <span>Models</span>
                                    <span>Specs</span>
                                    <span>Contact</span>
                                </div>
                                <span class="canvas-index mono-inline"><?= e($cardNum) ?> / <?= e($totalNum) ?></span>
                            </div>

                            <div class="canvas-hero-body">
                                <span class="canvas-kicker mono-inline"><?= e($palette['kicker']) ?> &middot; <?= e($proj['year']) ?></span>
                                <h3 class="canvas-headline"><?= e($proj['title']) ?></h3>
                                <?php if (!empty($proj['subtitle'])): ?>
                                    <p class="canvas-sub"><?= e($proj['subtitle']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($proj['description'])): ?>
                                    <p class="canvas-summary"><?= e($proj['description']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="canvas-bottom-meta" aria-hidden="true">
                                <span class="mono-inline"><?= e($hasExternalUrl ? $hostDisplay : 'Irfandi Abdillah Archive') ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Bottom-Right Cut-Out Corner Visit Button -->
                    <div class="deck-visit-wrap">
                        <div class="deck-cutout-corner deck-cutout-top" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 18 18" shape-rendering="geometricPrecision">
                                <path d="M 19 0 V 19 H 0 V 18 A 18 18 0 0 0 18 0 Z" fill="currentColor" />
                            </svg>
                        </div>
                        <div class="deck-cutout-corner deck-cutout-left" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 18 18" shape-rendering="geometricPrecision">
                                <path d="M 19 0 V 19 H 0 V 18 A 18 18 0 0 0 18 0 Z" fill="currentColor" />
                            </svg>
                        </div>

                        <a
                            href="<?= e($targetHref) ?>"
                            <?= $openNewTab ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                            aria-label="Visit <?= e($proj['title']) ?> (<?= e($hostDisplay) ?>)"
                            class="deck-visit-btn"
                        >
                            <span class="deck-visit-text">
                                <span class="deck-visit-name"><?= e($proj['title']) ?></span>
                                <span class="deck-visit-host"><?= e($hostDisplay) ?></span>
                            </span>
                            <span class="deck-visit-arrow">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7 7h10v10"></path>
                                    <path d="M7 17 17 7"></path>
                                </svg>
                            </span>
                        </a>
                    </div>

                    <!-- Scroll-Linked Dimming Layer -->
                    <div class="deck-card-dim" aria-hidden="true"></div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
