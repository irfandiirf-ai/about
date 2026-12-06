<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$pdo = get_db();
$profile = $pdo->query("SELECT * FROM profile WHERE id = 1")->fetch() ?: [];
$experiences = $pdo->query("SELECT * FROM experiences ORDER BY is_current DESC, sort_order ASC, id DESC")->fetchAll();
$educations = $pdo->query("SELECT * FROM educations ORDER BY is_current DESC, sort_order ASC, id DESC")->fetchAll();
$certificates = $pdo->query("SELECT * FROM certificates ORDER BY sort_order ASC, year DESC, id DESC")->fetchAll();
$skills = $pdo->query("SELECT * FROM skills ORDER BY sort_order ASC, id ASC")->fetchAll();
$skillsByCategory = [];
foreach ($skills as $skill) {
    $cat = trim((string)($skill['category'] ?? 'Tools')) ?: 'Tools';
    $skillsByCategory[$cat][] = $skill;
}

$activePage = 'about';
$pageTitle = 'Experience & Education';
$pageDescription = 'Work history, education, and certificates of ' . ($profile['full_name'] ?? 'Irfandi Abdillah') . '.';
require __DIR__ . '/includes/header.php';
?>

<!-- PAGE HEADER (NO PRINT/SAVE BUTTON) -->
<section class="page-intro">
    <div class="container page-intro-grid" data-scroll="up">
        <div>
            <span class="section-eyebrow">Background</span>
            <h1>Experience &amp; Education</h1>
            <p>Full work history from 2015 to the present, formal degrees in Informatics and Computer Networking, and completed courses.</p>
        </div>
    </div>
</section>

<!-- 01 / WORK EXPERIENCE -->
<section class="section-pad">
    <div class="container editorial-split">
        <div class="split-label" data-scroll="left">
            <span class="split-index">01 / Work</span>
            <h2>Career History</h2>
            <p>Over ten years in content editing, TV broadcasting, product packaging, and automotive social media.</p>
        </div>

        <div class="timeline-track" data-timeline>
            <span class="timeline-line-bg" aria-hidden="true"></span>
            <span class="timeline-line-fill" aria-hidden="true"></span>

            <?php foreach ($experiences as $i => $exp): ?>
                <div class="timeline-item glass-card <?= (int) $exp['is_current'] === 1 ? 'is-current' : '' ?>" data-scroll="up" style="--delay: <?= ($i % 4) * 75 ?>ms">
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

