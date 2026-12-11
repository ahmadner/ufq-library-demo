<?php
require_once __DIR__ . '/_common.php';

const LIB_ADMIN_USER = 'admin';
const LIB_ADMIN_PASS = 'demo1234';

function lib_db(): PDO
{
    return demo_db('library', function (PDO $db) {
        $db->exec(<<<SQL
CREATE TABLE faculties (id INTEGER PRIMARY KEY, name TEXT NOT NULL, color TEXT NOT NULL);
CREATE TABLE books (
  id INTEGER PRIMARY KEY, title TEXT NOT NULL, author TEXT NOT NULL, faculty_id INTEGER NOT NULL REFERENCES faculties(id),
  course_code TEXT NOT NULL, year INTEGER NOT NULL, pages INTEGER NOT NULL, size_kb INTEGER NOT NULL,
  downloads INTEGER NOT NULL DEFAULT 0, status TEXT NOT NULL DEFAULT 'approved' CHECK (status IN ('pending','approved','rejected')),
  uploader TEXT NOT NULL, created_at TEXT NOT NULL
);
CREATE TABLE downloads (id INTEGER PRIMARY KEY, book_id INTEGER NOT NULL REFERENCES books(id) ON DELETE CASCADE, created_at TEXT NOT NULL);
CREATE INDEX idx_books_fac ON books(faculty_id, status);
SQL);
        $faculties = [['Engineering', '#ea580c'], ['Information Technology', '#2563eb'], ['Business', '#16a34a'], ['Medicine & Health', '#dc2626'], ['Arts & Languages', '#9333ea'], ['Sciences', '#0891b2']];
        $f = $db->prepare('INSERT INTO faculties (name, color) VALUES (?, ?)');
        foreach ($faculties as $x) {
            $f->execute($x);
        }
        $books = [
            [1, 'Engineering Mechanics: Statics', 'ENGR 201'], [1, 'Fundamentals of Electric Circuits', 'EE 210'], [1, 'Thermodynamics, an Engineering Approach', 'ME 301'],
            [1, 'Strength of Materials Notes', 'CE 220'], [1, 'Digital Logic Design Lab Manual', 'EE 231'],
            [2, 'Data Structures and Algorithms in Java', 'CS 211'], [2, 'Database System Concepts, Lecture Notes', 'CS 340'], [2, 'Computer Networks: A Top-Down Summary', 'IT 320'],
            [2, 'Operating Systems, Solved Exercises', 'CS 330'], [2, 'Web Development with PHP and MySQL', 'IT 250'], [2, 'Software Engineering Past Exams', 'CS 360'],
            [3, 'Principles of Accounting I', 'ACC 101'], [3, 'Microeconomics Study Guide', 'ECON 110'], [3, 'Marketing Management Slides', 'MKT 230'], [3, 'Business Statistics Workbook', 'STAT 205'],
            [4, 'Human Anatomy Atlas Notes', 'MED 101'], [4, 'Basic Pharmacology Summary', 'PHAR 210'], [4, 'Nursing Fundamentals Handbook', 'NUR 120'],
            [5, 'English Academic Writing Guide', 'ENG 102'], [5, 'Introduction to Linguistics', 'LING 201'], [5, 'Arabic Literature Anthology', 'ARB 230'],
            [6, 'Calculus II Problem Sets', 'MATH 142'], [6, 'General Chemistry Lab Reports', 'CHEM 103'], [6, 'Physics for Scientists, Chapter Notes', 'PHYS 111'], [6, 'Molecular Biology Review', 'BIO 220'],
        ];
        $authors = ['R. Haddad', 'S. Nassar', 'M. Odeh', 'L. Khoury', 'A. Saleh', 'H. Daher', 'N. Amer', 'K. Shaheen'];
        $uploaders = ['student_2041', 'student_1187', 'student_3302', 'student_0954', 'staff_library'];
        $rand = seeded(2021);
        $b = $db->prepare("INSERT INTO books (title, author, faculty_id, course_code, year, pages, size_kb, downloads, status, uploader, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,datetime('now', ?))");
        foreach ($books as $i => [$fac, $title, $code]) {
            $b->execute([$title, $authors[$rand(0, 7)], $fac, $code, $rand(2014, 2021), $rand(40, 620), $rand(400, 9000), $rand(30, 2400), 'approved', $uploaders[$rand(0, 4)], '-' . $rand(20, 900) . ' day']);
        }
        foreach ([[2, 'Cloud Computing Midterm Review', 'IT 410'], [3, 'Financial Management Formulas', 'FIN 301'], [6, 'Organic Chemistry Reaction Map', 'CHEM 210']] as [$fac, $title, $code]) {
            $b->execute([$title, $authors[$rand(0, 7)], $fac, $code, 2021, $rand(10, 80), $rand(200, 2000), 0, 'pending', $uploaders[$rand(0, 3)], '-' . $rand(0, 2) . ' day']);
        }
        $d = $db->prepare("INSERT INTO downloads (book_id, created_at) VALUES (?, datetime('now', ?))");
        for ($i = 0; $i < 420; $i++) {
            $d->execute([$rand(1, count($books)), '-' . $rand(0, 13 * 24) . ' hour']);
        }
    });
}

function lib_is_admin(): bool
{
    return !empty($_SESSION['lib_admin']);
}
