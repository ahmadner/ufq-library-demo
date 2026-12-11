<?php
require_once __DIR__ . '/db.php';

$db = lib_db();
$action = $_GET['action'] ?? '';
$in = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];

function need_admin(): void
{
    if (!lib_is_admin()) {
        json_out(['error' => 'Admin sign-in required.'], 401);
    }
}

switch ($action) {
    case 'books':
        $where = ["b.status = 'approved'"];
        $args = [];
        if (($q = trim((string) ($_GET['q'] ?? ''))) !== '') {
            $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.course_code LIKE ?)';
            array_push($args, "%$q%", "%$q%", "%$q%");
        }
        if (!empty($_GET['faculty'])) {
            $where[] = 'b.faculty_id = ?';
            $args[] = (int) $_GET['faculty'];
        }
        $order = match ($_GET['sort'] ?? 'popular') {
            'new' => 'b.created_at DESC',
            'title' => 'b.title',
            default => 'b.downloads DESC',
        };
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $per = 9;
        $count = $db->prepare('SELECT COUNT(*) FROM books b WHERE ' . implode(' AND ', $where));
        $count->execute($args);
        $total = (int) $count->fetchColumn();
        $st = $db->prepare('SELECT b.*, f.name faculty, f.color FROM books b JOIN faculties f ON f.id = b.faculty_id WHERE '
            . implode(' AND ', $where) . " ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per));
        $st->execute($args);
        json_out(['total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / $per)), 'books' => $st->fetchAll()]);

    case 'meta':
        json_out([
            'faculties' => $db->query("SELECT f.*, COUNT(b.id) n FROM faculties f LEFT JOIN books b ON b.faculty_id = f.id AND b.status = 'approved' GROUP BY f.id")->fetchAll(),
            'stats' => $db->query("SELECT (SELECT COUNT(*) FROM books WHERE status='approved') books, (SELECT SUM(downloads) FROM books) downloads, (SELECT COUNT(DISTINCT uploader) FROM books) uploaders")->fetch(),
        ]);

    case 'upload':
        csrf_check();
        if (!rate_limit('lib_upload', 3, 600)) {
            json_out(['error' => 'Upload limit reached for the demo. Try again later.'], 429);
        }
        $title = trim((string) ($_POST['title'] ?? ''));
        $author = trim((string) ($_POST['author'] ?? ''));
        $code = strtoupper(trim((string) ($_POST['course_code'] ?? '')));
        $fac = (int) ($_POST['faculty_id'] ?? 0);
        $errors = [];
        if (mb_strlen($title) < 4 || mb_strlen($title) > 90) $errors['title'] = 'Title must be 4 to 90 characters.';
        if (mb_strlen($author) < 2 || mb_strlen($author) > 60) $errors['author'] = 'Enter the author.';
        if (!preg_match('/^[A-Z]{2,5} ?\d{3}$/', $code)) $errors['course_code'] = 'Use a code like CS 211.';
        $fx = $db->prepare('SELECT 1 FROM faculties WHERE id = ?');
        $fx->execute([$fac]);
        if (!$fx->fetch()) $errors['faculty_id'] = 'Choose a faculty.';
        $file = $_FILES['file'] ?? null;
        $pages = 0;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $errors['file'] = 'Attach a PDF (max 5 MB).';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $head = file_get_contents($file['tmp_name'], false, null, 0, 5);
            if ($mime !== 'application/pdf' || $head !== '%PDF-' || $file['size'] > 5 * 1024 * 1024) {
                $errors['file'] = 'Only real PDF files up to 5 MB are accepted.';
            } else {
                $pages = max(1, preg_match_all('/\/Type\s*\/Page[^s]/', (string) file_get_contents($file['tmp_name'])));
            }
        }
        if ($file && is_uploaded_file($file['tmp_name'] ?? '')) {
            @unlink($file['tmp_name']); // Demo: validate, then discard. Nothing visitors upload is kept.
        }
        if ($errors) {
            json_out(['error' => 'Please fix the highlighted fields.', 'fields' => $errors], 422);
        }
        $db->prepare("INSERT INTO books (title, author, faculty_id, course_code, year, pages, size_kb, downloads, status, uploader, created_at) VALUES (?,?,?,?,?,?,?,0,'pending','visitor',datetime('now'))")
           ->execute([$title, $author, $fac, $code, (int) date('Y'), $pages, (int) ceil($file['size'] / 1024)]);
        json_out(['ok' => true, 'message' => "Thanks! \"$title\" ($pages pages) is waiting for admin review."]);

    case 'login':
        csrf_check();
        if (!rate_limit('lib_login', 8, 300)) {
            json_out(['error' => 'Too many attempts.'], 429);
        }
        if (hash_equals(LIB_ADMIN_USER, (string) ($in['user'] ?? '')) && hash_equals(LIB_ADMIN_PASS, (string) ($in['pass'] ?? ''))) {
            session_regenerate_id(true);
            $_SESSION['lib_admin'] = true;
            json_out(['ok' => true]);
        }
        json_out(['error' => 'Wrong username or password.'], 401);

    case 'logout':
        csrf_check();
        unset($_SESSION['lib_admin']);
        json_out(['ok' => true]);

    case 'admin':
        need_admin();
        json_out([
            'pending' => $db->query("SELECT b.*, f.name faculty FROM books b JOIN faculties f ON f.id = b.faculty_id WHERE b.status = 'pending' ORDER BY b.created_at DESC")->fetchAll(),
            'top' => $db->query("SELECT title, course_code, downloads FROM books WHERE status = 'approved' ORDER BY downloads DESC LIMIT 6")->fetchAll(),
            'daily' => $db->query("SELECT date(created_at) d, COUNT(*) n FROM downloads WHERE created_at >= date('now','-13 day') GROUP BY d ORDER BY d")->fetchAll(),
            'by_faculty' => $db->query("SELECT f.name, f.color, COALESCE(SUM(b.downloads),0) n FROM faculties f LEFT JOIN books b ON b.faculty_id = f.id GROUP BY f.id ORDER BY n DESC")->fetchAll(),
        ]);

    case 'review':
        need_admin();
        csrf_check();
        $status = ($in['decision'] ?? '') === 'approve' ? 'approved' : 'rejected';
        $db->prepare("UPDATE books SET status = ? WHERE id = ? AND status = 'pending'")->execute([$status, (int) ($in['id'] ?? 0)]);
        json_out(['ok' => true, 'status' => $status]);

    default:
        json_out(['error' => 'Unknown action'], 400);
}
