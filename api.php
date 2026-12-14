<?php
// api.php - Backend for the Library CRUD app (plain PHP, no database needed).
// Saved books are stored in data/books.json.
// Role is sent by the frontend in the "X-Role" header (librarian | student | faculty).
// Everyone: GET, POST (save a book), PATCH request/return. Librarian only: PUT, DELETE, PATCH approve/reject/borrow.
header('Content-Type: application/json');

$file = __DIR__ . '/data/books.json';
if (!is_dir(dirname($file))) mkdir(dirname($file), 0777, true);
if (!file_exists($file)) file_put_contents($file, '[]');

function load($f) { return json_decode(file_get_contents($f), true) ?: []; }
function save($f, $d) { file_put_contents($f, json_encode(array_values($d), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX); }
function out($d, $c = 200) { http_response_code($c); echo json_encode($d); exit; }
function fail($msg, $c = 400) { out(['error' => $msg], $c); }
function needLibrarian() {
    if (($_SERVER['HTTP_X_ROLE'] ?? '') !== 'librarian') fail('Only the librarian can do this.', 403);
}

$method = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;
$in     = json_decode(file_get_contents('php://input'), true) ?: [];
$books  = load($file);

// find index by id
$idx = null;
if ($id !== null) foreach ($books as $i => $b) if ($b['id'] === $id) $idx = $i;

switch ($method) {
    case 'GET': // READ
        if ($id !== null) { if ($idx === null) fail('Book not found.', 404); out($books[$idx]); }
        out($books);

    case 'POST': // CREATE (any role can save a book to the library)
        $title = trim($in['title'] ?? '');
        $cat   = trim($in['category'] ?? '');
        $copies = (int)($in['copies'] ?? 0);
        if ($title === '') fail('Title is required.');
        if ($cat === '')   fail('Category is required.');
        if ($copies < 1)    fail('Copies must be at least 1.');
        if ($copies > 1000) fail('Copies cannot be more than 1000.');
        if (strlen($title) > 300 || strlen($cat) > 150) fail('Title or category is too long.');
        if ($copies < 1)   fail('Copies must be at least 1.');
        $key = $in['key'] ?? ('manual-' . uniqid());
        foreach ($books as $b) if ($b['key'] === $key) fail('This book is already in the library.', 409);
        $book = [
            'id' => uniqid(), 'key' => $key, 'title' => $title,
            'author' => trim($in['author'] ?? 'Unknown'),
            'year' => $in['year'] ?? null, 'isbn' => $in['isbn'] ?? null,
            'cover_i' => $in['cover_i'] ?? null,
            'category' => $cat, 'copies' => $copies, 'borrowed' => 0,
            'added_at' => time(),
        ];
        $books[] = $book; save($file, $books);
        out($book, 201);

    case 'PUT': // UPDATE
        needLibrarian();
        if ($idx === null) fail('Book not found.', 404);
        $title = trim($in['title'] ?? $books[$idx]['title']);
        $cat   = trim($in['category'] ?? '');
        $copies = (int)($in['copies'] ?? 0);
        if ($title === '') fail('Title is required.');
        if ($cat === '')   fail('Category is required.');
        if ($copies < 1)    fail('Copies must be at least 1.');
        if ($copies > 1000) fail('Copies cannot be more than 1000.');
        if (strlen($title) > 300 || strlen($cat) > 150) fail('Title or category is too long.');
        if ($copies < $books[$idx]['borrowed']) fail('Copies cannot be less than the number currently borrowed (' . $books[$idx]['borrowed'] . ').');
        $books[$idx]['title'] = $title;
        $books[$idx]['category'] = $cat;
        $books[$idx]['copies'] = $copies;
        save($file, $books); out($books[$idx]);

    case 'PATCH': // BORROW REQUEST / APPROVE / REJECT / RETURN
        if ($idx === null) fail('Book not found.', 404);
        $action = $in['action'] ?? '';
        $reqs = $books[$idx]['requests'] ?? [];
        $free = $books[$idx]['copies'] - $books[$idx]['borrowed'];
        if ($action === 'request') {            // student / faculty ask to borrow (any role)
            if ($free - count($reqs) < 1) fail('No copies available.', 409);
            $reqs[] = ['rid' => uniqid(), 'by' => ($_SERVER['HTTP_X_ROLE'] ?? 'student'), 'at' => time()];
            $books[$idx]['requests'] = $reqs;
        } elseif ($action === 'approve') {      // librarian checks and allows the borrow
            needLibrarian();
            if (!$reqs) fail('No pending borrow requests.', 409);
            if ($free < 1) fail('No copies available.', 409);
            array_shift($reqs);
            $books[$idx]['requests'] = $reqs;
            $books[$idx]['borrowed']++;
        } elseif ($action === 'reject') {       // librarian declines
            needLibrarian();
            if (!$reqs) fail('No pending borrow requests.', 409);
            array_shift($reqs);
            $books[$idx]['requests'] = $reqs;
        } elseif ($action === 'borrow') {       // direct borrow, librarian only
            needLibrarian();
            if ($free - count($reqs) < 1) fail('No copies available.', 409);
            $books[$idx]['borrowed']++;
        } elseif ($action === 'return') {       // any role
            if ($books[$idx]['borrowed'] < 1) fail('No borrowed copies to return.', 409);
            $books[$idx]['borrowed']--;
        } else fail('Unknown action.');
        save($file, $books); out($books[$idx]);

    case 'DELETE':
        needLibrarian();
        if ($idx === null) fail('Book not found.', 404);
        if ($books[$idx]['borrowed'] > 0) fail('This book is currently borrowed. Return all copies before deleting it.', 409);
        array_splice($books, $idx, 1); save($file, $books);
        out(['deleted' => true]);

    default: fail('Method not allowed.', 405);
}