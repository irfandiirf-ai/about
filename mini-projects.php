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
            <div class="mini-showcase" id="miniProjectsList">
                <?php foreach ($miniProjects as $i => $mp): ?>
                    <?php
                        $hasImage = !empty($mp['image_path']) && file_exists(__DIR__ . '/' . $mp['image_path']);
                        $techItems = array_values(array_filter(array_map('trim', explode(',', (string) $mp['tech_stack']))));
                        $demoHost = !empty($mp['demo_url']) ? (string) parse_url($mp['demo_url'], PHP_URL_HOST) : '';
                        $frameUrl = $demoHost !== '' ? $demoHost . rtrim((string) parse_url($mp['demo_url'], PHP_URL_PATH), '/') : 'localhost';
                        $number = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
                        $primaryLink = $mp['demo_url'] ?: $mp['repo_url'];
                    ?>
                    <article class="mini-row <?= $i % 2 === 1 ? 'is-flipped' : '' ?>" data-scroll="up" style="--delay: 60ms">
                        <div class="mini-media">
                            <?php if (!empty($primaryLink)): ?>
                                <a href="<?= e($primaryLink) ?>" target="_blank" rel="noopener noreferrer" class="mini-browser" aria-label="Open <?= e($mp['title']) ?>">
                            <?php else: ?>
                                <div class="mini-browser">
                            <?php endif; ?>
                                <div class="mini-browser-bar" aria-hidden="true">
                                    <span class="mini-dots"><i></i><i></i><i></i></span>
                                    <span class="mini-url"><?= e($frameUrl) ?></span>
                                </div>
                                <div class="mini-browser-view">
                                    <?php if ($hasImage): ?>
                                        <img src="<?= e($mp['image_path']) ?>" alt="Screenshot of <?= e($mp['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="mini-view-placeholder">
                                            <strong><?= e($mp['title']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php if (!empty($primaryLink)): ?>
                                </a>
                            <?php else: ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mini-info">
                            <div class="mini-kicker">
                                <span class="mini-num"><?= e($number) ?></span>
                                <?php if (!empty($mp['course'])): ?>
                                    <span class="mini-course"><?= e($mp['course']) ?></span>
                                <?php endif; ?>
                            </div>

                            <h2 class="mini-title"><?= e($mp['title']) ?></h2>

                            <dl class="mini-meta">
                                <?php if (!empty($mp['lecturer'])): ?>
                                    <div>
                                        <dt>Lecturer</dt>
                                        <dd><?= e($mp['lecturer']) ?></dd>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($mp['semester'])): ?>
                                    <div>
                                        <dt>Class</dt>
                                        <dd><?= e($mp['semester']) ?></dd>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($mp['year'])): ?>
                                    <div>
                                        <dt>Year</dt>
                                        <dd><?= e($mp['year']) ?></dd>
                                    </div>
                                <?php endif; ?>
                            </dl>

                            <?php if (!empty($mp['description'])): ?>
                                <p class="mini-desc"><?= e($mp['description']) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($techItems)): ?>
                                <ul class="mini-tech-icons" aria-label="Built with">
                                    <?php foreach ($techItems as $tech): ?>
                                        <?php $iconKey = brand_icon_key_for_skill($tech); ?>
                                        <?php if ($iconKey !== null): ?>
                                            <li class="mini-tech-icon" title="<?= e($tech) ?>" data-label="<?= e($tech) ?>">
                                                <?= brand_icon($iconKey, 'brand-svg-icon') ?>
                                                <span class="visually-hidden"><?= e($tech) ?></span>
                                            </li>
                                        <?php else: ?>
                                            <li class="mini-tech-text"><?= e($tech) ?></li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <?php if (!empty($mp['demo_url']) || !empty($mp['repo_url'])): ?>
                                <div class="mini-actions">
                                    <?php if (!empty($mp['demo_url'])): ?>
                                        <a href="<?= e($mp['demo_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                                            <span>Live Demo ↗</span>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($mp['repo_url'])): ?>
                                        <a href="<?= e($mp['repo_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-glass btn-sm">
                                            <?= stripos($mp['repo_url'], 'github.com') !== false ? brand_icon('github', 'brand-svg-icon is-sm') : '' ?>
                                            <span>Source Code</span>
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
