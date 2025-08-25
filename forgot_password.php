<?php
require_once 'db.php';
require_once 'mailer.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Unesite ispravan e-mail.';
    } else {
        try {
            $q = $pdo->prepare("SELECT id, verifikovan FROM korisnici WHERE email=? LIMIT 1");
            $q->execute([$email]);
            $user = $q->fetch(PDO::FETCH_ASSOC);

            if ($user && (int)$user['verifikovan'] === 1) {
                $check = $pdo->prepare("
                    SELECT id FROM user_tokens
                    WHERE user_id=? AND type='password_reset'
                      AND created_at >= (NOW() - INTERVAL 10 MINUTE)
                    ORDER BY id DESC LIMIT 1
                ");
                $check->execute([(int)$user['id']]);
                $recent = $check->fetch(PDO::FETCH_ASSOC);

                if (!$recent) {
                    $token = bin2hex(random_bytes(32)); 
                    $expiresAt = (new DateTime('+2 hours'))->format('Y-m-d H:i:s');

                    $ins = $pdo->prepare("
                        INSERT INTO user_tokens (user_id, token, type, expires_at)
                        VALUES (?, ?, 'password_reset', ?)
                    ");
                    $ins->execute([(int)$user['id'], $token, $expiresAt]);

                    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
                    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
                    $base   = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
                    $resetLink = $scheme . '://' . $host . $base . '/password_reset.php?token=' . urlencode($token);

                    $subject = 'Reset lozinke';
                    $html = '
                        <p>Primili smo zahtev za promenu lozinke.</p>
                        <p>Za nastavak kliknite: <a href="'.htmlspecialchars($resetLink, ENT_QUOTES).'">Promeni lozinku</a></p>
                        <p>Link važi 2 sata. Ako niste vi pokrenuli zahtev, ignorišite ovaj e-mail.</p>
                    ';

                    $res = sendMail($email, '', $subject, $html);

                    if (is_array($res)) {
                        if (!$res['ok']) {
                            $err = 'Slanje e-maila nije uspelo: ' . htmlspecialchars($res['error'] ?? 'nepoznato');
                        } else {
                            $msg = 'Ako nalog postoji i aktivan je, poslat je e-mail sa linkom za promenu lozinke.';
                        }
                    } else {
                        if (!$res) {
                            $err = 'Slanje e-maila nije uspelo.';
                        } else {
                            $msg = 'Ako nalog postoji i aktivan je, poslat je e-mail sa linkom za promenu lozinke.';
                        }
                    }
                } else {
                    $msg = 'Ako nalog postoji i aktivan je, poslat je e-mail sa linkom za promenu lozinke.';
                }
            } else {
                $msg = 'Ako nalog postoji i aktivan je, poslat je e-mail sa linkom za promenu lozinke.';
            }
        } catch (Throwable $e) {
            $err = 'Došlo je do greške. Pokušajte kasnije.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Zaboravljena lozinka</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    :root{
      --line:#232323; --txt:#f2f2f2; --muted:#bdbdbd; --accent:#00d9ff;
    }
    body{
      background: url('pozadinaa.png') no-repeat center center fixed;
      background-size: cover;
    }
    .page{
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    main{
      flex: 1 0 auto;
      display: grid;
      place-items: center;
      padding: 24px 12px;
      backdrop-filter: blur(2px);
    }
    .auth-card{
      width: 100%;
      max-width: 420px;
      background: rgba(12,12,12,.9);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: 0 12px 32px rgba(0,0,0,.45);
      color: var(--txt);
      overflow: hidden;
    }
    .auth-head{
      padding: 18px 20px;
      border-bottom: 1px solid var(--line);
      background: rgba(255,255,255,.02);
    }
    .auth-head h2{
      margin: 0; font-weight: 800; letter-spacing: .3px;
    }
    .auth-body{
      padding: 18px 20px 20px;
    }
    .form-label{ color: var(--muted); font-size: 13px; }
    .form-control{
      background: #151515; border: 1px solid #2a2a2a; color: #eaeaea;
    }
    .form-control:focus{
      background: #171717; color:#fff; border-color:#3a3a3a; box-shadow: none;
    }
    .btn-primary{
      background:#0d6efd; border-color:#0d6efd; font-weight:700;
    }
    .btn-primary:hover{
      background:#0b5ed7; border-color:#0b5ed7;
    }
    .auth-links a{
      color:#dfe9ff; text-decoration:none;
    }
    .auth-links a:hover{ color:#fff; text-decoration:underline; }
  </style>
</head>
<body class="page">
  <main>
    <div class="auth-card">
      <div class="auth-head">
        <h2 class="h4 text-white text-center mb-0">Zaboravljena lozinka</h2>
      </div>
      <div class="auth-body">
        <?php if ($err): ?>
          <div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>
        <?php if ($msg): ?>
          <div class="alert alert-success py-2"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required autofocus>
          </div>
          <button class="btn btn-primary w-100">Pošalji link</button>

          <div class="text-center mt-3 auth-links">
            <a href="login.php">Nazad na prijavu</a>
          </div>
        </form>
      </div>
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>
</html>
