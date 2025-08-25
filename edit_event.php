<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id']) || $_SESSION['uloga'] === 'gost') {
    header('Location: login.php');
    exit;
}

$korisnik_id = (int)$_SESSION['korisnik_id'];

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$event_id = (int)$_GET['id'];
$error = '';
$success = '';

$stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE id = ? AND korisnik_id = ?");
$stmt->execute([$event_id, $korisnik_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    die("Događaj nije pronađen ili nemate dozvolu za izmenu.");
}

if (isset($_GET['delete_guest'])) {
    $guestId = (int)$_GET['delete_guest'];
    $del = $pdo->prepare("DELETE FROM zvanice WHERE id = ? AND dogadjaj_id = ?");
    $del->execute([$guestId, $event_id]);
    header("Location: edit_event.php?id={$event_id}&msg=guest_deleted");
    exit;
}
if (isset($_GET['delete_gift'])) {
    $giftId = (int)$_GET['delete_gift'];
    $del = $pdo->prepare("DELETE FROM lista_zelja WHERE id = ? AND dogadjaj_id = ?");
    $del->execute([$giftId, $event_id]);
    header("Location: edit_event.php?id={$event_id}&msg=gift_deleted");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $naslov = trim($_POST['naslov'] ?? '');
    $opis   = trim($_POST['opis'] ?? '');
    $datum  = $_POST['datum'] ?? '';
    $slika  = $_POST['slika'] ?? 'img1.jpg';

    if ($naslov === '' || $datum === '') {
        $error = "Naslov i datum su obavezni.";
    } else {
        $up = $pdo->prepare("UPDATE dogadjaji 
                             SET naslov=?, opis=?, datum_vreme=?, slika=?, azuriran=NOW()
                             WHERE id=? AND korisnik_id=?");
        $up->execute([$naslov, $opis, $datum, $slika, $event_id, $korisnik_id]);

        if (!empty($_POST['zvanice']) && is_array($_POST['zvanice'])) {
            foreach ($_POST['zvanice'] as $z) {
                if (!isset($z['id'])) continue;
                $z_id    = (int)$z['id'];
                $z_ime   = trim($z['ime'] ?? '');
                $z_email = trim($z['email'] ?? '');
                if ($z_ime !== '' && $z_email !== '') {
                    $upd = $pdo->prepare("UPDATE zvanice 
                                          SET ime = ?, email = ?, azuriran = NOW()
                                          WHERE id = ? AND dogadjaj_id = ?");
                    $upd->execute([$z_ime, $z_email, $z_id, $event_id]);
                }
            }
        }

        if (!empty($_POST['nova_zvanica_ime']) && !empty($_POST['nova_zvanica_email'])) {
            $n_ime   = trim($_POST['nova_zvanica_ime']);
            $n_email = trim($_POST['nova_zvanica_email']);
            $ins = $pdo->prepare("INSERT INTO zvanice (dogadjaj_id, ime, email) VALUES (?, ?, ?)");
            $ins->execute([$event_id, $n_ime, $n_email]);
        }

        if (!empty($_POST['zelje']) && is_array($_POST['zelje'])) {
            foreach ($_POST['zelje'] as $g) {
                if (!isset($g['id'])) continue;
                $g_id   = (int)$g['id'];
                $naziv  = trim($g['naziv'] ?? '');
                $link   = trim($g['link'] ?? '');
                if ($naziv !== '') {
                    $upd = $pdo->prepare("UPDATE lista_zelja 
                                          SET naziv_poklona = ?, link = ?, azuriran = NOW()
                                          WHERE id = ? AND dogadjaj_id = ?");
                    $upd->execute([$naziv, $link, $g_id, $event_id]);
                }
            }
        }

        if (!empty($_POST['nova_zelja_naziv'])) {
            $nnaziv = trim($_POST['nova_zelja_naziv']);
            $nlink  = trim($_POST['nova_zelja_link'] ?? '');
            if ($nnaziv !== '') {
                $ins = $pdo->prepare("INSERT INTO lista_zelja (naziv_poklona, link, dogadjaj_id, korisnik_id, status, kreiran) 
                                      VALUES (?, ?, ?, ?, 'nije prihvaćen', NOW())");
                $ins->execute([$nnaziv, $nlink, $event_id, $korisnik_id]);
            }
        }

        $success = "Izmene su sačuvane.";
        $stmt = $pdo->prepare("SELECT * FROM dogadjaji WHERE id = ? AND korisnik_id = ?");
        $stmt->execute([$event_id, $korisnik_id]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$zstmt = $pdo->prepare("SELECT * FROM zvanice WHERE dogadjaj_id = ? ORDER BY kreiran ASC");
$zstmt->execute([$event_id]);
$zvanice = $zstmt->fetchAll(PDO::FETCH_ASSOC);

$gstmt = $pdo->prepare("SELECT * FROM lista_zelja WHERE dogadjaj_id = ? ORDER BY kreiran ASC");
$gstmt->execute([$event_id]);
$zelje = $gstmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'guest_deleted') $success = "Zvanica je obrisana.";
    if ($_GET['msg'] === 'gift_deleted')  $success = "Poklon je obrisan.";
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Izmeni događaj</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root{
            --line:#24262a; --glow:#00d9ff; --bg:#0d0f12; --card:#12141a; --txt:#e7e9ee; --muted:#aab1bd;
            --accent:#0d6efd; --danger:#dc3545; --good:#2fb344;
        }
        body{
            background: url('pozadinaa.png') no-repeat center center fixed, radial-gradient(1000px 600px at 10% 0%, rgba(0,217,255,.08), transparent 60%),
                        radial-gradient(800px 500px at 100% 100%, rgba(13,110,253,.08), transparent 60%), var(--bg);
            background-size: cover, auto, auto, auto;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--txt);
        }
        .editor-shell{
            padding: 48px 16px;
            display:flex; justify-content:center;
        }
        .editor-card{
            width: 100%;
            max-width: 1100px;
            background: linear-gradient(180deg, rgba(18,20,26,.95), rgba(16,18,24,.92));
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 16px 48px rgba(0,0,0,.5);
            overflow: hidden;
        }
        .card-head{
            padding: 18px 22px;
            display:flex; align-items:center; justify-content:space-between; gap:12px;
            border-bottom:1px solid var(--line);
            background: linear-gradient(90deg, rgba(255,255,255,.02), rgba(255,255,255,0));
        }
        .title{
            margin:0; font-weight:800; letter-spacing:.3px; color:#fff; display:flex; align-items:center; gap:10px;
        }
        .title i{ color: var(--glow); }
        .inner{
            padding: 20px 22px 8px;
        }
        .section{
            border:1px solid var(--line); border-radius:14px; padding:16px; margin-bottom:16px;
            background: linear-gradient(180deg, rgba(255,255,255,.02), rgba(255,255,255,.01));
        }
        .section h5{
            margin:0 0 12px; font-weight:800; font-size:16px; color:#fff; display:flex; align-items:center; gap:8px;
        }
        .form-control, .form-select, textarea{
            background:#161922; border:1px solid #2a2f3a; color:#eaf0ff;
        }
        .form-control:focus, .form-select:focus, textarea:focus{
            border-color:#334155; box-shadow: 0 0 0 .25rem rgba(13,110,253,.15);
            background:#171b24; color:#fff;
        }

        .image-option { display:inline-block; margin:6px; text-align:center; }
        .image-option input[type="radio"]{ display:none; }
        .image-option img{
            width:120px; height:90px; object-fit:cover; border:2.5px solid transparent; border-radius:12px; cursor:pointer; transition:.25s;
            box-shadow: 0 6px 14px rgba(0,0,0,.35);
        }
        .image-option input[type="radio"]:checked + img{
            border-color: var(--accent); transform: translateY(-2px) scale(1.03);
        }

        .list-row{
            border:1px solid #22262f; background:#141821; border-radius:12px; padding:12px; margin-bottom:10px;
        }
        .mini-actions .btn{ width:100%; }

        .sticky-actions{
            position: sticky; bottom:0; z-index: 5;
            padding: 12px 22px; border-top:1px solid var(--line);
            background: linear-gradient(180deg, rgba(18,20,26,.8), rgba(16,18,24,.95));
            backdrop-filter: blur(4px);
            display:flex; gap:10px; justify-content:flex-end; flex-wrap:wrap;
        }
        .btn{ border-radius:12px; font-weight:700; }
        .btn-primary{ background:var(--accent); border-color:var(--accent); }
        .btn-outline-info{ border-color:#2b7fbf; color:#d7efff; }
        .btn-outline-info:hover{ background:#2b7fbf; color:#0b1220; }
        .btn-outline-danger{ border-color:var(--danger); color:#ffdce0; }
        .btn-outline-danger:hover{ background:var(--danger); color:#fff; }

        .alert{
            border-radius:12px; border:1px solid #2a2f3a;
        }
        .alert i{ margin-right:.4rem; }

        .muted{ color: var(--muted); }

        @media (max-width: 992px){
            .grid-2{ display:block; }
        }
    </style>
</head>
<body>

<div class="editor-shell">
    <div class="editor-card">
        <div class="card-head">
            <h1 class="title"><i class="bi bi-pencil-square"></i> Izmeni događaj</h1>
            <a href="my_events.php?id=<?= $event_id ?>" class="btn btn-outline-info">
                <i class="bi bi-arrow-left"></i> Nazad
            </a>
        </div>

        <div class="inner">
            <?php if ($error): ?>
              <div class="alert alert-danger"><i class="bi bi-x-circle"></i><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
              <div class="alert alert-success"><i class="bi bi-check-circle"></i><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="section">
                    <h5><i class="bi bi-info-circle"></i> Osnovne informacije</h5>
                    <div class="row g-3 grid-2">
                        <div class="col-lg-6">
                            <label class="form-label">Naslov</label>
                            <input type="text" name="naslov" class="form-control" value="<?= htmlspecialchars($event['naslov']) ?>" required>
                        </div>
                        <div class="col-lg-6">
                            <label class="form-label">Datum i vreme</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-calendar-event"></i></span>
                                <input type="datetime-local" name="datum" class="form-control"
                                       value="<?= date('Y-m-d\TH:i', strtotime($event['datum_vreme'])) ?>" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Opis</label>
                            <textarea name="opis" class="form-control" rows="3" placeholder="(opciono)"><?= htmlspecialchars($event['opis']) ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="section">
                    <h5><i class="bi bi-image"></i> Odaberi sliku</h5>
                    <?php
                    $slike = ['image1.jpg','image2.jpg','image3.jpg','image4.jpg','image5.jpg'];
                    foreach ($slike as $img):
                        $checked = ($event['slika'] === $img) ? 'checked' : '';
                    ?>
                      <label class="image-option">
                        <input type="radio" name="slika" value="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" <?= $checked ?>>
                        <img src="img/events/<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($img) ?>">
                      </label>
                    <?php endforeach; ?>
                    <div class="muted mt-2"><i class="bi bi-info-circle"></i> Klikni na sliku da je izabereš.</div>
                </div>
                <div class="section">
                    <h5><i class="bi bi-people"></i> Zvanice</h5>

                    <?php if (empty($zvanice)): ?>
                        <p class="muted mb-2">Još uvek nema zvanica za ovaj događaj.</p>
                    <?php else: ?>
                        <?php foreach ($zvanice as $i => $z): ?>
                            <div class="list-row">
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-5">
                                        <label class="form-label">Ime</label>
                                        <input type="text" name="zvanice[<?= $i ?>][ime]" class="form-control"
                                               value="<?= htmlspecialchars($z['ime']) ?>" required>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="zvanice[<?= $i ?>][email]" class="form-control"
                                               value="<?= htmlspecialchars($z['email']) ?>" required>
                                    </div>
                                    <div class="col-md-2 mini-actions">
                                        <input type="hidden" name="zvanice[<?= $i ?>][id]" value="<?= (int)$z['id'] ?>">
                                        <a class="btn btn-outline-danger"
                                           href="edit_event.php?id=<?= $event_id ?>&delete_guest=<?= (int)$z['id'] ?>"
                                           onclick="return confirm('Obrisati ovu zvanicu?');">
                                           <i class="bi bi-trash"></i> Obriši
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="list-row">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label">Novo ime zvanice</label>
                                <input type="text" name="nova_zvanica_ime" class="form-control" placeholder="npr. Marko Marković">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Novi email zvanice</label>
                                <input type="email" name="nova_zvanica_email" class="form-control" placeholder="email@primer.com">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="section">
                    <h5><i class="bi bi-gift"></i> Lista želja</h5>

                    <?php if (empty($zelje)): ?>
                        <p class="muted mb-2">Nema unetih poklona.</p>
                    <?php else: ?>
                        <?php foreach ($zelje as $j => $gift): ?>
                            <div class="list-row">
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-5">
                                        <label class="form-label">Naziv poklona</label>
                                        <input type="text" name="zelje[<?= $j ?>][naziv]" class="form-control"
                                               value="<?= htmlspecialchars($gift['naziv_poklona']) ?>" required>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label">Link</label>
                                        <input type="url" name="zelje[<?= $j ?>][link]" class="form-control"
                                               value="<?= htmlspecialchars($gift['link']) ?>" placeholder="https://...">
                                    </div>
                                    <div class="col-md-2 mini-actions">
                                        <input type="hidden" name="zelje[<?= $j ?>][id]" value="<?= (int)$gift['id'] ?>">
                                        <a class="btn btn-outline-danger"
                                           href="edit_event.php?id=<?= $event_id ?>&delete_gift=<?= (int)$gift['id'] ?>"
                                           onclick="return confirm('Obrisati ovaj poklon?');">
                                           <i class="bi bi-trash"></i> Obriši
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="list-row">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label">Naziv novog poklona</label>
                                <input type="text" name="nova_zelja_naziv" class="form-control" placeholder="npr. Set čaša">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Link (opciono)</label>
                                <input type="url" name="nova_zelja_link" class="form-control" placeholder="https://...">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="sticky-actions">
                    <a href="index.php" class="btn btn-secondary"><i class="bi bi-house"></i> Početna</a>
                    <a href="event_details.php?id=<?= $event_id ?>" class="btn btn-outline-info"><i class="bi bi-arrow-left"></i> Nazad na detalje</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> Sačuvaj izmene</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
