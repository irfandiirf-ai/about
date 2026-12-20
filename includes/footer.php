    </main>

    <!-- Minimalist Frosted Footer -->
    <footer class="site-footer">
        <div class="container footer-inner glass-surface" data-scroll="up">
            <div class="footer-brand">
                <strong><?= e($profile['full_name'] ?? 'Irfandi Abdillah') ?></strong>
                <p><?= e($profile['major'] ?? '') ?>, <?= e($profile['university'] ?? '') ?> &middot; <?= e($profile['professional_role'] ?? '') ?> at <?= e($profile['current_company'] ?? '') ?></p>
            </div>

            <div class="footer-links">
                <a href="about.php">Experience</a>
                <a href="research.php">Research</a>
                <a href="projects.php">Work</a>
                <a href="mini-projects.php">Mini Projects</a>
                <a href="blog.php">Blog</a>
                <a href="contact.php">Contact</a>
                <?php if (!empty($profile['orcid_url'])): ?>
                    <a href="<?= e($profile['orcid_url']) ?>" target="_blank" rel="noopener" class="footer-brand-link">
                        <?= brand_icon('orcid', 'brand-svg-icon is-xs') ?>
                        <span>ORCID</span>
                    </a>
                <?php endif; ?>
                <?php if (!empty($profile['scholar_url'])): ?>
                    <a href="<?= e($profile['scholar_url']) ?>" target="_blank" rel="noopener" class="footer-brand-link">
                        <?= brand_icon('scholar', 'brand-svg-icon is-xs') ?>
                        <span>Scholar</span>
                    </a>
                <?php endif; ?>
                <?php if (!empty($profile['academia_url'])): ?>
                    <a href="<?= e($profile['academia_url']) ?>" target="_blank" rel="noopener" class="footer-brand-link">
                        <?= brand_icon('academia', 'brand-svg-icon is-xs') ?>
                        <span>Academia</span>
                    </a>
                <?php endif; ?>
            </div>

            <div class="footer-copy">
                <span>&copy; <?= date('Y') ?> <?= e($profile['full_name'] ?? 'Irfandi Abdillah') ?></span>
                <span><?= e($profile['location'] ?? 'Jakarta, Indonesia') ?></span>
            </div>
        </div>
    </footer>

    <div id="pdfPreviewModal" class="pdf-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="pdfModalTitle" hidden>
        <div class="pdf-modal-dialog glass-surface">
            <div class="pdf-modal-header">
                <div class="pdf-modal-title-wrap">
                    <h3 id="pdfModalTitle" class="pdf-modal-title">PDF Preview</h3>
                    <span id="pdfModalMeta" class="pdf-modal-meta mono-inline"></span>
                </div>
                <div class="pdf-modal-actions">
                    <a id="pdfModalExternal" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-glass btn-sm">New Tab ↗</a>
                    <button type="button" id="pdfModalClose" class="pdf-modal-close" aria-label="Close PDF preview" title="Close (Esc)">&times;</button>
                </div>
            </div>
            <div id="pdfModalBody" class="pdf-modal-body">
                <div id="pdfModalStatus" class="pdf-modal-status">Loading PDF preview...</div>
                <div id="pdfModalPages" class="pdf-modal-pages"></div>
            </div>
        </div>
    </div>

    <div id="imageLightboxModal" class="pdf-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="imageLightboxTitle" hidden>
        <div class="pdf-modal-dialog image-lightbox-dialog glass-surface">
            <div class="pdf-modal-header">
                <div class="pdf-modal-title-wrap">
                    <h3 id="imageLightboxTitle" class="pdf-modal-title">Product Photo</h3>
                </div>
                <div class="pdf-modal-actions">
                    <button type="button" id="imageLightboxClose" class="pdf-modal-close" aria-label="Close image preview" title="Close (Esc)">&times;</button>
                </div>
            </div>
            <div class="image-lightbox-body">
                <img id="imageLightboxImg" src="" alt="" class="image-lightbox-img">
            </div>
        </div>
    </div>

    <div id="toastNotification" class="glass-toast" role="status" aria-live="polite" hidden></div>

    <script src="assets/js/main.js"></script>
</body>
</html>
