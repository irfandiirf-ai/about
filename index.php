<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$pdo = get_db();
$profile = $pdo->query("SELECT * FROM profile WHERE id = 1")->fetch() ?: [];
$publications = $pdo->query("SELECT * FROM publications ORDER BY sort_order ASC, id DESC")->fetchAll();
$experiences = $pdo->query("SELECT * FROM experiences ORDER BY is_current DESC, sort_order ASC, id DESC LIMIT 3")->fetchAll();
$projects = $pdo->query("SELECT * FROM projects ORDER BY sort_order ASC, year DESC, id DESC")->fetchAll();

$featuredProjects = array_values(array_filter($projects, static fn(array $p): bool => (int) $p['featured'] === 1));
if (count($featuredProjects) === 0) {
    $featuredProjects = array_slice($projects, 0, 5);
}
$featuredDeckProjects = array_values(array_filter($featuredProjects, static fn(array $p): bool => stripos((string) ($p['category'] ?? ''), 'packaging') === false));
$featuredPackaging = array_values(array_filter($featuredProjects, static fn(array $p): bool => stripos((string) ($p['category'] ?? ''), 'packaging') !== false));

$activePage = 'home';
$pageTitle = '';
require __DIR__ . '/includes/header.php';
?>

<!-- EDITORIAL HERO -->
<section class="editorial-hero">
    <div class="container">
        <div class="hero-top-row">
            <div data-scroll="up">
                <span class="hero-kicker"><?= e($profile['location'] ?: 'Jakarta, Indonesia') ?></span>
                <h1 class="hero-title"><?= e($profile['full_name']) ?></h1>
                <p class="hero-lead"><?= e($profile['headline']) ?></p>
                <p class="hero-bio-text"><?= e($profile['bio']) ?></p>

                <div class="hero-actions-inline">
                    <a href="research.php" class="btn btn-primary">Research &amp; Papers</a>
                    <a href="projects.php" class="btn btn-glass">Selected Work</a>
                    <a href="about.php" class="btn btn-ghost">Experience</a>
                </div>
            </div>

            <aside class="portrait-glass-panel glass-card" data-scroll="right" style="--delay: 110ms">
                <div class="portrait-box">
                    <?php if (!empty($profile['avatar_path']) && file_exists(__DIR__ . '/' . $profile['avatar_path'])): ?>
                        <img src="<?= e($profile['avatar_path']) ?>" alt="<?= e($profile['full_name']) ?>">
                    <?php else: ?>
                        <span class="portrait-initials"><?= e($initials) ?></span>
                    <?php endif; ?>
                </div>

                <div class="portrait-meta-list">
                    <?php if (!empty($profile['email_institute'])): ?>
                        <div class="portrait-meta-row">
                            <span class="meta-label-with-icon"><?= brand_icon('uhamka', 'brand-svg-icon is-xs') ?> University Email</span>
                            <a href="mailto:<?= e($profile['email_institute']) ?>"><?= e($profile['email_institute']) ?></a>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($profile['email_personal'])): ?>
                        <div class="portrait-meta-row">
                            <span class="meta-label-with-icon"><?= brand_icon('gmail', 'brand-svg-icon is-xs') ?> Direct Email</span>
                            <a href="mailto:<?= e($profile['email_personal']) ?>"><?= e($profile['email_personal']) ?></a>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($profile['orcid_id'])): ?>
                        <div class="portrait-meta-row">
                            <span class="meta-label-with-icon"><?= brand_icon('orcid', 'brand-svg-icon is-xs') ?> ORCID iD</span>
                            <a href="<?= e($profile['orcid_url'] ?: '#') ?>" target="_blank" rel="noopener" class="mono-inline"><?= e($profile['orcid_id']) ?></a>
                        </div>
                    <?php endif; ?>
                </div>
            </aside>
        </div>

        <!-- Frosted Affiliation & Scholarly Ledger Strip -->
        <div class="affiliation-strip glass-card" data-scroll="up" style="--delay: 160ms">
            <div class="strip-col">
                <span class="strip-label strip-label-icon"><?= brand_icon('uhamka', 'brand-svg-icon is-xs') ?> University · Active Student</span>
                <strong><?= e($profile['major']) ?></strong>
                <small><?= e($profile['university']) ?></small>
            </div>

            <div class="strip-col">
                <span class="strip-label strip-label-icon"><?= brand_icon('work', 'brand-svg-icon is-xs') ?> Current Role</span>
                <strong><?= e($profile['professional_role']) ?></strong>
                <small><?= e($profile['current_company']) ?></small>
            </div>

            <div class="strip-col">
                <span class="strip-label">Academic Indexes</span>
                <div class="inline-index-links">
                    <?php if (!empty($profile['orcid_url'])): ?>
                        <a href="<?= e($profile['orcid_url']) ?>" target="_blank" rel="noopener" class="platform-chip-link">
                            <?= brand_icon('orcid', 'brand-svg-icon is-sm') ?>
                            <span>ORCID</span>
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($profile['scholar_url'])): ?>
                        <a href="<?= e($profile['scholar_url']) ?>" target="_blank" rel="noopener" class="platform-chip-link">
                            <?= brand_icon('scholar', 'brand-svg-icon is-sm') ?>
                            <span>Google Scholar</span>
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($profile['academia_url'])): ?>
                        <a href="<?= e($profile['academia_url']) ?>" target="_blank" rel="noopener" class="platform-chip-link">
                            <?= brand_icon('academia', 'brand-svg-icon is-sm') ?>
                            <span>Academia.edu</span>
                        </a>
                    <?php endif; ?>
                </div>
                <small><?= count($publications) ?> papers · <?= count($projects) ?> documented projects</small>
            </div>
        </div>
    </div>
