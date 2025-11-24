<?php
/*********************************************
 * College Newsletter Portal
 * Single-file project: HTML + CSS + PHP + SQLite
 *********************************************/

// ---------- CONFIG ----------
$db_file = __DIR__ . '/newsletter.db';

// ---------- DATABASE SETUP ----------
function get_db_connection($db_file) {
    $db = new PDO('sqlite:' . $db_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create table if not exists
    $db->exec("
        CREATE TABLE IF NOT EXISTS entries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            role TEXT NOT NULL,
            category TEXT NOT NULL,
            title TEXT NOT NULL,
            description TEXT NOT NULL,
            event_date TEXT,
            created_at TEXT NOT NULL
        )
    ");
    return $db;
}

$db = get_db_connection($db_file);

$errors = [];
$success = "";

// ---------- HANDLE FORM SUBMISSION ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_entry') {

    $name        = trim($_POST['name'] ?? '');
    $role        = trim($_POST['role'] ?? '');
    $category    = trim($_POST['category'] ?? '');
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $event_date  = trim($_POST['event_date'] ?? '');

    // Basic validation
    if ($name === '')        $errors[] = "Name is required.";
    if ($role === '')        $errors[] = "Role is required.";
    if ($category === '')    $errors[] = "Category is required.";
    if ($title === '')       $errors[] = "Title is required.";
    if ($description === '') $errors[] = "Description is required.";

    if (empty($errors)) {
        $stmt = $db->prepare("
            INSERT INTO entries (name, role, category, title, description, event_date, created_at)
            VALUES (:name, :role, :category, :title, :description, :event_date, :created_at)
        ");

        $stmt->execute([
            ':name'        => $name,
            ':role'        => $role,
            ':category'    => $category,
            ':title'       => $title,
            ':description' => $description,
            ':event_date'  => $event_date ?: null,
            ':created_at'  => date('Y-m-d H:i:s')
        ]);

        $success = "Entry added successfully! 🎉";
    }
}

// ---------- HANDLE CSV DOWNLOAD ----------
if (isset($_GET['action']) && $_GET['action'] === 'download_csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="college_newsletter_entries.csv"');

    $output = fopen('php://output', 'w');

    // CSV header
    fputcsv($output, ['ID', 'Name', 'Role', 'Category', 'Title', 'Description', 'Event Date', 'Created At']);

    $stmt = $db->query("SELECT * FROM entries ORDER BY created_at DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

// ---------- FETCH ENTRIES FOR DISPLAY ----------
$entries_by_category = [];
$stmt = $db->query("SELECT * FROM entries ORDER BY created_at DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $cat = $row['category'];
    if (!isset($entries_by_category[$cat])) {
        $entries_by_category[$cat] = [];
    }
    $entries_by_category[$cat][] = $row;
}

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>College Newsletter Portal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        :root {
            --bg: #f5f7fb;
            --primary: #3f51b5;
            --primary-light: #e8eaf6;
            --accent: #ffb74d;
            --text-main: #222;
            --text-muted: #666;
            --card-bg: #ffffff;
            --border-radius-lg: 18px;
            --shadow-soft: 0 8px 20px rgba(0,0,0,0.08);
        }
        * {
            box-sizing: border-box;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        body {
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #eef2ff, #fdfbfb);
            color: var(--text-main);
        }
        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 15px;
        }
        .header-card {
            background: var(--card-bg);
            box-shadow: var(--shadow-soft);
            border-radius: 24px;
            padding: 24px 26px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .logo-circle {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, #ffcc80, #f57c00);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
        }
        .brand-text h1 {
            margin: 0;
            font-size: 20px;
        }
        .brand-text p {
            margin: 2px 0 0;
            font-size: 12px;
            color: var(--text-muted);
        }
        .header-actions {
            text-align: right;
        }
        .tag-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--primary-light);
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 11px;
            color: var(--primary);
        }
        .tag-dot {
            width: 7px;
            height: 7px;
            background: var(--accent);
            border-radius: 50%;
        }
        .header-actions h2 {
            margin: 6px 0 0;
            font-size: 16px;
            font-weight: 600;
        }
        .layout {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
            gap: 20px;
            margin-top: 22px;
        }
        @media (max-width: 900px) {
            .layout {
                grid-template-columns: 1fr;
            }
            .header-card {
                flex-direction: column;
                align-items: flex-start;
            }
            .header-actions {
                text-align: left;
                width: 100%;
            }
        }
        .card {
            background: var(--card-bg);
            box-shadow: var(--shadow-soft);
            border-radius: var(--border-radius-lg);
            padding: 18px 18px 20px;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .card-title {
            font-size: 16px;
            font-weight: 600;
        }
        .card-subtitle {
            font-size: 12px;
            color: var(--text-muted);
        }
        .badge {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 999px;
            background: var(--primary-light);
            color: var(--primary);
        }
        /* Form */
        form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 14px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 13px;
        }
        .form-group.full {
            grid-column: 1 / -1;
        }
        label {
            font-weight: 500;
        }
        input[type="text"],
        input[type="date"],
        select,
        textarea {
            border-radius: 10px;
            border: 1px solid #d0d4f0;
            padding: 8px 9px;
            font-size: 13px;
            outline: none;
            transition: border 0.2s, box-shadow 0.2s, background 0.2s;
            background: #f9f9ff;
        }
        textarea {
            resize: vertical;
            min-height: 70px;
        }
        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 1px rgba(63,81,181,0.12);
            background: #ffffff;
        }
        .hint {
            font-size: 11px;
            color: var(--text-muted);
        }
        .btn-row {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 6px;
        }
        .btn {
            border: none;
            border-radius: 999px;
            padding: 8px 16px;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #3f51b5, #5c6bc0);
            color: white;
            box-shadow: 0 8px 18px rgba(63,81,181,0.35);
        }
        .btn-outline {
            background: transparent;
            border: 1px solid #c5cae9;
            color: #303f9f;
        }
        .btn span.icon {
            font-size: 15px;
        }
        /* Messages */
        .alert {
            margin-bottom: 12px;
            padding: 8px 12px;
            border-radius: 12px;
            font-size: 12px;
        }
        .alert-success {
            background: #e8f5e9;
            border: 1px solid #a5d6a7;
            color: #2e7d32;
        }
        .alert-error {
            background: #ffebee;
            border: 1px solid #ef9a9a;
            color: #c62828;
        }
        /* Newsletter preview */
        .download-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            gap: 10px;
        }
        .download-row small {
            font-size: 11px;
            color: var(--text-muted);
        }
        .category-section {
            margin-top: 12px;
            border-radius: 14px;
            background: #f8f9ff;
            padding: 10px 12px;
            border: 1px solid #e0e3ff;
        }
        .category-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 6px;
        }
        .category-title {
            font-size: 13px;
            font-weight: 600;
            color: #303f9f;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .category-count {
            font-size: 11px;
            color: var(--text-muted);
        }
        .entry {
            padding: 8px 0;
            border-top: 1px dashed #d1d5ff;
        }
        .entry:first-of-type {
            border-top: none;
        }
        .entry-title {
            font-size: 13px;
            font-weight: 600;
        }
        .entry-meta {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 2px;
        }
        .entry-description {
            font-size: 12px;
            margin-top: 4px;
            white-space: pre-wrap;
        }
        .meta-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 1px 7px;
            font-size: 10px;
            background: white;
            border: 1px solid #c5cae9;
            margin-left: 4px;
        }
        .empty-state {
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
            padding: 20px 0 8px;
        }
        .small-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            border-radius: 999px;
            background: #fff8e1;
            border: 1px dashed #ffe082;
            font-size: 11px;
            color: #f57c00;
        }
    </style>
