<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$pdo = get_db();
$profile = $pdo->query("SELECT * FROM profile WHERE id = 1")->fetch() ?: [];
$miniProjects = $pdo->query("SELECT * FROM mini_projects ORDER BY sort_order ASC, year DESC, id DESC")->fetchAll();

$activePage = 'mini-projects';
$pageTitle = 'Mini Projects';
$pageDescription = 'Applications built during undergraduate studies in Informatics Engineering by ' . ($profile['full_name'] ?? 'Irfandi Abdillah') . '.';
require __DIR__ . '/includes/header.php';
?>

<!-- PAGE HEADER -->
<section class="page-intro">
    <div class="container page-intro-grid" data-scroll="up">
        <div>
            <span class="section-eyebrow">Coursework &amp; Side Builds</span>
            <h1>Mini Projects</h1>
            <p>Applications I built during my Informatics Engineering studies at <?= e($profile['university'] ?: 'UHAMKA') ?>, from course assignments to small experiments.</p>
        </div>
    </div>
</section>

<section class="section-pad">
    <div class="container">
        <?php if (empty($miniProjects)): ?>
            <div class="glass-card mini-empty" data-scroll="up">
                <p>No mini projects have been added yet.</p>
            </div>
        <?php else: ?>
            <div class="projects-grid" id="miniProjectsGrid">
                <?php foreach ($miniProjects as $i => $mp): ?>
                    <?php
                        $hasImage = !empty($mp['image_path']) && file_exists(__DIR__ . '/' . $mp['image_path']);
                        $techItems = array_filter(array_map('trim', explode(',', (string) $mp['tech_stack'])));
                        $metaParts = array_filter([$mp['course'], $mp['semester']]);
                    ?>
                    <article class="project-card glass-card mini-project-card" data-scroll="up" style="--delay: <?= ($i % 3) * 85 ?>ms">
                        <div class="project-preview">
                            <?php if ($hasImage): ?>
                                <img src="<?= e($mp['image_path']) ?>" alt="<?= e($mp['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div class="project-placeholder">
                                    <div class="placeholder-top-meta">
                                        <span><?= e($mp['course'] ?: 'Mini Project') ?></span>
                                        <span><?= e($mp['year']) ?></span>
                                    </div>
                                    <div class="placeholder-brand">
                                        <strong><?= e($mp['title']) ?></strong>
                                        <?php if (!empty($techItems)): ?>
                                            <small><?= e(implode(' · ', array_slice($techItems, 0, 3))) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="project-body">
                            <h3 class="project-title"><?= e($mp['title']) ?></h3>
                            <?php if (!empty($metaParts) || !empty($mp['year'])): ?>
                                <p class="project-subtitle">
                                    <?= e(implode(' · ', $metaParts)) ?><?= (!empty($metaParts) && !empty($mp['year'])) ? ' · ' : '' ?><?= e($mp['year']) ?>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($mp['lecturer'])): ?>
                                <p class="mini-lecturer">Lecturer: <?= e($mp['lecturer']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($mp['description'])): ?>
                                <p class="project-desc"><?= e($mp['description']) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($techItems)): ?>
                                <div class="pub-tags mini-tech">
                                    <?php foreach ($techItems as $tech): ?>
                                        <span class="tag-chip"><?= e($tech) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($mp['repo_url']) || !empty($mp['demo_url'])): ?>
                                <div class="project-footer" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                    <?php if (!empty($mp['repo_url'])): ?>
                                        <a href="<?= e($mp['repo_url']) ?>" target="_blank" rel="noopener noreferrer" class="project-link">
                                            <span>Source Code</span><span>↗</span>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($mp['demo_url'])): ?>
                                        <a href="<?= e($mp['demo_url']) ?>" target="_blank" rel="noopener noreferrer" class="project-link">
                                            <span>Live Demo</span><span>↗</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