<!-- 02 / EDUCATION -->
<section class="section-pad section-divider">
    <div class="container editorial-split">
        <div class="split-label" data-scroll="left">
            <span class="split-index">02 / Study</span>
            <h2>Education</h2>
            <p>Formal academic studies in Informatics Engineering and Vocational Computer Networking.</p>
        </div>

        <div class="timeline-track" data-timeline>
            <span class="timeline-line-bg" aria-hidden="true"></span>
            <span class="timeline-line-fill" aria-hidden="true"></span>

            <?php foreach ($educations as $i => $edu): ?>
                <div class="timeline-item glass-card <?= (int) $edu['is_current'] === 1 ? 'is-current' : '' ?>" data-scroll="up" style="--delay: <?= $i * 90 ?>ms">
                    <span class="timeline-dot" aria-hidden="true"></span>
                    <div class="timeline-top">
                        <span class="timeline-period mono-inline"><?= e($edu['period']) ?></span>
                        <?php if ((int) $edu['is_current'] === 1): ?>
                            <span class="active-pill">Active Student</span>
                        <?php endif; ?>
                    </div>
                    <h3 class="timeline-role"><?= e($edu['major']) ?></h3>
                    <div class="timeline-org">
                        <strong><?= e($edu['institution']) ?></strong>
                        <?php if (!empty($edu['degree_level'])): ?>
                            <span>&middot; <?= e($edu['degree_level']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($edu['description'])): ?>
                        <p class="timeline-desc"><?= e($edu['description']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 03 / CERTIFICATES -->
<section class="section-pad section-divider">
    <div class="container editorial-split">
        <div class="split-label" data-scroll="left">
            <span class="split-index">03 / Credentials</span>
            <h2>Certificates</h2>
            <p>Courses, bootcamps, and industry webinars completed alongside work and university.</p>
        </div>

        <div class="certificates-grid">
            <?php foreach ($certificates as $i => $cert): ?>
                <?php
                    $certFileExists = !empty($cert['image_path']) && file_exists(__DIR__ . '/' . $cert['image_path']);
                    $certIsPdf = $certFileExists && is_pdf_file($cert['image_path']);
                ?>
                <article class="cert-card glass-card" data-scroll="up" style="--delay: <?= ($i % 4) * 80 ?>ms">
                    <?php if ($certFileExists): ?>
                        <?php if ($certIsPdf): ?>
                            <a href="<?= e($cert['image_path']) ?>" target="_blank" rel="noopener noreferrer" class="cert-thumb cert-pdf-thumb" data-pdf-preview data-pdf-title="<?= e($cert['title']) ?>" aria-label="<?= e($cert['title']) ?>">
                                <canvas class="pdf-canvas" data-pdf-src="<?= e($cert['image_path']) ?>"></canvas>
                            </a>
                        <?php else: ?>
                            <div class="cert-thumb">
                                <img src="<?= e($cert['image_path']) ?>" alt="<?= e($cert['title']) ?>" loading="lazy">
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="cert-card-top">
                        <span class="cert-issuer cert-issuer-with-icon">
                            <?= brand_icon_for_issuer($cert['issuer'], 'brand-svg-icon is-sm') ?>
                            <span><?= e($cert['issuer']) ?></span>
                        </span>
                        <?php if (!empty($cert['year'])): ?>
                            <span class="cert-year mono-inline"><?= e($cert['year']) ?></span>
                        <?php endif; ?>
                    </div>

                    <h3 class="cert-title"><?= e($cert['title']) ?></h3>

                    <?php if (!empty($cert['credential_id'])): ?>
                        <div class="cert-credential-box">
                            <span>ID</span>
                            <code class="mono-inline"><?= e($cert['credential_id']) ?></code>
                            <button type="button" class="copy-mini-btn" data-copy="<?= e($cert['credential_id']) ?>">Copy</button>
                        </div>
                    <?php endif; ?>

                    <div class="cert-footer">
                        <div style="display: flex; gap: 0.9rem; flex-wrap: wrap;">
                            <?php if ($certFileExists): ?>
                                <a href="<?= e($cert['image_path']) ?>" target="_blank" rel="noopener noreferrer" class="cert-verify-link"<?= $certIsPdf ? ' data-pdf-preview data-pdf-title="' . e($cert['title']) . '"' : '' ?>>
                                    <?= $certIsPdf ? 'Open PDF ↗' : 'View Image ↗' ?>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($cert['credential_url'])): ?>
                                <a href="<?= e($cert['credential_url']) ?>" target="_blank" rel="noopener noreferrer" class="cert-verify-link">
                                    Verify credential ↗
                                </a>
                            <?php endif; ?>
                            <?php if (!$certFileExists && empty($cert['credential_url'])): ?>
                                <span class="cert-verified-label">Completed <?= e($cert['year']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 04 / SKILLS & APPLICATIONS -->
<section class="section-pad section-divider">
    <div class="container editorial-split">
        <div class="split-label" data-scroll="left">
            <span class="split-index">04 / Skills &amp; Tools</span>
            <h2>Skills &amp; Applications</h2>
            <p>Design suites, office tools, languages, frameworks, and development environments used in daily work and study.</p>
        </div>

        <div class="skills-groups-grid">
            <?php $skillIdx = 0; foreach ($skillsByCategory as $categoryName => $items): ?>
                <article class="glass-card skill-group-card" data-scroll="up" style="--delay: <?= ($skillIdx % 4) * 55 ?>ms;">
                    <div class="skill-group-head">
                        <h3 class="skill-group-title"><?= e($categoryName) ?></h3>
                        <span class="skill-group-count mono-inline"><?= count($items) ?></span>
                    </div>
                    <div class="skill-pills-wrap">
                        <?php foreach ($items as $item): ?>
                            <span class="skill-chip">
                                <span class="skill-chip-icon">
                                    <?= brand_icon_for_skill((string)$item['name'], 'brand-svg-icon is-sm') ?>
                                </span>
                                <span class="skill-chip-name"><?= e($item['name']) ?></span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php $skillIdx++; endforeach; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