</section>

<!-- 01 / SELECTED WORK (3D SCROLL-STACKING PROJECT DECK) -->
<?php if (!empty($featuredProjects)): ?>
<div class="section-divider" style="padding-top: 4rem;">
    <div class="container">
        <div class="section-header" data-scroll="up" style="margin-bottom: 0.5rem;">
            <div>
                <span class="section-eyebrow">01 / Selected Work</span>
                <h2 class="section-title">Project Deck</h2>
                <p class="section-subtitle">Scroll through selected brand websites, commercial packaging, and video work.</p>
            </div>
            <div class="section-header-actions">
                <a href="projects.php" class="btn btn-glass btn-sm">All <?= count($projects) ?> projects &rarr;</a>
            </div>
        </div>
    </div>

    <?php
        $deckProjects = $featuredDeckProjects;
        $deckFallbackHref = 'projects.php#projectsGrid';
        require __DIR__ . '/includes/project-deck.php';
    ?>

    <?php if (!empty($featuredPackaging)): ?>
        <div class="container packaging-home-showcase">
            <div class="packaging-home-head" data-scroll="up">
                <div>
                    <span class="section-eyebrow">Product Packaging</span>
                    <h3 class="packaging-home-title">Packaging &amp; Label Showcase</h3>
                </div>
                <a href="projects.php" class="btn btn-glass btn-sm">All packaging &rarr;</a>
            </div>
            <div class="projects-grid">
                <?php foreach ($featuredPackaging as $pi => $proj): ?>
                    <?php
                        $cardDelay = ($pi % 3) * 85;
                        require __DIR__ . '/includes/packaging-card.php';
                    ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- 02 / RESEARCH & PUBLICATIONS (BOOK CATALOG LIST) -->
