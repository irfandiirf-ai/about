<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$pdo = get_db();
$profile = $pdo->query("SELECT * FROM profile WHERE id = 1")->fetch() ?: [];
$csrfToken = csrf_token();

$activePage = 'contact';
$pageTitle = 'Contact';
$pageDescription = 'Contact ' . ($profile['full_name'] ?? 'Irfandi Abdillah') . ' for academic research or work inquiries.';
require __DIR__ . '/includes/header.php';
?>

<!-- PAGE HEADER -->
<section class="page-intro">
    <div class="container page-intro-grid" data-scroll="up">
        <div>
            <span class="section-eyebrow">Correspondence</span>
            <h1>Contact</h1>
            <p>Reach out by email or leave a message below for university research, joint papers, or digital media work.</p>
        </div>
    </div>
</section>

<section class="section-pad">
    <div class="container contact-grid">
        <div data-scroll="left">
            <span class="section-eyebrow">Direct Directory</span>
            <h2 class="section-title" style="margin-bottom: 1.25rem;">Addresses &amp; Profiles</h2>

            <div class="contact-ledger">
                <?php if (!empty($profile['email_institute'])): ?>
                    <div class="ledger-row">
                        <div class="ledger-row-main">
                            <span class="ledger-icon-box"><?= brand_icon('uhamka', 'brand-svg-icon is-md') ?></span>
                            <div class="ledger-row-left">
                                <span>University Email · UHAMKA</span>
                                <a href="mailto:<?= e($profile['email_institute']) ?>"><?= e($profile['email_institute']) ?></a>
                            </div>
                        </div>
                        <button type="button" class="copy-mini-btn" data-copy="<?= e($profile['email_institute']) ?>">Copy</button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($profile['email_personal'])): ?>
                    <div class="ledger-row">
                        <div class="ledger-row-main">
                            <span class="ledger-icon-box"><?= brand_icon('gmail', 'brand-svg-icon is-md') ?></span>
                            <div class="ledger-row-left">
                                <span>Personal &amp; Work Email</span>
                                <a href="mailto:<?= e($profile['email_personal']) ?>"><?= e($profile['email_personal']) ?></a>
                            </div>
                        </div>
                        <button type="button" class="copy-mini-btn" data-copy="<?= e($profile['email_personal']) ?>">Copy</button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($profile['orcid_url'])): ?>
                    <div class="ledger-row">
                        <div class="ledger-row-main">
                            <span class="ledger-icon-box"><?= brand_icon('orcid', 'brand-svg-icon is-md') ?></span>
                            <div class="ledger-row-left">
                                <span>ORCID Registry</span>
                                <a href="<?= e($profile['orcid_url']) ?>" target="_blank" rel="noopener" class="mono-inline"><?= e($profile['orcid_id']) ?></a>
                            </div>
                        </div>
                        <a href="<?= e($profile['orcid_url']) ?>" target="_blank" rel="noopener" class="copy-mini-btn">Open ↗</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($profile['scholar_url'])): ?>
                    <div class="ledger-row">
                        <div class="ledger-row-main">
                            <span class="ledger-icon-box"><?= brand_icon('scholar', 'brand-svg-icon is-md') ?></span>
                            <div class="ledger-row-left">
                                <span>Google Scholar</span>
                                <a href="<?= e($profile['scholar_url']) ?>" target="_blank" rel="noopener">Citation Profile</a>
                            </div>
                        </div>
                        <a href="<?= e($profile['scholar_url']) ?>" target="_blank" rel="noopener" class="copy-mini-btn">Open ↗</a>
                    </div>
                <?php endif; ?>

                <?php if (!empty($profile['academia_url'])): ?>
                    <div class="ledger-row">
                        <div class="ledger-row-main">
                            <span class="ledger-icon-box"><?= brand_icon('academia', 'brand-svg-icon is-md') ?></span>
                            <div class="ledger-row-left">
                                <span>Academia.edu</span>
                                <a href="<?= e($profile['academia_url']) ?>" target="_blank" rel="noopener">Paper Repository</a>
                            </div>
                        </div>
                        <a href="<?= e($profile['academia_url']) ?>" target="_blank" rel="noopener" class="copy-mini-btn">Open ↗</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="contact-form-panel glass-card" data-scroll="right" style="--delay: 100ms">
            <h3>Send a Message</h3>
            <p class="form-helper">Delivered straight to the portfolio inbox.</p>

            <form id="contactForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="sender_name">Name</label>
                        <input type="text" id="sender_name" name="sender_name" placeholder="Your name" required>
                    </div>
                    <div class="form-group">
                        <label for="sender_email">Email</label>
                        <input type="email" id="sender_email" name="sender_email" placeholder="you@example.com" required>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="purpose">Topic</label>
                        <select id="purpose" name="purpose">
                            <option value="Academic / Research">Academic / Research</option>
                            <option value="Work / Job Inquiry">Work / Job Inquiry</option>
                            <option value="Website / Creative Project">Website / Creative Project</option>
                            <option value="General Question">General Question</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" placeholder="Short subject">
                    </div>
                </div>

                <div class="form-group">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows="5" placeholder="Write your message..." required></textarea>
                </div>

                <div id="contactAlert" class="form-alert" hidden></div>

                <button type="submit" class="btn btn-primary btn-full" id="contactSubmitBtn">
                    <span>Send Message</span>
                </button>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
