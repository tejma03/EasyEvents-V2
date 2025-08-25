<?php
session_start();
require_once 'db.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

if ($pdo instanceof PDO) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}

if (!isset($_SESSION['korisnik_id']) || (($_SESSION['uloga'] ?? '') === 'gost')) {
    header('Location: login.php');
    exit;
}

date_default_timezone_set('Europe/Belgrade');

$error = '';
$success = '';
$devError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $korisnikId = (int)($_SESSION['korisnik_id'] ?? 0);

    $naslov = trim($_POST['naslov'] ?? '');
    $opis   = trim($_POST['opis'] ?? '');
    $datum  = $_POST['datum'] ?? '';
    $slika  = $_POST['slika'] ?? 'image1.jpg';

    $pokloni = $_POST['poklon_naziv'] ?? [];
    $linkovi = $_POST['poklon_link'] ?? [];

    $rawList = $_POST['zvanice_emails'] ?? '';
    $zvanice_emails = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawList)));
    $zvanice_emails = array_values(array_unique(array_map('strtolower', $zvanice_emails)));

    if ($naslov === '' || $datum === '') {
        $error = "Naslov i datum su obavezni.";
    } else {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $datum) ?: DateTime::createFromFormat('Y-m-d H:i', $datum);
        if (!$dt) {
            $error = "Format datuma nije ispravan.";
        } else {
            $datumMysql = $dt->format('Y-m-d H:i:s');

            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("
                    INSERT INTO dogadjaji (korisnik_id, naslov, opis, datum_vreme, slika, status, kreiran, azuriran, aktivan)
                    VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), 1)
                ");
                $stmt->execute([$korisnikId, $naslov, $opis, $datumMysql, $slika, 'na cekanju']);
                $dogadjaj_id = (int)$pdo->lastInsertId();

                if (!empty($pokloni)) {
                    $stmtGift = $pdo->prepare("
                        INSERT INTO lista_zelja (naziv_poklona, link, dogadjaj_id, korisnik_id)
                        VALUES (?, ?, ?, ?)
                    ");
                    foreach ($pokloni as $i => $naziv) {
                        $naziv = trim((string)$naziv);
                        $link  = trim((string)($linkovi[$i] ?? ''));
                        if ($naziv !== '') {
                            $stmtGift->execute([$naziv, $link, $dogadjaj_id, $korisnikId]);
                        }
                    }
                }

                if (!empty($zvanice_emails)) {
                    $stmtGuest = $pdo->prepare("
                        INSERT INTO zvanice (dogadjaj_id, ime, email)
                        VALUES (?, ?, ?)
                    ");
                    foreach ($zvanice_emails as $email) {
                        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $namePart = explode('@', $email, 2)[0];
                            $ime = ucfirst(str_replace(['.', '_', '-'], ' ', $namePart));
                            if ($ime === '') { $ime = 'Zvanica'; }
                            $stmtGuest->execute([$dogadjaj_id, $ime, $email]);
                        }
                    }
                }

                $pdo->commit();
                $success = "Uspešno ste kreirali događaj. Sačekajte admin odobrenje.";
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Došlo je do greške prilikom kreiranja događaja.";
                $devError = $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Kreiraj događaj</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    :root{ --line:#232323; --txt:#f2f2f2; --muted:#bdbdbd; --accent:#00d9ff; }
    body{ background: url('pozadinaa.png') no-repeat center center fixed; background-size: cover; }
    .page{ min-height:100vh; display:flex; flex-direction:column; }
    main{ flex:1 0 auto; display:grid; place-items:center; padding:24px 12px; backdrop-filter: blur(2px); }
    .auth-card{ width:100%; max-width:980px; background: rgba(12,12,12,.9); border:1px solid var(--line); border-radius:18px; box-shadow:0 12px 32px rgba(0,0,0,.45); color:var(--txt); overflow:hidden; }
    .auth-head{ padding:18px 20px; border-bottom:1px solid var(--line); background: rgba(255,255,255,.02); }
    .auth-head h2{ margin:0; font-weight:800; letter-spacing:.3px; }
    .auth-body{ padding:18px 20px 20px; }
    .form-label{ color:var(--muted); font-size:13px; }
    .form-control{ background:#151515; border:1px solid #2a2a2a; color:#eaeaea; }
    .form-control:focus{ background:#171717; color:#fff; border-color:#3a3a3a; box-shadow:none; }
    .image-option { display:inline-block; margin:6px; text-align:center; }
    .image-option input[type="radio"]{ display:none; }
    .image-option img{ width:110px; height:84px; object-fit:cover; border:3px solid transparent; border-radius:12px; cursor:pointer; transition:.3s; }
    .image-option input[type="radio"]:checked + img { border-color:#0d6efd; transform:scale(1.05); }
    .section-title{ border-top:1px solid var(--line); margin-top:12px; padding-top:14px; color:#fff; font-weight:700; }
    .hint{ color:#d0d0d0; font-size:12px; }
  </style>
</head>
<body class="page">
  <main>
    <div class="auth-card">
      <div class="auth-head">
        <h2 class="h4 text-white text-center mb-0">Kreiraj događaj</h2>
      </div>

      <div class="auth-body">
        <?php if ($error): ?>
          <div class="alert alert-danger py-2"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
          <?php if ($devError): ?>
            <div class="alert alert-warning py-2"><small><?= htmlspecialchars($devError, ENT_QUOTES, 'UTF-8') ?></small></div>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert alert-success py-2 mb-3">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
          </div>
          <div class="text-center">
            <a href="index.php" class="btn btn-primary">
              <i class="bi bi-arrow-left-circle"></i> Nazad na početnu
            </a>
          </div>
        <?php else: ?>
          <form method="post" novalidate>
            <div class="row g-3">
              <div class="col-md-6">
                <label for="naslov" class="form-label">Naslov</label>
                <input type="text" id="naslov" name="naslov" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label for="datum" class="form-label">Datum i vreme</label>
                <input type="datetime-local" id="datum" name="datum" class="form-control" required>
                <div class="form-text" style="color:#fff;">Primer: 20.09.2025. 18:00</div>
              </div>

              <div class="col-12">
                <label for="opis" class="form-label">Opis</label>
                <textarea id="opis" name="opis" class="form-control" rows="3" placeholder="(opciono)"></textarea>
              </div>
            </div>

            <div class="section-title mt-3">Odaberite sliku</div>
            <div>
              <?php
                $slike = ['image1.jpg','image2.jpg','image3.jpg','image4.jpg','image5.jpg'];
                foreach ($slike as $index => $img): ?>
                <label class="image-option">
                  <input type="radio" name="slika" value="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" <?= $index===0 ? 'checked' : '' ?>>
                  <img src="img/events/<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="slika<?= $index+1 ?>">
                </label>
              <?php endforeach; ?>
            </div>

            <div class="section-title mt-3">Lista želja</div>
            <div id="gift-container">
              <div class="row g-2 align-items-center mb-2">
                <div class="col-md-5">
                  <input type="text" name="poklon_naziv[]" class="form-control" placeholder="Naziv poklona">
                </div>
                <div class="col-md-5">
                  <input type="url" name="poklon_link[]" class="form-control" placeholder="Link do proizvoda (opciono)">
                </div>
              </div>
            </div>
            <button type="button" class="btn btn-outline-primary btn-sm mb-3" onclick="addGift()">+ Dodaj još</button>

            <div class="section-title mt-2">Zvanice</div>
            <div class="mb-2">
              <label for="zvanice_emails" class="form-label">Email adrese zvanica (jedna po redu)</label>
              <textarea id="zvanice_emails" name="zvanice_emails" class="form-control" rows="5" placeholder="primer1@email.com&#10;primer2@email.com"></textarea>
              <div class="hint mt-1">Adrese će biti sačuvane uz događaj (bez slanja e-mailova).</div>
            </div>

            <div class="d-flex justify-content-between mt-3">
              <a href="index.php" class="btn btn-secondary">Nazad</a>
              <button type="submit" class="btn btn-success">Sačuvaj događaj</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <?php include 'footer.php'; ?>

  <script>
    function addGift() {
      const container = document.getElementById('gift-container');
      const div = document.createElement('div');
      div.className = 'row g-2 align-items-center mb-2';
      div.innerHTML = `
        <div class="col-md-5">
          <input type="text" name="poklon_naziv[]" class="form-control" placeholder="Naziv poklona">
        </div>
        <div class="col-md-5">
          <input type="url" name="poklon_link[]" class="form-control" placeholder="Link do proizvoda (opciono)">
        </div>
      `;
      container.appendChild(div);
    }
  </script>
</body>
</html>

