<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id'])) {
    $_SESSION['uloga'] = 'gost';
    $_SESSION['email'] = 'Gost korisnik';
}

date_default_timezone_set('Europe/Belgrade');

$uloga         = $_SESSION['uloga'] ?? 'gost';
$korisnik_id   = $_SESSION['korisnik_id'] ?? null;
$ime_korisnika = $_SESSION['email'] ?? 'Korisnik';

$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE status <> 'blokiran' ORDER BY datum_vreme DESC");
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pozvaniEvents = [];
if ($korisnik_id) {
    $stmt = $pdo->prepare("
        SELECT d.*
        FROM dogadjaji d
        JOIN zvanice z ON d.id = z.dogadjaj_id
        JOIN korisnici k ON z.email = k.email
        WHERE k.id = ? AND d.status <> 'blokiran'
        ORDER BY d.datum_vreme DESC
    ");
    $stmt->execute([$korisnik_id]);
    $pozvaniEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$title = "EasyEvent.com";
$nowTs = time();              
$pastLabel = 'Isteklo';        
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($title) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root{
            --line:#232323; --accent:#00d9ff; --muted:#a7a7a7; --txt:#ffffff;
        }
        body{
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', sans-serif;
        }
        .sidebar { background: rgba(0, 0, 0, 0.9); min-height: 100vh; }
        .sidebar h3 { color: #00d9ff; }
        .sidebar a { font-weight: 500; padding: 5px 0; display: block; color: #ccc; transition: .2s; }
        .sidebar a:hover { color: #fff; text-decoration: none; }
        .material-icons { vertical-align: middle; }

        .page-head{
            position: relative;
            padding: 30px 0 18px;
            margin-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .page-title,
        .page-subtitle,
        .page-desc { color: #fff !important; }
        .page-title{
            font-weight: 900; letter-spacing: .2px;
            font-size: clamp(30px, 5vw, 52px);
            line-height: 1.08; margin: 0 0 6px;
            text-shadow: 0 2px 18px rgba(0,0,0,.35);
        }
        .page-subtitle{
            font-size: clamp(18px, 2.2vw, 24px);
            font-weight: 700; opacity: .95; margin: 8px 0 10px;
        }
        .page-desc{
            max-width: 980px; margin-top: 8px;
            font-size: clamp(15px, 1.4vw, 18px); line-height: 1.7; opacity: .96;
        }
        .page-points{ display:flex; gap:14px; flex-wrap:wrap; margin-top: 10px; }
        .point{
            display:inline-flex; gap:8px; align-items:center;
            padding:8px 12px; border-radius:12px; border:1px solid rgba(255,255,255,.14);
            background: rgba(0,0,0,.4); color:#e8f1ff; font-size: 13px;
        }
        .point i{ font-size:16px; color:#8ee7ff; }
        .top-actions{ display:flex; gap:10px; align-items:center; margin-left:auto; }
        .btn-cta{
            background:#0d6efd; border-color:#0d6efd; color:#fff;
            padding:.6rem 1rem; font-weight:700; letter-spacing:.3px;
            transition: background .2s ease, color .2s ease, border-color .2s ease, transform .05s ease;
        }
        .btn-cta:hover{
            background:#0b5ed7; border-color:#0b5ed7; color:#fff;
        }
        .btn-cta:active{ transform: translateY(1px); }
        .btn-ghost{
            background:#1a1a1a; border:1px solid var(--line); color:#ffffff;
            padding:.6rem 1rem; font-weight:600;
            transition: background .2s ease, color .2s ease, border-color .2s ease;
        }
        .btn-ghost:hover{ background:#232323; color:#fff; border-color:#2d2d2d; }

        .section-title{
            color:#fff; font-size:20px; font-weight:800; margin:26px 0 12px;
            border-left:4px solid var(--accent); padding-left:10px; letter-spacing:.2px;
        }

        .event-card{
            border:1px solid #202020; border-radius:14px; overflow:hidden; background:#121212;
            box-shadow: 0 8px 20px rgba(0,0,0,.4);
            height:100%; display:flex; flex-direction:column;
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .event-card:hover{ transform: translateY(-3px); box-shadow: 0 10px 24px rgba(0,0,0,.5); }
        .event-img{ height:180px; width:100%; object-fit:cover; display:block; }
        .event-body{ padding:14px 16px; color:#eaeaea; display:flex; flex-direction:column; gap:6px; }
        .event-title{ color:#fff; font-weight:700; font-size:16.5px; margin:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .event-desc{ color:#cbd2da; font-size:13.5px; max-height: 42px; overflow:hidden; }
        .event-meta small{ color:#c8d4e0; }
        .event-actions{ margin-top:auto; display:flex; gap:8px; }
        .btn-view{ background:#0d6efd; border-color:#0d6efd; color:#fff; }
        .btn-view:hover{ background:#0b5ed7; border-color:#0b5ed7; color:#fff; }

        .badge-soft{ border-radius:999px; padding:3px 8px; font-size:11px; }
        .badge-pending{ background: rgba(245,159,0,.2); color:#ffd48a; border:1px solid rgba(245,159,0,.38); }
        .badge-approved{ background: rgba(46,204,113,.16); color:#bff1cf; border:1px solid rgba(46,204,113,.35); }
        .badge-ended{
            background: rgba(108,117,125,.22);
            color:#d1d5db;
            border:1px solid rgba(108,117,125,.35);
        }

        .grid-gap{ row-gap: 18px; }

        .event-card.is-pending{
            filter: grayscale(1);
            opacity: .6;
        }
        .event-card.is-past{
            filter: grayscale(1);
            opacity: .72;
        }
        .event-card.is-pending:hover,
        .event-card.is-past:hover{
            transform: none;
            box-shadow: 0 8px 20px rgba(0,0,0,.4);
        }

        .btn-view.disabled,
        .btn-view[aria-disabled="true"]{
            background:#6c757d !important;
            border-color:#6c757d !important;
            color:#e2e2e2 !important;
            pointer-events:none;
            cursor:not-allowed;
        }
        @media (max-width: 767.98px){
          .sidebar{ display:none; }           
          .main-content{ padding:16px !important; }
          .page-head{ padding:18px 0 12px; margin-bottom:14px; }
          .event-img{ height:140px; }          
          .page-points{ gap:8px; }
          .top-actions .btn{ padding:.5rem .75rem; }
        }
        @media (max-width: 575.98px){
          .event-actions{ flex-direction: column; }
          .event-actions .btn{ width:100%; }
          .btn-cta.btn-sm, .btn-ghost.btn-sm{ width:100%; }
        }
        @media (max-width: 420px){
          .event-title{ font-size:15.5px; }
          .event-desc{ font-size:12.5px; }
          .event-img{ height:120px; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark d-md-none">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="index.php">EasyEvent</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-controls="mobileMenu" aria-label="Meni">
      <span class="navbar-toggler-icon"></span>
    </button>
  </div>
</nav>
<div class="offcanvas offcanvas-start text-bg-dark d-md-none" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuLabel">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title" id="mobileMenuLabel">EasyEvent</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Zatvori"></button>
  </div>
  <div class="offcanvas-body">
    <p class="mb-3">
      <small>Prijavljen kao:<br><b><?= htmlspecialchars($ime_korisnika) ?></b></small>
    </p>
    <ul class="nav flex-column">
      <li class="nav-item mb-2">
        <a class="nav-link text-white d-flex align-items-center" href="index.php">
          <span class="material-icons me-2">home</span><span>Home</span>
        </a>
      </li>
      <li class="nav-item mb-2">
        <a class="nav-link text-white d-flex align-items-center" href="my_events.php">
          <span class="material-icons me-2">event</span><span>My Events</span>
        </a>
      </li>
      <li class="nav-item mb-2">
        <a class="nav-link text-white d-flex align-items-center" href="review_event.php">
          <span class="material-icons me-2">star</span><span>Reviews</span>
        </a>
      </li>
      <li class="nav-item mb-2">
        <a class="nav-link text-white d-flex align-items-center" href="calendar.php">
          <span class="material-icons me-2">calendar_month</span><span>Calendar</span>
        </a>
      </li>
      <?php if ($uloga !== 'gost'): ?>
      <li class="nav-item mb-2">
        <a class="nav-link text-white d-flex align-items-center" href="profile.php">
          <span class="material-icons me-2">person</span><span>Profile</span>
        </a>
      </li>
      <li class="nav-item mt-3">
        <a class="nav-link text-white d-flex align-items-center" href="logout.php">
          <span class="material-icons me-2">logout</span><span>Logout</span>
        </a>
      </li>
      <?php else: ?>
      <li class="nav-item mt-3">
        <a class="btn btn-cta w-100 mb-2" href="register.php"><i class="bi bi-person-plus"></i> Registrujte se</a>
        <a class="btn btn-ghost w-100" href="login.php"><i class="bi bi-box-arrow-in-right"></i> Prijava</a>
      </li>
      <?php endif; ?>
    </ul>
  </div>
</div>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-2 d-none d-md-block sidebar text-white p-4">
            <h3 class="mb-4">EasyEvent.com</h3>
            <p class="mb-4">
                <small>Prijavljen kao:<br><b><?= htmlspecialchars($ime_korisnika) ?></b></small>
            </p>
            <ul class="nav flex-column">
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="index.php">
                        <span class="material-icons me-2">home</span><span>Home</span>
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="my_events.php">
                        <span class="material-icons me-2">event</span><span>My Events</span>
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="review_event.php">
                        <span class="material-icons me-2">star</span><span>Reviews</span>
                    </a>
                </li>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="calendar.php">
                        <span class="material-icons me-2">calendar_month</span><span>Calendar</span>
                    </a>
                </li>
                <?php if ($uloga !== 'gost'): ?>
                <li class="nav-item mb-3">
                    <a class="nav-link text-white d-flex align-items-center" href="profile.php">
                        <span class="material-icons me-2">person</span><span>Profile</span>
                    </a>
                </li>
                <li class="nav-item mt-4">
                    <a class="nav-link text-white d-flex align-items-center" href="logout.php">
                        <span class="material-icons me-2">logout</span><span>Logout</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <main class="col-12 col-md-10 main-content p-5">
            <div class="page-head d-flex align-items-start justify-content-between">
                <div>
                    <h1 class="page-title">Planiraj. Pozovi. Proslavi.</h1>
                    <div class="page-subtitle">Sve za tvoj događaj — brzo, jasno i na jednom mestu.</div>

                    <div class="page-desc">
                        <p>EasyEvent ti pomaže da u par klikova kreiraš događaj, pozoveš goste i podeliš sve važne detalje.
                        Ne moraš da juriš poruke i tabele — liste poklona i zvanica su uvek ažurne i vidljive svima kojima treba.</p>
                        <p>Bez obzira da li spremaš rođendan, svadbu ili poslovni skup, uz pregledan dizajn, jasno obaveštavanje
                        i moderisanu zajednicu, sve ostaje pod kontrolom — a ti bez stresa.</p>
                    </div>

                    <div class="page-points">
                        <span class="point"><i class="bi bi-calendar2-check"></i> Brzo kreiranje događaja</span>
                        <span class="point"><i class="bi bi-gift"></i> Lista želja i rezervacije poklona</span>
                        <span class="point"><i class="bi bi-people"></i> Upravljanje zvanicama i statusima</span>
                    </div>
                </div>

                <div class="top-actions">
                    <?php if ($uloga === 'gost'): ?>
                        <a href="register.php" class="btn btn-cta btn-sm"><i class="bi bi-person-plus"></i> Registrujte se</a>
                        <a href="login.php" class="btn btn-ghost btn-sm"><i class="bi bi-box-arrow-in-right"></i> Prijava</a>
                    <?php else: ?>
                        <a href="create_event.php" class="btn btn-cta btn-sm"><i class="bi bi-plus-lg"></i> Kreiraj događaj</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($pozvaniEvents)): ?>
                <h2 class="section-title">Događaji na koje ste pozvani</h2>
                <div class="row grid-gap">
                    <?php foreach ($pozvaniEvents as $event): ?>
                        <?php
                            $slika = !empty($event['slika']) ? $event['slika'] : 'img1.jpg';
                            $img   = 'img/events/' . htmlspecialchars($slika);

                            $eventTs   = strtotime($event['datum_vreme']);
                            $isPending = ($event['status'] === 'na cekanju');
                            $isPast    = (!$isPending && $eventTs <= $nowTs);

                            if ($isPending) {
                                $statusBadge = 'badge-pending';
                                $statusTxt   = 'Na čekanju';
                            } elseif ($isPast) {
                                $statusBadge = 'badge-ended';
                                $statusTxt   = $pastLabel;
                            } else {
                                $statusBadge = 'badge-approved';
                                $statusTxt   = 'Odobren';
                            }
                        ?>
                        <div class="col-12 col-sm-6 col-lg-4">
                            <div class="event-card <?= $isPending ? 'is-pending' : ($isPast ? 'is-past' : '') ?>">
                                <img src="<?= $img ?>" class="event-img" alt="Event">
                                <div class="event-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="event-title mb-0"><?= htmlspecialchars($event['naslov']) ?></h6>
                                        <span class="badge-soft <?= $statusBadge ?>"><?= $statusTxt ?></span>
                                    </div>
                                    <?php if(!empty($event['opis'])): ?>
                                        <div class="event-desc"><?= htmlspecialchars($event['opis']) ?></div>
                                    <?php endif; ?>
                                    <div class="event-meta">
                                        <small><i class="bi bi-calendar-event"></i>
                                            <?= date('d.m.Y. H:i', strtotime($event['datum_vreme'])) ?>
                                        </small>
                                    </div>
                                    <div class="event-actions">
                                        <?php if ($isPending): ?>
                                            <a class="btn btn-view btn-sm disabled" aria-disabled="true" tabindex="-1" title="Događaj je na čekanju">
                                                <i class="bi bi-eye"></i> Pregledaj
                                            </a>
                                        <?php else: ?>
                                            <a href="event_details.php?id=<?= (int)$event['id'] ?>" class="btn btn-view btn-sm">
                                                <i class="bi bi-eye"></i> Pregledaj
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h2 class="section-title mt-4">Svi događaji</h2>
            <div class="row grid-gap">
                <?php if (empty($events)): ?>
                    <div class="col-12 text-white">Trenutno nema događaja.</div>
                <?php endif; ?>

                <?php foreach ($events as $event): ?>
                    <?php
                        $slika = !empty($event['slika']) ? $event['slika'] : 'img1.jpg';
                        $img   = 'img/events/' . htmlspecialchars($slika);

                        $eventTs   = strtotime($event['datum_vreme']);
                        $isPending = ($event['status'] === 'na cekanju');
                        $isPast    = (!$isPending && $eventTs <= $nowTs);

                        if ($isPending) {
                            $statusBadge = 'badge-pending';
                            $statusTxt   = 'Na čekanju';
                        } elseif ($isPast) {
                            $statusBadge = 'badge-ended';
                            $statusTxt   = $pastLabel;
                        } else {
                            $statusBadge = 'badge-approved';
                            $statusTxt   = 'Odobren';
                        }
                    ?>
                    <div class="col-12 col-sm-6 col-lg-4">
                        <div class="event-card <?= $isPending ? 'is-pending' : ($isPast ? 'is-past' : '') ?>">
                            <img src="<?= $img ?>" class="event-img" alt="Event">
                            <div class="event-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="event-title mb-0"><?= htmlspecialchars($event['naslov']) ?></h6>
                                    <span class="badge-soft <?= $statusBadge ?>"><?= $statusTxt ?></span>
                                </div>
                                <?php if(!empty($event['opis'])): ?>
                                    <div class="event-desc"><?= htmlspecialchars($event['opis']) ?></div>
                                <?php endif; ?>
                                <div class="event-meta">
                                    <small><i class="bi bi-calendar-event"></i>
                                        <?= date('d.m.Y. H:i', strtotime($event['datum_vreme'])) ?>
                                    </small>
                                </div>
                                <div class="event-actions">
                                    <?php if ($isPending): ?>
                                        <a class="btn btn-view btn-sm disabled" aria-disabled="true" tabindex="-1" title="Događaj je na čekanju">
                                            <i class="bi bi-eye"></i> Pregledaj
                                        </a>
                                    <?php else: ?>
                                        <a href="event_details.php?id=<?= (int)$event['id'] ?>" class="btn btn-view btn-sm">
                                            <i class="bi bi-eye"></i> Pregledaj
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include 'footer.php'; ?>
</body>
</html>
