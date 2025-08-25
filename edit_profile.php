<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['korisnik_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['korisnik_id'];

$error = '';
$success = '';

$stmt = $pdo->prepare("SELECT * FROM korisnici WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $lozinka = $_POST['lozinka'];
    $nickname = trim($_POST['nickname']);
    $biografija = trim($_POST['biografija']);
    $slika = $_POST['slika'] ?? 'default.jpg';

    if (empty($email)) {
        $error = "Email je obavezan.";
    } else {
        $updateQuery = "UPDATE korisnici SET email = ?, nickname = ?, biografija = ?, slika = ?";
        $params = [$email, $nickname, $biografija, $slika];

        if (!empty($lozinka)) {
            $updateQuery .= ", lozinka = ?";
            $params[] = password_hash($lozinka, PASSWORD_DEFAULT);
        }

        $updateQuery .= ", azuriran = NOW() WHERE id = ?";
        $params[] = $userId;

        $stmt = $pdo->prepare($updateQuery);
        $stmt->execute($params);
        $success = "Profil uspešno ažuriran!";
    }
}
?>

<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Izmeni profil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        body {
            background: url('pozadinaa.png') no-repeat center center fixed;
            background-size: cover;
        }
        .form-container {
            background: rgba(0, 0, 0, 0.8);
            padding: 30px;
            border-radius: 15px;
            max-width: 600px;
            margin: 60px auto;
            color: white;
        }
        .form-label {
            color: #ddd;
        }
        .avatar-option {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid transparent;
            transition: border 0.2s;
        }
        .avatar-option:hover {
            border-color: #0d6efd;
            cursor: pointer;
        }
        input[type="radio"]:checked + img {
            border-color: #0d6efd;
        }
    </style>
</head>
<body>

<div class="form-container">
    <h2 class="mb-4 text-center">Izmeni profil</h2>

    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Nadimak</label>
            <input type="text" name="nickname" class="form-control" value="<?= htmlspecialchars($user['nickname'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Biografija</label>
            <textarea name="biografija" class="form-control"><?= htmlspecialchars($user['biografija'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label d-block">Izaberi avatar:</label>
            <?php
            $slike = ['default.jpg', 'img1.jpg', 'img2.jpg', 'img3.jpg', 'img4.jpg'];
            foreach ($slike as $img):
            ?>
                <label>
                    <input type="radio" name="slika" value="<?= $img ?>" style="display:none" <?= $user['slika'] === $img ? 'checked' : '' ?>>
                    <img src="img/<?= $img ?>" class="avatar-option">
                </label>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="btn btn-primary">Sačuvaj izmene</button>
        <a href="profile.php" class="btn btn-light">Nazad</a>
    </form>
</div>

</body>
<?php include 'footer.php'; ?>
</html>
