<?php
declare(strict_types=1);

/**
 * Reusable Academic Book / Monograph Cover Renderer
 */

if (!function_exists('render_paper_book_cover')) {
    function render_paper_book_cover(array $pub, int $index, string $authorName = 'Irfandi Abdillah'): string
    {
        $editions = ['edition-navy', 'edition-cobalt', 'edition-linen', 'edition-cerulean'];
        $editionClass = $editions[$index % count($editions)];
        $volNum = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);

        $isConference = stripos((string) ($pub['pub_type'] ?? ''), 'Conference') !== false;
        $imprint = $isConference ? 'CONFERENCE PROCEEDINGS' : 'RESEARCH MONOGRAPH';
        $yearShort = trim((string) ($pub['pub_date'] ?? ''));
        if (preg_match('/\b(20\d{2})\b/', $yearShort, $m)) {
            $yearShort = $m[1];
        }

        $title = e((string) ($pub['title'] ?? 'Untitled Paper'));
        $role = e((string) ($pub['author_role'] ?? 'Author'));
        $author = e($authorName);
        $filePath = trim((string) ($pub['file_path'] ?? ''));
        $hasLocalFile = $filePath !== '' && file_exists(BASE_PATH . DIRECTORY_SEPARATOR . $filePath);
        $url = trim((string) ($pub['url'] ?? ''));
        $primaryLink = $hasLocalFile ? $filePath : $url;

        $inner = '
            <div class="book-stage">
                <div class="book-3d ' . $editionClass . '">
                    <div class="book-pages" aria-hidden="true"></div>
                    <div class="book-cover">
                        <span class="book-spine-groove" aria-hidden="true"></span>
                        <div class="book-cover-top">
                            <span class="book-imprint">' . e($imprint) . '</span>
                            <span class="book-vol">NO. ' . e($volNum) . '</span>
                        </div>
                        <div class="book-cover-rule" aria-hidden="true"></div>
                        <div class="book-cover-body">
                            <span class="book-cover-title">' . $title . '</span>
                        </div>
                        <div class="book-cover-footer">
                            <span class="book-cover-author">' . $author . '</span>
                            <span class="book-cover-year">' . e($yearShort ?: $role) . '</span>
                        </div>
                    </div>
                </div>
            </div>
        ';

        if ($primaryLink !== '') {
            return '<a href="' . e($primaryLink) . '" target="_blank" rel="noopener noreferrer" class="book-cover-link" aria-label="Open ' . $title . '">' . $inner . '</a>';
        }

        return '<div class="book-cover-link">' . $inner . '</div>';
    }
}
