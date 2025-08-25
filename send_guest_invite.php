<?php
session_start();
require_once 'db.php';
require_once 'mailer.php';

if (!isset($_SESSION['korisnik_id']) || ($_SESSION['uloga'] ?? '') === 'gost') {
  header('Location: login.php'); exit;
}

$korisnik_id = (int)$_SESSION['korisnik_id'];
$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$guest_id = isset($_GET['guest_id']) ? (int)$_GET['guest_id'] : 0;
$resend   = isset($_GET['resend']) ? (int)$_GET['resend'] : 0;

if ($event_id <= 0 || $guest_id <= 0) {
  header('Location: invites.php?event_id='.(int)$event_id.'&err=bad_params'); exit;
}

function ensureGuestToken(PDO $pdo, int $guestId): string {
    $q = $pdo->prepare("SELECT rsvp_token FROM zvanice WHERE id = ?");
    $q->execute([$guestId]);
    $tok = (string)$q->fetchColumn();

    if ($tok && strlen($tok) >= 16) return $tok;

    $tok = bin2hex(random_bytes(16));
    $u = $pdo->prepare("UPDATE zvanice SET rsvp_token = ? WHERE id = ?");
    $u->execute([$tok, $guestId]);
    return $tok;
}

$evq = $pdo->prepare("SELECT id, korisnik_id, naslov, opis, datum_vreme, slika, status, pozivnice_poslate_at
                      FROM dogadjaji WHERE id = ?");
$evq->execute([$event_id]);
$ev = $evq->fetch(PDO::FETCH_ASSOC);
if (!$ev || (int)$ev['korisnik_id'] !== $korisnik_id) {
  header('Location: invites.php?event_id='.(int)$event_id.'&err=no_access'); exit;
}

$status = strtolower(trim((string)($ev['status'] ?? 'na cekanju')));
if ($status !== 'odobren') {
  $flag = ($status === 'odbijen') ? 'rejected' : 'pending';
  header('Location: invites.php?event_id='.(int)$event_id.'&err='.$flag); exit;
}

if (strtotime($ev['datum_vreme']) < time()) {
  header('Location: invites.php?event_id='.(int)$event_id.'&err=past'); exit;
}

$gz = $pdo->prepare("SELECT id, ime, email, rsvp_token, invite_sent_at, invite_count
                     FROM zvanice WHERE id = ? AND dogadjaj_id = ?");
$gz->execute([$guest_id, $event_id]);
$g = $gz->fetch(PDO::FETCH_ASSOC);
if (!$g) {
  header('Location: invites.php?event_id='.(int)$event_id.'&err=guest_not_found'); exit;
}

$email = trim((string)$g['email']);
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  header('Location: invites.php?event_id='.(int)$event_id.'&err=bad_email'); exit;
}

$token = $g['rsvp_token'] ?: ensureGuestToken($pdo, (int)$g['id']);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base   = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');

$eventLink = $scheme . '://' . $host . $base . '/event_details.php?id=' . urlencode((string)$event_id);
$rsvpLink  = $scheme . '://' . $host . $base . '/rsvp.php?t=' . urlencode($token);

$dateHuman   = date('d.m.Y. H:i', strtotime($ev['datum_vreme']));
$subjectBase = 'Pozivnica: ' . ($ev['naslov'] ?? 'Događaj');
$subject     = $subjectBase;
if ($resend) {
  $n = max(1, (int)$g['invite_count'] + 1);
  $subject = $subjectBase . " (ponovno slanje #{$n})";
}

$guestName = trim((string)($g['ime'] ?? ''));
$htmlBody = '
  <div style="font-family:Segoe UI,Arial,sans-serif; font-size:15px; color:#111;">
    <p>Pozdrav'.($guestName ? ', <strong>'.htmlspecialchars($guestName, ENT_QUOTES, 'UTF-8').'</strong>' : '').',</p>

    <p>Pozvani ste na događaj: <strong>'.htmlspecialchars($ev['naslov'] ?? '', ENT_QUOTES, 'UTF-8').'</strong>.</p>'.
    (!empty($ev['opis']) ? '<p>Opis: '.nl2br(htmlspecialchars($ev['opis'], ENT_QUOTES, 'UTF-8')).'</p>' : '').
   '<p><strong>Termin:</strong> '.htmlspecialchars($dateHuman, ENT_QUOTES, 'UTF-8').'</p>

    <p style="margin:22px 0 12px 0;">Molimo <strong>potvrdite prisustvo i rezervišite poklon</strong> preko sledećeg linka:</p>

    <p>
      <a href="'.htmlspecialchars($rsvpLink, ENT_QUOTES, 'UTF-8').'" 
         style="display:inline-block;padding:10px 16px;background:#0d6efd;color:#fff;text-decoration:none;border-radius:8px;">
         Otvori RSVP stranicu
      </a>
    </p>

    <hr style="border:none;border-top:1px solid #eee; margin:18px 0;">

    <p>Detalje o događaju možete videti i ovde:
      <a href="'.htmlspecialchars($eventLink, ENT_QUOTES, 'UTF-8').'">stranica događaja</a>.
    </p>

    <p>Vidimo se!</p>
    <p style="color:#555">EasyEvent</p>
  </div>
';

$res = sendMailWithRetry($email, $guestName, $subject, $htmlBody, 2, 2);
$ok  = (bool)($res['ok'] ?? false);
$errMsg = !empty($res['error']) ? (string)$res['error'] : '';

try {
  $pdo->beginTransaction();

  if ($ok) {
    $upd = $pdo->prepare("
      UPDATE zvanice
         SET invite_sent_at = NOW(),
             invite_count = invite_count + 1,
             last_invite_status = 'ok',
             last_invite_error = NULL
       WHERE id = ? AND dogadjaj_id = ?
    ");
    $upd->execute([$guest_id, $event_id]);

    if (empty($ev['pozivnice_poslate_at'])) {
      $upEv = $pdo->prepare("UPDATE dogadjaji SET pozivnice_poslate_at = NOW(), azuriran = NOW() WHERE id = ? AND korisnik_id = ?");
      $upEv->execute([$event_id, $korisnik_id]);
    }
  } else {
    $upd = $pdo->prepare("
      UPDATE zvanice
         SET invite_count = invite_count + 1,
             last_invite_status = 'fail',
             last_invite_error = ?
       WHERE id = ? AND dogadjaj_id = ?
    ");
    $upd->execute([$errMsg ?: 'Sending failed', $guest_id, $event_id]);
  }

  $pdo->commit();
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  $errMsg = $errMsg ?: 'DB error';
  header('Location: invites.php?event_id='.(int)$event_id.'&sent=fail&gid='.(int)$guest_id.'&err_msg='.urlencode($errMsg)); exit;
}

$q = [
  'event_id' => (int)$event_id,
  'gid'      => (int)$guest_id,
  'sent'     => $ok ? 'ok' : 'fail'
];
if (!$ok && $errMsg) $q['err_msg'] = $errMsg;

header('Location: invites.php?'.http_build_query($q));
exit;