<?php if (!empty($publications)): ?>
<?php require_once __DIR__ . '/includes/book-item.php'; ?>
<section class="section-pad section-divider">
    <div class="container">
        <div class="section-header" data-scroll="up">
            <div>
                <span class="section-eyebrow">02 / Research</span>
                <h2 class="section-title">Published Papers</h2>
                <p class="section-subtitle">Conference proceedings and undergraduate research written at UHAMKA.</p>
            </div>
            <div class="section-header-actions">
                <a href="research.php" class="btn btn-glass btn-sm">All publications &rarr;</a>
            </div>
        </div>

        <div class="book-catalog-list">
            <?php foreach ($publications as $index => $pub): ?>
                <?php
                    $volNum = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                    $citationText = sprintf(
                        'Abdillah, I.%s (%s). %s. %s.%s',
                        stripos($pub['author_role'], 'Co-Author') !== false ? ' et al.' : '',
                        $pub['pub_date'] ?: date('Y'),
                        $pub['title'],
                        $pub['publisher_venue'],
                        !empty($pub['url']) ? ' ' . $pub['url'] : ''
                    );
                    $tagItems = array_filter(array_map('trim', explode(',', (string) $pub['tags'])));
                    $hasPubFile = !empty($pub['file_path']) && file_exists(__DIR__ . '/' . $pub['file_path']);
                    $primaryPubLink = $hasPubFile ? $pub['file_path'] : ($pub['url'] ?? '');
                ?>
                <article class="book-catalog-row glass-card" data-scroll="up" style="--delay: <?= $index * 90 ?>ms">
                    <div class="book-catalog-cover">
                        <?= render_paper_book_cover($pub, $index, $profile['full_name'] ?? 'Irfandi Abdillah') ?>
                    </div>

                    <div class="book-catalog-details">
                        <div class="book-catalog-kicker">
                            <span class="book-edition-pill">No. <?= e($volNum) ?></span>
                            <span class="pub-role"><?= e($pub['author_role']) ?></span>
                            <span class="pub-sep">&middot;</span>
                            <span class="pub-type-text"><?= e($pub['pub_type']) ?></span>
                            <?php if (!empty($pub['pub_date'])): ?>
                                <span class="pub-sep">&middot;</span>
                                <span class="pub-date mono-inline"><?= e($pub['pub_date']) ?></span>
                            <?php endif; ?>
                        </div>

                        <h3 class="book-catalog-title">
                            <?php if (!empty($primaryPubLink)): ?>
                                <a href="<?= e($primaryPubLink) ?>" target="_blank" rel="noopener noreferrer"><?= e($pub['title']) ?></a>
                            <?php else: ?>
                                <?= e($pub['title']) ?>
                            <?php endif; ?>
                        </h3>

                        <p class="book-catalog-venue"><?= e($pub['publisher_venue']) ?></p>

                        <div class="book-catalog-footer">
                            <div class="pub-tags">
                                <?php foreach ($tagItems as $tag): ?>
                                    <span class="tag-chip"><?= e($tag) ?></span>
                                <?php endforeach; ?>
                            </div>

                            <div class="section-header-actions">
                                <?php if ($hasPubFile): ?>
                                    <a href="<?= e($pub['file_path']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm" data-pdf-preview data-pdf-title="<?= e($pub['title']) ?>">
                                        <span>Open PDF ↗</span>
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($pub['url'])): ?>
                                    <a href="<?= e($pub['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn <?= $hasPubFile ? 'btn-glass' : 'btn-primary' ?> btn-sm">
                                        <span>Read Paper ↗</span>
                                    </a>
                                <?php endif; ?>
                                <button type="button" class="btn btn-glass btn-sm" data-copy="<?= e($citationText) ?>">
                                    <span>Copy Citation</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 03 / RECENT WORK EXPERIENCE SNAPSHOT -->
<?php if (!empty($experiences)): ?>
<section class="section-pad section-divider">
    <div class="container editorial-split">
        <div class="split-label" data-scroll="left">
            <span class="split-index">03 / Career</span>
            <h2>Recent Roles</h2>
            <p>Working across digital media, commercial design, and TV broadcasting since 2015.</p>
            <a href="about.php" class="split-label-link">Full timeline &amp; education &rarr;</a>
        </div>

        <div class="timeline-track" data-timeline>
            <span class="timeline-line-bg" aria-hidden="true"></span>
            <span class="timeline-line-fill" aria-hidden="true"></span>
            <?php foreach ($experiences as $i => $exp): ?>
                <div class="timeline-item glass-card <?= (int) $exp['is_current'] === 1 ? 'is-current' : '' ?>" data-scroll="up" style="--delay: <?= $i * 90 ?>ms">
                    <span class="timeline-dot" aria-hidden="true"></span>
                    <div class="timeline-top">
                        <span class="timeline-period mono-inline"><?= e($exp['period']) ?></span>
                        <?php if ((int) $exp['is_current'] === 1): ?>
                            <span class="active-pill">Current</span>
                        <?php endif; ?>
                    </div>
                    <h3 class="timeline-role"><?= e($exp['role']) ?></h3>
                    <div class="timeline-org">
                        <strong><?= e($exp['company']) ?></strong>
                        <?php if (!empty($exp['employment_type'])): ?>
                            <span>&middot; <?= e($exp['employment_type']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($exp['description'])): ?>
                        <p class="timeline-desc"><?= e($exp['description']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
