<?php
session_start();
require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email   = trim($_POST['email'] ?? '');
    $lozinka = $_POST['lozinka'] ?? '';

    if ($email === '' || $lozinka === '') {
        $error = 'Sva polja su obavezna.';
    } else {
        $stmt = $pdo->prepare("SELECT id, email, lozinka FROM administratori WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($lozinka, $admin['lozinka'])) {
            $_SESSION['admin_id']    = (int)$admin['id'];
            $_SESSION['korisnik_id'] = null;
            $_SESSION['email']       = $admin['email'];
            $_SESSION['uloga']       = 'administrator';
            header('Location: index_admin.php');
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, email, lozinka, uloga, status, verifikovan FROM korisnici WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $korisnik = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($korisnik && password_verify($lozinka, $korisnik['lozinka'])) {
            if ((int)$korisnik['verifikovan'] !== 1) {
                $error = 'Molimo aktivirajte nalog preko e-mail linka pre prijave.';
            } else {
                $status = strtolower((string)$korisnik['status']);
                if ($status === 'blokiran') {
                    $error = 'Vaš nalog je blokiran. Kontaktirajte administratora.';
                } elseif ($status === 'na cekanju') {
                    $error = 'Vaš nalog čeka odobrenje administratora. Pokušajte kasnije.';
                } else {
                    $_SESSION['korisnik_id'] = (int)$korisnik['id'];
                    $_SESSION['email']       = $korisnik['email'];
                    $_SESSION['uloga']       = $korisnik['uloga'];

                    if (strtolower($korisnik['uloga']) === 'administrator') {
                        header('Location: index_admin.php');
                    } else {
                        header('Location: index.php');
                    }
                    exit;
                }
            }
        } else {
            $error = 'Pogrešan email ili lozinka.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Prijava</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    :root{ --line:#232323; --txt:#f2f2f2; --muted:#bdbdbd; --accent:#00d9ff; }
    body{ background: url('pozadinaa.png') no-repeat center center fixed; background-size: cover; }
    .page{ min-height: 100vh; display:flex; flex-direction:column; }
    main{ flex: 1 0 auto; display:grid; place-items:center; padding:24px 12px; backdrop-filter: blur(2px); }
    .login-card{ width:100%; max-width:420px; background:rgba(12,12,12,.9); border:1px solid var(--line);
      border-radius:18px; box-shadow:0 12px 32px rgba(0,0,0,.45); color:var(--txt); overflow:hidden; }
    .login-head{ padding:18px 20px; border-bottom:1px solid var(--line); background:rgba(255,255,255,.02); }
    .login-head h2{ margin:0; font-weight:800; letter-spacing:.3px; }
    .login-body{ padding:18px 20px 20px; }
    .form-label{ color:var(--muted); font-size:13px; }
    .form-control{ background:#151515; border:1px solid #2a2a2a; color:#eaeaea; }
    .form-control:focus{ background:#171717; color:#fff; border-color:#3a3a3a; box-shadow:none; }
    .btn-primary{ background:#0d6efd; border-color:#0d6efd; font-weight:700; }
    .btn-primary:hover{ background:#0b5ed7; border-color:#0b5ed7; }
    .login-links a{ color:#dfe9ff; text-decoration:none; }
    .login-links a:hover{ color:#fff; text-decoration:underline; }
  </style>
</head>
<body class="page">
  <main>
    <div class="login-card">
      <div class="login-head">
        <h2 class="h4 text-white text-center mb-0">Prijava</h2>
      </div>
      <div class="login-body">
        <?php if ($error): ?>
          <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
          <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" required autofocus>
          </div>
          <div class="mb-3">
            <label for="lozinka" class="form-label">Lozinka</label>
            <input type="password" class="form-control" id="lozinka" name="lozinka" required>
          </div>
          <button type="submit" class="btn btn-primary w-100">Prijavite se</button>

          <div class="text-center mt-3 login-links">
            <a href="register.php">Nemate nalog? Registrujte se!</a>
          </div>
          <div class="text-center mt-3">
            <a href="forgot_password.php">Zaboravljena lozinka?</a>
          </div>
        </form>
      </div>
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>
</html>
