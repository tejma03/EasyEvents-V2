<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['korisnik_id'];
$stmt = $pdo->prepare("SELECT email, uloga, kreiran, slika, nickname, biografija FROM korisnici WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT id, naslov, slika FROM dogadjaji WHERE korisnik_id = ? ORDER BY id DESC");
$stmt->execute([$userId]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$avatarFile = !empty($user['slika']) ? 'img/'.trim($user['slika']) : 'img/avatar-placeholder.png';
if (!is_file($avatarFile)) { $avatarFile = 'img/avatar-placeholder.png'; }
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Profil korisnika</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root{
      --bg:#0b0b0b; --wash:#0e0e0e; --card:#121212; --line:#232323; --txt:#f0f0f0; --muted:#a7a7a7;
      --accent:#00d9ff; --good:#2ecc71; --warn:#f59f00; --danger:#dc3545;
    }
    body{
      background: url('pozadinaa.png') no-repeat center center fixed;
      background-size: cover;
      color: var(--txt);
      font-family: 'Segoe UI', system-ui, -apple-system, Roboto, Arial, sans-serif;
    }
    .wrap{
      min-height: 100vh;
      background: linear-gradient(180deg, rgba(8,8,8,.88), rgba(8,8,8,.94));
    }
    .hero{
      position:relative; overflow:hidden; border-radius:20px;
      border:1px solid var(--line);
      background: radial-gradient(1200px 400px at -10% -10%, rgba(0,217,255,.12), transparent 60%) , #111;
      box-shadow: 0 12px 32px rgba(0,0,0,.45);
      padding: 26px 20px 20px;
    }
    .hero-inner{ display:flex; gap:18px; align-items:center; flex-wrap:wrap; }
    .avatar{
      width:112px; height:112px; border-radius:50%; object-fit:cover;
      border:3px solid rgba(255,255,255,.9); box-shadow:0 8px 22px rgba(0,0,0,.5);
      background:#1a1a1a;
    }
    .h-title{ margin:0; font-weight:800; font-size: clamp(22px, 3vw, 28px); color:#fff; }
    .h-sub{ color:var(--muted); font-size:14px; }
    .chips{ display:flex; gap:8px; flex-wrap:wrap; margin-top:8px; }
    .chip{
      display:inline-flex; gap:6px; align-items:center; padding:6px 10px; font-size:12px;
      border-radius:999px; border:1px solid var(--line); color:#ddd; background: rgba(255,255,255,.04);
    }
    .chip i{ font-size:14px; }

    .hero-actions{ margin-left:auto; display:flex; gap:8px; flex-wrap:wrap; }
    .btn-lightwash{ background:#1a1a1a; border:1px solid var(--line); color:#eaeaea; }
    .btn-lightwash:hover{ background:#232323; }
    .btn-primary{ background:#0d6efd; border-color:#0d6efd; }
    .btn-warning{ background:#f59f00; border-color:#f59f00; color:#111; }

    .ee-card{
      background: linear-gradient(180deg, #151515, #101010);
      border:1px solid var(--line); border-radius:16px; overflow:hidden;
      box-shadow: 0 8px 24px rgba(0,0,0,.35);
    }
    .ee-card .card-header{
      background: rgba(255,255,255,.03); border-bottom:1px solid var(--line);
      color:#eaeaea; font-weight:600;
    }
    .ee-card .card-body{ color:#e6e6e6; }
    .info-list{ list-style:none; margin:0; padding:0; }
    .info-list li{
      display:flex; gap:10px; align-items:center; padding:10px 0; border-bottom:1px dashed #2a2a2a;
      color:#ddd;
    }
    .info-list li:last-child{ border-bottom:0; }
    .info-label{ width:140px; color:#bdbdbd; }
    .muted{ color:var(--muted); }
    .event-card{
      border:1px solid #202020; border-radius:14px; overflow:hidden; background:#121212;
      box-shadow: 0 6px 16px rgba(0,0,0,.35);
      transition: transform .2s ease;
    }
    .event-card:hover{ transform: translateY(-2px); }
    .event-img{
      height:190px; width:100%; object-fit:cover; display:block; filter:brightness(.9);
    }
    .event-body{ padding:12px 14px; }
    .event-title{ color:#fff; font-weight:600; font-size:16px; margin-bottom:8px; }
    .btn-view{ background:#0d6efd; border-color:#0d6efd; color:#fff; }
    .btn-view:hover{ filter:brightness(1.05); }
    .empty{
      display:flex; align-items:center; justify-content:center; flex-direction:column;
      padding:28px; color:#eaeaea;
      border:1px dashed #2a2a2a; border-radius:14px; background:#131313;
    }
    .empty i{ font-size:28px; color:#7f8c8d; margin-bottom:6px; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="container py-4">

    <section class="hero mb-4">
      <div class="hero-inner">
        <img src="<?= htmlspecialchars($avatarFile) ?>" alt="Profilna slika" class="avatar">
        <div>
          <h1 class="h-title"><?= htmlspecialchars($user['nickname'] ?: 'Korisnik') ?></h1>
          <div class="h-sub"><?= htmlspecialchars($user['email']) ?></div>
          <div class="chips">
            <span class="chip"><i class="bi bi-person-badge"></i><?= htmlspecialchars($user['uloga']) ?></span>
            <span class="chip"><i class="bi bi-calendar-check"></i>Nalog kreiran: <?= date('d.m.Y.', strtotime($user['kreiran'])) ?></span>
            <span class="chip"><i class="bi bi-collection"></i> Događaja: <?= count($events) ?></span>
          </div>
        </div>

        <div class="hero-actions">
          <a href="index.php" class="btn btn-lightwash btn-sm"><i class="bi bi-house"></i> Nazad</a>
          <a href="edit_profile.php" class="btn btn-primary btn-sm"><i class="bi bi-pencil-square"></i> Izmeni profil</a>
          <a href="change_password.php" class="btn btn-warning btn-sm"><i class="bi bi-key"></i> Promeni lozinku</a>
        </div>
      </div>
    </section>

    <div class="row g-4">
      <div class="col-12 col-lg-5">
        <div class="ee-card card h-100">
          <div class="card-header"><i class="bi bi-info-circle me-1"></i> Podaci</div>
          <div class="card-body">
            <ul class="info-list">
              <li><div class="info-label">Email</div><div><?= htmlspecialchars($user['email']) ?></div></li>
              <li><div class="info-label">Uloga</div><div><?= htmlspecialchars($user['uloga']) ?></div></li>
              <li><div class="info-label">Nadimak</div><div><?= htmlspecialchars($user['nickname'] ?: 'Nije unet') ?></div></li>
              <li>
                <div class="info-label">Biografija</div>
                <div><?= $user['biografija'] ? nl2br(htmlspecialchars($user['biografija'])) : '<span class="muted">Nema biografije.</span>' ?></div>
              </li>
              <li><div class="info-label">Kreiran</div><div><?= date('d.m.Y.', strtotime($user['kreiran'])) ?></div></li>
            </ul>
          </div>
        </div>
      </div>
      <div class="col-12 col-lg-7">
        <div class="ee-card card">
          <div class="card-header"><i class="bi bi-calendar-event me-1"></i> Moji događaji</div>
          <div class="card-body">
            <?php if ($events): ?>
              <div class="row">
                <?php foreach ($events as $ev): ?>
                  <?php
                    $slika = !empty($ev['slika']) ? $ev['slika'] : 'img1.jpg';
                    $putanja = 'img/events/' . $slika;
                    if (!is_file($putanja)) { $putanja = 'img/events/img1.jpg'; }
                  ?>
                  <div class="col-12 col-md-6 mb-3">
                    <div class="event-card h-100">
                      <img src="<?= htmlspecialchars($putanja) ?>" alt="Event Image" class="event-img">
                      <div class="event-body">
                        <div class="event-title"><?= htmlspecialchars($ev['naslov']) ?></div>
                        <a href="event_details.php?id=<?= (int)$ev['id'] ?>" class="btn btn-view btn-sm">
                          <i class="bi bi-eye"></i> Pregledaj
                        </a>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="empty">
                <i class="bi bi-inboxes"></i>
                <div>Nemate kreiranih događaja.</div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>
</body>
<?php include 'footer.php'; ?>
</html>
