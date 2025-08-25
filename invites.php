<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id']) || ($_SESSION['uloga'] ?? '') === 'gost') {
  header('Location: login.php'); exit;
}

$korisnik_id = (int)$_SESSION['korisnik_id'];
$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
if ($event_id <= 0) { header('Location: my_events.php?err=bad_event'); exit; }

$evq = $pdo->prepare("SELECT * FROM dogadjaji WHERE id = ? AND korisnik_id = ?");
$evq->execute([$event_id, $korisnik_id]);
$event = $evq->fetch(PDO::FETCH_ASSOC);
if (!$event) { die("Događaj nije pronađen ili nemate dozvolu."); }

$rawStatus  = strtolower(trim((string)($event['status'] ?? 'na cekanju')));
$isApproved = ($rawStatus === 'odobren');
$isRejected = ($rawStatus === 'odbijen');
$isPast     = strtotime($event['datum_vreme']) < time();

$gz = $pdo->prepare("
  SELECT id, ime, email, status, invite_sent_at, invite_count, last_invite_status, last_invite_error
  FROM zvanice
  WHERE dogadjaj_id = ?
  ORDER BY id DESC
");
$gz->execute([$event_id]);
$guests = $gz->fetchAll(PDO::FETCH_ASSOC);

$totalGuests = count($guests);
$sentCount   = 0;
foreach ($guests as $g) { if (!empty($g['invite_sent_at'])) $sentCount++; }
$pendingCount = max(0, $totalGuests - $sentCount);

$flash = '';
if (isset($_GET['sent'])) {
  if ($_GET['sent'] === 'ok') {
    $flash = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> Pozivnica poslata.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
  } else {
    $detailRaw = (string)($_GET['err_msg'] ?? '');
    $pretty = $detailRaw;
    if (stripos($detailRaw, 'Too many emails per second') !== false) {
      $pretty = 'Mailtrap limit: previše emailova u sekundi. Pokušaj ponovo za par sekundi.';
    }
    $flash = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Slanje nije uspelo.'
                . ($pretty ? '<div class="small mt-1">'.htmlspecialchars($pretty).'</div>' : '') .
              '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
  }
} elseif (isset($_GET['err'])) {
  $flash = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
              <i class="bi bi-exclamation-octagon-fill me-1"></i> Greška: ' . htmlspecialchars($_GET['err']) . '
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Pozivnice</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root{
      --bg:#000; --card:#0b0b0b; --line:#222; --txt:#fff;
      --ok:#2fb344; --warn:#f59f00; --bad:#dc3545; --accent:#00d9ff;
    }
    body{
      background:#000 url('pozadinaa.png') no-repeat center center fixed;
      background-size:cover; color:var(--txt);
    }
    .wrap{ background:linear-gradient(180deg, rgba(0,0,0,.85), rgba(0,0,0,.95)); min-height:100vh; }
    .page-title{ color:#fff; font-weight:800; letter-spacing:.2px; }

    .card-ee{
      background:var(--card); border:1px solid var(--line);
      border-radius:16px; box-shadow:0 8px 24px rgba(0,0,0,.6); color:#fff;
    }

    .toolbar{ position:sticky; top:0; z-index:30; background:rgba(0,0,0,.6); backdrop-filter: blur(6px); border-bottom:1px solid rgba(255,255,255,.06); }
    .btn-back{ background:#111; border:1px solid var(--line); color:#fff; border-radius:12px; }
    .btn-back:hover{ border-color:#444; color:#fff; }

    .summary{ background:var(--card); border:1px solid var(--line); border-radius:16px; padding:14px 16px; box-shadow:0 8px 24px rgba(0,0,0,.6); color:#fff; }
    .chip{ display:inline-flex; align-items:center; gap:.45rem; padding:.4rem .7rem; border-radius:999px; font-weight:700; font-size:.8rem; color:#fff; border:1px solid #333; background:#111; }
    .chip-ok{ border-color:rgba(47,179,68,.6); box-shadow: inset 0 0 0 1px rgba(47,179,68,.35); }
    .chip-warn{ border-color:rgba(255,212,59,.6); box-shadow: inset 0 0 0 1px rgba(255,212,59,.35); }
    .chip-bad{ border-color:rgba(220,53,69,.6); box-shadow: inset 0 0 0 1px rgba(220,53,69,.35); }
    .chip-info{ border-color:rgba(0,217,255,.6); box-shadow: inset 0 0 0 1px rgba(0,217,255,.35); }
    .stats{ display:flex; gap:12px; flex-wrap:wrap; }
    .stat{ background:#111; border:1px solid var(--line); padding:.6rem .8rem; border-radius:12px; font-weight:700; color:#fff; min-width:120px; text-align:center; }
    .stat small{ display:block; color:#bbb; font-weight:600; font-size:.75rem; }

    .table-dark{
      --bs-table-color:#fff;
      --bs-table-bg:#0f0f0f;
      --bs-table-border-color:#2a2a2a;
      --bs-table-striped-bg:#141414;
      --bs-table-striped-color:#fff;
      --bs-table-hover-bg:#171717;
      --bs-table-hover-color:#fff;
    }
    .table-dark>:not(caption)>*>*{
      color:#fff !important;
      background-color:inherit !important;
      box-shadow:none !important;
      border-color: var(--bs-table-border-color) !important;
    }
    tbody tr:hover{ background:#121212 !important; }

    .pill{ border-radius:999px; padding:2px 8px; font-size:12px; border:1px solid #333; color:#fff; background:#111; }
    .btn-send{ background:#0d6efd; border-color:#0d6efd; color:#fff; font-weight:700; border-radius:12px; }
    .btn-resend{ background:#1f2937; border:1px solid #2b3442; color:#fff; font-weight:700; border-radius:12px; }
    .btn-send:disabled, .btn-resend:disabled{ opacity:.6; pointer-events:none; }

    .searchbox{ position:relative; }
    .searchbox .form-control{
      background:#0f0f0f; border:1px solid #333; color:#fff; padding-left:38px; border-radius:12px;
    }
    .searchbox .form-control::placeholder{ color:#aaa; }
    .searchbox .form-control:focus{ background:#0a0a0a; color:#fff; border-color:#444; }
    .searchbox .bi{ position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#aaa; }

    @media (max-width: 576px){
      .table thead{ display:none; }
      .table tbody tr{ display:block; border:1px solid #222; border-radius:12px; padding:10px; margin-bottom:12px; background:#111; }
      .table tbody td{ display:flex; justify-content:space-between; border:none !important; padding:6px 0; }
      .table tbody td::before{ content: attr(data-label); color:#bbb; font-weight:600; margin-right:8px; }
    }
  </style>
</head>
<body>
<div class="wrap">
  <div class="toolbar py-2">
    <div class="container d-flex align-items-center justify-content-between">
      <h2 class="page-title m-0">Pozivnice – “<?= htmlspecialchars($event['naslov']) ?>”</h2>
      <div class="d-flex gap-2">
        <a href="my_events.php" class="btn btn-back btn-sm"><i class="bi bi-arrow-left"></i> Nazad</a>
        <a href="event_details.php?id=<?= (int)$event_id ?>" class="btn btn-back btn-sm"><i class="bi bi-eye"></i> Detalji događaja</a>
      </div>
    </div>
  </div>

  <div class="container py-4">
    <?php if ($flash) echo $flash; ?>

    <div class="summary mb-3">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <span class="chip chip-info"><i class="bi bi-calendar-event"></i> <?= date('d.m.Y. H:i', strtotime($event['datum_vreme'])) ?></span>
          <?php if ($isApproved): ?>
            <span class="chip chip-ok"><i class="bi bi-check-circle-fill"></i> Odobren</span>
          <?php elseif ($isRejected): ?>
            <span class="chip chip-bad"><i class="bi bi-x-octagon-fill"></i> Odbijen</span>
          <?php else: ?>
            <span class="chip chip-warn"><i class="bi bi-hourglass-split"></i> Na čekanju</span>
          <?php endif; ?>
        </div>

        <div class="stats">
          <div class="stat"><small>Ukupno</small><?= $totalGuests ?></div>
          <div class="stat"><small>Poslato</small><?= $sentCount ?></div>
          <div class="stat"><small>Čeka slanje</small><?= $pendingCount ?></div>
        </div>
      </div>
    </div>

    <div class="d-flex align-items-center justify-content-between mb-2">
      <div class="searchbox w-100 me-2" style="max-width:360px;">
        <i class="bi bi-search"></i>
        <input id="searchGuest" type="text" class="form-control form-control-sm" placeholder="Pretraži po imenu ili emailu...">
      </div>
    </div>

    <div class="card-ee card p-2 p-sm-3">
      <?php if (empty($guests)): ?>
        <div>Nema unetih zvanica.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-dark align-middle mb-0" id="guestTable">
            <thead class="sticky-head">
              <tr>
                <th style="width:56px">#</th>
                <th>Ime</th>
                <th>Email</th>
                <th>RSVP</th>
                <th>Poslednje slanje</th>
                <th>Broj slanja</th>
                <th style="width:290px">Akcije</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($guests as $i => $g): ?>
                <?php
                  $disabled = (!$isApproved || $isPast);
                  $sent = !empty($g['invite_sent_at']);
                ?>
                <tr>
                  <td data-label="#"> <?= $i+1 ?> </td>
                  <td data-label="Ime"> <?= htmlspecialchars($g['ime'] ?: 'Gost') ?> </td>
                  <td data-label="Email"> <?= htmlspecialchars($g['email']) ?> </td>
                  <td data-label="RSVP"><span class="pill"><?= htmlspecialchars($g['status'] ?: 'n/a') ?></span></td>
                  <td data-label="Poslednje slanje"><?= $sent ? date('d.m.Y. H:i', strtotime($g['invite_sent_at'])) : 'nikad' ?></td>
                  <td data-label="Broj slanja"><?= (int)$g['invite_count'] ?></td>
                  <td data-label="Akcije">
                    <div class="d-flex flex-wrap gap-2">
                      <a class="btn btn-send btn-sm <?= ($sent || $disabled) ? 'disabled' : '' ?>"
                         href="send_guest_invite.php?event_id=<?= (int)$event_id ?>&guest_id=<?= (int)$g['id'] ?>"
                         title="<?= $disabled ? 'Slanje nije dostupno' : ($sent ? 'Već poslato' : 'Pošalji pozivnicu') ?>">
                        <i class="bi bi-send"></i> Pošalji
                      </a>
                      <a class="btn btn-resend btn-sm <?= $disabled ? 'disabled' : '' ?>"
                         href="send_guest_invite.php?event_id=<?= (int)$event_id ?>&guest_id=<?= (int)$g['id'] ?>&resend=1"
                         title="<?= $disabled ? 'Slanje nije dostupno' : 'Ponovo pošalji pozivnicu' ?>">
                        <i class="bi bi-arrow-repeat"></i> Ponovo pošalji
                      </a>
                    </div>
                    <?php if (!$sent && $g['last_invite_status'] === 'fail' && !empty($g['last_invite_error'])): ?>
                      <div class="small mt-1" style="color:#ffd166;">
                        <i class="bi bi-info-circle"></i> <?= htmlspecialchars($g['last_invite_error']) ?>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const search = document.getElementById('searchGuest');
const rows = Array.from(document.querySelectorAll('#guestTable tbody tr'));
search?.addEventListener('input', () => {
  const q = (search.value || '').toLowerCase().trim();
  rows.forEach(tr => {
    const txt = tr.innerText.toLowerCase();
    tr.style.display = txt.includes(q) ? '' : 'none';
  });
});
</script>
<?php include 'footer.php'; ?>
</body>
</html>
