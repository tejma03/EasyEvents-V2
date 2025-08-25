<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['korisnik_id'];
$alert  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stara    = (string)($_POST['stara_lozinka'] ?? '');
    $nova     = (string)($_POST['nova_lozinka'] ?? '');
    $potvrda  = (string)($_POST['potvrda_lozinke'] ?? '');

    if ($stara === '' || $nova === '' || $potvrda === '') {
        $alert = '<div class="alert alert-danger py-2">Sva polja su obavezna.</div>';
    } elseif (strlen($nova) < 8) {
        $alert = '<div class="alert alert-danger py-2">Nova lozinka mora imati najmanje 8 karaktera.</div>';
    } elseif ($nova !== $potvrda) {
        $alert = '<div class="alert alert-danger py-2">Nova lozinka i potvrda se ne poklapaju.</div>';
    } else {
        $stmt = $pdo->prepare("SELECT lozinka FROM korisnici WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $korisnik = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($korisnik && password_verify($stara, $korisnik['lozinka'])) {
            if (password_verify($nova, $korisnik['lozinka'])) {
                $alert = '<div class="alert alert-warning py-2">Nova lozinka ne može biti ista kao stara.</div>';
            } else {
                $novaHash = password_hash($nova, PASSWORD_BCRYPT);
                $upd = $pdo->prepare("UPDATE korisnici SET lozinka = ? WHERE id = ?");
                $upd->execute([$novaHash, $userId]);
                $alert = '<div class="alert alert-success py-2">Lozinka je uspešno promenjena.</div>';
            }
        } else {
            $alert = '<div class="alert alert-danger py-2">Stara lozinka nije tačna.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Promena lozinke</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    :root{ --line:#232323; --txt:#f2f2f2; --muted:#bdbdbd; --accent:#00d9ff; }
    body{
      background: url('pozadinaa.png') no-repeat center center fixed;
      background-size: cover;
    }
    .page{ min-height: 100vh; display:flex; flex-direction:column; }
    main{ flex:1 0 auto; display:grid; place-items:center; padding:24px 12px; backdrop-filter: blur(2px); }
    .auth-card{
      width:100%; max-width:520px; background:rgba(12,12,12,.9);
      border:1px solid var(--line); border-radius:18px; box-shadow:0 12px 32px rgba(0,0,0,.45);
      color:var(--txt); overflow:hidden;
    }
    .auth-head{ padding:18px 20px; border-bottom:1px solid var(--line); background:rgba(255,255,255,.02); }
    .auth-head h2{ margin:0; font-weight:800; letter-spacing:.3px; }
    .auth-body{ padding:18px 20px 20px; }
    .form-label{ color:var(--muted); font-size:13px; }
    .form-control{ background:#151515; border:1px solid #2a2a2a; color:#eaeaea; }
    .form-control:focus{ background:#171717; color:#fff; border-color:#3a3a3a; box-shadow:none; }
    .btn-success{ font-weight:700; }
    .auth-links a{ color:#dfe9ff; text-decoration:none; }
    .auth-links a:hover{ color:#fff; text-decoration:underline; }
    .btn-eye{
      border-color:#2a2a2a;
      background:#1a1a1a;
      color:#eaeaea;
    }
    .btn-eye:hover{ background:#202020; color:#fff; border-color:#3a3a3a; }
  </style>
</head>
<body class="page">
  <main>
    <div class="auth-card">
      <div class="auth-head">
        <h2 class="h4 text-white text-center mb-0">Promena lozinke</h2>
      </div>
      <div class="auth-body">
        <?= $alert ?>

        <form method="post" novalidate>
          <div class="mb-3">
            <label for="stara" class="form-label">Stara lozinka</label>
            <div class="input-group">
              <input type="password" id="stara" name="stara_lozinka" class="form-control" required>
              <button class="btn btn-eye toggle-pass" type="button" aria-label="Prikaži/sakrij lozinku" data-target="#stara">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>

          <div class="mb-3">
            <label for="nova" class="form-label">Nova lozinka</label>
            <div class="input-group">
              <input type="password" id="nova" name="nova_lozinka" class="form-control" minlength="8" required>
              <button class="btn btn-eye toggle-pass" type="button" aria-label="Prikaži/sakrij lozinku" data-target="#nova">
                <i class="bi bi-eye"></i>
              </button>
            </div>
            <div class="form-text text-muted">Minimalno 8 karaktera.</div>
          </div>

          <div class="mb-3">
            <label for="potvrda" class="form-label">Potvrdi novu lozinku</label>
            <div class="input-group">
              <input type="password" id="potvrda" name="potvrda_lozinke" class="form-control" minlength="8" required>
              <button class="btn btn-eye toggle-pass" type="button" aria-label="Prikaži/sakrij lozinku" data-target="#potvrda">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success flex-grow-1">Sačuvaj novu lozinku</button>
            <a href="profile.php" class="btn btn-secondary">Nazad</a>
          </div>
        </form>
      </div>
    </div>
  </main>

  <?php include 'footer.php'; ?>

  <script>
    document.querySelectorAll('.toggle-pass').forEach(function(btn){
      btn.addEventListener('click', function () {
        const input = document.querySelector(this.dataset.target);
        const icon  = this.querySelector('i');
        if (!input) return;

        if (input.type === 'password') {
          input.type = 'text';
          icon.classList.remove('bi-eye');
          icon.classList.add('bi-eye-slash');
        } else {
          input.type = 'password';
          icon.classList.remove('bi-eye-slash');
          icon.classList.add('bi-eye');
        }
      });
    });
  </script>
</body>
</html>
