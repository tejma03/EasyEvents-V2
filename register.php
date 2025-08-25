<?php
require_once 'db.php';
require_once 'mailer.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email   = trim($_POST['email'] ?? '');
    $lozinka = (string)($_POST['lozinka'] ?? '');
    $potvrda = (string)($_POST['potvrda'] ?? '');

    if ($email === '' || $lozinka === '' || $potvrda === '') {
        $error = 'Sva polja su obavezna.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email adresa nije validna.';
    } elseif ($lozinka !== $potvrda) {
        $error = 'Lozinke se ne poklapaju.';
    } elseif (strlen($lozinka) < 8) {
        $error = 'Lozinka mora imati najmanje 8 karaktera.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM korisnici WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Korisnik sa ovom email adresom već postoji.';
        } else {
            try {
                $pdo->beginTransaction();

                $hash = password_hash($lozinka, PASSWORD_BCRYPT);
                $ins = $pdo->prepare("
                    INSERT INTO korisnici (email, lozinka, uloga, verifikovan)
                    VALUES (?, ?, 'registrovan', 0)
                ");
                $ins->execute([$email, $hash]);
                $userId = (int)$pdo->lastInsertId();

                $token = bin2hex(random_bytes(32));
                $expiresAt = (new DateTime('+24 hours'))->format('Y-m-d H:i:s');
                $tins = $pdo->prepare("
                    INSERT INTO user_tokens (user_id, token, type, expires_at)
                    VALUES (?, ?, 'activation', ?)
                ");
                $tins->execute([$userId, $token, $expiresAt]);

                $pdo->commit();
                $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
                         . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
                $activationLink = $baseUrl . '/password_reset.php?token=' . urlencode($token);

                $subject = 'Aktivacija naloga';
                $html = '
                    <p>Zdravo,</p>
                    <p>Hvala na registraciji na EasyEvent. Da biste aktivirali nalog, kliknite na link (vazi 24h):</p>
                    <p><a href="'.htmlspecialchars($activationLink, ENT_QUOTES).'">Aktiviraj nalog</a></p>
                    <p>Ako niste vi pokrenuli registraciju, ignorisite ovu poruku.</p>
                ';
                if (sendMail($email, '', $subject, $html)) {
                    $success = 'Uspešna registracija! Proverite e-mail i aktivirajte nalog.';
                } else {
                    $error = 'Nalog je kreiran, ali slanje e-maila nije uspelo. Pokušajte kasnije.';
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Došlo je do greške prilikom registracije.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Registracija</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    :root{ --line:#232323; --txt:#f2f2f2; --muted:#bdbdbd; }
    body{ background: url('pozadinaa.png') no-repeat center center fixed; background-size: cover; }
    .page{ min-height: 100vh; display:flex; flex-direction:column; }
    main{ flex:1 0 auto; display:grid; place-items:center; padding:24px 12px; backdrop-filter: blur(2px); }
    .register-card{ width:100%; max-width:420px; background:rgba(12,12,12,.9); border:1px solid var(--line); border-radius:18px; box-shadow:0 12px 32px rgba(0,0,0,.45); color:var(--txt); }
    .register-head{ padding:18px 20px; border-bottom:1px solid var(--line); background:rgba(255,255,255,.02); }
    .register-head h2{ margin:0; font-weight:800; }
    .register-body{ padding:18px 20px 20px; }
    .form-label{ color:var(--muted); font-size:13px; }
    .form-control{ background:#151515; border:1px solid #2a2a2a; color:#eaeaea; }
    .form-control:focus{ background:#171717; color:#fff; border-color:#3a3a3a; box-shadow:none; }
    .btn-success{ font-weight:700; }
    .register-links a{ color:#dfe9ff; text-decoration:none; }
    .register-links a:hover{ color:#fff; text-decoration:underline; }
  </style>
</head>
<body class="page">
  <main>
    <div class="register-card">
      <div class="register-head">
        <h2 class="h4 text-white text-center mb-0">Registracija</h2>
      </div>
      <div class="register-body">
        <?php if ($error): ?>
          <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
        <?php elseif ($success): ?>
          <div class="alert alert-success py-2"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
          <div class="mb-3">
            <label for="email" class="form-label">Email:</label>
            <input type="email" class="form-control" id="email" name="email" required>
          </div>
          <div class="mb-3">
            <label for="lozinka" class="form-label">Lozinka:</label>
            <input type="password" class="form-control" id="lozinka" name="lozinka" required>
          </div>
          <div class="mb-3">
            <label for="potvrda" class="form-label">Potvrdite lozinku:</label>
            <input type="password" class="form-control" id="potvrda" name="potvrda" required>
          </div>
          <button type="submit" class="btn btn-success w-100">Registrujte se</button>
          <div class="text-center mt-3 register-links">
            <a href="login.php">Već imate nalog? Prijavite se!</a>
          </div>
        </form>
      </div>
    </div>
  </main>
  <?php include 'footer.php'; ?>
</body>
</html>