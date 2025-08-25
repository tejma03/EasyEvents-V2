<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id']) || $_SESSION['uloga'] === 'gost') {
    header("Location: login.php");
    exit;
}

$korisnik_id = $_SESSION['korisnik_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$event_id = intval($_GET['id']);

$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE id = ? AND korisnik_id = ?");
$stmt->execute([$event_id, $korisnik_id]);
$event = $stmt->fetch();

if (!$event) {
    header("Location: index.php");
    exit;
}

$pdo->prepare("DELETE FROM zvanice WHERE dogadjaj_id = ?")->execute([$event_id]);
$pdo->prepare("DELETE FROM lista_zelja WHERE dogadjaj_id = ?")->execute([$event_id]);

$pdo->prepare("DELETE FROM dogadjaji WHERE id = ?")->execute([$event_id]);

header("Location: index.php");
exit;
?>
