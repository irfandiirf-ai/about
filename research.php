<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/book-item.php';

$pdo = get_db();
$profile = $pdo->query("SELECT * FROM profile WHERE id = 1")->fetch() ?: [];
$publications = $pdo->query("SELECT * FROM publications ORDER BY sort_order ASC, id DESC")->fetchAll();

$activePage = 'research';
$pageTitle = 'Research & Publications';
$pageDescription = 'Academic papers and conference publications by ' . ($profile['full_name'] ?? 'Irfandi Abdillah') . '.';
require __DIR__ . '/includes/header.php';
?>

<!-- PAGE HEADER -->
<section class="page-intro">
    <div class="container page-intro-grid" data-scroll="up">
        <div>
            <span class="section-eyebrow">Academic Record</span>
            <h1>Research &amp; Papers</h1>
            <p>Papers and conference proceedings written during my undergraduate studies in Informatics Engineering at <?= e($profile['university'] ?: 'UHAMKA') ?>.</p>
        </div>
        <div class="section-header-actions">
            <?php if (!empty($profile['orcid_url'])): ?>
                <a href="<?= e($profile['orcid_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-glass btn-sm">
                    <?= brand_icon('orcid', 'brand-svg-icon is-sm') ?>
                    <span>ORCID · <?= e($profile['orcid_id']) ?></span>
                </a>
            <?php endif; ?>
            <?php if (!empty($profile['scholar_url'])): ?>
                <a href="<?= e($profile['scholar_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                    <?= brand_icon('scholar', 'brand-svg-icon is-sm is-on-dark') ?>
                    <span>Google Scholar ↗</span>
                </a>
            <?php endif; ?>
            <?php if (!empty($profile['academia_url'])): ?>
                <a href="<?= e($profile['academia_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm">
                    <?= brand_icon('academia', 'brand-svg-icon is-sm') ?>
                    <span>Academia.edu ↗</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- BOOK CATALOG LIST -->
<section class="section-pad">
    <div class="container">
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

                        <h2 class="book-catalog-title">
                            <?php if (!empty($primaryPubLink)): ?>
                                <a href="<?= e($primaryPubLink) ?>" target="_blank" rel="noopener noreferrer"><?= e($pub['title']) ?></a>
                            <?php else: ?>
                                <?= e($pub['title']) ?>
                            <?php endif; ?>
                        </h2>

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

<?php require __DIR__ . '/includes/footer.php'; ?>
