<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$pdo = get_db();
$profile = $pdo->query("SELECT * FROM profile WHERE id = 1")->fetch() ?: [];
$authorName = $profile['full_name'] ?? 'Irfandi Abdillah';
$isAdmin = is_admin_logged_in();

$slug = trim((string) ($_GET['slug'] ?? ''));
$activeTag = trim((string) ($_GET['tag'] ?? ''));
$post = null;

$splitTags = static fn(?string $tags): array => array_values(array_filter(array_map('trim', explode(',', (string) $tags))));

if ($slug !== '') {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE slug = :slug" . ($isAdmin ? '' : " AND status = 'published'"));
    $stmt->execute([':slug' => $slug]);
    $post = $stmt->fetch() ?: null;
    if ($post === null) {
        http_response_code(404);
    }
}

$activePage = 'blog';

if ($post !== null) {
    $pageTitle = $post['title'];
    $pageDescription = $post['excerpt'] !== '' ? $post['excerpt'] : mb_substr(trim(strip_tags(render_markdown($post['content']))), 0, 160);

    $otherStmt = $pdo->prepare("
        SELECT title, slug, excerpt, published_at FROM posts
        WHERE status = 'published' AND id != :id
        ORDER BY published_at DESC, id DESC LIMIT 3
    ");
    $otherStmt->execute([':id' => (int) $post['id']]);
    $otherPosts = $otherStmt->fetchAll();
} else {
    $posts = $pdo->query("SELECT * FROM posts WHERE status = 'published' ORDER BY published_at DESC, id DESC")->fetchAll();
    $allTags = [];
    foreach ($posts as $p) {
        foreach ($splitTags($p['tags']) as $t) {
            $allTags[mb_strtolower($t)] = $t;
        }
    }
    ksort($allTags);
    if ($activeTag !== '') {
        $posts = array_values(array_filter($posts, static function (array $p) use ($splitTags, $activeTag): bool {
            return in_array(mb_strtolower($activeTag), array_map('mb_strtolower', $splitTags($p['tags'])), true);
        }));
    }
    $pageTitle = $slug !== '' ? 'Article Not Found' : 'Blog';
    $pageDescription = 'Articles and notes by ' . $authorName . ' on informatics, research, design, and digital media.';
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($post !== null): ?>
    <?php
        $tags = $splitTags($post['tags']);
        $hasCover = !empty($post['cover_image']) && file_exists(__DIR__ . '/' . $post['cover_image']);
    ?>
    <article class="blog-article">
        <header class="page-intro blog-article-head">
            <div class="container blog-narrow" data-scroll="up">
                <a href="blog.php" class="blog-back">&larr; All articles</a>
                <?php if ($post['status'] !== 'published'): ?>
                    <span class="blog-draft-flag">Draft preview, only visible to you</span>
                <?php endif; ?>
                <h1 class="blog-article-title"><?= e($post['title']) ?></h1>
                <?php if ($post['excerpt'] !== ''): ?>
                    <p class="blog-article-lede"><?= e($post['excerpt']) ?></p>
                <?php endif; ?>
                <div class="blog-byline">
                    <span><?= e($authorName) ?></span>
                    <?php if ($post['published_at'] !== ''): ?>
                        <time datetime="<?= e($post['published_at']) ?>"><?= e(format_post_date($post['published_at'])) ?></time>
                    <?php endif; ?>
                    <span><?= reading_minutes($post['content']) ?> min read</span>
                </div>
            </div>
        </header>

        <?php if ($hasCover): ?>
            <figure class="container blog-cover" data-scroll="up">
                <img src="<?= e($post['cover_image']) ?>" alt="">
            </figure>
        <?php endif; ?>

        <section class="section-pad blog-body-section">
            <div class="container blog-narrow">
                <div class="blog-prose" data-scroll="up">
                    <?= render_markdown($post['content']) ?>
                </div>

                <?php if ($tags): ?>
                    <ul class="blog-tags blog-tags-footer" aria-label="Tags">
                        <?php foreach ($tags as $t): ?>
                            <li><a href="blog.php?tag=<?= e(rawurlencode($t)) ?>">#<?= e($t) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if (!empty($otherPosts)): ?>
                    <aside class="blog-more">
                        <h2>More articles</h2>
                        <ul>
                            <?php foreach ($otherPosts as $op): ?>
                                <li>
                                    <a href="blog.php?slug=<?= e(rawurlencode($op['slug'])) ?>">
                                        <span class="blog-more-title"><?= e($op['title']) ?></span>
                                        <?php if ($op['published_at'] !== ''): ?>
                                            <time datetime="<?= e($op['published_at']) ?>"><?= e(format_post_date($op['published_at'])) ?></time>
                                        <?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </aside>
                <?php endif; ?>
            </div>
        </section>
    </article>

<?php else: ?>
    <section class="page-intro">
        <div class="container page-intro-grid" data-scroll="up">
            <div>
                <span class="section-eyebrow">Writing &amp; Notes</span>
                <h1>Blog</h1>
                <?php if ($slug !== ''): ?>
                    <p>That article could not be found. It may have been moved or unpublished.</p>
                <?php else: ?>
                    <p>Articles on what I am learning and working on: informatics, research, design, and digital media.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="section-pad blog-list-section">
        <div class="container blog-list-wrap">
            <?php if (!empty($allTags)): ?>
                <nav class="blog-tags blog-tag-filter" aria-label="Filter by tag" data-scroll="up">
                    <a href="blog.php" class="<?= $activeTag === '' ? 'is-active' : '' ?>">All</a>
                    <?php foreach ($allTags as $key => $t): ?>
                        <a href="blog.php?tag=<?= e(rawurlencode($t)) ?>" class="<?= mb_strtolower($activeTag) === $key ? 'is-active' : '' ?>">#<?= e($t) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php if (empty($posts)): ?>
                <div class="glass-card blog-empty" data-scroll="up">
                    <p><?= $activeTag !== '' ? 'No articles with this tag yet.' : 'The first articles are on the way. Check back soon.' ?></p>
                </div>
            <?php else: ?>
                <ol class="blog-list">
                    <?php foreach ($posts as $p): ?>
                        <?php
                            $hasCover = !empty($p['cover_image']) && file_exists(__DIR__ . '/' . $p['cover_image']);
                            $url = 'blog.php?slug=' . rawurlencode($p['slug']);
                            $ptags = $splitTags($p['tags']);
                        ?>
                        <li class="blog-item <?= $hasCover ? 'has-cover' : '' ?>" data-scroll="up">
                            <div class="blog-item-text">
                                <div class="blog-item-meta">
                                    <?php if ($p['published_at'] !== ''): ?>
                                        <time datetime="<?= e($p['published_at']) ?>"><?= e(format_post_date($p['published_at'])) ?></time>
                                    <?php endif; ?>
                                    <span><?= reading_minutes($p['content']) ?> min read</span>
                                </div>
                                <h2 class="blog-item-title"><a href="<?= e($url) ?>"><?= e($p['title']) ?></a></h2>
                                <?php if ($p['excerpt'] !== ''): ?>
                                    <p class="blog-item-excerpt"><?= e($p['excerpt']) ?></p>
                                <?php endif; ?>
                                <?php if ($ptags): ?>
                                    <ul class="blog-tags" aria-label="Tags">
                                        <?php foreach ($ptags as $t): ?>
                                            <li><a href="blog.php?tag=<?= e(rawurlencode($t)) ?>">#<?= e($t) ?></a></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                            <?php if ($hasCover): ?>
                                <a href="<?= e($url) ?>" class="blog-item-thumb" tabindex="-1" aria-hidden="true">
                                    <img src="<?= e($p['cover_image']) ?>" alt="" loading="lazy">
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
