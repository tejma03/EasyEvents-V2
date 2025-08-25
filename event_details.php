<?php
session_start();
require_once 'db.php';

$event_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($event_id === 0) { echo "Nevalidan ID događaja."; exit; }

$uloga = $_SESSION['uloga'] ?? 'gost';
$korisnik_id = $_SESSION['korisnik_id'] ?? null;

$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$event) { echo "Događaj nije pronađen."; exit; }

$wishStmt = $pdo->prepare("
  SELECT id, naziv_poklona, link, reserved_by_guest_id, reserved_at, status
  FROM lista_zelja
  WHERE dogadjaj_id = ?
  ORDER BY id DESC
");
$wishStmt->execute([$event_id]);
$listaZelja = $wishStmt->fetchAll(PDO::FETCH_ASSOC);

$zvaniceStmt = $pdo->prepare("SELECT * FROM zvanice WHERE dogadjaj_id = ? ORDER BY id DESC");
$zvaniceStmt->execute([$event_id]);
$zvanice = $zvaniceStmt->fetchAll(PDO::FETCH_ASSOC);

$coverFile = htmlspecialchars($event['slika'] ?? 'image1.jpg', ENT_QUOTES, 'UTF-8');
$coverPath = "img/events/" . $coverFile;

$statusRaw = strtolower((string)($event['status'] ?? ''));
$hasStatus = $statusRaw !== '';
$isApproved = in_array($statusRaw, ['odobren','approved','1'], true);
$isPast     = strtotime($event['datum_vreme']) < time();

$badgeText  = $isPast ? 'Završeno' : ($isApproved ? 'Odobren' : ($hasStatus ? 'Na čekanju' : ''));
$badgeClass = $isPast ? 'chip-past' : ($isApproved ? 'chip-ok' : 'chip-warn');

$guestCount = count($zvanice);
$giftCount  = count($listaZelja);
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Detalji događaja</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root{
      --bg:#0b0b0f; --bg2:#11131a; --line:#24262a; --txt:#e7e9ee; --muted:#aab1bd;
      --card:#141821; --card2:#121621; --accent:#00d9ff;
      --ok:#2fb344; --warn:#f59f00; --bad:#dc3545;
    }
    body{
      background: url('pozadinaa.png') no-repeat center center fixed,
                  radial-gradient(1000px 600px at 0% 0%, rgba(0,217,255,.08), transparent 60%),
                  radial-gradient(900px 600px at 100% 100%, rgba(13,110,253,.08), transparent 60%),
                  var(--bg);
      background-size: cover, auto, auto, auto;
      color: var(--txt); font-family: 'Segoe UI', system-ui, -apple-system, Roboto, sans-serif;
    }
    .hero{ position:relative; border:1px solid var(--line); border-radius:18px; overflow:hidden;
           box-shadow:0 12px 36px rgba(0,0,0,.5); margin-top:20px;
           background:linear-gradient(180deg, rgba(8,10,14,.65) 0%, rgba(8,10,14,.90) 70%), center/cover url('<?= $coverPath ?>'); }
    .hero-inner{ padding: 28px 22px 18px; }
    .hero-top{ display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
    .breadcrumbs a{ color:#cfe8ff; text-decoration:none; } .breadcrumbs a:hover{ text-decoration:underline; }
    .hero-title{ margin:8px 0 6px; font-weight:800; font-size:clamp(22px,3.2vw,30px); color:#fff; }
    .meta-row{ display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    .chip{ display:inline-flex; align-items:center; gap:.45rem; padding:.45rem .7rem; border-radius:999px; font-size:.85rem; font-weight:700;
           background:rgba(255,255,255,.06); border:1px solid var(--line); color:#eaf0ff; backdrop-filter: blur(2px); }
    .chip-ok{ background:rgba(47,179,68,.15); border-color:rgba(47,179,68,.35); color:#b6f3c4; }
    .chip-warn{ background:rgba(245,159,0,.15); border-color:rgba(245,159,0,.35); color:#ffe7a8; }
    .chip-past{ background:rgba(220,53,69,.15); border-color:rgba(220,53,69,.35); color:#ffc0c6; }
    .hero-bottom{ display:flex; gap:18px; align-items:flex-start; margin-top:14px; flex-wrap:wrap; }
    .cover{ width:360px; max-width:100%; border-radius:14px; border:1px solid var(--line); box-shadow:0 10px 24px rgba(0,0,0,.4); object-fit:cover; aspect-ratio:4/3; }
    .descr{ color:#dfe3ec; line-height:1.55; }

    .section{ background:linear-gradient(180deg, var(--card), var(--card2)); border:1px solid var(--line);
              border-radius:16px; padding:14px; margin-top:16px; box-shadow:0 10px 28px rgba(0,0,0,.35); }
    .section h5{ margin:2px 0 12px; font-weight:800; font-size:18px; color:#fff; display:flex; align-items:center; gap:8px; }

    .item{ display:flex; align-items:center; justify-content:space-between; gap:12px; padding:12px 14px; margin-bottom:10px;
           border-radius:12px; background:#131824; border:1px solid #21293a; }
    .item.disabled{ opacity:.55; }
    .item-title{ color:#fff; font-weight:700; }
    .pill{ border-radius:999px; padding:4px 10px; font-size:12px; border:1px solid var(--line); background:#111522; color:#dbe7ff; }
    .pill-ok{ background:rgba(47,179,68,.12); border-color:rgba(47,179,68,.35); color:#bdf0cd; }
    .pill-bad{ background:rgba(220,53,69,.12); border-color:rgba(220,53,69,.35); color:#ffc0c6; }

    .avatar{ width:40px; height:40px; border-radius:50%; background:#0f1422; display:flex; align-items:center; justify-content:center;
             font-weight:800; color:#e8eeff; border:1px solid #243049; }
    .guest-mail{ color:#a9b6cc; font-size:12px; }

    .btn-back{ background:#0f1422; border:1px solid var(--line); color:#e5efff; font-weight:700; border-radius:12px; }
    .btn-back:hover{ border-color:#2b3650; color:#fff; }

    .text-empty{ color:#9aa6bd; font-style:italic; }
  </style>
</head>
<body>
  <div class="container py-3">

    <div class="hero">
      <div class="hero-inner">
        <div class="hero-top">
          <div class="breadcrumbs">
            <a href="index.php"><i class="bi bi-house"></i> Početna</a>
            <span class="mx-1">/</span><span>Detalji događaja</span>
          </div>
          <button type="button" class="btn btn-secondary" onclick="history.back()">Nazad</button>
        </div>

        <h1 class="hero-title"><?= htmlspecialchars($event['naslov']) ?></h1>

        <div class="meta-row">
          <span class="chip"><i class="bi bi-calendar-event"></i><?= date('d.m.Y. H:i', strtotime($event['datum_vreme'])) ?></span>
          <span class="chip"><i class="bi bi-people"></i><?= $guestCount ?> zvanica</span>
          <span class="chip"><i class="bi bi-gift"></i><?= $giftCount ?> poklona</span>
          <?php if ($badgeText): ?>
            <span class="chip <?= $badgeClass ?>"><i class="bi <?= $isPast ? 'bi-flag-fill' : ($isApproved ? 'bi-check-circle-fill' : 'bi-hourglass-split') ?>"></i><?= $badgeText ?></span>
          <?php endif; ?>
        </div>

        <div class="hero-bottom">
          <img src="<?= $coverPath ?>" alt="Slika događaja" class="cover">
          <div class="flex-grow-1">
            <?php if (!empty($event['opis'])): ?>
              <p class="descr mb-0"><?= nl2br(htmlspecialchars($event['opis'])) ?></p>
            <?php else: ?>
              <p class="descr text-empty mb-0">Nema unetog opisa.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <div class="section">
      <h5><i class="bi bi-gift"></i> Lista želja</h5>
      <?php if ($giftCount > 0): ?>
        <?php foreach ($listaZelja as $poklon): ?>
          <?php
            $isTaken  = !empty($poklon['reserved_by_guest_id']);
            $pillClass = $isTaken ? 'pill-bad' : 'pill-ok';
            $pillText  = $isTaken ? 'Nedostupno' : 'Dostupno';
          ?>
          <div class="item <?= $isTaken ? 'disabled' : '' ?>">
            <div class="d-flex flex-column">
              <div class="item-title">
                <i class="bi bi-gift-fill me-1"></i><?= htmlspecialchars($poklon['naziv_poklona']) ?>
              </div>
              <?php if (!empty($poklon['link'])): ?>
                <div class="mt-1">
                  <a href="<?= htmlspecialchars($poklon['link']) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                    Otvori link <i class="bi bi-box-arrow-up-right"></i>
                  </a>
                </div>
              <?php endif; ?>
            </div>
            <span class="pill <?= $pillClass ?>"><?= $pillText ?></span>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="text-empty">Nema unetih poklona.</div>
      <?php endif; ?>
    </div>

    <div class="section">
      <h5><i class="bi bi-people"></i> Zvanice</h5>
      <?php if ($guestCount > 0): ?>
        <?php foreach ($zvanice as $z): ?>
          <?php
            $ime  = trim((string)($z['ime'] ?? ''));
            $inicSrc = $ime !== '' ? $ime : (string)($z['email'] ?? '?');
            $inic = mb_strtoupper(mb_substr($inicSrc, 0, 1, 'UTF-8'), 'UTF-8');
            $status = $z['status'] ?? '';
          ?>
          <div class="item">
            <div class="d-flex align-items-center gap-3">
              <div class="avatar"><?= htmlspecialchars($inic) ?></div>
              <div>
                <div class="item-title"><?= htmlspecialchars($ime !== '' ? $ime : 'Gost') ?></div>
                <div class="guest-mail"><?= htmlspecialchars($z['email'] ?? '') ?></div>
              </div>
            </div>
            <span class="pill"><?= $status !== '' ? ('Status: ' . htmlspecialchars($status)) : 'Status: n/a' ?></span>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="text-empty">Nema unetih zvanica.</div>
      <?php endif; ?>
    </div>

    <div class="d-grid my-3">
      <a href="index.php" class="btn btn-back"><i class="bi bi-house"></i> Nazad na početnu</a>
    </div>
  </div>

  <?php include 'footer.php'; ?>
</body>
</html>
