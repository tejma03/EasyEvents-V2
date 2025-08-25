<?php
require_once 'db.php';

$info = '';
$error = '';
$showResetForm = false;
$token = $_GET['token'] ?? '';

if (!$token || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $error = 'Neispravan token.';
} else {
    $stmt = $pdo->prepare("
        SELECT ut.id, ut.user_id, ut.type, ut.expires_at, ut.used_at
        FROM user_tokens ut
        WHERE ut.token = ?
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        $error = 'Token ne postoji ili je iskorišćen.';
    } else {
        $now = new DateTime();
        $exp = new DateTime($row['expires_at']);
        if ($row['used_at'] !== null || $now > $exp) {
            $error = 'Token je istekao ili je već iskorišćen.';
        } else {
            if ($row['type'] === 'activation') {
                try {
                    $pdo->beginTransaction();
                    $pdo->prepare("UPDATE korisnici SET verifikovan=1 WHERE id=?")
                        ->execute([$row['user_id']]);
                    $pdo->prepare("UPDATE user_tokens SET used_at=NOW() WHERE id=?")
                        ->execute([$row['id']]);
                    $pdo->commit();
                    $info = 'Nalog je uspešno aktiviran. Sada se možete prijaviti.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = 'Greška pri aktivaciji naloga.';
                }
            } elseif ($row['type'] === 'password_reset') {
                $showResetForm = true;
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $lozinka = (string)($_POST['lozinka'] ?? '');
                    $potvrda = (string)($_POST['potvrda'] ?? '');
                    if ($lozinka === '' || $potvrda === '') {
                        $error = 'Unesite lozinku i potvrdu.';
                    } elseif ($lozinka !== $potvrda) {
                        $error = 'Lozinke se ne poklapaju.';
                    } elseif (strlen($lozinka) < 8) {
                        $error = 'Lozinka mora imati najmanje 8 karaktera.';
                    } else {
                        try {
                            $pdo->beginTransaction();
                            $hash = password_hash($lozinka, PASSWORD_BCRYPT);
                            $pdo->prepare("UPDATE korisnici SET lozinka=? WHERE id=?")
                                ->execute([$hash, $row['user_id']]);
                            $pdo->prepare("UPDATE user_tokens SET used_at=NOW() WHERE id=?")
                                ->execute([$row['id']]);
                            $pdo->commit();
                            $showResetForm = false;
                            $info = 'Lozinka je resetovana. Sada se možete prijaviti.';
                        } catch (Throwable $e) {
                            if ($pdo->inTransaction()) $pdo->rollBack();
                            $error = 'Greška pri resetovanju lozinke.';
                        }
                    }
                }
            } else {
                $error = 'Nepodržan tip tokena.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Aktivacija / Reset lozinke</title>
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
    .btn-primary{ background:#0d6efd; border-color:#0d6efd; font-weight:700; }
    .btn-primary:hover{ background:#0b5ed7; border-color:#0b5ed7; }
    .btn-success{ font-weight:700; }
    .auth-links a{ color:#dfe9ff; text-decoration:none; }
    .auth-links a:hover{ color:#fff; text-decoration:underline; }
    .btn-eye{
      border-color:#2a2a2a; background:#1a1a1a; color:#eaeaea;
    }
    .btn-eye:hover{ background:#202020; color:#fff; border-color:#3a3a3a; }
  </style>
</head>
<body class="page">
  <main>
    <div class="auth-card">
      <div class="auth-head">
        <h2 class="h4 text-white text-center mb-0">Aktivacija / Reset lozinke</h2>
      </div>
      <div class="auth-body">
        <?php if ($error): ?>
          <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($info): ?>
          <div class="alert alert-success py-2"><?= htmlspecialchars($info) ?></div>
          <a class="btn btn-primary w-100 mt-2" href="login.php">Prijava</a>
        <?php endif; ?>

        <?php if ($showResetForm && !$info): ?>
          <form method="post" novalidate>
            <div class="mb-3">
              <label class="form-label">Nova lozinka</label>
              <div class="input-group">
                <input type="password" name="lozinka" id="lozinka" class="form-control" minlength="8" required>
                <button class="btn btn-eye toggle-pass" type="button" data-target="#lozinka" aria-label="Prikaži/sakrij lozinku">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
              <div class="form-text text-white">Minimalno 8 karaktera.</div>
            </div>

            <div class="mb-3">
              <label class="form-label">Potvrda lozinke</label>
              <div class="input-group">
                <input type="password" name="potvrda" id="potvrda" class="form-control" minlength="8" required>
                <button class="btn btn-eye toggle-pass" type="button" data-target="#potvrda" aria-label="Prikaži/sakrij lozinku">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <button class="btn btn-success w-100">Sačuvaj</button>

            <div class="text-center mt-3 auth-links">
              <a href="login.php">Nazad na prijavu</a>
            </div>
          </form>
        <?php endif; ?>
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
