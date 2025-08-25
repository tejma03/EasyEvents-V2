<?php
session_start();
require_once 'db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email   = trim($_POST['email']);
    $lozinka = $_POST['lozinka'];

    if (empty($email) || empty($lozinka)) {
        $error = "Sva polja su obavezna.";
    } else {
        $hash = password_hash($lozinka, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("INSERT INTO administratori (email, lozinka, kreiran, azuriran) VALUES (?, ?, NOW(), NOW())");
        $stmt->execute([$email, $hash]);

        $success = "Admin uspešno kreiran!";
    }
}
?>

<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Kreiranje admina</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

</head>
<body class="bg-light">
<div class="container py-5">
    <h2>Kreiranje novog admina</h2>

    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label>Email:</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Lozinka:</label>
            <input type="password" name="lozinka" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">Kreiraj admina</button>
    </form>
</div>
</body>
<?php include 'footer.php'; ?>
</html>
