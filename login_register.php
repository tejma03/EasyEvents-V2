<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>EasyEvent – Dobrodošli</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    :root{
      --line:#232323; --txt:#f2f2f2; --muted:#c7c7c7; --accent:#00d9ff;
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
      padding: 32px 16px;
      position: relative;
    }
    main::before{
      content:"";
      position:absolute; inset:0;
      background: radial-gradient(1000px 380px at -10% -10%, rgba(0,217,255,.15), transparent 60%),
                  linear-gradient(180deg, rgba(0,0,0,.55), rgba(0,0,0,.35), rgba(0,0,0,.15));
      pointer-events:none;
    }

    .welcome-card{
      width: 100%; max-width: 520px;
      background: rgba(12,12,12,.9);
      border: 1px solid var(--line);
      border-radius: 20px;
      box-shadow: 0 16px 36px rgba(0,0,0,.55);
      color: var(--txt);
      padding: 28px 24px;
      text-align: center;
      position: relative;
      z-index: 1;
    }
    .brand{
      display:flex; align-items:center; justify-content:center; gap:10px;
      margin-bottom: 10px;
    }
    .brand i{ font-size: 28px; color: var(--accent); }
    .brand h1{
      margin:0; font-weight: 900; letter-spacing:.4px;
      font-size: clamp(26px, 4.5vw, 36px);
      color:#fff;
      text-shadow: 0 2px 14px rgba(0,0,0,.4);
    }
    .lead{
      color:#e9eef7; font-weight:600; margin: 6px 0 10px;
      font-size: clamp(16px, 2.2vw, 20px);
    }
    .desc{
      color:#dfe6f3; line-height:1.65; margin-bottom: 18px;
      font-size: 15px;
    }
    .points{ display:flex; gap:10px; flex-wrap:wrap; justify-content:center; margin-bottom: 16px; }
    .point{
      display:inline-flex; align-items:center; gap:8px;
      padding:6px 10px; border-radius: 12px;
      border:1px solid rgba(255,255,255,.14); background: rgba(0,0,0,.35); color:#e8f1ff;
      font-size: 12.5px;
    }
    .point i{ font-size: 16px; color:#8ee7ff; }

    .btn-xl{ padding:.75rem 1rem; font-weight:700; }
    .btn-primary{ background:#0d6efd; border-color:#0d6efd; }
    .btn-primary:hover{ background:#0b5ed7; border-color:#0b5ed7; }
    .btn-success{ font-weight:700; }
    .btn-light{ background:#1a1a1a; border:1px solid var(--line); color:#fff; font-weight:700; }
    .btn-light:hover{ background:#232323; color:#fff; border-color:#2b2b2b; }

    .actions .btn{ width:100%; margin-bottom:10px; }
    @media (min-width: 480px){
      .actions{ display:grid; grid-template-columns: 1fr 1fr; gap:10px; }
      .actions .btn{ width:100%; margin-bottom:0; }
      .actions .btn.guest{ grid-column: 1 / -1; }
    }
  </style>
</head>
<body class="page">
  <main>
    <div class="welcome-card">
      <div class="brand">
        <i class="bi bi-stars"></i>
        <h1>EasyEvent</h1>
      </div>
      <div class="lead">Planiraj. Pozovi. Proslavi.</div>
      <p class="desc">
        Organizuj savršen događaj bez stresa — rođendan, venčanje ili poslovni skup. Kreiraj događaj,
        pozovi goste, podeli detalje i prati listu poklona na jednom mestu.
      </p>

      <div class="points">
        <span class="point"><i class="bi bi-calendar2-check"></i> Brzo kreiranje</span>
        <span class="point"><i class="bi bi-people"></i> Upravljaš zvanicama</span>
        <span class="point"><i class="bi bi-gift"></i> Lista želja</span>
      </div>

      <div class="actions">
        <a href="login.php" class="btn btn-primary btn-xl"><i class="bi bi-box-arrow-in-right"></i> Prijavite se</a>
        <a href="register.php" class="btn btn-success btn-xl"><i class="bi bi-person-plus"></i> Registrujte se</a>
        <a href="index.php" class="btn btn-light btn-xl guest"><i class="bi bi-eye"></i> Nastavi kao gost</a>
      </div>
    </div>
  </main>

  <?php include 'footer.php'; ?>
</body>
</html>
