<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id'])) {
    header('Location: login.php');
    exit;
}

$korisnik_id   = (int)$_SESSION['korisnik_id'];
$ime_korisnika = $_SESSION['email'] ?? '';
$uloga         = $_SESSION['uloga'] ?? 'gost';

$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE korisnik_id = ? ORDER BY datum_vreme DESC");
$stmt->execute([$korisnik_id]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$delStmt = $pdo->prepare("
    SELECT id, dogadjaj_id, naslov, razlog, administrator_id, kreiran
    FROM brisanja_dogadjaja
    WHERE vlasnik_email = ?
    ORDER BY kreiran DESC
    LIMIT 10
");
$delStmt->execute([$ime_korisnika]);
$deletedEvents = $delStmt->fetchAll(PDO::FETCH_ASSOC);

$title = "Moji događaji";
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background: url('pozadinaa.png') no-repeat center center fixed; background-size: cover; font-family: 'Segoe UI', sans-serif; }
        .sidebar { background: rgba(0,0,0,0.9); min-height: 100vh; }
        .sidebar h3 { color: #00d9ff; }
        .sidebar a { font-weight: 500; padding: 5px 0; display: block; color: #ccc; transition: .2s; }
        .sidebar a:hover { color: #fff; text-decoration: none; }
        .main-content h1 { color: #fff; }

        .card { border: 1px solid #202020; border-radius: 16px; overflow: hidden; background: #121212; box-shadow: 0 6px 16px rgba(0,0,0,0.45); }
        .card-img-top { height: 220px; object-fit: cover; transition: transform .25s ease, filter .25s ease, opacity .25s ease; }
        .card:hover .card-img-top { transform: scale(1.02); }
        .card-body { background: linear-gradient(180deg, #141414, #101010); padding: 16px; color: #eaeaea; }
        .card-title { font-size: 18px; font-weight: 600; color: #fff; }
        .card-text { font-size: 13px; color: #bdbdbd; }
        .badge-chip{ display:inline-flex; align-items:center; gap:.35rem; font-size:.75rem; font-weight:700; padding:.35rem .6rem; border-radius:999px; background:rgba(255,255,255,.06); border:1px solid #262626; color:#eaeaf3; backdrop-filter:blur(2px); }
        .badge-ok{ background:rgba(47,179,68,.15); border-color:rgba(47,179,68,.4); color:#9bf2ac; }
        .badge-warn{ background:rgba(255,212,59,.15); border-color:rgba(255,212,59,.35); color:#fff0a6; }
        .badge-reject{ background:rgba(220,53,69,.15); border-color:rgba(220,53,69,.35); color:#ffb3b7; }
        .badge-past{ background:rgba(220,53,69,.15); border-color:rgba(220,53,69,.35); color:#ff9aa7; }
        .event-past .card-img-top { filter: grayscale(100%); opacity: .75; }
        .event-pending .card-img-top { filter: grayscale(100%); opacity:.6; }
        .event-pending .card { border-color:#2a2a2a; background:#101010; }
        .event-pending .btn { pointer-events:none; opacity:.65; }
        .btn-invite{ background:#0d6efd; border-color:#0d6efd; color:#fff; font-weight:700; border-radius:12px; }
        .btn-view{ background:#1f2937; color:#fff; border:1px solid #2b3442; font-weight:700; border-radius:12px; }
        .btn-edit{ background:#f59f00; border-color:#f59f00; color:#111; font-weight:700; border-radius:12px; }
        .btn-delete{ background:#dc3545; border-color:#dc3545; color:#fff; font-weight:700; border-radius:12px; }
        .btn-invite:hover,.btn-view:hover,.btn-edit:hover,.btn-delete:hover{ filter:brightness(1.05); }
        .invite-row{ display:flex; justify-content:center; margin-top:.5rem; }
        .action-bar{ display:flex; justify-content:center; gap:.5rem; margin-top:.75rem; flex-wrap:wrap; }
        .notice-card{ --radius:16px; --line:#232323; --bg:#121212; --bg2:#151515; --accent:#dc3545; background:var(--bg); border:1px solid var(--line); border-radius:var(--radius); max-width:880px; margin:18px auto 0; overflow:hidden; box-shadow:0 6px 18px rgba(0,0,0,.35); }
        .notice-header{ display:flex; align-items:center; justify-content:space-between; padding:10px 14px; background:linear-gradient(90deg,var(--bg2),#111); border-bottom:1px solid var(--line); color:#fff; }
        .notice-pill{ width:24px; height:24px; border-radius:7px; background:var(--accent); color:#fff; font-weight:700; display:inline-flex; align-items:center; justify-content:center; font-size:14px; }
        .notice-count{ color:#a8a8a8; font-size:12px; }
        .notice-list{ padding:10px; }
        .notice-item{ background:#141414; border:1px solid var(--line); border-left:3px solid var(--accent); border-radius:12px; padding:10px 12px; margin-bottom:8px; color:#e5e5e5; }
        .notice-meta{ color:#a8a8a8; font-size:12px; margin-top:2px; }
        .reason{ margin-top:8px; background:#101010; border:1px solid #1f1f1f; border-radius:10px; padding:8px 10px; color:#ddd; font-size:13px; line-height:1.45; position:relative; }
        .reason[data-collapsed="true"]{ max-height:56px; overflow:hidden; }
        .reason[data-collapsed="true"]::after{ content:""; position:absolute; left:0; right:0; bottom:0; height:28px; background:linear-gradient(180deg,rgba(16,16,16,0),rgba(16,16,16,1)); pointer-events:none; }
        .reason-toggle{ margin-top:6px; padding:4px 8px; font-size:12px; line-height:1; background:#181818; color:#e5e5e5; border:1px solid #2a2a2a; border-radius:8px; }
    </style>
</head>
<body>
<div class="container-fluid">
  <div class="row">
    <nav class="col-md-2 sidebar text-white p-4">
      <h3 class="mb-4">EasyEvent.com</h3>
      <p class="mb-4"><small>Prijavljen kao:<br><b><?= htmlspecialchars($ime_korisnika) ?></b></small></p>
      <ul class="nav flex-column">
        <li class="nav-item mb-3"><a class="nav-link text-white d-flex align-items-center" href="index.php"><span class="material-icons me-2">home</span> Home</a></li>
        <li class="nav-item mb-3"><a class="nav-link text-white d-flex align-items-center" href="my_events.php"><span class="material-icons me-2">event_note</span> My Events</a></li>
        <li class="nav-item mb-3"><a class="nav-link text-white d-flex align-items-center" href="review_event.php"><span class="material-icons me-2">star</span> Reviews</a></li>
        <li class="nav-item mb-3"><a class="nav-link text-white d-flex align-items-center" href="calendar.php"><span class="material-icons me-2">calendar_month</span> Calendar</a></li>
        <li class="nav-item mb-3"><a class="nav-link text-white d-flex align-items-center" href="profile.php"><span class="material-icons me-2">person</span> Profile</a></li>
        <li class="nav-item mt-4"><a class="nav-link text-white d-flex align-items-center" href="logout.php"><span class="material-icons me-2">logout</span> Logout</a></li>
      </ul>
    </nav>

    <main class="col-md-10 main-content p-5">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="text-white">Moji Događaji</h1>
        <a href="create_event.php" class="btn btn-success d-flex align-items-center"><span class="material-icons me-2">add</span> Kreiraj događaj</a>
      </div>

      <div class="row">
        <?php if (count($events) === 0): ?>
          <p class="text-white">Niste još kreirali nijedan događaj.</p>
        <?php else: foreach ($events as $event):
          $slika = !empty($event['slika']) ? $event['slika'] : 'img1.jpg';
          $imgPath = "img/events/" . $slika;
          $isPast = strtotime($event['datum_vreme']) < time();

          $rawStatus  = strtolower(trim((string)($event['status'] ?? 'na cekanju')));
          $isApproved = ($rawStatus === 'odobren');
          $isRejected = ($rawStatus === 'odbijen');
          $notApproved = !$isApproved;

          $badgeText  = $isPast ? 'Završeno' : ($isApproved ? 'Odobren' : ($isRejected ? 'Odbijen' : 'Na čekanju'));
          $badgeClass = $isPast ? 'badge-past' : ($isApproved ? 'badge-ok' : ($isRejected ? 'badge-reject' : 'badge-warn'));
          $wrapClass  = $notApproved ? 'event-pending' : ($isPast ? 'event-past' : '');

          $viewHref   = "event_details.php?id=" . (int)$event['id'];
          $editHref   = "edit_event.php?id=" . (int)$event['id'];
          $delHref    = "delete_event.php?id=" . (int)$event['id'];
          $inviteHref = "invites.php?event_id=" . (int)$event['id'];

          $canInvite = !$isPast && $isApproved;
        ?>
          <div class="col-12 col-sm-6 col-lg-4 mb-4">
            <div class="<?= $wrapClass ?>">
              <div class="card h-100 position-relative">
                <img src="<?= htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') ?>" class="card-img-top" alt="Event Image">
                <div class="position-absolute top-0 end-0 m-2">
                  <span class="badge-chip <?= $badgeClass ?>">
                    <i class="bi <?= $isPast ? 'bi-flag-fill' : ($isApproved ? 'bi-check-circle-fill' : ($isRejected ? 'bi-x-octagon-fill' : 'bi-hourglass-split')) ?>"></i>
                    <?= $badgeText ?>
                  </span>
                </div>
                <div class="card-body d-flex flex-column">
                  <div>
                    <h5 class="card-title mb-1"><?= htmlspecialchars($event['naslov']) ?></h5>
                    <div class="card-text">
                      <span class="material-icons" style="font-size:16px; vertical-align:middle;">event</span>
                      <?= date('d.m.Y. H:i', strtotime($event['datum_vreme'])) ?>
                    </div>
                  </div>

                  <div class="invite-row">
                    <?php if ($canInvite): ?>
                      <a href="<?= $inviteHref ?>" class="btn btn-invite btn-sm"><i class="bi bi-send me-1"></i> Pošalji pozivnice</a>
                    <?php else: ?>
                      <a href="javascript:void(0)" class="btn btn-invite btn-sm disabled" tabindex="-1" aria-disabled="true"
                         title="<?= $isPast ? 'Događaj je završen' : ($isRejected ? 'Događaj je odbijen' : 'Događaj čeka odobrenje') ?>">
                        Pošalji pozivnice
                      </a>
                    <?php endif; ?>
                  </div>

                  <div class="action-bar">
                    <?php if ($isPast): ?>
                      <a href="javascript:void(0)" class="btn btn-view btn-sm disabled" title="Događaj je završen">Pregledaj</a>
                      <a href="javascript:void(0)" class="btn btn-edit btn-sm disabled" title="Događaj je završen">Izmeni</a>
                      <a href="<?= $delHref ?>" class="btn btn-delete btn-sm" onclick="return confirm('Da li ste sigurni da želite da obrišete događaj?');">Obriši</a>
                    <?php elseif ($notApproved): ?>
                      <a href="javascript:void(0)" class="btn btn-view btn-sm disabled" title="<?= $isRejected ? 'Događaj je odbijen' : 'Događaj čeka odobrenje' ?>">Pregledaj</a>
                      <a href="javascript:void(0)" class="btn btn-edit btn-sm disabled" title="<?= $isRejected ? 'Događaj je odbijen' : 'Događaj čeka odobrenje' ?>">Izmeni</a>
                      <a href="javascript:void(0)" class="btn btn-delete btn-sm disabled" title="<?= $isRejected ? 'Događaj je odbijen' : 'Događaj čeka odobrenje' ?>">Obriši</a>
                    <?php else: ?>
                      <a href="<?= $viewHref ?>" class="btn btn-view btn-sm">Pregledaj</a>
                      <a href="<?= $editHref ?>" class="btn btn-edit btn-sm">Izmeni</a>
                      <a href="<?= $delHref ?>" class="btn btn-delete btn-sm" onclick="return confirm('Da li ste sigurni da želite da obrišete događaj?');">Obriši</a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>

      <div class="notice-card">
        <div class="notice-header">
          <div class="d-flex align-items-center gap-2"><div class="notice-pill">!</div><h4 class="m-0">Obaveštenja o obrisanim događajima</h4></div>
          <div class="notice-count"><?= empty($deletedEvents) ? '0' : count($deletedEvents) ?> stavki</div>
        </div>
        <div class="notice-list">
          <?php if (empty($deletedEvents)): ?>
            <div class="notice-item">
              <div class="fw-semibold">Nema obrisanih događaja</div>
              <div class="notice-meta">Kada administrator obriše neki vaš događaj, ovde će se pojaviti obaveštenje.</div>
            </div>
          <?php else: foreach ($deletedEvents as $d): ?>
            <div class="notice-item">
              <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="fw-semibold">„<?= htmlspecialchars($d['naslov']) ?>”</div>
                <?php if (!empty($d['dogadjaj_id'])): ?><div class="text-muted">#<?= (int)$d['dogadjaj_id'] ?></div><?php endif; ?>
              </div>
              <div class="notice-meta">Obrisao admin ID: <?= (int)$d['administrator_id'] ?> · <?= date('d.m.Y. H:i', strtotime($d['kreiran'])) ?></div>
              <div class="reason" data-collapsed="true" id="reason-<?= (int)$d['id'] ?>"><span class="text-muted d-block mb-1" style="font-size:12px;">Razlog:</span><?= nl2br(htmlspecialchars($d['razlog'])) ?></div>
              <button class="reason-toggle btn btn-sm" data-target="reason-<?= (int)$d['id'] ?>">Prikaži ceo razlog</button>
            </div>
          <?php endforeach; endif; ?>
        </div>
        <div class="p-2 text-center text-secondary" style="border-top:1px dashed #232323; font-size:12px;">Prikazano najviše 10 poslednjih obaveštenja.</div>
      </div>
    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('click', function(e){
  if(!e.target.classList.contains('reason-toggle')) return;
  const id = e.target.getAttribute('data-target');
  const box = document.getElementById(id);
  const collapsed = box.getAttribute('data-collapsed') === 'true';
  box.setAttribute('data-collapsed', collapsed ? 'false' : 'true');
  e.target.textContent = collapsed ? 'Sakrij' : 'Prikaži ceo razlog';
});
</script>
<?php include 'footer.php'; ?>
</body>
</html>
