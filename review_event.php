<?php
session_start();
require_once 'db.php';
$ulogovan = isset($_SESSION['korisnik_id']);
$korisnik_id = $ulogovan ? (int)$_SESSION['korisnik_id'] : 0;
$email = $ulogovan ? ($_SESSION['email'] ?? '') : '';
$flash = ['type' => '', 'msg' => ''];
try {
    if ($ulogovan && isset($_POST['review_event_id'], $_POST['rating'])) {
        $eventId = (int)$_POST['review_event_id'];
        $rating  = (int)$_POST['rating'];
        $komentar = trim((string)($_POST['comment'] ?? ''));

        if ($rating < 1 || $rating > 5) throw new Exception('Ocena mora biti između 1 i 5.');
        if (mb_strlen($komentar) > 500) throw new Exception('Komentar može imati najviše 500 karaktera.');

        $chk = $pdo->prepare("SELECT id FROM dogadjaji WHERE id=? AND datum_vreme < NOW()");
        $chk->execute([$eventId]);
        if (!$chk->fetch()) throw new Exception('Događaj ne postoji ili još uvek nije održan.');

        $ex = $pdo->prepare("SELECT id FROM recenzije WHERE dogadjaj_id=? AND korisnik_id=?");
        $ex->execute([$eventId, $korisnik_id]);
        if ($ex->fetch()) throw new Exception('Već ste ocenili ovaj događaj.');

        $ins = $pdo->prepare("INSERT INTO recenzije (dogadjaj_id, korisnik_id, ocena, komentar) VALUES (?, ?, ?, ?)");
        $ins->execute([$eventId, $korisnik_id, $rating, $komentar ?: null]);

        $flash = ['type' => 'success', 'msg' => 'Hvala! Vaša recenzija je sačuvana.'];
    }
} catch (Throwable $e) {
    $flash = ['type' => 'danger', 'msg' => $e->getMessage()];
}
$params = [];
$sql = "
SELECT 
    d.id, d.naslov, d.opis, d.slika, d.datum_vreme, k.email AS vlasnik_email,
    ROUND(AVG(r.ocena), 1) AS avg_ocena,
    COUNT(r.id) AS broj_recenzija"
