<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('STORAGE_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'storage');
define('SESSIONS_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'sessions');
define('UPLOADS_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('DB_FILE', STORAGE_PATH . DIRECTORY_SEPARATOR . 'portfolio.sqlite');

if (!is_dir(STORAGE_PATH)) {
    mkdir(STORAGE_PATH, 0755, true);
}
if (!is_dir(SESSIONS_PATH)) {
    mkdir(SESSIONS_PATH, 0700, true);
}
if (!is_dir(UPLOADS_PATH)) {
    mkdir(UPLOADS_PATH, 0755, true);
}

if (session_status() === PHP_SESSION_NONE) {
    $currentSavePath = session_save_path();
    if ($currentSavePath === '' || !is_dir($currentSavePath) || !is_writable($currentSavePath)) {
        session_save_path(SESSIONS_PATH);
    }
    session_start();
}

/**
 * Return shared SQLite PDO instance and initialize/seed data on first run.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $isNewDb = !file_exists(DB_FILE);

    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    init_schema($pdo);

    if ($isNewDb || is_database_empty($pdo)) {
        seed_initial_data($pdo);
    }

    return $pdo;
}

function init_schema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS profile (
            id INTEGER PRIMARY KEY CHECK (id = 1),
            full_name TEXT NOT NULL,
            academic_badge TEXT NOT NULL DEFAULT '',
            professional_role TEXT NOT NULL DEFAULT '',
            current_company TEXT NOT NULL DEFAULT '',
            university TEXT NOT NULL DEFAULT '',
            major TEXT NOT NULL DEFAULT '',
            headline TEXT NOT NULL DEFAULT '',
            bio TEXT NOT NULL DEFAULT '',
            email_personal TEXT NOT NULL DEFAULT '',
            email_institute TEXT NOT NULL DEFAULT '',
            orcid_id TEXT NOT NULL DEFAULT '',
            orcid_url TEXT NOT NULL DEFAULT '',
            scholar_url TEXT NOT NULL DEFAULT '',
            academia_url TEXT NOT NULL DEFAULT '',
            linkedin_url TEXT NOT NULL DEFAULT '',
            location TEXT NOT NULL DEFAULT 'Jakarta, Indonesia',
            avatar_path TEXT NOT NULL DEFAULT '',
            cv_url TEXT NOT NULL DEFAULT '',
            font_preset TEXT NOT NULL DEFAULT 'editorial',
            updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS experiences (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            period TEXT NOT NULL,
            company TEXT NOT NULL,
            role TEXT NOT NULL,
            employment_type TEXT NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            is_current INTEGER NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS educations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            period TEXT NOT NULL,
            institution TEXT NOT NULL,
            major TEXT NOT NULL,
            degree_level TEXT NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            is_current INTEGER NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS publications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            author_role TEXT NOT NULL DEFAULT 'First Author',
            pub_type TEXT NOT NULL DEFAULT 'Research Paper',
            publisher_venue TEXT NOT NULL DEFAULT '',
            pub_date TEXT NOT NULL DEFAULT '',
            url TEXT NOT NULL DEFAULT '',
            file_path TEXT NOT NULL DEFAULT '',
            tags TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS certificates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            issuer TEXT NOT NULL,
            year TEXT NOT NULL DEFAULT '',
            credential_id TEXT NOT NULL DEFAULT '',
            credential_url TEXT NOT NULL DEFAULT '',
            image_path TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            subtitle TEXT NOT NULL DEFAULT '',
            category TEXT NOT NULL DEFAULT 'Website',
            year TEXT NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            project_url TEXT NOT NULL DEFAULT '',
            image_path TEXT NOT NULL DEFAULT '',
            featured INTEGER NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS mini_projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            course TEXT NOT NULL DEFAULT '',
            lecturer TEXT NOT NULL DEFAULT '',
            semester TEXT NOT NULL DEFAULT '',
            year TEXT NOT NULL DEFAULT '',
            description TEXT NOT NULL DEFAULT '',
            tech_stack TEXT NOT NULL DEFAULT '',
            repo_url TEXT NOT NULL DEFAULT '',
            demo_url TEXT NOT NULL DEFAULT '',
            image_path TEXT NOT NULL DEFAULT '',
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            sender_name TEXT NOT NULL,
            sender_email TEXT NOT NULL,
            purpose TEXT NOT NULL DEFAULT 'Academic / Research',
            subject TEXT NOT NULL DEFAULT '',
            message TEXT NOT NULL,
            is_read INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS posts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            excerpt TEXT NOT NULL DEFAULT '',
            content TEXT NOT NULL DEFAULT '',
            cover_image TEXT NOT NULL DEFAULT '',
            tags TEXT NOT NULL DEFAULT '',
            status TEXT NOT NULL DEFAULT 'draft',
            published_at TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
            updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );

        CREATE TABLE IF NOT EXISTS skills (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            category TEXT NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
        );
    ");

    // Ensure font_preset column exists on existing SQLite databases
    $cols = $pdo->query("PRAGMA table_info(profile)")->fetchAll();
    $hasFontPreset = false;
    foreach ($cols as $col) {
        if (($col['name'] ?? '') === 'font_preset') {
            $hasFontPreset = true;
            break;
        }
    }
    if (!$hasFontPreset) {
        $pdo->exec("ALTER TABLE profile ADD COLUMN font_preset TEXT NOT NULL DEFAULT 'editorial'");
    }

    // Ensure file_path column exists on publications table for PDF uploads
    $pubCols = $pdo->query("PRAGMA table_info(publications)")->fetchAll();
    $hasPubFile = false;
    foreach ($pubCols as $col) {
        if (($col['name'] ?? '') === 'file_path') {
            $hasPubFile = true;
            break;
        }
    }
    if (!$hasPubFile) {
        $pdo->exec("ALTER TABLE publications ADD COLUMN file_path TEXT NOT NULL DEFAULT ''");
    }

    // Ensure gallery_images column exists on projects table for multi-image packaging showcases
    $projCols = $pdo->query("PRAGMA table_info(projects)")->fetchAll();
    $hasProjGallery = false;
    foreach ($projCols as $col) {
        if (($col['name'] ?? '') === 'gallery_images') {
            $hasProjGallery = true;
            break;
        }
    }
    if (!$hasProjGallery) {
        $pdo->exec("ALTER TABLE projects ADD COLUMN gallery_images TEXT NOT NULL DEFAULT '[]'");
    }

    // Ensure lecturer column exists on mini_projects table
    $miniCols = array_column($pdo->query("PRAGMA table_info(mini_projects)")->fetchAll(), 'name');
    if (!in_array('lecturer', $miniCols, true)) {
        $pdo->exec("ALTER TABLE mini_projects ADD COLUMN lecturer TEXT NOT NULL DEFAULT ''");
    }

    seed_skills_if_empty($pdo);
    seed_mini_projects_once($pdo);
}

/**
 * Seed the mini projects in numbered batches. PRAGMA user_version records the
 * last batch applied, so each batch runs once and entries deleted later from
 * the admin panel stay deleted. To add more later, append a new batch.
 */
function seed_mini_projects_once(PDO $pdo): void
{
    $batches = [
        1 => [[
            'title' => 'BookBase FTII UHAMKA',
            'course' => 'Praktikum Sistem Basis Data',
            'lecturer' => 'Ir. Ade Davy Wiranata, M.Kom',
            'semester' => 'Class 3F',
            'year' => '2026',
            'description' => 'Digital library for FTII UHAMKA: members search the catalog, borrow books, and track their loan history, while staff manage the collection through a librarian portal. Built by Group 2; I worked as the back-end developer.',
            'tech_stack' => 'PHP, MySQL, Tailwind CSS',
            'repo_url' => '',
            'demo_url' => 'https://kelompok2.irfdesign.id/',
            'image_path' => 'uploads/mini_bookbase.webp',
            'sort_order' => 1,
        ]],
        2 => [[
            'title' => 'StegaLSB — Image Steganography',
            'course' => 'Kriptografi dan Keamanan Informasi',
            'lecturer' => 'Nuroji, M.Kom.',
            'semester' => '',
            'year' => '2026',
            'description' => 'Web app that hides and extracts secret text inside RGB image pixels using Least Significant Bit (1-bit / 2-bit) steganography, with optional AES-256-GCM encryption, MSE/PSNR quality metrics, bit-plane visualisation, and lossless PNG output. Group 1 assignment with Ramahadi Pratama.',
            'tech_stack' => 'HTML, CSS, JavaScript, Web Crypto API',
            'repo_url' => 'https://github.com/irfandiirf-ai/steganografi2',
            'demo_url' => 'https://irfandiirf-ai.github.io/steganografi2/',
            'image_path' => 'uploads/mini_stegalsb.webp',
            'sort_order' => 2,
        ]],
    ];

    $applied = (int) $pdo->query("PRAGMA user_version")->fetchColumn();
    $latest = max(array_keys($batches));
    if ($applied >= $latest) {
        return;
    }

    $exists = $pdo->prepare("SELECT COUNT(*) FROM mini_projects WHERE demo_url = ?");
    $insert = $pdo->prepare("
        INSERT INTO mini_projects (title, course, lecturer, semester, year, description, tech_stack, repo_url, demo_url, image_path, sort_order)
        VALUES (:title, :course, :lecturer, :semester, :year, :description, :tech_stack, :repo_url, :demo_url, :image_path, :sort_order)
    ");

    foreach ($batches as $version => $rows) {
        if ($version <= $applied) {
            continue;
        }
        foreach ($rows as $row) {
            $exists->execute([$row['demo_url']]);
            if ((int) $exists->fetchColumn() > 0) {
                continue;
            }
            $params = [];
            foreach ($row as $key => $value) {
                $params[':' . $key] = $value;
            }
            $insert->execute($params);
        }
    }

    $pdo->exec("PRAGMA user_version = " . (int) $latest);
}

/**
 * Seed default skills and tools once if the skills table is empty.
 */
function seed_skills_if_empty(PDO $pdo): void
{
    $count = (int)$pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
    if ($count > 0) {
        return;
    }

    $defaults = [
        ['Adobe Photoshop', 'Design & Video', 1],
        ['Adobe Illustrator', 'Design & Video', 2],
        ['Adobe After Effect', 'Design & Video', 3],
        ['Adobe Premiere', 'Design & Video', 4],
        ['Capcut', 'Design & Video', 5],
        ['Canva', 'Design & Video', 6],
        ['SketchUp', '3D & Modeling', 7],
        ['Blender', '3D & Modeling', 8],
        ['Microsoft Office', 'Office & Productivity', 9],
        ['HTML', 'Frontend Development', 10],
        ['CSS', 'Frontend Development', 11],
        ['Javascript', 'Frontend Development', 12],
        ['PHP', 'Backend Development', 13],
        ['Laravel', 'Backend Development', 14],
        ['Wordpress', 'Backend Development', 15],
        ['MySQL', 'Database', 16],
        ['Python', 'Programming Languages', 17],
        ['C++', 'Programming Languages', 18],
        ['Visual Studio Code', 'Tools', 19],
        ['Visual Studio', 'Tools', 20],
        ['Git', 'Tools', 21],
        ['GitHub', 'Tools', 22],
    ];

    $stmt = $pdo->prepare("INSERT INTO skills (name, category, sort_order) VALUES (?, ?, ?)");
    foreach ($defaults as $row) {
        $stmt->execute($row);
    }
}

/**
 * Available curated typography presets across the site.
 */
function get_font_presets(): array
{
    return [
        'editorial' => [
            'label' => 'Editorial Academic',
            'pair' => 'Inter + Newsreader',
            'note' => 'Clean journal serif titles paired with crisp UI grotesque',
        ],
        'swiss' => [
            'label' => 'Swiss Geometric',
            'pair' => 'Plus Jakarta Sans + DM Sans',
            'note' => 'Pure minimalist sans-serif with clean modern proportions',
        ],
        'scholar' => [
            'label' => 'Classic University',
            'pair' => 'Libre Baskerville + Inter',
            'note' => 'Traditional academic press headings with readable body copy',
        ],
        'studio' => [
            'label' => 'Modern Creative',
            'pair' => 'Outfit + DM Sans',
            'note' => 'Soft contemporary display type suited for brand & design work',
        ],
        'tech' => [
            'label' => 'Informatics Tech',
            'pair' => 'Space Grotesk + Inter',
            'note' => 'Technical engineering display grotesque with sharp geometry',
        ],
    ];
}

function is_database_empty(PDO $pdo): bool
{
    return (int) $pdo->query("SELECT COUNT(*) FROM profile")->fetchColumn() === 0;
}

/**
 * Seed initial data in plain, natural English.
 */
function seed_initial_data(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
        if ($adminCount === 0) {
            $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (:u, :p)")
                ->execute([
                    ':u' => 'admin',
                    ':p' => password_hash('admin123', PASSWORD_DEFAULT),
                ]);
        }

        $pdo->prepare("
            INSERT OR REPLACE INTO profile (
                id, full_name, academic_badge, professional_role, current_company,
                university, major, headline, bio,
                email_personal, email_institute,
                orcid_id, orcid_url, scholar_url, academia_url, linkedin_url, location
            ) VALUES (
                1, :full_name, :academic_badge, :professional_role, :current_company,
                :university, :major, :headline, :bio,
                :email_personal, :email_institute,
                :orcid_id, :orcid_url, :scholar_url, :academia_url, :linkedin_url, :location
            )
        ")->execute([
            ':full_name' => 'Irfandi Abdillah',
            ':academic_badge' => 'Informatics Student · Social Media Specialist',
            ':professional_role' => 'Social Media Specialist',
            ':current_company' => 'PT. Mayapada Auto Mitra (MAS Group)',
            ':university' => 'Universitas Muhammadiyah Prof. Dr. Hamka',
            ':major' => 'Informatics Engineering',
            ':headline' => 'Studying Informatics at UHAMKA while working in digital media and web projects.',
            ':bio' => 'I work full-time as a Social Media Specialist at PT. Mayapada Auto Mitra (MAS Group), managing digital content and brand websites for Chery, Omoda & Jaecoo, Lepas, and iCAR. Alongside work, I am an active undergraduate student in Informatics Engineering at Universitas Muhammadiyah Prof. Dr. Hamka (UHAMKA), writing papers on applied machine learning, web information systems, and cybersecurity awareness.',
            ':email_personal' => 'irfandi.irf@gmail.com',
            ':email_institute' => 'irfandi.abdillah@uhamka.ac.id',
            ':orcid_id' => '0009-0004-1945-3090',
            ':orcid_url' => 'https://orcid.org/0009-0004-1945-3090',
            ':scholar_url' => 'https://scholar.google.co.id/citations?user=_2rUWpcAAAAJ&hl=id',
            ':academia_url' => 'https://wuladari.academia.edu/IrfandiAbdillah',
            ':linkedin_url' => '',
            ':location' => 'Jakarta, Indonesia',
        ]);

        // Work Experiences (6 entries)
        $experiences = [
            [
                'period' => '2025 - Present',
                'company' => 'PT. Mayapada Auto Mitra (MAS Group)',
                'role' => 'Social Media Specialist',
                'employment_type' => 'Full-time',
                'description' => 'Handling social media channels, digital campaigns, and dealer websites for MAS Group automotive brands including Chery, Omoda & Jaecoo, Lepas, and iCAR.',
                'is_current' => 1,
                'sort_order' => 1,
            ],
            [
                'period' => '2023 - 2025',
                'company' => 'PT. Warna Makmur Abadi',
                'role' => 'Graphic Designer Specialist',
                'employment_type' => 'Full-time',
                'description' => 'Designed commercial packaging for household, stationery, and automotive refinish products, and edited the company profile video.',
                'is_current' => 0,
                'sort_order' => 2,
            ],
            [
                'period' => '2020 - 2023',
                'company' => 'Swara Indonesia TV',
                'role' => 'Content Editor',
                'employment_type' => 'Local TV Station',
                'description' => 'Edited daily broadcast programs, news segments, and promotional video clips for local television and digital platforms.',
                'is_current' => 0,
                'sort_order' => 3,
            ],
            [
                'period' => '2018 - 2020',
                'company' => 'PT. Duta Swara Indonesia',
                'role' => 'Content Editor',
                'employment_type' => 'Event Organizer',
                'description' => 'Produced and edited event documentation, highlight reels, and visual promo materials for client events.',
                'is_current' => 0,
                'sort_order' => 4,
            ],
            [
                'period' => '2017 - 2018',
                'company' => 'Ministry of Youth and Sports RI (Kemenpora)',
                'role' => 'Content Editor',
                'employment_type' => 'Internship',
                'description' => 'Supported the public media team with video editing and visual documentation for national youth and sports activities.',
                'is_current' => 0,
                'sort_order' => 5,
            ],
            [
                'period' => '2015 - 2017',
                'company' => 'Himpunan Musisi Jakarta',
                'role' => 'Content Editor',
                'employment_type' => 'Event Organizer',
                'description' => 'Edited live stage footage, music event recaps, and social media content for community concerts and programs.',
                'is_current' => 0,
                'sort_order' => 6,
            ],
        ];

        $stmtExp = $pdo->prepare("
            INSERT INTO experiences (period, company, role, employment_type, description, is_current, sort_order)
            VALUES (:period, :company, :role, :employment_type, :description, :is_current, :sort_order)
        ");
        foreach ($experiences as $exp) {
            $stmtExp->execute([
                ':period' => $exp['period'],
                ':company' => $exp['company'],
                ':role' => $exp['role'],
                ':employment_type' => $exp['employment_type'],
                ':description' => $exp['description'],
                ':is_current' => $exp['is_current'],
                ':sort_order' => $exp['sort_order'],
            ]);
        }

        // Education (2 entries)
        $educations = [
            [
                'period' => '2025 - Present',
                'institution' => 'Universitas Muhammadiyah Prof. Dr. Hamka',
                'major' => 'Informatics Engineering (Teknik Informatika)',
                'degree_level' => 'Undergraduate Student (B.Comp.Sc)',
                'description' => 'Active undergraduate student focusing on software engineering, K-Means data clustering, web information systems, and cybersecurity awareness.',
                'is_current' => 1,
                'sort_order' => 1,
            ],
            [
                'period' => '2012 - 2015',
                'institution' => 'SMK Bhakti Utama Bandar Lampung',
                'major' => 'Computer & Network Engineering (TKJ)',
                'degree_level' => 'Vocational High School',
                'description' => 'Learned computer networking fundamentals, LAN setup, PC hardware assembly, and basic system troubleshooting.',
                'is_current' => 0,
                'sort_order' => 2,
            ],
        ];

        $stmtEdu = $pdo->prepare("
            INSERT INTO educations (period, institution, major, degree_level, description, is_current, sort_order)
            VALUES (:period, :institution, :major, :degree_level, :description, :is_current, :sort_order)
        ");
        foreach ($educations as $edu) {
            $stmtEdu->execute([
                ':period' => $edu['period'],
                ':institution' => $edu['institution'],
                ':major' => $edu['major'],
                ':degree_level' => $edu['degree_level'],
                ':description' => $edu['description'],
                ':is_current' => $edu['is_current'],
                ':sort_order' => $edu['sort_order'],
            ]);
        }

        // Research & Publications (3 entries)
        $publications = [
            [
                'title' => 'AI-Based Learning Ecosystem: Health Education Innovation in the Digital Era',
                'author_role' => 'Co-Author',
                'pub_type' => 'International Conference Paper',
                'publisher_venue' => 'International Conference on Healthcare Safety and Health Education (InSight 2025) – Universitas Muhammadiyah Prof. Dr. Hamka',
                'pub_date' => 'October 2025',
                'url' => 'https://conferences.uhamka.ac.id/InSight/paper/view/63/48',
                'tags' => 'AI in Education, Health Education, InSight 2025',
                'sort_order' => 1,
            ],
            [
                'title' => 'Implementasi Algoritma K-Means dalam Mengelompokkan Tingkat Kesadaran Masyarakat terhadap Bahaya Internet Phishing',
                'author_role' => 'First Author',
                'pub_type' => 'Research Paper',
                'publisher_venue' => 'Informatics Engineering, Universitas Muhammadiyah Prof. Dr. Hamka',
                'pub_date' => '2026',
                'url' => 'https://www.academia.edu/165012551/Implementasi_Algoritma_K_Means_dalam_Mengelompokkan_Tingkat_Kesadaran_Masyarakat_terhadap_Bahaya_Internet_Phishing?auto=download',
                'tags' => 'K-Means Clustering, Data Mining, Phishing Awareness',
                'sort_order' => 2,
            ],
            [
                'title' => 'Analisis Implementasi Teknologi Informasi dalam Pengembangan Sistem Informasi Berbasis Web untuk Efisiensi Proses Bisnis',
                'author_role' => 'First Author',
                'pub_type' => 'Research Paper',
                'publisher_venue' => 'Informatics Engineering, Universitas Muhammadiyah Prof. Dr. Hamka',
                'pub_date' => '2025',
                'url' => 'https://www.academia.edu/144747692/Analisis_Implementasi_Teknologi_Informasi_dalam_Pengembangan_Sistem_Informasi_Berbasis_Web_untuk_Efisiensi_Proses_Bisnis',
                'tags' => 'Web Information Systems, IT Implementation, Business Processes',
                'sort_order' => 3,
            ],
        ];

        $stmtPub = $pdo->prepare("
            INSERT INTO publications (title, author_role, pub_type, publisher_venue, pub_date, url, tags, sort_order)
            VALUES (:title, :author_role, :pub_type, :publisher_venue, :pub_date, :url, :tags, :sort_order)
        ");
        foreach ($publications as $pub) {
            $stmtPub->execute([
                ':title' => $pub['title'],
                ':author_role' => $pub['author_role'],
                ':pub_type' => $pub['pub_type'],
                ':publisher_venue' => $pub['publisher_venue'],
                ':pub_date' => $pub['pub_date'],
                ':url' => $pub['url'],
                ':tags' => $pub['tags'],
                ':sort_order' => $pub['sort_order'],
            ]);
        }

        // Certificates (4 entries)
        $certificates = [
            [
                'title' => 'Gemini Certified Student (University)',
                'issuer' => 'Google',
                'year' => '2026',
                'credential_id' => 'f07d1e50-6a43-4ce1-b17d-910ef5ae9cf2',
                'credential_url' => 'https://edu.google.accredible.com/f07d1e50-6a43-4ce1-b17d-910ef5ae9cf2#acc.BL20UPjk',
                'sort_order' => 1,
            ],
            [
                'title' => 'Coding Camp : Intro to Software Engineering',
                'issuer' => 'RevoU',
                'year' => '2026',
                'credential_id' => 'CCSE-051026-01-1-00018',
                'credential_url' => '',
                'sort_order' => 2,
            ],
            [
                'title' => 'Automation Webinar : UiPath x IOH 2026',
                'issuer' => 'One Indonesia x Indosat Ooredoo Hutchison',
                'year' => '2026',
                'credential_id' => '',
                'credential_url' => '',
                'sort_order' => 3,
            ],
            [
                'title' => 'Digital Marketing Mini Course : Intro to Digital Marketing',
                'issuer' => 'RevoU',
                'year' => '2024',
                'credential_id' => '',
                'credential_url' => '',
                'sort_order' => 4,
            ],
        ];

        $stmtCert = $pdo->prepare("
            INSERT INTO certificates (title, issuer, year, credential_id, credential_url, sort_order)
            VALUES (:title, :issuer, :year, :credential_id, :credential_url, :sort_order)
        ");
        foreach ($certificates as $cert) {
            $stmtCert->execute([
                ':title' => $cert['title'],
                ':issuer' => $cert['issuer'],
                ':year' => $cert['year'],
                ':credential_id' => $cert['credential_id'],
                ':credential_url' => $cert['credential_url'],
                ':sort_order' => $cert['sort_order'],
            ]);
        }

        // Projects (11 entries)
        $projects = [
            [
                'title' => 'Lepas',
                'subtitle' => 'Chery Cars Premium Sub-Brand',
                'category' => 'Website',
                'year' => '2025',
                'description' => 'Official dealer website for Lepas under MAS Group, covering vehicle lineup, specs, and showroom inquiries.',
                'project_url' => 'https://lepasmasgroup.com',
                'featured' => 1,
                'sort_order' => 1,
            ],
            [
                'title' => 'Chery',
                'subtitle' => 'Chinese Car Brand — MAS Group',
                'category' => 'Website',
                'year' => '2025',
                'description' => 'Dealer network website for Chery MAS Group featuring car models, specifications, and customer inquiries.',
                'project_url' => 'https://cherymasgroup.com',
                'featured' => 1,
                'sort_order' => 2,
            ],
            [
                'title' => 'Omoda & Jaecoo',
                'subtitle' => 'Chery Cars Premium Sub-Brand',
                'category' => 'Website',
                'year' => '2025',
                'description' => 'Official brand and dealer website for Omoda & Jaecoo under MAS Group.',
                'project_url' => 'https://omodajaecoomasgroup.com',
                'featured' => 1,
                'sort_order' => 3,
            ],
            [
                'title' => 'iCAR',
                'subtitle' => 'Chery Cars Premium EV Sub-Brand',
                'category' => 'Website',
                'year' => '2025',
                'description' => 'Official MAS Group website for iCAR, Chery’s electric vehicle sub-brand.',
                'project_url' => 'https://icarmasgroup.com',
                'featured' => 1,
                'sort_order' => 4,
            ],
            [
                'title' => 'Elise',
                'subtitle' => 'Air Freshener (Matic & Aerosol)',
                'category' => 'Product Packaging',
                'year' => '2024',
                'description' => 'Can and label design for Elise matic and aerosol room air fresheners.',
                'project_url' => '',
                'featured' => 1,
                'sort_order' => 5,
            ],
            [
                'title' => 'Yosiip',
                'subtitle' => 'Liquid Dishwasher',
                'category' => 'Product Packaging',
                'year' => '2024',
                'description' => 'Packaging and label design for Yosiip household liquid dishwashing soap.',
                'project_url' => '',
                'featured' => 0,
                'sort_order' => 6,
            ],
            [
                'title' => 'Nikken Paint',
                'subtitle' => 'Automotive Refinish',
                'category' => 'Product Packaging',
                'year' => '2024',
                'description' => 'Tin can packaging layout for Nikken Paint automotive refinish products.',
                'project_url' => '',
                'featured' => 1,
                'sort_order' => 7,
            ],
            [
                'title' => 'Konsta Paint',
                'subtitle' => 'Automotive Refinish',
                'category' => 'Product Packaging',
                'year' => '2024',
                'description' => 'Product label and tin packaging system for Konsta Paint automotive refinish line.',
                'project_url' => '',
                'featured' => 0,
                'sort_order' => 8,
            ],
            [
                'title' => 'Agra',
                'subtitle' => 'Stationery',
                'category' => 'Product Packaging',
                'year' => '2024',
                'description' => 'Retail packaging design for Agra school and office stationery items.',
                'project_url' => '',
                'featured' => 0,
                'sort_order' => 9,
            ],
            [
                'title' => 'Ampuh',
                'subtitle' => 'Fly & Rat Glue Trap',
                'category' => 'Product Packaging',
                'year' => '2024',
                'description' => 'Print layout and retail packaging for Ampuh household pest glue traps.',
                'project_url' => '',
                'featured' => 0,
                'sort_order' => 10,
            ],
            [
                'title' => 'Company Profile : PT. Warna Makmur Abadi',
                'subtitle' => 'Corporate Profile Video',
                'category' => 'Video Editing',
                'year' => '2024',
                'description' => 'Edited the corporate profile video covering manufacturing facilities and product lines.',
                'project_url' => '',
                'featured' => 1,
                'sort_order' => 11,
            ],
        ];

        $stmtProj = $pdo->prepare("
            INSERT INTO projects (title, subtitle, category, year, description, project_url, featured, sort_order)
            VALUES (:title, :subtitle, :category, :year, :description, :project_url, :featured, :sort_order)
        ");
        foreach ($projects as $proj) {
            $stmtProj->execute([
                ':title' => $proj['title'],
                ':subtitle' => $proj['subtitle'],
                ':category' => $proj['category'],
                ':year' => $proj['year'],
                ':description' => $proj['description'],
                ':project_url' => $proj['project_url'],
                ':featured' => $proj['featured'],
                ':sort_order' => $proj['sort_order'],
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function is_pdf_file(?string $path): bool
{
    $trimmed = trim((string) $path);
    return $trimmed !== '' && str_ends_with(strtolower($trimmed), '.pdf');
}

function handle_image_upload(string $fieldName, string $prefix = 'media', bool $allowPdf = true): ?string
{
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed (Error code: ' . $file['error'] . ').');
    }

    $maxBytes = 20 * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('Maximum file size is 20 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if ($allowPdf) {
        $allowed['application/pdf'] = 'pdf';
        $allowed['application/x-pdf'] = 'pdf';
    }

    $ext = $allowed[$mime] ?? null;

    // Fallback check for valid PDF files reported as application/octet-stream by some browsers
    if ($ext === null && $allowPdf) {
        $origExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $fp = @fopen($file['tmp_name'], 'rb');
        $magic = $fp ? (string) fread($fp, 5) : '';
        if ($fp) {
            fclose($fp);
        }
        if ($origExt === 'pdf' && $magic === '%PDF-') {
            $ext = 'pdf';
        }
    }

    if ($ext === null) {
        $formats = $allowPdf ? 'PDF, JPG, PNG, WEBP, or GIF' : 'JPG, PNG, WEBP, or GIF';
        throw new RuntimeException('Unsupported file format. Please use ' . $formats . '.');
    }

    $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = UPLOADS_PATH . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save uploaded file.');
    }

    return 'uploads/' . $filename;
}

/**
 * Upload multiple product images for a project gallery.
 *
 * @return string[]
 */
function handle_multi_image_upload(string $fieldName, string $prefix = 'pack'): array
{
    if (empty($_FILES[$fieldName]) || !is_array($_FILES[$fieldName]['name'] ?? null)) {
        return [];
    }

    $names = $_FILES[$fieldName]['name'];
    $tmps = $_FILES[$fieldName]['tmp_name'];
    $errors = $_FILES[$fieldName]['error'];
    $sizes = $_FILES[$fieldName]['size'];

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    $maxBytes = 20 * 1024 * 1024;
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $saved = [];

    foreach ($names as $idx => $origName) {
        $err = $errors[$idx] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($err !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Gallery image upload failed (Error code: ' . $err . ').');
        }
        if (($sizes[$idx] ?? 0) > $maxBytes) {
            throw new RuntimeException('Each gallery image must be 20 MB or smaller.');
        }

        $tmpPath = (string) ($tmps[$idx] ?? '');
        $mime = (string) $finfo->file($tmpPath);
        $ext = $allowed[$mime] ?? null;
        if ($ext === null) {
            throw new RuntimeException('Unsupported gallery image format. Please use JPG, PNG, WEBP, or GIF.');
        }

        $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destination = UPLOADS_PATH . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('Could not save uploaded gallery image.');
        }
        $saved[] = 'uploads/' . $filename;
    }

    return $saved;
}

/**
 * Decode stored project gallery JSON into a clean list of relative file paths.
 *
 * @return string[]
 */
function parse_gallery_images(?string $json): array
{
    if (!$json) {
        return [];
    }
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return [];
    }
    return array_values(array_filter(array_map('strval', $decoded), static fn(string $p): bool => $p !== ''));
}

/**
 * Turn a title into a URL-safe slug (lowercase ASCII, hyphen separated).
 */
function slugify(string $text): string
{
    $text = trim($text);
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }
    $text = strtolower($text);
    $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 80) : 'post';
}

/**
 * Make a slug unique in the posts table, ignoring the row being edited.
 */
function unique_post_slug(PDO $pdo, string $slug, int $ignoreId = 0): string
{
    $base = rtrim(substr($slug, 0, 72), '-');
    $candidate = $slug;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE slug = :slug AND id != :id");
    for ($n = 2; ; $n++) {
        $stmt->execute([':slug' => $candidate, ':id' => $ignoreId]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $candidate;
        }
        $candidate = $base . '-' . $n;
    }
}

/**
 * Estimated reading time in minutes (about 200 words per minute).
 */
function reading_minutes(string $text): int
{
    $words = str_word_count(strip_tags($text));
    return max(1, (int) ceil($words / 200));
}

/**
 * Format a stored Y-m-d date as e.g. "20 December 2026".
 */
function format_post_date(?string $date): string
{
    $date = trim((string) $date);
    if ($date === '') {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date('j F Y', $ts) : $date;
}

/**
 * Render a URL for Markdown links/images, refusing unsafe schemes.
 * The input is already HTML-escaped.
 */
function md_safe_url(string $url): ?string
{
    $url = trim($url);
    $decoded = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
    if (preg_match('#^(https?://|mailto:|/|\#|uploads/|[a-z0-9._-]+\.php)#i', $decoded)) {
        return $url;
    }
    return null;
}

/**
 * Inline Markdown on an already-escaped line: code, images, links, bold,
 * italic, underline (++text++), strikethrough (~~text~~), highlight (==text==).
 */
function md_inline(string $text): string
{
    $codes = [];
    $text = (string) preg_replace_callback('/`([^`]+)`/', static function (array $m) use (&$codes): string {
        $codes[] = '<code>' . $m[1] . '</code>';
        return "\x1A" . (count($codes) - 1) . "\x1A";
    }, $text);

    // Backslash escapes: \* \_ \# \[ ... are shown as the plain character
    $text = (string) preg_replace_callback('/\\\\(&gt;|&lt;|&amp;|&quot;|&#039;|[\\\\`*_~=+\[\]()#|!.:-])/', static function (array $m) use (&$codes): string {
        $codes[] = $m[1];
        return "\x1A" . (count($codes) - 1) . "\x1A";
    }, $text);

    $text = (string) preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', static function (array $m): string {
        $url = md_safe_url($m[2]);
        if ($url === null) {
            return $m[1];
        }
        return '<img src="' . $url . '" alt="' . $m[1] . '" loading="lazy">';
    }, $text);

    $text = (string) preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', static function (array $m): string {
        $url = md_safe_url($m[2]);
        if ($url === null) {
            return $m[1];
        }
        $external = preg_match('#^https?://#i', html_entity_decode($url, ENT_QUOTES, 'UTF-8'));
        return '<a href="' . $url . '"' . ($external ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . $m[1] . '</a>';
    }, $text);

    $text = (string) preg_replace('/\*\*(?!\s)(.+?)(?<!\s)\*\*/s', '<strong>$1</strong>', $text);
    $text = (string) preg_replace('/(?<!\*)\*(?![\s*])(.+?)(?<![\s*])\*(?!\*)/s', '<em>$1</em>', $text);
    $text = (string) preg_replace('/(?<![\w_])_(?!\s)(.+?)(?<!\s)_(?![\w_])/s', '<em>$1</em>', $text);
    $text = (string) preg_replace('/~~(?!\s)(.+?)(?<!\s)~~/s', '<del>$1</del>', $text);
    $text = (string) preg_replace('/==(?!\s)(.+?)(?<!\s)==/s', '<mark>$1</mark>', $text);
    $text = (string) preg_replace('/\+\+(?!\s)(.+?)(?<!\s)\+\+/s', '<u>$1</u>', $text);

    return (string) preg_replace_callback("/\x1A(\d+)\x1A/", static fn(array $m): string => $codes[(int) $m[1]] ?? '', $text);
}

/**
 * Return a YouTube video id when the escaped line is only a YouTube link.
 */
function md_youtube_id(string $line): ?string
{
    $url = html_entity_decode(trim($line), ENT_QUOTES, 'UTF-8');
    if (preg_match('#^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&\#].*)?$#', $url, $m)) {
        return $m[1];
    }
    return null;
}

/**
 * Split a Markdown table row into escaped cell strings.
 *
 * @return string[]
 */
function md_table_cells(string $row): array
{
    $row = trim($row);
    $row = (string) preg_replace('/^\||(?<!\\\\)\|$/', '', $row);
    return array_map('trim', preg_split('/(?<!\\\\)\|/', $row) ?: []);
}

/**
 * Small, safe Markdown renderer for blog articles. All raw HTML is escaped.
 *
 * Blocks: headings (# and ## = section, ### and #### = smaller), paragraphs,
 * bullet / numbered / check lists, blockquotes, fenced code, tables, rules,
 * centred text (-> text <-), image with caption (an image alone on a line),
 * and YouTube embeds (a YouTube link alone on a line).
 */
function render_markdown(string $markdown): string
{
    $lines = preg_split('/\r\n|\r|\n/', $markdown) ?: [];
    $html = [];
    $para = [];
    $list = null; // ['type' => 'ul'|'ol', 'items' => [], 'task' => bool]
    $quote = [];

    $flushPara = static function () use (&$para, &$html): void {
        if (!$para) {
            return;
        }
        if (count($para) === 1 && preg_match('/^!\[([^\]]*)\]\(([^)\s]+)\)$/', $para[0], $im) && md_safe_url($im[2]) !== null) {
            $caption = $im[1] !== '' ? '<figcaption>' . md_inline($im[1]) . '</figcaption>' : '';
            $html[] = '<figure>' . md_inline($para[0]) . $caption . '</figure>';
        } elseif (count($para) === 1 && ($yt = md_youtube_id($para[0])) !== null) {
            $html[] = '<div class="blog-embed"><iframe src="https://www.youtube-nocookie.com/embed/' . $yt . '" title="YouTube video" loading="lazy" allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
        } else {
            $html[] = '<p>' . md_inline(implode("<br>\n", $para)) . '</p>';
        }
        $para = [];
    };
    $flushList = static function () use (&$list, &$html): void {
        if (!$list) {
            return;
        }
        $items = [];
        foreach ($list['items'] as $item) {
            if (preg_match('/^\[([ xX])\]\s+(.*)$/', $item, $tm)) {
                $checked = strtolower($tm[1]) === 'x';
                $items[] = '<li class="task-item' . ($checked ? ' is-done' : '') . '"><input type="checkbox" disabled' . ($checked ? ' checked' : '') . '> <span>' . md_inline($tm[2]) . '</span></li>';
            } else {
                $items[] = '<li>' . md_inline($item) . '</li>';
            }
        }
        $html[] = '<' . $list['type'] . '>' . implode('', $items) . '</' . $list['type'] . '>';
        $list = null;
    };
    $flushQuote = static function () use (&$quote, &$html): void {
        if ($quote) {
            $html[] = '<blockquote>' . render_markdown(implode("\n", $quote)) . '</blockquote>';
            $quote = [];
        }
    };

    $count = count($lines);
    for ($i = 0; $i < $count; $i++) {
        $raw = $lines[$i];

        // Fenced code block
        if (preg_match('/^\s*```\s*([\w+-]*)\s*$/', $raw, $fm)) {
            $flushPara(); $flushList(); $flushQuote();
            $code = [];
            for ($i++; $i < $count && !preg_match('/^\s*```\s*$/', $lines[$i]); $i++) {
                $code[] = e($lines[$i]);
            }
            $lang = $fm[1] !== '' ? ' class="language-' . e($fm[1]) . '"' : '';
            $html[] = '<pre><code' . $lang . '>' . implode("\n", $code) . '</code></pre>';
            continue;
        }

        if (preg_match('/^\s*>\s?(.*)$/', $raw, $qm)) {
            $flushPara(); $flushList();
            $quote[] = $qm[1];
            continue;
        }
        $flushQuote();

        $line = e($raw);
        $trim = trim($line);

        if ($trim === '') {
            $flushPara(); $flushList();
            continue;
        }

        // Table: a row starting with | followed by a |---| separator row
        if (str_starts_with($trim, '|') && isset($lines[$i + 1])
            && preg_match('/^\s*\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)*\|?\s*$/', $lines[$i + 1])) {
            $flushPara(); $flushList();
            $head = md_table_cells($trim);
            $aligns = array_map(static function (string $c): string {
                $c = trim($c);
                $left = str_starts_with($c, ':');
                $right = str_ends_with($c, ':');
                return $left && $right ? 'center' : ($right ? 'right' : '');
            }, md_table_cells($lines[$i + 1]));
            $cell = static function (string $tag, string $content, int $idx) use ($aligns): string {
                $align = $aligns[$idx] ?? '';
                return '<' . $tag . ($align !== '' ? ' style="text-align:' . $align . '"' : '') . '>' . md_inline($content) . '</' . $tag . '>';
            };
            $out = '<div class="blog-table-wrap"><table><thead><tr>';
            foreach ($head as $idx => $h) {
                $out .= $cell('th', $h, $idx);
            }
            $out .= '</tr></thead><tbody>';
            for ($i += 2; $i < $count && str_starts_with(trim($lines[$i]), '|'); $i++) {
                $out .= '<tr>';
                foreach (md_table_cells(e($lines[$i])) as $idx => $c) {
                    if ($idx >= count($head)) {
                        break;
                    }
                    $out .= $cell('td', $c, $idx);
                }
                $out .= '</tr>';
            }
            $i--;
            $html[] = $out . '</tbody></table></div>';
            continue;
        }

        if (preg_match('/^(#{1,4})\s+(.+?)\s*#*$/', $trim, $hm)) {
            $flushPara(); $flushList();
            $level = max(2, strlen($hm[1])); // # and ## are h2: the page title is the only h1
            $id = slugify(html_entity_decode(strip_tags($hm[2]), ENT_QUOTES, 'UTF-8'));
            $html[] = '<h' . $level . ' id="' . e($id) . '">' . md_inline($hm[2]) . '</h' . $level . '>';
            continue;
        }

        if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $trim)) {
            $flushPara(); $flushList();
            $html[] = '<hr>';
            continue;
        }

        // Centred text: -> text <-
        if (preg_match('/^-&gt;\s*(.+?)\s*&lt;-$/', $trim, $cm)) {
            $flushPara(); $flushList();
            $html[] = '<p class="text-center">' . md_inline($cm[1]) . '</p>';
            continue;
        }

        $listType = null;
        if (preg_match('/^[-*+]\s+(.+)$/', $trim, $lm)) {
            $listType = 'ul';
        } elseif (preg_match('/^\d+[.)]\s+(.+)$/', $trim, $lm)) {
            $listType = 'ol';
        }
        if ($listType !== null) {
            $flushPara();
            if ($list && $list['type'] !== $listType) {
                $flushList();
            }
            $list = $list ?? ['type' => $listType, 'items' => []];
            $list['items'][] = $lm[1];
            continue;
        }

        if ($list && preg_match('/^\s{2,}\S/', $raw)) {
            $list['items'][count($list['items']) - 1] .= ' ' . $trim;
            continue;
        }

        $flushList();
        $para[] = $trim;
    }

    $flushPara(); $flushList(); $flushQuote();
    return implode("\n", $html);
}

/**
 * URL of a local asset with its modification time appended, so browsers
 * fetch the new file after every upload instead of a cached old copy.
 */
function asset_url(string $path): string
{
    $file = BASE_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $mtime = @filemtime($file);
    return $path . ($mtime ? '?v=' . $mtime : '');
}
