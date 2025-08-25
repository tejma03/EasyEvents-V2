<?php
session_start();
require_once 'db.php';

$token = $_GET['t'] ?? '';
if ($token === '') { http_response_code(400); die('Nevalidan link.'); }

$q = $pdo->prepare("
  SELECT d.id AS event_id, d.naslov, d.datum_vreme
  FROM zvanice z
  JOIN dogadjaji d ON d.id = z.dogadjaj_id
  WHERE z.rsvp_token = ?
  LIMIT 1
");
$q->execute([$token]);
$row = $q->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); die('Link je istekao ili ne postoji.'); }

$eventId = (int)$row['event_id'];
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Hvala na odgovoru</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root{ --bg:#000; --card:#0b0b0b; --line:#222; --txt:#fff; --muted:#bbb; }
    body{ background:#000; color:var(--txt); }
    .wrap{ min-height:100vh; display:grid; place-items:center; padding:24px 12px; }
    .card-ee{ background:var(--card); border:1px solid var(--line); border-radius:18px; max-width:720px; width:100%;
              box-shadow:0 16px 40px rgba(0,0,0,.65); overflow:hidden; }
    .head{ padding:18px; border-bottom:1px solid var(--line); background:#0f0f0f; }
    .body{ padding:22px; }
    .lead{ color:#e8e8e8; }
    .btn-primary{ background:#0d6efd; border-color:#0d6efd; font-weight:700; border-radius:12px; }
    .btn-outline{ border-radius:12px; border:1px solid #333; color:#ddd; }
    .btn-outline:hover{ background:#151515; color:#fff; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="card-ee">
    <div class="head">
      <h3 class="h5 m-0">Hvala vam na odgovoru!</h3>
    </div>
    <div class="body text-center">
      <p class="lead mb-2">Vaš odgovor je sačuvan.</p>
      <p class="mb-4">Nadamo se dobrom provodu na događaju <strong>“<?= htmlspecialchars($row['naslov']) ?>”</strong>
        (<?= date('d.m.Y. H:i', strtotime($row['datum_vreme'])) ?>).</p>

      <div class="d-flex justify-content-center gap-2">
        <a class="btn btn-primary" href="rsvp.php?t=<?= urlencode($token) ?>">
          <i class="bi bi-pencil-square me-1"></i> Izmeni odgovor
        </a>
        <a class="btn btn-outline" href="event_details.php?id=<?= (int)$eventId ?>">
          <i class="bi bi-eye me-1"></i> Detalji događaja
        </a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
