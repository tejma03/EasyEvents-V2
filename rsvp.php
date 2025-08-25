<?php
session_start();
require_once 'db.php';

$token = $_GET['t'] ?? '';
if ($token === '') { http_response_code(400); die('Nevalidan link.'); }

$gq = $pdo->prepare("
  SELECT z.id AS guest_id, z.dogadjaj_id, z.ime, z.email, z.status AS guest_status,
         z.rsvp_token, d.naslov, d.opis, d.datum_vreme, d.slika, d.status AS event_status
  FROM zvanice z
  JOIN dogadjaji d ON d.id = z.dogadjaj_id
  WHERE z.rsvp_token = ?
  LIMIT 1
");
$gq->execute([$token]);
$ctx = $gq->fetch(PDO::FETCH_ASSOC);
if (!$ctx) { http_response_code(404); die('Link je istekao ili ne postoji.'); }

$eventId    = (int)$ctx['dogadjaj_id'];
$guestId    = (int)$ctx['guest_id'];

$gifts = $pdo->prepare("
  SELECT id, naziv_poklona, link, reserved_by_guest_id, reserved_at
  FROM lista_zelja
  WHERE dogadjaj_id = ?
  ORDER BY id ASC
");
$gifts->execute([$eventId]);
$giftRows = $gifts->fetchAll(PDO::FETCH_ASSOC);
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rsvp = $_POST['rsvp'] ?? '';
    $map = ['yes'=>'dolazim', 'no'=>'ne dolazim', 'maybe'=>'možda dolazim'];
    $newStatus = $map[$rsvp] ?? null;

    if ($newStatus === 'ne dolazim') {
        $giftId = null;
    } else {
        $giftId = isset($_POST['gift_id']) && $_POST['gift_id'] !== '' ? (int)$_POST['gift_id'] : null;
    }

    if (!$newStatus) {
        $err = 'Morate izabrati status prisustva.';
    } else {
        try {
            $pdo->beginTransaction();

            $up = $pdo->prepare("UPDATE zvanice SET status=?, rsvp_at=NOW() WHERE id=? AND rsvp_token=?");
            $up->execute([$newStatus, $guestId, $token]);

            $prevQ = $pdo->prepare("SELECT id FROM lista_zelja WHERE dogadjaj_id=? AND reserved_by_guest_id=? LIMIT 1");
            $prevQ->execute([$eventId, $guestId]);
            $prev = $prevQ->fetch(PDO::FETCH_ASSOC);
            $prevId = $prev ? (int)$prev['id'] : 0;

            if ($prevId && ($giftId === null || $giftId !== $prevId)) {
                $rel = $pdo->prepare("
                    UPDATE lista_zelja
                       SET reserved_by_guest_id = NULL,
                           reserved_at = NULL
                     WHERE id=? AND dogadjaj_id=? AND reserved_by_guest_id=?
                ");
                $rel->execute([$prevId, $eventId, $guestId]);
            }

            if ($giftId !== null) {
                $lock = $pdo->prepare("SELECT id, reserved_by_guest_id FROM lista_zelja WHERE id=? AND dogadjaj_id=? FOR UPDATE");
                $lock->execute([$giftId, $eventId]);
                $row = $lock->fetch(PDO::FETCH_ASSOC);

                if ($row && (empty($row['reserved_by_guest_id']) || (int)$row['reserved_by_guest_id'] === $guestId)) {
                    $rs = $pdo->prepare("
                        UPDATE lista_zelja
                           SET reserved_by_guest_id = ?,
                               reserved_at = NOW()
                         WHERE id=? AND dogadjaj_id=?
                    ");
                    $rs->execute([$guestId, $giftId, $eventId]);
                } else {
                    $err = 'Izabrani poklon je upravo rezervisan. Molimo izaberite drugi.';
                }
            }

            $pdo->commit();

            if (!$err) {
                header('Location: rsvp_thanks.php?t=' . urlencode($token));
                exit;
            }

            $gq->execute([$token]); $ctx = $gq->fetch(PDO::FETCH_ASSOC);
            $gifts->execute([$eventId]); $giftRows = $gifts->fetchAll(PDO::FETCH_ASSOC);

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = 'Došlo je do greške. Pokušajte ponovo.';
        }
    }
}

function isGiftTakenByOther(array $g, int $guestId): bool {
    return !empty($g['reserved_by_guest_id']) && (int)$g['reserved_by_guest_id'] !== $guestId;
}
function isGiftMine(array $g, int $guestId): bool {
    return !empty($g['reserved_by_guest_id']) && (int)$g['reserved_by_guest_id'] === $guestId;
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>RSVP – <?= htmlspecialchars($ctx['naslov']) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root{ --bg:#000; --card:#0b0b0b; --line:#222; --txt:#fff; --muted:#bbb; --accent:#00d9ff; }
    body{ background:#000; color:var(--txt); }
    .wrap{ min-height:100vh; display:grid; place-items:center; padding:24px 12px; }
    .card-ee{ background:var(--card); border:1px solid var(--line); border-radius:16px; box-shadow:0 12px 30px rgba(0,0,0,.6);
              color:#fff; max-width:980px; width:100%; overflow:hidden; }
    .card-ee .head{ border-bottom:1px solid var(--line); padding:14px 18px; background:#0e0e0e; }
    .card-ee .body{ padding:18px; }
    .badge-soft{ background:#111; border:1px solid #333; color:#fff; border-radius:999px; padding:.3rem .6rem; font-weight:700; }
    .pill{ border-radius:999px; padding:4px 10px; font-size:12px; border:1px solid #333; background:#111; color:#fff; }
    .gift{ display:flex; justify-content:space-between; align-items:center; gap:12px; padding:10px 12px; border:1px solid var(--line);
           border-radius:12px; background:#111; }
    .gift + .gift{ margin-top:8px; }
    .gift a{ color:#9ddcff; text-decoration:none; font-size:12px; }
    .btn-primary{ background:#0d6efd; border-color:#0d6efd; font-weight:700; border-radius:12px; }
    .dim{ opacity:.6; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="card-ee">
    <div class="head">
      <h3 class="h5 m-0">RSVP – “<?= htmlspecialchars($ctx['naslov']) ?>”</h3>
    </div>
    <div class="body">
      <?php if ($err): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div><?php endif; ?>
      <?php if ($msg): ?><div class="alert alert-success py-2"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

      <div class="mb-3 d-flex flex-wrap align-items-center gap-2">
        <span class="badge-soft"><i class="bi bi-person"></i> <?= htmlspecialchars($ctx['ime'] ?: $ctx['email']) ?></span>
        <span class="badge-soft"><i class="bi bi-calendar-event"></i> <?= date('d.m.Y. H:i', strtotime($ctx['datum_vreme'])) ?></span>
      </div>

      <?php $cur = $ctx['guest_status'] ?? ''; $initialNo = ($cur === 'ne dolazim'); ?>

      <form method="post" class="mb-3" id="rsvpForm">
        <div class="mb-3">
          <label class="form-label">Potvrdite prisustvo:</label>
          <div class="d-flex gap-3 flex-wrap">
            <label class="pill">
              <input id="rsvpYes" class="form-check-input me-1" type="radio" name="rsvp" value="yes"   <?= $cur==='dolazim' ? 'checked' : '' ?>> Dolazim
            </label>
            <label class="pill">
              <input id="rsvpNo" class="form-check-input me-1" type="radio" name="rsvp" value="no"    <?= $cur==='ne dolazim' ? 'checked' : '' ?>> Ne dolazim
            </label>
            <label class="pill">
              <input id="rsvpMaybe" class="form-check-input me-1" type="radio" name="rsvp" value="maybe" <?= $cur==='možda dolazim' ? 'checked' : '' ?>> Možda dolazim
            </label>
          </div>
        </div>

        <div class="mb-2" id="giftSection">
          <label class="form-label">Izaberite poklon (opciono):</label>
          <div class="d-flex flex-column">
            <?php
              $mineId = 0;
              foreach ($giftRows as $g) { if (isGiftMine($g, $guestId)) { $mineId = (int)$g['id']; break; } }
              $noneChecked = $initialNo || !$mineId;
            ?>
            <label class="gift <?= $initialNo ? 'dim' : '' ?>">
              <div>
                <input id="giftNone" type="radio" name="gift_id" value="" <?= $noneChecked ? 'checked' : '' ?> <?= $initialNo ? 'disabled' : '' ?>>
                <span class="ms-2">Bez poklona</span>
              </div>
              <div class="pill">—</div>
            </label>

            <?php foreach ($giftRows as $g): ?>
              <?php
                $mine   = isGiftMine($g, $guestId);
                $taken  = isGiftTakenByOther($g, $guestId);
                $isDisabled = $taken || $initialNo;
              ?>
              <label class="gift <?= ($taken || $initialNo) ? 'dim' : '' ?>">
                <div class="d-flex align-items-center">
                  <input
                    type="radio"
                    name="gift_id"
                    value="<?= (int)$g['id'] ?>"
                    <?= $mine ? 'checked' : '' ?>
                    <?= $isDisabled ? 'disabled' : '' ?>
                    <?= $taken ? 'data-taken="1"' : '' ?>
                  >
                  <div class="ms-2">
                    <div class="fw-semibold"><?= htmlspecialchars($g['naziv_poklona']) ?></div>
                    <?php if (!empty($g['link'])): ?>
                      <a href="<?= htmlspecialchars($g['link']) ?>" target="_blank">link</a>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="pill">
                  <?= $mine ? 'Rezervisano (vaš izbor)' : ($taken ? 'Nedostupno' : 'Dostupno') ?>
                </div>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="mt-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary">Sačuvaj odgovor</button>
        </div>
      </form>

      <div class="text-muted">Link ostaje aktivan – uvek možete ponovo otvoriti i izmeniti izbor.</div>
    </div>
  </div>
</div>

<script>
(function(){
  const rsvpNo    = document.getElementById('rsvpNo');
  const rsvpYes   = document.getElementById('rsvpYes');
  const rsvpMaybe = document.getElementById('rsvpMaybe');
  const giftNone  = document.getElementById('giftNone');

  function toggleGifts(disable){
    const labels = document.querySelectorAll('#giftSection label.gift');
    const radios = document.querySelectorAll('#giftSection input[type="radio"][name="gift_id"]');

    if (disable) {
      if (giftNone) giftNone.checked = true;
      radios.forEach(inp => { inp.disabled = true; });
      labels.forEach(l => l.classList.add('dim'));
    } else {
      radios.forEach(inp => {
        inp.disabled = (inp.dataset.taken === '1') ? true : false;
      });
      labels.forEach(l => {
        const r = l.querySelector('input[type="radio"]');
        if (r && r.dataset.taken === '1') l.classList.add('dim');
        else l.classList.remove('dim');
      });
      if (giftNone) giftNone.disabled = false;
    }
  }

  const initialNo = <?= ($ctx['guest_status'] ?? '') === 'ne dolazim' ? 'true' : 'false' ?>;
  toggleGifts(initialNo);

  [rsvpNo, rsvpYes, rsvpMaybe].forEach(el => {
    if (!el) return;
    el.addEventListener('change', () => toggleGifts(rsvpNo.checked));
  });
})();
</script>
</body>
</html>