. ($ulogovan ? ",
    EXISTS (SELECT 1 FROM recenzije rr WHERE rr.dogadjaj_id = d.id AND rr.korisnik_id = ?) AS already_reviewed,
    (SELECT ocena FROM recenzije rr2 WHERE rr2.dogadjaj_id = d.id AND rr2.korisnik_id = ? LIMIT 1) AS my_rating
" : ", 0 AS already_reviewed, NULL AS my_rating") .
"
FROM dogadjaji d
JOIN korisnici k ON k.id = d.korisnik_id
LEFT JOIN recenzije r ON r.dogadjaj_id = d.id
WHERE d.datum_vreme < NOW()
GROUP BY d.id, d.naslov, d.opis, d.slika, d.datum_vreme, k.email
ORDER BY d.datum_vreme DESC
";
if ($ulogovan) { $params[] = $korisnik_id; $params[] = $korisnik_id; }
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
$cstmt = $pdo->prepare("
  SELECT ocena, komentar, kreiran
  FROM recenzije
  WHERE dogadjaj_id = ? AND komentar IS NOT NULL AND komentar <> ''
  ORDER BY kreiran DESC
  LIMIT 5
");
$title = "Recenzije događaja";
function tt_truncate($s, $len = 140) {
    $s = preg_replace('/\s+/', ' ', (string)$s);
    if (mb_strlen($s) <= $len) return $s;
    return mb_substr($s, 0, $len - 1) . '…';
}

function build_tooltip_html($pdoStmt, $eventId) {
    $pdoStmt->execute([$eventId]);
    $rows = $pdoStmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) return 'Još uvek nema komentara.';

    $out = '<div style=&quot;max-width:320px&quot;>';
    foreach ($rows as $r) {
        $stars = (int)$r['ocena'];
        $comment = htmlspecialchars(tt_truncate($r['komentar']), ENT_QUOTES, 'UTF-8');
        $time = htmlspecialchars(date('d.m.Y. H:i', strtotime($r['kreiran'])), ENT_QUOTES, 'UTF-8');

        $starsStr = '';
        for ($i=1; $i<=5; $i++) $starsStr .= ($i <= $stars ? '★' : '☆');

        $out .= '<div style=&quot;margin-bottom:6px;border-bottom:1px dashed #444;padding-bottom:6px;&quot;>';
        $out .= '<div style=&quot;font-size:12px;color:#ffcc00;letter-spacing:.5px;&quot;>'. $starsStr .'</div>';
        $out .= '<div style=&quot;font-size:13px;color:#e8e8e8;margin-top:2px;&quot;>'. $comment .'</div>';
        $out .= '<div style=&quot;font-size:11px;color:#9aa0a6;margin-top:3px;&quot;>'. $time .'</div>';
        $out .= '</div>';
    }
    $out .= '</div>';
    return $out;
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body {
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', sans-serif;
        }
        .sidebar { background: rgba(0,0,0,0.9); min-height: 100vh; }
        .sidebar h3 { color: #00d9ff; }
        .sidebar a { font-weight: 500; padding: 5px 0; display: block; color: #ccc; transition: .2s; }
        .sidebar a:hover { color: #fff; text-decoration: none; }
        .main-content h1 { color: #fff; }
        .card {
            border: none; border-radius: 15px; overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        .card-img-top { height: 220px; object-fit: cover; }
        .card-body { background: #fff; color:#000; }
        .event-meta { font-size: 13px; color:#6c757d; }
        .stars { display:inline-flex; gap:2px; vertical-align:middle; }
        .star {
            width: 18px; height: 18px; display:inline-block;
            mask: url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22><path d=%22M12 .587l3.668 7.431L24 9.753l-6 5.847 1.417 8.263L12 19.771l-7.417 4.092L6 15.6 0 9.753l8.332-1.735z%22/></svg>') no-repeat center / contain;
            -webkit-mask: url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22><path d=%22M12 .587l3.668 7.431L24 9.753l-6 5.847 1.417 8.263L12 19.771l-7.417 4.092L6 15.6 0 9.753l8.332-1.735z%22/></svg>') no-repeat center / contain;
            background:#ffc107;
        }
        .star.empty { background:#e1e1e1; }
        .avg-badge { font-weight:600; color:#111; background:#ffe08a; border-radius:8px; padding:2px 8px; font-size:12px; cursor:help; }
        .reviews-count { cursor:help; }
        .rating-wrap { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
        .rating input { display:none; }
        .rating label {
            cursor:pointer; width:24px; height:24px; margin:0 1px;
            mask: url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22><path d=%22M12 .587l3.668 7.431L24 9.753l-6 5.847 1.417 8.263L12 19.771l-7.417 4.092L6 15.6 0 9.753l8.332-1.735z%22/></svg>');
            -webkit-mask: url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22><path d=%22M12 .587l3.668 7.431L24 9.753l-6 5.847 1.417 8.263L12 19.771l-7.417 4.092L6 15.6 0 9.753l8.332-1.735z%22/></svg>');
            background:#e1e1e1; display:inline-block;
        }
        .rating input:checked ~ label { background:#ffc107; }
        .rating label:hover, .rating label:hover ~ label { background:#ffd75e; }
        .comment-area { resize: vertical; min-height: 70px; }
        .tooltip-inner { max-width: 340px; text-align: left; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
       <nav class="col-md-2 sidebar text-white p-4">
    <h3 class="mb-4">EasyEvent.com</h3>
    <p class="mb-4">
        <small>Prijavljen kao:<br>
        <b><?= $ulogovan ? htmlspecialchars($email) : 'gost' ?></b></small>
    </p>
    <ul class="nav flex-column">
        <li class="nav-item mb-3">
            <a class="nav-link text-white d-flex align-items-center" href="index.php">
                <span class="material-icons me-2">home</span> Home
            </a>
        </li>
        <?php if ($ulogovan): ?>
        <li class="nav-item mb-3">
            <a class="nav-link text-white d-flex align-items-center" href="my_events.php">
                <span class="material-icons me-2">event_note</span> My Events
            </a>
        </li>
        <?php endif; ?>
        <li class="nav-item mb-3">
            <a class="nav-link text-white d-flex align-items-center" href="review_event.php">
                <span class="material-icons me-2">star</span> Reviews
            </a>
        </li>
        <li class="nav-item mb-3">
            <a class="nav-link text-white d-flex align-items-center" href="calendar.php">
                <span class="material-icons me-2">calendar_month</span> Calendar
            </a>
        </li>
        <?php if ($ulogovan): ?>
        <li class="nav-item mb-3">
            <a class="nav-link text-white d-flex align-items-center" href="profile.php">
                <span class="material-icons me-2">person</span> Profile
            </a>
        </li>
        <li class="nav-item mt-4">
            <a class="nav-link text-white d-flex align-items-center" href="logout.php">
                <span class="material-icons me-2">logout</span> Logout
            </a>
        </li>
        <?php else: ?>
        <li class="nav-item mt-4">
            <a class="nav-link text-white d-flex align-items-center" href="login.php">
                <span class="material-icons me-2">login</span> Login
            </a>
        </li>
        <?php endif; ?>
    </ul>
</nav>
        <main class="col-md-10 main-content p-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="text-white">Događaji koji su prošli,recenzije i ocene</h1>
            </div>
            <?php if ($flash['msg']): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['msg']) ?></div>
            <?php endif; ?>
            <div class="row">
            <?php if (!$events): ?>
                <p class="text-white">Još uvek nema prošlih događaja.</p>
            <?php endif; ?>
            <?php foreach ($events as $e): ?>
                <?php
                    $slika = !empty($e['slika']) ? $e['slika'] : 'img1.jpg';
                    $imgPath = "img/events/" . htmlspecialchars($slika);
                    $avg = is_null($e['avg_ocena']) ? 0 : (float)$e['avg_ocena'];
                    $cnt = (int)$e['broj_recenzija'];
                    $already = (int)$e['already_reviewed'] === 1;
                    $my = $e['my_rating'] !== null ? (int)$e['my_rating'] : null;
                    $tooltipHtml = htmlspecialchars(build_tooltip_html($cstmt, (int)$e['id']), ENT_QUOTES, 'UTF-8');
                ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="<?= $imgPath ?>" class="card-img-top" alt="Event Image">
                        <div class="card-body d-flex flex-column">
                            <h5 class="mb-1"><?= htmlspecialchars($e['naslov']) ?></h5>
                            <div class="event-meta mb-2">
                                <span class="material-icons" style="font-size:16px; vertical-align:middle;">event</span>
                                <?= date('d.m.Y. H:i', strtotime($e['datum_vreme'])) ?>
                                <span class="ms-2">|</span>
                                <span class="ms-2">
                                    <span class="stars" 
                                          data-bs-toggle="tooltip" data-bs-html="true"
                                          data-bs-title="<?= $tooltipHtml ?>">
                                        <?php
                                            $full = floor($avg);
                                            for ($i=1; $i<=5; $i++) {
                                                $cls = ($i <= $full) ? '' : ' empty';
                                                echo '<span class="star'.$cls.'"></span>';
                                            }
                                        ?>
                                    </span>
                                    <span class="avg-badge ms-2"
                                          data-bs-toggle="tooltip" data-bs-html="true"
                                          data-bs-title="<?= $tooltipHtml ?>">
                                          <?= number_format($avg, 1, ',', '.') ?>
                                    </span>
                                    <span class="text-muted ms-1 reviews-count"
                                          data-bs-toggle="tooltip" data-bs-html="true"
                                          data-bs-title="<?= $tooltipHtml ?>">
                                          (<?= $cnt ?>)
                                    </span>
                                </span>
                            </div>
                            <?php if (!$ulogovan): ?>
                                <div class="text-muted">Prijavite se da biste ostavili recenziju.</div>
                            <?php elseif ($already): ?>
                                <div class="text-muted">
                                    Vaša ocena: <b><?= (int)$my ?></b>/5. Već ste ocenili ovaj događaj.
                                </div>
                            <?php else: ?>
                                <form method="post" class="mt-2">
                                    <input type="hidden" name="review_event_id" value="<?= (int)$e['id'] ?>">
                                    <div class="rating-wrap mb-2">
                                        <div class="rating">
                                            <?php for ($i=5; $i>=1; $i--): ?>
                                                <input type="radio" id="r<?= $e['id'].'_'.$i ?>" name="rating" value="<?= $i ?>" <?= $i===5?'checked':'' ?>>
                                                <label for="r<?= $e['id'].'_'.$i ?>"></label>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="text-muted">1–5 zvezdica</span>
                                    </div>
                                    <div class="mb-2">
                                        <textarea class="form-control comment-area" name="comment" maxlength="500" placeholder="(Opcionalno) Napišite kratak komentar – do 500 karaktera."></textarea>
                                    </div>
                                    <button class="btn btn-primary btn-sm">Pošalji recenziju</button>
                                </form>
                            <?php endif; ?>
                            <div class="mt-auto"></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const triggers = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    triggers.forEach(el => new bootstrap.Tooltip(el, { boundary: document.body, placement: 'top' }));
  });
</script>
</body>
<?php include 'footer.php'; ?>
</html>
