<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$pdo = get_db();

// Logout handler
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: admin');
    exit;
}

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
$syncFontPreset = $_SESSION['sync_font_preset'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['sync_font_preset']);

// Handle Login
$loginError = null;
if (!is_admin_logged_in() && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'login') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $loginError = 'Invalid security session. Please try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = :u LIMIT 1");
        $stmt->execute([':u' => $username]);
        $adminRow = $stmt->fetch();

        if ($adminRow && password_verify($password, $adminRow['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = (int) $adminRow['id'];
            $_SESSION['admin_username'] = $adminRow['username'];
            header('Location: admin');
            exit;
        } else {
            $loginError = 'Incorrect username or password.';
        }
    }
}

$activeTab = $_GET['tab'] ?? 'overview';
$validTabs = ['overview', 'profile', 'publications', 'experiences', 'educations', 'certificates', 'skills', 'projects', 'mini_projects', 'blog', 'messages', 'security'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'overview';
}

// Handle Authenticated CRUD Actions
if (is_admin_logged_in() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';
    $returnTab = $_POST['return_tab'] ?? $activeTab;
    if (!in_array($returnTab, $validTabs, true)) {
        $returnTab = 'overview';
    }

    // Blog editor helpers (JSON, no redirect): live preview and inline image upload
    if (in_array($formType, ['post_preview', 'post_image_upload'], true)) {
        header('Content-Type: application/json; charset=UTF-8');
        try {
            if (!verify_csrf($_POST['csrf_token'] ?? '')) {
                throw new RuntimeException('Security token expired. Reload the page and try again.');
            }
            if ($formType === 'post_preview') {
                echo json_encode(['html' => render_markdown((string) ($_POST['content'] ?? ''))]);
            } else {
                $path = handle_image_upload('image', 'blogimg', false);
                if ($path === null) {
                    throw new RuntimeException('No image was received.');
                }
                echo json_encode(['url' => $path]);
            }
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }

    $redirectExtra = '';

    try {
        if (!verify_csrf($_POST['csrf_token'] ?? '')) {
            throw new RuntimeException('Security token expired. Please try again.');
        }

        switch ($formType) {
            case 'update_profile':
                $currentProfile = $pdo->query("SELECT avatar_path FROM profile WHERE id = 1")->fetch();
                $uploadedAvatar = handle_image_upload('avatar_file', 'avatar', false);
                $avatarPath = $uploadedAvatar ?? ($currentProfile['avatar_path'] ?? '');
                if (!empty($_POST['remove_avatar'])) {
                    $avatarPath = '';
                }

                $fontPresets = get_font_presets();
                $chosenFont = trim((string) ($_POST['font_preset'] ?? 'editorial'));
                if (!isset($fontPresets[$chosenFont])) {
                    $chosenFont = 'editorial';
                }

                $stmt = $pdo->prepare("
                    UPDATE profile SET
                        full_name = :full_name,
                        academic_badge = :academic_badge,
                        professional_role = :professional_role,
                        current_company = :current_company,
                        university = :university,
                        major = :major,
                        headline = :headline,
                        bio = :bio,
                        email_personal = :email_personal,
                        email_institute = :email_institute,
                        orcid_id = :orcid_id,
                        orcid_url = :orcid_url,
                        scholar_url = :scholar_url,
                        academia_url = :academia_url,
                        linkedin_url = :linkedin_url,
                        location = :location,
                        cv_url = :cv_url,
                        avatar_path = :avatar_path,
                        font_preset = :font_preset,
                        updated_at = datetime('now', 'localtime')
                    WHERE id = 1
                ");
                $stmt->execute([
                    ':full_name' => trim((string) ($_POST['full_name'] ?? '')),
                    ':academic_badge' => trim((string) ($_POST['academic_badge'] ?? '')),
                    ':professional_role' => trim((string) ($_POST['professional_role'] ?? '')),
                    ':current_company' => trim((string) ($_POST['current_company'] ?? '')),
                    ':university' => trim((string) ($_POST['university'] ?? '')),
                    ':major' => trim((string) ($_POST['major'] ?? '')),
                    ':headline' => trim((string) ($_POST['headline'] ?? '')),
                    ':bio' => trim((string) ($_POST['bio'] ?? '')),
                    ':email_personal' => trim((string) ($_POST['email_personal'] ?? '')),
                    ':email_institute' => trim((string) ($_POST['email_institute'] ?? '')),
                    ':orcid_id' => trim((string) ($_POST['orcid_id'] ?? '')),
                    ':orcid_url' => trim((string) ($_POST['orcid_url'] ?? '')),
                    ':scholar_url' => trim((string) ($_POST['scholar_url'] ?? '')),
                    ':academia_url' => trim((string) ($_POST['academia_url'] ?? '')),
                    ':linkedin_url' => trim((string) ($_POST['linkedin_url'] ?? '')),
                    ':location' => trim((string) ($_POST['location'] ?? '')),
                    ':cv_url' => trim((string) ($_POST['cv_url'] ?? '')),
                    ':avatar_path' => $avatarPath,
                    ':font_preset' => $chosenFont,
                ]);
                $_SESSION['sync_font_preset'] = $chosenFont;
                $_SESSION['flash_success'] = 'Profile & typography settings updated.';
                break;

            case 'save_publication':
                $id = (int) ($_POST['id'] ?? 0);
                $title = trim((string) ($_POST['title'] ?? ''));
                if ($title === '') {
                    throw new RuntimeException('Publication title is required.');
                }
                $uploadedPaper = handle_image_upload('pub_file', 'paper', true);
                $existingPaperPath = '';
                if ($id > 0) {
                    $stmtOld = $pdo->prepare("SELECT file_path FROM publications WHERE id = :id");
                    $stmtOld->execute([':id' => $id]);
                    $existingPaperPath = (string) ($stmtOld->fetchColumn() ?: '');
                }
                $filePath = $uploadedPaper ?? $existingPaperPath;

                $params = [
                    ':title' => $title,
                    ':author_role' => trim((string) ($_POST['author_role'] ?? 'First Author')),
                    ':pub_type' => trim((string) ($_POST['pub_type'] ?? 'Research Paper')),
                    ':publisher_venue' => trim((string) ($_POST['publisher_venue'] ?? '')),
                    ':pub_date' => trim((string) ($_POST['pub_date'] ?? '')),
                    ':url' => trim((string) ($_POST['url'] ?? '')),
                    ':file_path' => $filePath,
                    ':tags' => trim((string) ($_POST['tags'] ?? '')),
                    ':sort_order' => (int) ($_POST['sort_order'] ?? 0),
                ];

                if ($id > 0) {
                    $params[':id'] = $id;
                    $pdo->prepare("
                        UPDATE publications SET
                            title = :title, author_role = :author_role, pub_type = :pub_type,
                            publisher_venue = :publisher_venue, pub_date = :pub_date,
                            url = :url, file_path = :file_path, tags = :tags, sort_order = :sort_order
                        WHERE id = :id
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'Publication updated.';
                } else {
                    $pdo->prepare("
                        INSERT INTO publications (title, author_role, pub_type, publisher_venue, pub_date, url, file_path, tags, sort_order)
                        VALUES (:title, :author_role, :pub_type, :publisher_venue, :pub_date, :url, :file_path, :tags, :sort_order)
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'New publication added.';
                }
                break;

            case 'delete_publication':
                $id = (int) ($_POST['id'] ?? 0);
                $pdo->prepare("DELETE FROM publications WHERE id = :id")->execute([':id' => $id]);
                $_SESSION['flash_success'] = 'Publication removed.';
                break;

            case 'save_experience':
                $id = (int) ($_POST['id'] ?? 0);
                $company = trim((string) ($_POST['company'] ?? ''));
                $role = trim((string) ($_POST['role'] ?? ''));
                if ($company === '' || $role === '') {
                    throw new RuntimeException('Company and role are required.');
                }
                $params = [
                    ':period' => trim((string) ($_POST['period'] ?? '')),
                    ':company' => $company,
                    ':role' => $role,
                    ':employment_type' => trim((string) ($_POST['employment_type'] ?? '')),
                    ':description' => trim((string) ($_POST['description'] ?? '')),
                    ':is_current' => !empty($_POST['is_current']) ? 1 : 0,
                    ':sort_order' => (int) ($_POST['sort_order'] ?? 0),
                ];
                if ($id > 0) {
                    $params[':id'] = $id;
                    $pdo->prepare("
                        UPDATE experiences SET
                            period = :period, company = :company, role = :role,
                            employment_type = :employment_type, description = :description,
                            is_current = :is_current, sort_order = :sort_order
                        WHERE id = :id
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'Experience entry updated.';
                } else {
                    $pdo->prepare("
                        INSERT INTO experiences (period, company, role, employment_type, description, is_current, sort_order)
                        VALUES (:period, :company, :role, :employment_type, :description, :is_current, :sort_order)
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'New experience entry added.';
                }
                break;

            case 'delete_experience':
                $id = (int) ($_POST['id'] ?? 0);
                $pdo->prepare("DELETE FROM experiences WHERE id = :id")->execute([':id' => $id]);
                $_SESSION['flash_success'] = 'Experience entry removed.';
                break;

            case 'save_education':
                $id = (int) ($_POST['id'] ?? 0);
                $institution = trim((string) ($_POST['institution'] ?? ''));
                $major = trim((string) ($_POST['major'] ?? ''));
                if ($institution === '' || $major === '') {
                    throw new RuntimeException('Institution and major are required.');
                }
                $params = [
                    ':period' => trim((string) ($_POST['period'] ?? '')),
                    ':institution' => $institution,
                    ':major' => $major,
                    ':degree_level' => trim((string) ($_POST['degree_level'] ?? '')),
                    ':description' => trim((string) ($_POST['description'] ?? '')),
                    ':is_current' => !empty($_POST['is_current']) ? 1 : 0,
                    ':sort_order' => (int) ($_POST['sort_order'] ?? 0),
                ];
                if ($id > 0) {
                    $params[':id'] = $id;
                    $pdo->prepare("
                        UPDATE educations SET
                            period = :period, institution = :institution, major = :major,
                            degree_level = :degree_level, description = :description,
                            is_current = :is_current, sort_order = :sort_order
                        WHERE id = :id
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'Education entry updated.';
                } else {
                    $pdo->prepare("
                        INSERT INTO educations (period, institution, major, degree_level, description, is_current, sort_order)
                        VALUES (:period, :institution, :major, :degree_level, :description, :is_current, :sort_order)
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'New education entry added.';
                }
                break;

            case 'delete_education':
                $id = (int) ($_POST['id'] ?? 0);
                $pdo->prepare("DELETE FROM educations WHERE id = :id")->execute([':id' => $id]);
                $_SESSION['flash_success'] = 'Education entry removed.';
                break;

            case 'save_certificate':
                $id = (int) ($_POST['id'] ?? 0);
                $title = trim((string) ($_POST['title'] ?? ''));
                $issuer = trim((string) ($_POST['issuer'] ?? ''));
                if ($title === '' || $issuer === '') {
                    throw new RuntimeException('Certificate name and issuer are required.');
                }
                $uploadedImg = handle_image_upload('cert_image', 'cert');
                $existingPath = '';
                if ($id > 0) {
                    $stmtOld = $pdo->prepare("SELECT image_path FROM certificates WHERE id = :id");
                    $stmtOld->execute([':id' => $id]);
                    $existingPath = (string) ($stmtOld->fetchColumn() ?: '');
                }
                $imagePath = $uploadedImg ?? $existingPath;

                $params = [
                    ':title' => $title,
                    ':issuer' => $issuer,
                    ':year' => trim((string) ($_POST['year'] ?? '')),
                    ':credential_id' => trim((string) ($_POST['credential_id'] ?? '')),
                    ':credential_url' => trim((string) ($_POST['credential_url'] ?? '')),
                    ':image_path' => $imagePath,
                    ':sort_order' => (int) ($_POST['sort_order'] ?? 0),
                ];

                if ($id > 0) {
                    $params[':id'] = $id;
                    $pdo->prepare("
                        UPDATE certificates SET
                            title = :title, issuer = :issuer, year = :year,
                            credential_id = :credential_id, credential_url = :credential_url,
                            image_path = :image_path, sort_order = :sort_order
                        WHERE id = :id
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'Certificate updated.';
                } else {
                    $pdo->prepare("
                        INSERT INTO certificates (title, issuer, year, credential_id, credential_url, image_path, sort_order)
                        VALUES (:title, :issuer, :year, :credential_id, :credential_url, :image_path, :sort_order)
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'New certificate added.';
                }
                break;

            case 'delete_certificate':
                $id = (int) ($_POST['id'] ?? 0);
                $pdo->prepare("DELETE FROM certificates WHERE id = :id")->execute([':id' => $id]);
                $_SESSION['flash_success'] = 'Certificate removed.';
                break;

            case 'save_project':
                $id = (int) ($_POST['id'] ?? 0);
                $title = trim((string) ($_POST['title'] ?? ''));
                if ($title === '') {
                    throw new RuntimeException('Project title is required.');
                }
                $categorySelect = trim((string) ($_POST['category'] ?? 'Website'));
                $customCategory = trim((string) ($_POST['custom_category'] ?? ''));
                $finalCategory = ($categorySelect === '__custom__' && $customCategory !== '') ? $customCategory : $categorySelect;

                $uploadedImg = handle_image_upload('project_image', 'proj');
                $uploadedGallery = handle_multi_image_upload('gallery_images', 'pack');
                $existingPath = '';
                $existingGallery = [];
                if ($id > 0) {
                    $stmtOld = $pdo->prepare("SELECT image_path, gallery_images FROM projects WHERE id = :id");
                    $stmtOld->execute([':id' => $id]);
                    $oldRow = $stmtOld->fetch();
                    $existingPath = (string) ($oldRow['image_path'] ?? '');
                    $existingGallery = parse_gallery_images($oldRow['gallery_images'] ?? '[]');
                }
                $imagePath = $uploadedImg ?? $existingPath;
                if (!empty($_POST['clear_gallery'])) {
                    $existingGallery = [];
                }
                $galleryList = array_values(array_unique(array_merge($existingGallery, $uploadedGallery)));

                $params = [
                    ':title' => $title,
                    ':subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
                    ':category' => $finalCategory,
                    ':year' => trim((string) ($_POST['year'] ?? '')),
                    ':description' => trim((string) ($_POST['description'] ?? '')),
                    ':project_url' => trim((string) ($_POST['project_url'] ?? '')),
                    ':image_path' => $imagePath,
                    ':gallery_images' => json_encode($galleryList),
                    ':featured' => !empty($_POST['featured']) ? 1 : 0,
                    ':sort_order' => (int) ($_POST['sort_order'] ?? 0),
                ];

                if ($id > 0) {
                    $params[':id'] = $id;
                    $pdo->prepare("
                        UPDATE projects SET
                            title = :title, subtitle = :subtitle, category = :category,
                            year = :year, description = :description, project_url = :project_url,
                            image_path = :image_path, gallery_images = :gallery_images, featured = :featured, sort_order = :sort_order
                        WHERE id = :id
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'Project updated.';
                } else {
                    $pdo->prepare("
                        INSERT INTO projects (title, subtitle, category, year, description, project_url, image_path, gallery_images, featured, sort_order)
                        VALUES (:title, :subtitle, :category, :year, :description, :project_url, :image_path, :gallery_images, :featured, :sort_order)
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'New project added.';
                }
                break;

            case 'delete_project':
                $id = (int) ($_POST['id'] ?? 0);
                $pdo->prepare("DELETE FROM projects WHERE id = :id")->execute([':id' => $id]);
                $_SESSION['flash_success'] = 'Project removed.';
                break;

            case 'save_mini_project':
                $id = (int) ($_POST['id'] ?? 0);
                $title = trim((string) ($_POST['title'] ?? ''));
                if ($title === '') {
                    throw new RuntimeException('Mini project title is required.');
                }
                $uploadedImg = handle_image_upload('mini_image', 'mini', false);
                $existingPath = '';
                if ($id > 0) {
                    $stmtOld = $pdo->prepare("SELECT image_path FROM mini_projects WHERE id = :id");
                    $stmtOld->execute([':id' => $id]);
                    $existingPath = (string) ($stmtOld->fetchColumn() ?: '');
                }

                $params = [
                    ':title' => $title,
                    ':course' => trim((string) ($_POST['course'] ?? '')),
                    ':lecturer' => trim((string) ($_POST['lecturer'] ?? '')),
                    ':semester' => trim((string) ($_POST['semester'] ?? '')),
                    ':year' => trim((string) ($_POST['year'] ?? '')),
                    ':description' => trim((string) ($_POST['description'] ?? '')),
                    ':tech_stack' => trim((string) ($_POST['tech_stack'] ?? '')),
                    ':repo_url' => trim((string) ($_POST['repo_url'] ?? '')),
                    ':demo_url' => trim((string) ($_POST['demo_url'] ?? '')),
                    ':image_path' => $uploadedImg ?? $existingPath,
                    ':sort_order' => (int) ($_POST['sort_order'] ?? 0),
                ];

                if ($id > 0) {
                    $params[':id'] = $id;
                    $pdo->prepare("
                        UPDATE mini_projects SET
                            title = :title, course = :course, lecturer = :lecturer, semester = :semester, year = :year,
                            description = :description, tech_stack = :tech_stack, repo_url = :repo_url,
                            demo_url = :demo_url, image_path = :image_path, sort_order = :sort_order
                        WHERE id = :id
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'Mini project updated.';
                } else {
                    $pdo->prepare("
                        INSERT INTO mini_projects (title, course, lecturer, semester, year, description, tech_stack, repo_url, demo_url, image_path, sort_order)
                        VALUES (:title, :course, :lecturer, :semester, :year, :description, :tech_stack, :repo_url, :demo_url, :image_path, :sort_order)
                    ")->execute($params);
                    $_SESSION['flash_success'] = 'New mini project added.';
                }
                break;

            case 'delete_mini_project':
                $id = (int) ($_POST['id'] ?? 0);
                $pdo->prepare("DELETE FROM mini_projects WHERE id = :id")->execute([':id' => $id]);
                $_SESSION['flash_success'] = 'Mini project removed.';
                break;

            case 'save_post':
                $id = (int) ($_POST['id'] ?? 0);
                $title = trim((string) ($_POST['title'] ?? ''));
                if ($title === '') {
                    throw new RuntimeException('Article title is required.');
                }
                $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
                $publishedAt = trim((string) ($_POST['published_at'] ?? ''));
                if ($publishedAt !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $publishedAt)) {
                    throw new RuntimeException('Publish date must be a valid date.');
                }
                if ($status === 'published' && $publishedAt === '') {
                    $publishedAt = date('Y-m-d');
                }
                $slugInput = trim((string) ($_POST['slug'] ?? ''));
                $slug = unique_post_slug($pdo, slugify($slugInput !== '' ? $slugInput : $title), $id);

                $existingCover = '';
                if ($id > 0) {
                    $stmtOld = $pdo->prepare("SELECT cover_image FROM posts WHERE id = :id");
                    $stmtOld->execute([':id' => $id]);
                    $existingCover = (string) ($stmtOld->fetchColumn() ?: '');
                }
                $uploadedCover = handle_image_upload('cover_image', 'blog', false);
                $cover = $uploadedCover ?? (!empty($_POST['remove_cover']) ? '' : $existingCover);

                $params = [
                    ':title' => $title,
                    ':slug' => $slug,
                    ':excerpt' => trim((string) ($_POST['excerpt'] ?? '')),
                    ':content' => rtrim((string) ($_POST['content'] ?? '')),
                    ':cover_image' => $cover,
                    ':tags' => implode(', ', array_values(array_filter(array_map('trim', explode(',', (string) ($_POST['tags'] ?? '')))))),
                    ':status' => $status,
                    ':published_at' => $publishedAt,
                ];

                if ($id > 0) {
                    $params[':id'] = $id;
                    $pdo->prepare("
                        UPDATE posts SET
                            title = :title, slug = :slug, excerpt = :excerpt, content = :content,
                            cover_image = :cover_image, tags = :tags, status = :status, published_at = :published_at,
                            updated_at = datetime('now', 'localtime')
                        WHERE id = :id
                    ")->execute($params);
                } else {
                    $pdo->prepare("
                        INSERT INTO posts (title, slug, excerpt, content, cover_image, tags, status, published_at)
                        VALUES (:title, :slug, :excerpt, :content, :cover_image, :tags, :status, :published_at)
                    ")->execute($params);
                    $id = (int) $pdo->lastInsertId();
                }
                $_SESSION['flash_success'] = $status === 'published' ? 'Article saved and published.' : 'Draft saved.';
                $redirectExtra = '&edit=' . $id;
                break;

            case 'delete_post':
                $id = (int) ($_POST['id'] ?? 0);
                $pdo->prepare("DELETE FROM posts WHERE id = :id")->execute([':id' => $id]);
                $_SESSION['flash_success'] = 'Article deleted.';
                break;

            case 'mark_message_read':
                $id = (int) ($_POST['id'] ?? 0);
                $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = :id")->execute([':id' => $id]);
                $_SESSION['flash_success'] = 'Message marked as read.';
                break;

            case 'delete_message':
                $id = (int) ($_POST['id'] ?? 0);
                $pdo->prepare("DELETE FROM messages WHERE id = :id")->execute([':id' => $id]);
                $_SESSION['flash_success'] = 'Message deleted.';
                break;

            case 'update_credentials':
                $currentPassword = (string) ($_POST['current_password'] ?? '');
                $newUsername = trim((string) ($_POST['new_username'] ?? ''));
                $newPassword = (string) ($_POST['new_password'] ?? '');

                $adminId = (int) ($_SESSION['admin_id'] ?? 1);
                $stmtAdmin = $pdo->prepare("SELECT * FROM admins WHERE id = :id");
                $stmtAdmin->execute([':id' => $adminId]);
                $adminRow = $stmtAdmin->fetch();

                if (!$adminRow || !password_verify($currentPassword, $adminRow['password_hash'])) {
                    throw new RuntimeException('Current password does not match.');
                }
                if ($newUsername === '') {
                    throw new RuntimeException('Username cannot be empty.');
                }

                $updatedHash = $newPassword !== ''
                    ? password_hash($newPassword, PASSWORD_DEFAULT)
                    : $adminRow['password_hash'];

                $pdo->prepare("UPDATE admins SET username = :u, password_hash = :p WHERE id = :id")
                    ->execute([':u' => $newUsername, ':p' => $updatedHash, ':id' => $adminId]);

                $_SESSION['admin_username'] = $newUsername;
                $_SESSION['flash_success'] = 'Admin login credentials updated.';
                break;

            case 'save_skill':
                $id = (int) ($_POST['id'] ?? 0);
                $name = trim((string) ($_POST['name'] ?? ''));
                $category = trim((string) ($_POST['category'] ?? ''));
                $sortOrder = (int) ($_POST['sort_order'] ?? 0);

                if ($name === '' || $category === '') {
                    throw new RuntimeException('Skill name and category are required.');
                }

                if ($id > 0) {
                    $pdo->prepare("UPDATE skills SET name = :name, category = :category, sort_order = :sort_order WHERE id = :id")
                        ->execute([':name' => $name, ':category' => $category, ':sort_order' => $sortOrder, ':id' => $id]);
                    $_SESSION['flash_success'] = 'Skill updated.';
                } else {
                    $pdo->prepare("INSERT INTO skills (name, category, sort_order) VALUES (:name, :category, :sort_order)")
                        ->execute([':name' => $name, ':category' => $category, ':sort_order' => $sortOrder]);
                    $_SESSION['flash_success'] = 'Skill added.';
                }
                break;

            case 'delete_skill':
                $id = (int) ($_POST['id'] ?? 0);
                if ($id > 0) {
                    $pdo->prepare("DELETE FROM skills WHERE id = :id")->execute([':id' => $id]);
                    $_SESSION['flash_success'] = 'Skill deleted.';
                }
                break;
        }
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
    }

    header('Location: admin?tab=' . urlencode($returnTab) . $redirectExtra);
    exit;
}

$csrfToken = csrf_token();

$profile = $pdo->query("SELECT * FROM profile WHERE id = 1")->fetch() ?: [];
$publications = is_admin_logged_in() ? $pdo->query("SELECT * FROM publications ORDER BY sort_order ASC, id DESC")->fetchAll() : [];
$experiences = is_admin_logged_in() ? $pdo->query("SELECT * FROM experiences ORDER BY is_current DESC, sort_order ASC, id DESC")->fetchAll() : [];
$educations = is_admin_logged_in() ? $pdo->query("SELECT * FROM educations ORDER BY is_current DESC, sort_order ASC, id DESC")->fetchAll() : [];
$certificates = is_admin_logged_in() ? $pdo->query("SELECT * FROM certificates ORDER BY sort_order ASC, year DESC, id DESC")->fetchAll() : [];
$skills = is_admin_logged_in() ? $pdo->query("SELECT * FROM skills ORDER BY sort_order ASC, id ASC")->fetchAll() : [];
$projects = is_admin_logged_in() ? $pdo->query("SELECT * FROM projects ORDER BY sort_order ASC, year DESC, id DESC")->fetchAll() : [];
$miniProjects = is_admin_logged_in() ? $pdo->query("SELECT * FROM mini_projects ORDER BY sort_order ASC, year DESC, id DESC")->fetchAll() : [];
$posts = is_admin_logged_in() ? $pdo->query("SELECT * FROM posts ORDER BY CASE status WHEN 'draft' THEN 0 ELSE 1 END, published_at DESC, id DESC")->fetchAll() : [];
$editPost = null;
if (is_admin_logged_in() && $activeTab === 'blog' && isset($_GET['edit'])) {
    $stmtEdit = $pdo->prepare("SELECT * FROM posts WHERE id = :id");
    $stmtEdit->execute([':id' => (int) $_GET['edit']]);
    $editPost = $stmtEdit->fetch() ?: null;
}
$messages = is_admin_logged_in() ? $pdo->query("SELECT * FROM messages ORDER BY is_read ASC, id DESC")->fetchAll() : [];
$unreadCount = count(array_filter($messages, static fn(array $m): bool => (int) $m['is_read'] === 0));
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — <?= e($profile['full_name'] ?? 'Irfandi Abdillah') ?></title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('portfolio_theme');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
                <?php if ($syncFontPreset): ?>
                localStorage.setItem('portfolio_font', <?= json_encode($syncFontPreset) ?>);
                <?php endif; ?>
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
    <div class="ambient-canvas" aria-hidden="true">
        <div class="ambient-orb orb-primary"></div>
        <div class="ambient-orb orb-secondary"></div>
        <div class="ambient-grid"></div>
    </div>

    <?php if (!is_admin_logged_in()): ?>
        <!-- LOGIN SCREEN -->
        <main class="login-screen">
            <div class="login-card glass-card">
                <div class="login-card-top">
                    <a href="./" class="back-link">&larr; Back to Portfolio</a>
                    <button type="button" class="icon-glass-btn" id="themeToggle" title="Toggle Theme">
                        <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path></svg>
                        <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                    </button>
                </div>

                <div class="login-brand">
                    <span class="brand-monogram">IA</span>
                    <div>
                        <h1>Admin Login</h1>
                        <p>Manage portfolio records</p>
                    </div>
                </div>

                <?php if ($loginError): ?>
                    <div class="form-alert is-error"><?= e($loginError) ?></div>
                <?php endif; ?>

                <form method="POST" action="admin" class="login-form">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="form_type" value="login">

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" placeholder="admin" required autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">Sign In</button>
                </form>

                <div class="login-hint">
                    <span>Default login: <code class="mono-inline">admin</code> / <code class="mono-inline">admin123</code></span>
                </div>
            </div>
        </main>
    <?php else: ?>
        <!-- AUTHENTICATED ADMIN SHELL -->
        <div class="admin-shell">
            <aside class="admin-sidebar glass-surface" id="adminSidebar">
                <div class="sidebar-brand">
                    <span class="brand-monogram">IA</span>
                    <div>
                        <strong>Portfolio Admin</strong>
                        <small>Signed in as <?= e($_SESSION['admin_username'] ?? 'admin') ?></small>
                    </div>
                </div>

                <nav class="sidebar-nav">
                    <a href="admin?tab=overview" class="sidebar-link <?= $activeTab === 'overview' ? 'active' : '' ?>">
                        <span>Overview</span>
                    </a>
                    <a href="admin?tab=profile" class="sidebar-link <?= $activeTab === 'profile' ? 'active' : '' ?>">
                        <span>Profile &amp; Bio</span>
                    </a>
                    <a href="admin?tab=publications" class="sidebar-link <?= $activeTab === 'publications' ? 'active' : '' ?>">
                        <span>Publications</span>
                        <span class="nav-count"><?= count($publications) ?></span>
                    </a>
                    <a href="admin?tab=experiences" class="sidebar-link <?= $activeTab === 'experiences' ? 'active' : '' ?>">
                        <span>Experience</span>
                        <span class="nav-count"><?= count($experiences) ?></span>
                    </a>
                    <a href="admin?tab=educations" class="sidebar-link <?= $activeTab === 'educations' ? 'active' : '' ?>">
                        <span>Education</span>
                        <span class="nav-count"><?= count($educations) ?></span>
                    </a>
                    <a href="admin?tab=certificates" class="sidebar-link <?= $activeTab === 'certificates' ? 'active' : '' ?>">
                        <span>Certificates</span>
                        <span class="nav-count"><?= count($certificates) ?></span>
                    </a>
                    <a href="admin?tab=skills" class="sidebar-link <?= $activeTab === 'skills' ? 'active' : '' ?>">
                        <span>Skills &amp; Tools</span>
                        <span class="nav-count"><?= count($skills) ?></span>
                    </a>
                    <a href="admin?tab=projects" class="sidebar-link <?= $activeTab === 'projects' ? 'active' : '' ?>">
                        <span>Projects</span>
                        <span class="nav-count"><?= count($projects) ?></span>
                    </a>
                    <a href="admin?tab=mini_projects" class="sidebar-link <?= $activeTab === 'mini_projects' ? 'active' : '' ?>">
                        <span>Mini Projects</span>
                        <span class="nav-count"><?= count($miniProjects) ?></span>
                    </a>
                    <a href="admin?tab=blog" class="sidebar-link <?= $activeTab === 'blog' ? 'active' : '' ?>">
                        <span>Blog</span>
                        <span class="nav-count"><?= count($posts) ?></span>
                    </a>
                    <a href="admin?tab=messages" class="sidebar-link <?= $activeTab === 'messages' ? 'active' : '' ?>">
                        <span>Inbox</span>
                        <?php if ($unreadCount > 0): ?>
                            <span class="nav-count is-unread"><?= $unreadCount ?></span>
                        <?php else: ?>
                            <span class="nav-count"><?= count($messages) ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="admin?tab=security" class="sidebar-link <?= $activeTab === 'security' ? 'active' : '' ?>">
                        <span>Account Security</span>
                    </a>
                </nav>

                <div class="sidebar-footer">
                    <a href="./" target="_blank" class="btn btn-glass btn-sm btn-full">Open Website ↗</a>
                    <a href="admin?action=logout" class="btn btn-ghost btn-sm btn-full">Sign Out</a>
                </div>
            </aside>

            <div class="admin-main">
                <header class="admin-topbar glass-surface">
                    <div class="topbar-left">
                        <button type="button" class="icon-glass-btn mobile-sidebar-btn" id="mobileSidebarBtn" aria-label="Menu">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="7" x2="20" y2="7"></line><line x1="4" y1="12" x2="20" y2="12"></line><line x1="4" y1="17" x2="20" y2="17"></line></svg>
                        </button>
                        <div>
                            <h1 class="admin-page-title">
                                <?php
                                    $titles = [
                                        'overview' => 'Dashboard Overview',
                                        'profile' => 'Profile & Academic Links',
                                        'publications' => 'Research & Publications',
                                        'experiences' => 'Work Experience',
                                        'educations' => 'Education',
                                        'certificates' => 'Certificates & Courses',
                                        'skills' => 'Skills & Applications',
                                        'projects' => 'Projects',
                                        'mini_projects' => 'Mini Projects (College Apps)',
                                        'blog' => 'Blog Articles',
                                        'messages' => 'Contact Inbox',
                                        'security' => 'Account Security',
                                    ];
                                    echo e($titles[$activeTab] ?? 'Dashboard');
                                ?>
                            </h1>
                            <p class="admin-page-sub">Editing content for <?= e($profile['full_name']) ?></p>
                        </div>
                    </div>

                    <div class="topbar-right">
                        <button type="button" class="icon-glass-btn" id="themeToggle" title="Dark / Light Mode">
                            <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path></svg>
                            <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                        </button>
                        <a href="./" class="btn btn-primary btn-sm">View Site</a>
                    </div>
                </header>

                <?php if ($flashSuccess): ?>
                    <div class="form-alert is-success"><?= e($flashSuccess) ?></div>
                <?php endif; ?>
                <?php if ($flashError): ?>
                    <div class="form-alert is-error"><?= e($flashError) ?></div>
                <?php endif; ?>

                <?php if ($activeTab === 'overview'): ?>
                    <section class="stats-grid">
                        <a href="admin?tab=publications" class="stat-card glass-card">
                            <span class="stat-label">Publications</span>
                            <strong class="stat-num"><?= count($publications) ?></strong>
                            <small>Manage papers &rarr;</small>
                        </a>
                        <a href="admin?tab=projects" class="stat-card glass-card">
                            <span class="stat-label">Projects</span>
                            <strong class="stat-num"><?= count($projects) ?></strong>
                            <small>Web, packaging &amp; video &rarr;</small>
                        </a>
                        <a href="admin?tab=experiences" class="stat-card glass-card">
                            <span class="stat-label">Work Experience</span>
                            <strong class="stat-num"><?= count($experiences) ?></strong>
                            <small>Edit job history &rarr;</small>
                        </a>
                        <a href="admin?tab=certificates" class="stat-card glass-card">
                            <span class="stat-label">Certificates</span>
                            <strong class="stat-num"><?= count($certificates) ?></strong>
                            <small>Courses &amp; credentials &rarr;</small>
                        </a>
                    </section>

                    <div class="admin-panel glass-card">
                        <h3>Quick Add</h3>
                        <p class="panel-desc">Jump straight to any section to add a new record.</p>
                        <div class="quick-actions-row">
                            <a href="admin?tab=publications#formCard" class="btn btn-primary btn-sm">+ Add Publication</a>
                            <a href="admin?tab=projects#formCard" class="btn btn-glass btn-sm">+ Add Project</a>
                            <a href="admin?tab=certificates#formCard" class="btn btn-glass btn-sm">+ Add Certificate</a>
                            <a href="admin?tab=experiences#formCard" class="btn btn-glass btn-sm">+ Add Experience</a>
                            <a href="admin?tab=educations#formCard" class="btn btn-glass btn-sm">+ Add Education</a>
                        </div>
                    </div>

                    <div class="admin-panel glass-card">
                        <div class="panel-header-flex">
                            <h3>Recent Messages</h3>
                            <a href="admin?tab=messages" class="text-link">See all (<?= count($messages) ?>)</a>
                        </div>
                        <?php if (empty($messages)): ?>
                            <p class="empty-state">No messages yet.</p>
                        <?php else: ?>
                            <div class="admin-list">
                                <?php foreach (array_slice($messages, 0, 3) as $msg): ?>
                                    <div class="admin-list-item">
                                        <div>
                                            <strong><?= e($msg['sender_name']) ?></strong>
                                            <span class="item-pill"><?= e($msg['purpose']) ?></span>
                                            <p><?= e(mb_strimwidth($msg['message'], 0, 140, '...')) ?></p>
                                            <small class="mono-inline"><?= e($msg['sender_email']) ?> · <?= e($msg['created_at']) ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($activeTab === 'profile'): ?>
                    <div class="admin-panel glass-card">
                        <h3>Edit Profile &amp; Academic Links</h3>
                        <p class="panel-desc">Updates appear across the Home, About, Research, and Contact pages.</p>

                        <form method="POST" action="admin?tab=profile" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="update_profile">
                            <input type="hidden" name="return_tab" value="profile">

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <input type="text" name="full_name" value="<?= e($profile['full_name'] ?? '') ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Top Status Badge</label>
                                    <input type="text" name="academic_badge" value="<?= e($profile['academic_badge'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>University</label>
                                    <input type="text" name="university" value="<?= e($profile['university'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Major / Department</label>
                                    <input type="text" name="major" value="<?= e($profile['major'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Current Job Title</label>
                                    <input type="text" name="professional_role" value="<?= e($profile['professional_role'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Current Company</label>
                                    <input type="text" name="current_company" value="<?= e($profile['current_company'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Short Headline</label>
                                <input type="text" name="headline" value="<?= e($profile['headline'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label>Bio / Summary</label>
                                <textarea name="bio" rows="4"><?= e($profile['bio'] ?? '') ?></textarea>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Personal / Work Email</label>
                                    <input type="email" name="email_personal" value="<?= e($profile['email_personal'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>University Email</label>
                                    <input type="email" name="email_institute" value="<?= e($profile['email_institute'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>ORCID iD</label>
                                    <input type="text" name="orcid_id" value="<?= e($profile['orcid_id'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>ORCID URL</label>
                                    <input type="url" name="orcid_url" value="<?= e($profile['orcid_url'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Google Scholar URL</label>
                                    <input type="url" name="scholar_url" value="<?= e($profile['scholar_url'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Academia.edu URL</label>
                                    <input type="url" name="academia_url" value="<?= e($profile['academia_url'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Location</label>
                                    <input type="text" name="location" value="<?= e($profile['location'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>LinkedIn URL (Optional)</label>
                                    <input type="url" name="linkedin_url" value="<?= e($profile['linkedin_url'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Default Website Font Pairing</label>
                                    <select name="font_preset">
                                        <?php $currentFont = $profile['font_preset'] ?? 'editorial'; ?>
                                        <?php foreach (get_font_presets() as $presetKey => $presetMeta): ?>
                                            <option value="<?= e($presetKey) ?>" <?= $currentFont === $presetKey ? 'selected' : '' ?>>
                                                <?= e($presetMeta['label']) ?> — <?= e($presetMeta['pair']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Profile Photo (JPG/PNG/WEBP, max 5 MB)</label>
                                    <input type="file" name="avatar_file" accept="image/*">
                                    <?php if (!empty($profile['avatar_path'])): ?>
                                        <label class="checkbox-inline">
                                            <input type="checkbox" name="remove_avatar" value="1">
                                            <span>Remove current photo (revert to initials)</span>
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Save Profile</button>
                        </form>
                    </div>

                <?php elseif ($activeTab === 'publications'): ?>
                    <div class="admin-panel glass-card" id="formCard">
                        <div class="panel-header-flex">
                            <h3 id="pubFormTitle">Add Publication</h3>
                            <button type="button" class="btn btn-ghost btn-sm" id="resetFormBtn" hidden onclick="resetCrudForm('pubForm', 'Add Publication')">Cancel Edit</button>
                        </div>

                        <form method="POST" action="admin?tab=publications" enctype="multipart/form-data" id="pubForm">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="save_publication">
                            <input type="hidden" name="return_tab" value="publications">
                            <input type="hidden" name="id" value="0">

                            <div class="form-group">
                                <label>Paper Title *</label>
                                <input type="text" name="title" placeholder="Full paper title" required>
                            </div>

                            <div class="form-row-3">
                                <div class="form-group">
                                    <label>Author Role</label>
                                    <input type="text" name="author_role" value="First Author" placeholder="First Author / Co-Author">
                                </div>
                                <div class="form-group">
                                    <label>Publication Type</label>
                                    <input type="text" name="pub_type" value="Research Paper" placeholder="Research Paper / Conference Paper">
                                </div>
                                <div class="form-group">
                                    <label>Date / Year</label>
                                    <input type="text" name="pub_date" placeholder="October 2025 / 2026">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Conference / Journal / Department</label>
                                <input type="text" name="publisher_venue" placeholder="e.g. Informatics Engineering, UHAMKA">
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Paper External URL (Optional)</label>
                                    <input type="url" name="url" placeholder="https://...">
                                </div>
                                <div class="form-group">
                                    <label>Upload Paper PDF (Optional, max 20 MB)</label>
                                    <input type="file" name="pub_file" accept=".pdf,application/pdf,image/*">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Keywords (comma-separated)</label>
                                    <input type="text" name="tags" placeholder="K-Means, Data Mining, Web Systems">
                                </div>
                                <div class="form-group">
                                    <label>Display Order</label>
                                    <input type="number" name="sort_order" value="<?= count($publications) + 1 ?>">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Save Publication</button>
                        </form>
                    </div>

                    <div class="admin-panel glass-card">
                        <h3>Saved Publications (<?= count($publications) ?>)</h3>
                        <div class="admin-list">
                            <?php foreach ($publications as $pub): ?>
                                <div class="admin-list-item">
                                    <div class="item-main">
                                        <div class="item-badges">
                                            <span class="item-pill"><?= e($pub['author_role']) ?></span>
                                            <span class="item-pill subtle"><?= e($pub['pub_type']) ?></span>
                                            <?php if (!empty($pub['file_path'])): ?>
                                                <span class="item-pill subtle">PDF Attached</span>
                                            <?php endif; ?>
                                            <span class="mono-inline"><?= e($pub['pub_date']) ?></span>
                                        </div>
                                        <strong><?= e($pub['title']) ?></strong>
                                        <p><?= e($pub['publisher_venue']) ?></p>
                                    </div>
                                    <div class="item-actions">
                                        <button type="button" class="btn btn-glass btn-sm"
                                            data-edit-form="pubForm"
                                            data-edit-title="Edit Publication"
                                            data-payload='<?= e(json_encode($pub, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Edit</button>
                                        <form method="POST" action="admin?tab=publications" onsubmit="return confirm('Delete this publication?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="form_type" value="delete_publication">
                                            <input type="hidden" name="return_tab" value="publications">
                                            <input type="hidden" name="id" value="<?= (int) $pub['id'] ?>">
                                            <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'experiences'): ?>
                    <div class="admin-panel glass-card" id="formCard">
                        <div class="panel-header-flex">
                            <h3 id="expFormTitle">Add Work Experience</h3>
                            <button type="button" class="btn btn-ghost btn-sm" id="resetFormBtn" hidden onclick="resetCrudForm('expForm', 'Add Work Experience')">Cancel Edit</button>
                        </div>

                        <form method="POST" action="admin?tab=experiences" id="expForm">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="save_experience">
                            <input type="hidden" name="return_tab" value="experiences">
                            <input type="hidden" name="id" value="0">

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Company / Organization *</label>
                                    <input type="text" name="company" placeholder="PT. Mayapada Auto Mitra (MAS Group)" required>
                                </div>
                                <div class="form-group">
                                    <label>Role / Position *</label>
                                    <input type="text" name="role" placeholder="Social Media Specialist" required>
                                </div>
                            </div>

                            <div class="form-row-3">
                                <div class="form-group">
                                    <label>Period</label>
                                    <input type="text" name="period" placeholder="2025 - Present" required>
                                </div>
                                <div class="form-group">
                                    <label>Type / Industry</label>
                                    <input type="text" name="employment_type" placeholder="Full-time / Internship / Event Organizer">
                                </div>
                                <div class="form-group">
                                    <label>Display Order</label>
                                    <input type="number" name="sort_order" value="<?= count($experiences) + 1 ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Short Description (Optional)</label>
                                <textarea name="description" rows="3" placeholder="What you worked on..."></textarea>
                            </div>

                            <label class="checkbox-inline" style="margin-bottom: 1rem;">
                                <input type="checkbox" name="is_current" value="1">
                                <span>Mark as current job</span>
                            </label>

                            <div>
                                <button type="submit" class="btn btn-primary">Save Experience</button>
                            </div>
                        </form>
                    </div>

                    <div class="admin-panel glass-card">
                        <h3>Saved Experience (<?= count($experiences) ?>)</h3>
                        <div class="admin-list">
                            <?php foreach ($experiences as $exp): ?>
                                <div class="admin-list-item">
                                    <div class="item-main">
                                        <div class="item-badges">
                                            <span class="mono-inline"><?= e($exp['period']) ?></span>
                                            <?php if ((int) $exp['is_current'] === 1): ?>
                                                <span class="item-pill">Current</span>
                                            <?php endif; ?>
                                        </div>
                                        <strong><?= e($exp['role']) ?> &mdash; <?= e($exp['company']) ?></strong>
                                        <p><?= e($exp['description']) ?></p>
                                    </div>
                                    <div class="item-actions">
                                        <button type="button" class="btn btn-glass btn-sm"
                                            data-edit-form="expForm"
                                            data-edit-title="Edit Work Experience"
                                            data-payload='<?= e(json_encode($exp, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Edit</button>
                                        <form method="POST" action="admin?tab=experiences" onsubmit="return confirm('Delete this experience entry?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="form_type" value="delete_experience">
                                            <input type="hidden" name="return_tab" value="experiences">
                                            <input type="hidden" name="id" value="<?= (int) $exp['id'] ?>">
                                            <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'educations'): ?>
                    <div class="admin-panel glass-card" id="formCard">
                        <div class="panel-header-flex">
                            <h3 id="eduFormTitle">Add Education</h3>
                            <button type="button" class="btn btn-ghost btn-sm" id="resetFormBtn" hidden onclick="resetCrudForm('eduForm', 'Add Education')">Cancel Edit</button>
                        </div>

                        <form method="POST" action="admin?tab=educations" id="eduForm">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="save_education">
                            <input type="hidden" name="return_tab" value="educations">
                            <input type="hidden" name="id" value="0">

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>University / School *</label>
                                    <input type="text" name="institution" placeholder="Universitas Muhammadiyah Prof. Dr. Hamka" required>
                                </div>
                                <div class="form-group">
                                    <label>Major / Field of Study *</label>
                                    <input type="text" name="major" placeholder="Informatics Engineering" required>
                                </div>
                            </div>

                            <div class="form-row-3">
                                <div class="form-group">
                                    <label>Period</label>
                                    <input type="text" name="period" placeholder="2025 - Present" required>
                                </div>
                                <div class="form-group">
                                    <label>Degree / Level</label>
                                    <input type="text" name="degree_level" placeholder="Undergraduate Student">
                                </div>
                                <div class="form-group">
                                    <label>Display Order</label>
                                    <input type="number" name="sort_order" value="<?= count($educations) + 1 ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Notes / Coursework (Optional)</label>
                                <textarea name="description" rows="3"></textarea>
                            </div>

                            <label class="checkbox-inline" style="margin-bottom: 1rem;">
                                <input type="checkbox" name="is_current" value="1">
                                <span>Currently enrolled here</span>
                            </label>

                            <div>
                                <button type="submit" class="btn btn-primary">Save Education</button>
                            </div>
                        </form>
                    </div>

                    <div class="admin-panel glass-card">
                        <h3>Saved Education (<?= count($educations) ?>)</h3>
                        <div class="admin-list">
                            <?php foreach ($educations as $edu): ?>
                                <div class="admin-list-item">
                                    <div class="item-main">
                                        <div class="item-badges">
                                            <span class="mono-inline"><?= e($edu['period']) ?></span>
                                            <?php if ((int) $edu['is_current'] === 1): ?>
                                                <span class="item-pill">Active Student</span>
                                            <?php endif; ?>
                                        </div>
                                        <strong><?= e($edu['major']) ?> &mdash; <?= e($edu['institution']) ?></strong>
                                        <p><?= e($edu['description']) ?></p>
                                    </div>
                                    <div class="item-actions">
                                        <button type="button" class="btn btn-glass btn-sm"
                                            data-edit-form="eduForm"
                                            data-edit-title="Edit Education"
                                            data-payload='<?= e(json_encode($edu, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Edit</button>
                                        <form method="POST" action="admin?tab=educations" onsubmit="return confirm('Delete this education entry?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="form_type" value="delete_education">
                                            <input type="hidden" name="return_tab" value="educations">
                                            <input type="hidden" name="id" value="<?= (int) $edu['id'] ?>">
                                            <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'certificates'): ?>
                    <div class="admin-panel glass-card" id="formCard">
                        <div class="panel-header-flex">
                            <h3 id="certFormTitle">Add Certificate</h3>
                            <button type="button" class="btn btn-ghost btn-sm" id="resetFormBtn" hidden onclick="resetCrudForm('certForm', 'Add Certificate')">Cancel Edit</button>
                        </div>

                        <form method="POST" action="admin?tab=certificates" enctype="multipart/form-data" id="certForm">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="save_certificate">
                            <input type="hidden" name="return_tab" value="certificates">
                            <input type="hidden" name="id" value="0">

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Certificate / Course Title *</label>
                                    <input type="text" name="title" placeholder="Gemini Certified Student (University)" required>
                                </div>
                                <div class="form-group">
                                    <label>Issuer / Organization *</label>
                                    <input type="text" name="issuer" placeholder="Google / RevoU" required>
                                </div>
                            </div>

                            <div class="form-row-3">
                                <div class="form-group">
                                    <label>Year</label>
                                    <input type="text" name="year" placeholder="2026">
                                </div>
                                <div class="form-group">
                                    <label>Credential ID (Optional)</label>
                                    <input type="text" name="credential_id" placeholder="CCSE-051026-...">
                                </div>
                                <div class="form-group">
                                    <label>Display Order</label>
                                    <input type="number" name="sort_order" value="<?= count($certificates) + 1 ?>">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Credential Verification URL (Optional)</label>
                                    <input type="url" name="credential_url" placeholder="https://...">
                                </div>
                                <div class="form-group">
                                    <label>Certificate File — PDF or Image (Optional, max 20 MB)</label>
                                    <input type="file" name="cert_image" accept=".pdf,application/pdf,image/*">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Save Certificate</button>
                        </form>
                    </div>

                    <div class="admin-panel glass-card">
                        <h3>Saved Certificates (<?= count($certificates) ?>)</h3>
                        <div class="admin-list">
                            <?php foreach ($certificates as $cert): ?>
                                <div class="admin-list-item">
                                    <div class="item-main">
                                        <div class="item-badges">
                                            <span class="item-pill"><?= e($cert['issuer']) ?></span>
                                            <span class="mono-inline"><?= e($cert['year']) ?></span>
                                            <?php if (!empty($cert['image_path'])): ?>
                                                <span class="item-pill subtle"><?= is_pdf_file($cert['image_path']) ? 'PDF' : 'Image' ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <strong><?= e($cert['title']) ?></strong>
                                        <?php if (!empty($cert['credential_id'])): ?>
                                            <p class="mono-inline">ID: <?= e($cert['credential_id']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-actions">
                                        <button type="button" class="btn btn-glass btn-sm"
                                            data-edit-form="certForm"
                                            data-edit-title="Edit Certificate"
                                            data-payload='<?= e(json_encode($cert, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Edit</button>
                                        <form method="POST" action="admin?tab=certificates" onsubmit="return confirm('Delete this certificate?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="form_type" value="delete_certificate">
                                            <input type="hidden" name="return_tab" value="certificates">
                                            <input type="hidden" name="id" value="<?= (int) $cert['id'] ?>">
                                            <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'skills'): ?>
                    <div class="admin-panel glass-card" id="formCard">
                        <div class="panel-header-flex">
                            <h3 id="skillFormTitle">Add Skill / Application</h3>
                            <button type="button" class="btn btn-ghost btn-sm" id="resetFormBtn" hidden onclick="resetCrudForm('skillForm', 'Add Skill / Application')">Cancel Edit</button>
                        </div>

                        <form method="POST" action="admin?tab=skills" id="skillForm">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="save_skill">
                            <input type="hidden" name="return_tab" value="skills">
                            <input type="hidden" name="id" value="0">

                            <div class="form-row-3">
                                <div class="form-group">
                                    <label>Application / Skill Name *</label>
                                    <input type="text" name="name" placeholder="Adobe Photoshop" required>
                                </div>
                                <div class="form-group">
                                    <label>Category *</label>
                                    <select name="category" required>
                                        <option value="Design & Video">Design &amp; Video</option>
                                        <option value="3D & Modeling">3D &amp; Modeling</option>
                                        <option value="Office & Productivity">Office &amp; Productivity</option>
                                        <option value="Frontend Development">Frontend Development</option>
                                        <option value="Backend Development">Backend Development</option>
                                        <option value="Database">Database</option>
                                        <option value="Programming Languages">Programming Languages</option>
                                        <option value="Tools">Tools</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Sort Order</label>
                                    <input type="number" name="sort_order" value="0">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Save Skill</button>
                        </form>
                    </div>

                    <div class="admin-panel glass-card">
                        <h3>Saved Skills &amp; Applications (<?= count($skills) ?>)</h3>
                        <div class="admin-item-list">
                            <?php foreach ($skills as $skill): ?>
                                <div class="admin-list-item">
                                    <div class="item-main">
                                        <div class="item-badges">
                                            <span class="badge-pill"><?= e($skill['category']) ?></span>
                                            <span class="mono-inline">#<?= (int) $skill['sort_order'] ?></span>
                                        </div>
                                        <strong><?= e($skill['name']) ?></strong>
                                    </div>
                                    <div class="item-actions">
                                        <button type="button" class="btn btn-glass btn-sm"
                                            data-edit-form="skillForm"
                                            data-edit-title="Edit Skill / Application"
                                            data-payload='<?= e(json_encode($skill, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Edit</button>
                                        <form method="POST" action="admin?tab=skills" onsubmit="return confirm('Delete this skill?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="form_type" value="delete_skill">
                                            <input type="hidden" name="return_tab" value="skills">
                                            <input type="hidden" name="id" value="<?= (int) $skill['id'] ?>">
                                            <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'projects'): ?>
                    <div class="admin-panel glass-card" id="formCard">
                        <div class="panel-header-flex">
                            <h3 id="projFormTitle">Add Project</h3>
                            <button type="button" class="btn btn-ghost btn-sm" id="resetFormBtn" hidden onclick="resetCrudForm('projForm', 'Add Project')">Cancel Edit</button>
                        </div>

                        <form method="POST" action="admin?tab=projects" enctype="multipart/form-data" id="projForm">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="save_project">
                            <input type="hidden" name="return_tab" value="projects">
                            <input type="hidden" name="id" value="0">

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Project / Brand Name *</label>
                                    <input type="text" name="title" placeholder="e.g. Lepas / Elise" required>
                                </div>
                                <div class="form-group">
                                    <label>Subtitle / Product Type</label>
                                    <input type="text" name="subtitle" placeholder="Chery Cars Premium Sub-Brand">
                                </div>
                            </div>

                            <div class="form-row-3">
                                <div class="form-group">
                                    <label>Category</label>
                                    <select name="category" id="projectCategorySelect">
                                        <option value="Website">Website</option>
                                        <option value="Product Packaging">Product Packaging</option>
                                        <option value="Video Editing">Video Editing</option>
                                        <option value="Social Media">Social Media</option>
                                        <option value="Software / AI">Software / AI</option>
                                        <option value="__custom__">+ Custom Category...</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Year</label>
                                    <input type="text" name="year" placeholder="2025">
                                </div>
                                <div class="form-group">
                                    <label>Display Order</label>
                                    <input type="number" name="sort_order" value="<?= count($projects) + 1 ?>">
                                </div>
                            </div>

                            <div class="form-group" id="customCategoryGroup" hidden>
                                <label>New Category Name</label>
                                <input type="text" name="custom_category" placeholder="e.g. UI Design">
                            </div>

                            <div class="form-group">
                                <label>Short Description</label>
                                <textarea name="description" rows="3" placeholder="Brief summary of what was built or designed..."></textarea>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Live URL (Optional)</label>
                                    <input type="url" name="project_url" placeholder="https://...">
                                </div>
                                <div class="form-group">
                                    <label>Main Cover — Image or PDF (Optional, max 20 MB)</label>
                                    <input type="file" name="project_image" accept=".pdf,application/pdf,image/*">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Product Gallery Images — Multiple Photos (for Product Packaging)</label>
                                    <input type="file" name="gallery_images[]" multiple accept="image/*">
                                </div>
                                <div class="form-group" style="display: flex; align-items: flex-end; padding-bottom: 0.45rem;">
                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="clear_gallery" value="1">
                                        <span>Clear old gallery images when saving</span>
                                    </label>
                                </div>
                            </div>

                            <label class="checkbox-inline" style="margin-bottom: 1rem;">
                                <input type="checkbox" name="featured" value="1">
                                <span>Include in Selected Work Deck (Scroll Stacking Cards)</span>
                            </label>

                            <div>
                                <button type="submit" class="btn btn-primary">Save Project</button>
                            </div>
                        </form>
                    </div>

                    <div class="admin-panel glass-card">
                        <h3>Saved Projects (<?= count($projects) ?>)</h3>
                        <div class="admin-list">
                            <?php foreach ($projects as $proj): ?>
                                <div class="admin-list-item">
                                    <div class="item-main">
                                        <div class="item-badges">
                                            <span class="item-pill"><?= e($proj['category']) ?></span>
                                            <span class="mono-inline"><?= e($proj['year']) ?></span>
                                            <?php if ((int) $proj['featured'] === 1): ?>
                                                <span class="item-pill subtle">Featured</span>
                                            <?php endif; ?>
                                        </div>
                                        <strong><?= e($proj['title']) ?></strong>
                                        <?php if (!empty($proj['subtitle'])): ?>
                                            <p><?= e($proj['subtitle']) ?><?= !empty($proj['project_url']) ? ' · ' . e($proj['project_url']) : '' ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-actions">
                                        <button type="button" class="btn btn-glass btn-sm"
                                            data-edit-form="projForm"
                                            data-edit-title="Edit Project"
                                            data-payload='<?= e(json_encode($proj, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Edit</button>
                                        <form method="POST" action="admin?tab=projects" onsubmit="return confirm('Delete this project?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="form_type" value="delete_project">
                                            <input type="hidden" name="return_tab" value="projects">
                                            <input type="hidden" name="id" value="<?= (int) $proj['id'] ?>">
                                            <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'mini_projects'): ?>
                    <div class="admin-panel glass-card" id="formCard">
                        <div class="panel-header-flex">
                            <h3 id="miniFormTitle">Add Mini Project</h3>
                            <button type="button" class="btn btn-ghost btn-sm" id="resetFormBtn" hidden onclick="resetCrudForm('miniForm', 'Add Mini Project')">Cancel Edit</button>
                        </div>

                        <form method="POST" action="admin?tab=mini_projects" enctype="multipart/form-data" id="miniForm">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="save_mini_project">
                            <input type="hidden" name="return_tab" value="mini_projects">
                            <input type="hidden" name="id" value="0">

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>App / Project Name *</label>
                                    <input type="text" name="title" placeholder="e.g. Library Management System" required>
                                </div>
                                <div class="form-group">
                                    <label>Course (Mata Kuliah)</label>
                                    <input type="text" name="course" placeholder="e.g. Pemrograman Web">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Lecturer (Dosen Pengampu)</label>
                                <input type="text" name="lecturer" placeholder="e.g. Ir. Nama Dosen, M.Kom">
                            </div>

                            <div class="form-row-3">
                                <div class="form-group">
                                    <label>Semester</label>
                                    <input type="text" name="semester" placeholder="e.g. Semester 3">
                                </div>
                                <div class="form-group">
                                    <label>Year</label>
                                    <input type="text" name="year" placeholder="2025">
                                </div>
                                <div class="form-group">
                                    <label>Display Order</label>
                                    <input type="number" name="sort_order" value="<?= count($miniProjects) + 1 ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Short Description</label>
                                <textarea name="description" rows="3" placeholder="What the app does and what you built..."></textarea>
                            </div>

                            <div class="form-group">
                                <label>Tech Stack (comma separated)</label>
                                <input type="text" name="tech_stack" placeholder="PHP, MySQL, Bootstrap">
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Source Code URL (Optional)</label>
                                    <input type="url" name="repo_url" placeholder="https://github.com/...">
                                </div>
                                <div class="form-group">
                                    <label>Live Demo URL (Optional)</label>
                                    <input type="url" name="demo_url" placeholder="https://...">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Screenshot (Optional)</label>
                                <input type="file" name="mini_image" accept="image/*">
                            </div>

                            <div>
                                <button type="submit" class="btn btn-primary">Save Mini Project</button>
                            </div>
                        </form>
                    </div>

                    <div class="admin-panel glass-card">
                        <h3>Saved Mini Projects (<?= count($miniProjects) ?>)</h3>
                        <?php if (empty($miniProjects)): ?>
                            <p class="empty-state">No mini projects yet.</p>
                        <?php endif; ?>
                        <div class="admin-list">
                            <?php foreach ($miniProjects as $mp): ?>
                                <div class="admin-list-item">
                                    <div class="item-main">
                                        <div class="item-badges">
                                            <?php if (!empty($mp['course'])): ?>
                                                <span class="item-pill"><?= e($mp['course']) ?></span>
                                            <?php endif; ?>
                                            <span class="mono-inline"><?= e($mp['year']) ?></span>
                                        </div>
                                        <strong><?= e($mp['title']) ?></strong>
                                        <?php if (!empty($mp['tech_stack'])): ?>
                                            <p><?= e($mp['tech_stack']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-actions">
                                        <button type="button" class="btn btn-glass btn-sm"
                                            data-edit-form="miniForm"
                                            data-edit-title="Edit Mini Project"
                                            data-payload='<?= e(json_encode($mp, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>Edit</button>
                                        <form method="POST" action="admin?tab=mini_projects" onsubmit="return confirm('Delete this mini project?');">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="form_type" value="delete_mini_project">
                                            <input type="hidden" name="return_tab" value="mini_projects">
                                            <input type="hidden" name="id" value="<?= (int) $mp['id'] ?>">
                                            <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'blog'): ?>
                    <?php $ep = $editPost ?? []; ?>
                    <div class="admin-panel glass-card" id="formCard">
                        <div class="panel-header-flex">
                            <h3><?= $editPost ? 'Edit Article' : 'Write New Article' ?></h3>
                            <div class="item-actions">
                                <?php if ($editPost): ?>
                                    <a href="blog?slug=<?= e(rawurlencode($ep['slug'])) ?>" target="_blank" class="btn btn-glass btn-sm"><?= $ep['status'] === 'published' ? 'View Live ↗' : 'Preview Draft ↗' ?></a>
                                    <a href="admin?tab=blog" class="btn btn-ghost btn-sm">New Article</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form method="POST" action="admin?tab=blog" enctype="multipart/form-data" id="postForm">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="save_post">
                            <input type="hidden" name="return_tab" value="blog">
                            <input type="hidden" name="id" value="<?= (int) ($ep['id'] ?? 0) ?>">

                            <div class="form-group">
                                <label>Title *</label>
                                <input type="text" name="title" value="<?= e($ep['title'] ?? '') ?>" placeholder="e.g. Belajar K-Means dari Nol" required>
                            </div>

                            <div class="form-group">
                                <label>Short Summary (shown in the article list)</label>
                                <textarea name="excerpt" rows="2" placeholder="One or two sentences about what the article covers..."><?= e($ep['excerpt'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="postContent">Article Content</label>
                                <?php
                                    $mdIcons = [
                                        'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
                                        'redo' => '<path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/>',
                                        'bold' => '<path d="M6 12h9a4 4 0 0 1 0 8H7a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h7a4 4 0 0 1 0 8"/>',
                                        'italic' => '<line x1="19" x2="10" y1="4" y2="4"/><line x1="14" x2="5" y1="20" y2="20"/><line x1="15" x2="9" y1="4" y2="20"/>',
                                        'underline' => '<path d="M6 4v6a6 6 0 0 0 12 0V4"/><line x1="4" x2="20" y1="20" y2="20"/>',
                                        'strike' => '<path d="M16 4H9a3 3 0 0 0-2.83 4"/><path d="M14 12a4 4 0 0 1 0 8H6"/><line x1="4" x2="20" y1="12" y2="12"/>',
                                        'highlight' => '<path d="m9 11-6 6v3h9l3-3"/><path d="m22 12-4.6 4.6a2 2 0 0 1-2.8 0l-5.2-5.2a2 2 0 0 1 0-2.8L14 4"/>',
                                        'code' => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
                                        'ul' => '<path d="M3 12h.01"/><path d="M3 18h.01"/><path d="M3 6h.01"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M8 6h13"/>',
                                        'ol' => '<path d="M10 12h11"/><path d="M10 18h11"/><path d="M10 6h11"/><path d="M4 10h2"/><path d="M4 6h1v4"/><path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>',
                                        'task' => '<path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/><path d="M13 6h8"/><path d="M13 12h8"/><path d="M13 18h8"/>',
                                        'quote' => '<path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/><path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"/>',
                                        'center' => '<path d="M17 12H7"/><path d="M19 18H5"/><path d="M21 6H3"/>',
                                        'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
                                        'image' => '<rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
                                        'youtube' => '<path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/>',
                                        'table' => '<path d="M12 3v18"/><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M3 15h18"/>',
                                        'codeblock' => '<path d="m10 9-3 3 3 3"/><path d="m14 15 3-3-3-3"/><rect x="3" y="3" width="18" height="18" rx="2"/>',
                                        'hr' => '<path d="M5 12h14"/>',
                                        'clear' => '<path d="M4 7V4h16v3"/><path d="M5 20h6"/><path d="M13 4 8 20"/><path d="m15 15 5 5"/><path d="m20 15-5 5"/>',
                                        'fullscreen' => '<path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/>',
                                    ];
                                    $mdGroups = [
                                        [['undo', 'Undo (Ctrl+Z)'], ['redo', 'Redo (Ctrl+Y)'], ['clear', 'Clear formatting']],
                                        'headings',
                                        [['bold', 'Bold (Ctrl+B)'], ['italic', 'Italic (Ctrl+I)'], ['underline', 'Underline (Ctrl+U)'], ['strike', 'Strikethrough (Ctrl+Shift+X)'], ['highlight', 'Highlight (Ctrl+Shift+H)'], ['code', 'Inline code (Ctrl+E)']],
                                        [['ul', 'Bullet list'], ['ol', 'Numbered list'], ['task', 'Checklist'], ['quote', 'Quote'], ['center', 'Center text']],
                                        [['link', 'Link (Ctrl+K)'], ['image', 'Insert image (you can also paste or drop one)'], ['youtube', 'YouTube video'], ['table', 'Table'], ['codeblock', 'Code block'], ['hr', 'Divider line']],
                                    ];
                                    $mdIcon = static fn(string $k): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $mdIcons[$k] . '</svg>';
                                ?>
                                <div class="md-editor" id="mdEditor" data-csrf="<?= e($csrfToken) ?>">
                                    <div class="md-toolbar" role="toolbar" aria-label="Text formatting">
                                        <?php foreach ($mdGroups as $group): ?>
                                            <div class="md-group">
                                                <?php if ($group === 'headings'): ?>
                                                    <select class="md-style-select" data-md-style aria-label="Text style" title="Text style">
                                                        <option value="p">Normal text</option>
                                                        <option value="h2">Heading</option>
                                                        <option value="h3">Subheading</option>
                                                        <option value="h4">Small heading</option>
                                                    </select>
                                                <?php else: ?>
                                                    <?php foreach ($group as [$action, $label]): ?>
                                                        <button type="button" class="md-btn" data-md="<?= e($action) ?>" title="<?= e($label) ?>" aria-label="<?= e($label) ?>"><?= $mdIcon($action) ?></button>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                        <div class="md-group md-group-end">
                                            <div class="md-modes" role="tablist" aria-label="Editor view">
                                                <button type="button" class="md-mode is-active" data-md-mode="visual" role="tab" aria-selected="true" title="Write with the formatting shown, like a word processor">Visual</button>
                                                <button type="button" class="md-mode" data-md-mode="source" role="tab" aria-selected="false" title="Edit the Markdown source">Markdown</button>
                                            </div>
                                            <button type="button" class="md-btn" data-md="fullscreen" title="Full screen (Esc to exit)" aria-label="Full screen"><?= $mdIcon('fullscreen') ?></button>
                                        </div>
                                    </div>
                                    <div class="md-panes">
                                        <div class="ed-surface blog-prose" id="wysiwyg" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Article content" spellcheck="true" data-placeholder="Start writing your article here. Select text and use the toolbar above to format it." hidden><?= render_markdown((string) ($ep['content'] ?? '')) ?></div>
                                        <textarea id="postContent" name="content" rows="22" class="post-content-editor" spellcheck="true" placeholder="Write in Markdown: ## heading, **bold**, *italic*, - list ..."><?= e($ep['content'] ?? '') ?></textarea>
                                    </div>
                                    <div class="md-statusbar">
                                        <span id="mdStats">0 words</span>
                                        <span id="mdUploadStatus" class="md-upload-status" aria-live="polite"></span>
                                        <button type="button" class="md-help-toggle" id="mdHelpToggle" aria-expanded="false" hidden>Markdown guide</button>
                                    </div>
                                    <div class="md-help" id="mdHelp" hidden>
                                        <table>
                                            <tr><td><code>## Heading</code></td><td>Heading (<code>###</code> subheading, <code>####</code> small)</td></tr>
                                            <tr><td><code>**bold**</code> <code>*italic*</code> <code>++underline++</code></td><td>Bold, italic, underline</td></tr>
                                            <tr><td><code>~~strike~~</code> <code>==highlight==</code> <code>`code`</code></td><td>Strikethrough, highlight, inline code</td></tr>
                                            <tr><td><code>- item</code> <code>1. item</code> <code>- [ ] task</code></td><td>Bullet, numbered and check lists (Enter continues the list)</td></tr>
                                            <tr><td><code>&gt; quote</code> <code>-&gt; text &lt;-</code></td><td>Quote, centered text</td></tr>
                                            <tr><td><code>[text](https://...)</code></td><td>Link</td></tr>
                                            <tr><td><code>![caption](uploads/...)</code></td><td>Image; on its own line the text becomes a caption</td></tr>
                                            <tr><td>YouTube link on its own line</td><td>Embedded video</td></tr>
                                            <tr><td><code>| A | B |</code> + <code>|---|---|</code></td><td>Table</td></tr>
                                            <tr><td><code>```</code> … <code>```</code> &nbsp; <code>---</code></td><td>Code block, divider line</td></tr>
                                        </table>
                                    </div>
                                    <input type="file" id="mdImageInput" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                                </div>
                            </div>

                            <div class="form-row-3">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status">
                                        <option value="draft" <?= ($ep['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft (hidden)</option>
                                        <option value="published" <?= ($ep['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Publish Date</label>
                                    <input type="date" name="published_at" value="<?= e($ep['published_at'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Tags (comma separated)</label>
                                    <input type="text" name="tags" value="<?= e($ep['tags'] ?? '') ?>" placeholder="Machine Learning, Kuliah">
                                </div>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>URL Slug (optional)</label>
                                    <input type="text" name="slug" value="<?= e($ep['slug'] ?? '') ?>" placeholder="made from the title if left empty">
                                </div>
                                <div class="form-group">
                                    <label>Cover Image (optional)</label>
                                    <input type="file" name="cover_image" accept="image/*">
                                    <?php if (!empty($ep['cover_image'])): ?>
                                        <label class="checkbox-inline">
                                            <input type="checkbox" name="remove_cover" value="1">
                                            <span>Remove current cover (<?= e(basename($ep['cover_image'])) ?>)</span>
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div>
                                <button type="submit" class="btn btn-primary"><?= $editPost ? 'Save Changes' : 'Save Article' ?></button>
                            </div>
                        </form>
                    </div>

                    <div class="admin-panel glass-card">
                        <h3>All Articles (<?= count($posts) ?>)</h3>
                        <?php if (empty($posts)): ?>
                            <p class="empty-state">No articles yet. Write your first one above and save it as a draft.</p>
                        <?php endif; ?>
                        <div class="admin-list">
                            <?php foreach ($posts as $bp): ?>
                                <div class="admin-list-item">
                                    <div class="item-main">
                                        <div class="item-badges">
                                            <?php if ($bp['status'] === 'published'): ?>
                                                <span class="active-pill">Published</span>
                                            <?php else: ?>
                                                <span class="item-pill">Draft</span>
                                            <?php endif; ?>
                                            <?php if ($bp['published_at'] !== ''): ?>
                                                <span class="mono-inline"><?= e(format_post_date($bp['published_at'])) ?></span>
                                            <?php endif; ?>
                                            <span class="mono-inline"><?= reading_minutes($bp['content']) ?> min read</span>
                                        </div>
                                        <strong><?= e($bp['title']) ?></strong>
                                        <?php if ($bp['excerpt'] !== ''): ?>
                                            <p><?= e($bp['excerpt']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="item-actions">
                                        <a href="blog?slug=<?= e(rawurlencode($bp['slug'])) ?>" target="_blank" class="btn btn-ghost btn-sm">View</a>
                                        <a href="admin?tab=blog&amp;edit=<?= (int) $bp['id'] ?>" class="btn btn-glass btn-sm">Edit</a>
                                        <form method="POST" action="admin?tab=blog" onsubmit="return confirm('Delete this article? This cannot be undone.');">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="form_type" value="delete_post">
                                            <input type="hidden" name="return_tab" value="blog">
                                            <input type="hidden" name="id" value="<?= (int) $bp['id'] ?>">
                                            <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'messages'): ?>
                    <div class="admin-panel glass-card">
                        <h3>Messages (<?= count($messages) ?>)</h3>
                        <?php if (empty($messages)): ?>
                            <p class="empty-state">Your inbox is empty.</p>
                        <?php else: ?>
                            <div class="admin-list">
                                <?php foreach ($messages as $msg): ?>
                                    <div class="admin-list-item <?= (int) $msg['is_read'] === 0 ? 'is-unread-row' : '' ?>">
                                        <div class="item-main">
                                            <div class="item-badges">
                                                <span class="item-pill"><?= e($msg['purpose']) ?></span>
                                                <?php if ((int) $msg['is_read'] === 0): ?>
                                                    <span class="active-pill">Unread</span>
                                                <?php endif; ?>
                                                <small class="mono-inline"><?= e($msg['created_at']) ?></small>
                                            </div>
                                            <strong><?= e($msg['sender_name']) ?> &lt;<?= e($msg['sender_email']) ?>&gt;</strong>
                                            <?php if (!empty($msg['subject'])): ?>
                                                <p><strong>Subject:</strong> <?= e($msg['subject']) ?></p>
                                            <?php endif; ?>
                                            <p><?= nl2br(e($msg['message'])) ?></p>
                                        </div>
                                        <div class="item-actions">
                                            <a href="mailto:<?= e($msg['sender_email']) ?>?subject=Re:%20<?= rawurlencode($msg['subject'] ?: $msg['purpose']) ?>" class="btn btn-primary btn-sm">Reply</a>
                                            <?php if ((int) $msg['is_read'] === 0): ?>
                                                <form method="POST" action="admin?tab=messages">
                                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                    <input type="hidden" name="form_type" value="mark_message_read">
                                                    <input type="hidden" name="return_tab" value="messages">
                                                    <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                                                    <button type="submit" class="btn btn-glass btn-sm">Mark Read</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" action="admin?tab=messages" onsubmit="return confirm('Delete this message?');">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="form_type" value="delete_message">
                                                <input type="hidden" name="return_tab" value="messages">
                                                <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
                                                <button type="submit" class="btn btn-danger-ghost btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($activeTab === 'security'): ?>
                    <div class="admin-panel glass-card" style="max-width: 600px;">
                        <h3>Update Admin Username &amp; Password</h3>
                        <p class="panel-desc">Change the default login credentials to keep your dashboard secure.</p>

                        <form method="POST" action="admin?tab=security">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="form_type" value="update_credentials">
                            <input type="hidden" name="return_tab" value="security">

                            <div class="form-group">
                                <label>Admin Username</label>
                                <input type="text" name="new_username" value="<?= e($_SESSION['admin_username'] ?? 'admin') ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Current Password *</label>
                                <input type="password" name="current_password" required placeholder="Enter current password">
                            </div>

                            <div class="form-group">
                                <label>New Password (leave blank to keep current password)</label>
                                <input type="password" name="new_password" placeholder="At least 6 characters recommended">
                            </div>

                            <button type="submit" class="btn btn-primary">Update Credentials</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <script src="<?= e(asset_url('assets/js/admin.js')) ?>"></script>
    <?php if ($activeTab === 'blog' && is_admin_logged_in()): ?>
    <script src="<?= e(asset_url('assets/js/md-editor.js')) ?>"></script>
    <?php endif; ?>
</body>
</html>