</head>
<body>
<div class="container">

    <!-- Header -->
    <div class="header-card">
        <div class="brand">
            <div class="logo-circle">CN</div>
            <div class="brand-text">
                <h1>College Newsletter Portal</h1>
                <p>Submit achievements & events to build the official newsletter.</p>
            </div>
        </div>
        <div class="header-actions">
            <div class="tag-pill">
                <span class="tag-dot"></span>
                <span>Semester Project · PHP + SQLite</span>
            </div>
            <h2>Newsletter for Students & Faculty</h2>
        </div>
    </div>

    <div class="layout">
        <!-- Left: Form -->
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Submit a News Item</div>
                    <div class="card-subtitle">Add student/faculty achievements, events or notices.</div>
                </div>
                <span class="badge">New Entry</span>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo h($success); ?></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $e): ?>
                        • <?php echo h($e); ?><br>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="action" value="add_entry">

                <div class="form-group">
                    <label for="name">Name <span style="color:#c62828">*</span></label>
                    <input type="text" id="name" name="name" placeholder="Enter full name"
                           value="<?php echo isset($_POST['name']) ? h($_POST['name']) : ''; ?>">
                    <div class="hint">Example: Student or faculty name.</div>
                </div>

                <div class="form-group">
                    <label for="role">Role <span style="color:#c62828">*</span></label>
                    <select id="role" name="role">
                        <option value="">-- Select --</option>
                        <option value="Student" <?php echo (($_POST['role'] ?? '') === 'Student') ? 'selected' : ''; ?>>Student</option>
                        <option value="Faculty" <?php echo (($_POST['role'] ?? '') === 'Faculty') ? 'selected' : ''; ?>>Faculty</option>
                        <option value="Club/Committee" <?php echo (($_POST['role'] ?? '') === 'Club/Committee') ? 'selected' : ''; ?>>Club / Committee</option>
                        <option value="Alumni" <?php echo (($_POST['role'] ?? '') === 'Alumni') ? 'selected' : ''; ?>>Alumni</option>
                        <option value="Other" <?php echo (($_POST['role'] ?? '') === 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="category">Section <span style="color:#c62828">*</span></label>
                    <select id="category" name="category">
                        <option value="">-- Select Section --</option>
                        <option value="Student Achievements" <?php echo (($_POST['category'] ?? '') === 'Student Achievements') ? 'selected' : ''; ?>>Student Achievements</option>
                        <option value="Faculty Achievements" <?php echo (($_POST['category'] ?? '') === 'Faculty Achievements') ? 'selected' : ''; ?>>Faculty Achievements</option>
                        <option value="Events & Workshops" <?php echo (($_POST['category'] ?? '') === 'Events & Workshops') ? 'selected' : ''; ?>>Events & Workshops</option>
                        <option value="Notices & Announcements" <?php echo (($_POST['category'] ?? '') === 'Notices & Announcements') ? 'selected' : ''; ?>>Notices & Announcements</option>
                        <option value="Other Highlights" <?php echo (($_POST['category'] ?? '') === 'Other Highlights') ? 'selected' : ''; ?>>Other Highlights</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="event_date">Event / Achievement Date</label>
                    <input type="date" id="event_date" name="event_date"
                           value="<?php echo isset($_POST['event_date']) ? h($_POST['event_date']) : ''; ?>">
                </div>

                <div class="form-group full">
                    <label for="title">Headline / Title <span style="color:#c62828">*</span></label>
                    <input type="text" id="title" name="title"
                           placeholder="Example: Final-year students win 1st prize in Hackathon"
                           value="<?php echo isset($_POST['title']) ? h($_POST['title']) : ''; ?>">
                </div>

                <div class="form-group full">
                    <label for="description">Short Description <span style="color:#c62828">*</span></label>
                    <textarea id="description" name="description"
                              placeholder="Write 3–4 lines about the achievement or event."><?php
                        echo isset($_POST['description']) ? h($_POST['description']) : '';
                        ?></textarea>
                    <div class="hint">This content can go directly into the printed newsletter.</div>
                </div>

                <div class="btn-row">
                    <button type="reset" class="btn btn-outline">
                        <span class="icon">↺</span> Clear
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <span class="icon">➕</span> Add to Newsletter
                    </button>
                </div>
            </form>
        </div>

        <!-- Right: Newsletter Preview -->
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Newsletter Preview</div>
                    <div class="card-subtitle">Grouped by sections for final PDF / print layout.</div>
                </div>
            </div>

            <div class="download-row">
                <div>
                    <div class="small-pill">
                        <span>⬇</span>
                        <span>Export all entries as CSV</span>
                    </div>
                    <br>
                    <small>Use this file in Excel/Word/InDesign to design the final college newsletter.</small>
                </div>
                <a href="?action=download_csv" class="btn btn-outline">
                    <span class="icon">📁</span> Download CSV
                </a>
            </div>

            <?php if (empty($entries_by_category)): ?>
                <div class="empty-state">
                    No entries added yet.<br>
                    Start by submitting a student or faculty achievement on the left.
                </div>
            <?php else: ?>
                <?php foreach ($entries_by_category as $category => $items): ?>
                    <div class="category-section">
                        <div class="category-header">
                            <div class="category-title"><?php echo h($category); ?></div>
                            <div class="category-count">
                                <?php echo count($items); ?> item(s)
                            </div>
                        </div>

                        <?php foreach ($items as $entry): ?>
                            <div class="entry">
                                <div class="entry-title"><?php echo h($entry['title']); ?></div>
     
