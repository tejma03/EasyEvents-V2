<?php
session_start();
require_once 'db.php';
require_once 'mailer.php';

if (!isset($_SESSION['korisnik_id']) || ($_SESSION['uloga'] ?? '') === 'gost') {
    header('Location: login.php');
    exit;
}

$korisnik_id = (int)$_SESSION['korisnik_id'];
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($event_id <= 0) {
    header('Location: my_events.php?err=bad_id');
    exit;
}

try {
    $s = $pdo->prepare("
        SELECT id, korisnik_id, naslov, opis, datum_vreme, slika, status, pozivnice_poslate_at
        FROM dogadjaji
        WHERE id = ?
    ");
    $s->execute([$event_id]);
    $ev = $s->fetch(PDO::FETCH_ASSOC);

    if (!$ev || (int)$ev['korisnik_id'] !== $korisnik_id) {
        header('Location: my_events.php?err=no_access');
        exit;
    }

    $status = strtolower(trim((string)($ev['status'] ?? 'na cekanju')));
    if ($status !== 'odobren') {
        $flag = ($status === 'odbijen') ? 'rejected' : 'pending';
        header('Location: my_events.php?invites=' . $flag . '&id=' . $event_id);
        exit;
    }

    if (!empty($ev['pozivnice_poslate_at'])) {
        header('Location: my_events.php?invites=already&id=' . $event_id);
        exit;
    }

    $gz = $pdo->prepare("
        SELECT DISTINCT TRIM(LOWER(email)) AS email
        FROM zvanice
        WHERE dogadjaj_id = ?
          AND email IS NOT NULL
          AND email <> ''
    ");
    $gz->execute([$event_id]);

    $validCount = 0;
    $tmpEmails  = [];
    while ($row = $gz->fetch(PDO::FETCH_ASSOC)) {
        $to = trim((string)$row['email']);
        if ($to !== '' && filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $tmpEmails[] = $to;
            $validCount++;
        }
    }

    if ($validCount === 0) {
        header('Location: my_events.php?invites=none&id=' . $event_id);
        exit;
    }

    $reserve = $pdo->prepare("
        UPDATE dogadjaji
           SET pozivnice_poslate_at = NOW(), azuriran = NOW()
         WHERE id = ? AND korisnik_id = ?
           AND (pozivnice_poslate_at IS NULL OR pozivnice_poslate_at = '0000-00-00 00:00:00')
    ");
    $reserve->execute([$event_id, $korisnik_id]);

    if ($reserve->rowCount() === 0) {
        header('Location: my_events.php?invites=already&id=' . $event_id);
        exit;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base   = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
    $eventLink = $scheme . '://' . $host . $base . '/event_details.php?id=' . urlencode((string)$event_id);

    $dateHuman = date('d.m.Y. H:i', strtotime($ev['datum_vreme']));
    $subject   = 'Pozivnica: ' . ($ev['naslov'] ?? 'Događaj');

    $htmlBody = '
        <p>Pozdrav,</p>
        <p>Pozvani ste na događaj: <strong>' . htmlspecialchars($ev['naslov'] ?? '', ENT_QUOTES, 'UTF-8') . '</strong></p>'
        . (!empty($ev['opis']) ? '<p>Opis: ' . nl2br(htmlspecialchars($ev['opis'], ENT_QUOTES, 'UTF-8')) . '</p>' : '') .
        '<p><strong>Datum i vreme:</strong> ' . htmlspecialchars($dateHuman, ENT_QUOTES, 'UTF-8') . '</p>
        <p>Detalje i više informacija pogledajte ovde:</p>
        <p><a href="' . htmlspecialchars($eventLink, ENT_QUOTES, 'UTF-8') . '">Otvori stranicu događaja</a></p>
        <p>Vidimo se!</p>
    ';

    $sentOk = 0;
    $sentFail = 0;
    $seen = [];

    foreach ($tmpEmails as $to) {
        if (isset($seen[$to])) continue;
        $seen[$to] = true;

        $res = sendMail($to, '', $subject, $htmlBody);
        $ok = is_array($res) ? ($res['ok'] ?? false) : (bool)$res;
        if ($ok) $sentOk++; else $sentFail++;
    }

    if (($sentOk + $sentFail) === 0) {
        header('Location: my_events.php?invites=none&id=' . $event_id);
        exit;
    }

    $qs = http_build_query([
        'invites' => 'ok',
        'id'      => $event_id,
        'ok'      => $sentOk,
        'fail'    => $sentFail
    ]);
    header('Location: my_events.php?' . $qs);
    exit;

} catch (Throwable $e) {
    header('Location: my_events.php?invites=err&id=' . $event_id);
    exit;
}
