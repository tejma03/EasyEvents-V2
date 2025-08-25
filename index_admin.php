<?php
session_start();
require_once 'db.php';

$isAdmin = false;
$adminId = null;

if (isset($_SESSION['admin_id'])) {
    $isAdmin = true;
    $adminId = (int)$_SESSION['admin_id'];
} elseif (isset($_SESSION['uloga']) && strtolower($_SESSION['uloga']) === 'administrator') {
    $isAdmin = true;
    $adminId = (int)($_SESSION['korisnik_id'] ?? 0);
}
if (!$isAdmin) {
    header('Location: login.php');
    exit;
}

$flash = ['type'=>'', 'msg'=>''];

function tableExists(PDO $pdo, string $table): bool {
    $q = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_name = ?
    ");
    $q->execute([$table]);
    return (int)$q->fetchColumn() > 0;
}

function logAdmin($pdo, $adminId, $msg) {
    $stmt = $pdo->prepare("INSERT INTO log_admin_aktivnosti (administrator_id, akcija, datum_vreme) VALUES (?, ?, NOW())");
    $stmt->execute([$adminId, $msg]);
}

try {
    if (isset($_POST['delete_event']) && isset($_POST['razlog'])) {
        $eventId = (int)$_POST['delete_event'];
        $razlog  = trim((string)$_POST['razlog']);

        if (mb_strlen($razlog) < 5) {
            throw new Exception('Razlog brisanja je prekratak (min 5 karaktera).');
        }
        if (mb_strlen($razlog) > 2000) {
            throw new Exception('Razlog brisanja je predugačak (max 2000 karaktera).');
        }

        $pdo->beginTransaction();
        $s = $pdo->prepare("
            SELECT d.id, d.naslov, k.email AS vlasnik_email
            FROM dogadjaji d
            JOIN korisnici k ON k.id = d.korisnik_id
            WHERE d.id = ? FOR UPDATE
        ");
        $s->execute([$eventId]);

        if (!$ev = $s->fetch(PDO::FETCH_ASSOC)) {
            $pdo->rollBack();
            throw new Exception('Događaj nije pronađen.');
        }

        $ins = $pdo->prepare("
            INSERT INTO brisanja_dogadjaja (dogadjaj_id, administrator_id, naslov, vlasnik_email, razlog, kreiran)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $ins->execute([$eventId, $adminId, $ev['naslov'], $ev['vlasnik_email'], $razlog]);

        $pdo->prepare("DELETE FROM zvanice WHERE dogadjaj_id=?")->execute([$eventId]);
        $pdo->prepare("DELETE FROM lista_zelja WHERE dogadjaj_id=?")->execute([$eventId]);

        if (tableExists($pdo, 'aktivnosti')) {
            $pdo->prepare("DELETE FROM aktivnosti WHERE dogadjaj_id=?")->execute([$eventId]);
        }
        if (tableExists($pdo, 'dodatne_informacije')) {
            $pdo->prepare("DELETE FROM dodatne_informacije WHERE dogadjaj_id=?")->execute([$eventId]);
        }
        if (tableExists($pdo, 'vlasnik')) {
            $pdo->prepare("DELETE FROM vlasnik WHERE dogadjaj_id=?")->execute([$eventId]);
        }

        $pdo->prepare("DELETE FROM dogadjaji WHERE id=?")->execute([$eventId]);

        logAdmin(
            $pdo,
            $adminId,
            "Obrisan događaj #{$ev['id']} ({$ev['naslov']}) – vlasnik {$ev['vlasnik_email']}. Razlog: " .
            mb_substr($razlog, 0, 250) . (mb_strlen($razlog) > 250 ? '…' : '')
        );

        $pdo->commit();
        $flash = ['type'=>'success','msg'=>'Događaj je obrisan i razlog je sačuvan.'];
    }

    if (isset($_GET['event']) && isset($_GET['set'])) {
        $eventId = (int)$_GET['event'];
        $set     = $_GET['set'];

        if (!in_array($set, ['na cekanju','odobren','blokiran'], true)) {
            throw new Exception('Nepoznat status događaja.');
        }

        $s = $pdo->prepare("SELECT d.id, d.naslov, k.email vlasnik_email
                            FROM dogadjaji d JOIN korisnici k ON k.id=d.korisnik_id
                            WHERE d.id=?");
        $s->execute([$eventId]);
        if ($row = $s->fetch(PDO::FETCH_ASSOC)) {
            $u = $pdo->prepare("UPDATE dogadjaji SET status=?, azuriran=NOW() WHERE id=?");
            $u->execute([$set, $eventId]);
            logAdmin($pdo, $adminId, "Promenjen status događaja #{$row['id']} ({$row['naslov']}) na '{$set}' (vlasnik {$row['vlasnik_email']}).");
            $flash = ['type'=>'success','msg'=>"Status događaja postavljen na '{$set}'."];
        } else {
            $flash = ['type'=>'danger','msg'=>'Događaj nije pronađen.'];
        }
    }

    if (isset($_GET['user']) && isset($_GET['ustatus'])) {
        $userId = (int)$_GET['user'];
        $ust    = $_GET['ustatus'];

        if (!in_array($ust, ['na cekanju','odobren','blokiran'], true)) {
            throw new Exception('Nepoznat status korisnika.');
        }

        $s = $pdo->prepare("SELECT id, email FROM korisnici WHERE id=?");
        $s->execute([$userId]);
        if ($u = $s->fetch(PDO::FETCH_ASSOC)) {
            $pdo->prepare("UPDATE korisnici SET status=?, azuriran=NOW() WHERE id=?")->execute([$ust, $userId]);
            logAdmin($pdo, $adminId, "Promenjen status korisnika #{$u['id']} ({$u['email']}) na '{$ust}'.");
            $flash = ['type'=>'success','msg'=>"Status korisnika postavljen na '{$ust}'."];
        } else {
            $flash = ['type'=>'danger','msg'=>'Korisnik nije pronađen.'];
        }
    }

    if (isset($_GET['promote_admin'])) {
        $userId = (int)$_GET['promote_admin'];
        $s = $pdo->prepare("SELECT id, email, uloga FROM korisnici WHERE id=?");
        $s->execute([$userId]);
        if ($u = $s->fetch(PDO::FETCH_ASSOC)) {
            if (strtolower($u['uloga']) === 'administrator') {
                $flash = ['type'=>'info','msg'=>"Korisnik #{$u['id']} je već administrator."];
            } else {
                $upd = $pdo->prepare("UPDATE korisnici SET uloga='administrator', status='odobren', azuriran=NOW() WHERE id=?");
                $upd->execute([$userId]);
                logAdmin($pdo, $adminId, "Korisnik #{$u['id']} ({$u['email']}) promovisan u administratora.");
                $flash = ['type'=>'success','msg'=>"Korisnik #{$u['id']} postavljen za administratora."];
            }
        } else {
            $flash = ['type'=>'danger','msg'=>'Korisnik nije pronađen.'];
        }
    }

    if (isset($_GET['delete_user'])) {
        $userId = (int)$_GET['delete_user'];

        $pdo->beginTransaction();
        $s = $pdo->prepare("SELECT id, email FROM korisnici WHERE id=? FOR UPDATE");
        $s->execute([$userId]);
        if ($u = $s->fetch(PDO::FETCH_ASSOC)) {
            $evIds = $pdo->prepare("SELECT id FROM dogadjaji WHERE korisnik_id=?");
            $evIds->execute([$userId]);
            $ids = $evIds->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $eid) {
                $pdo->prepare("DELETE FROM zvanice WHERE dogadjaj_id=?")->execute([$eid]);
                $pdo->prepare("DELETE FROM lista_zelja WHERE dogadjaj_id=?")->execute([$eid]);

                if (tableExists($pdo, 'aktivnosti')) {
                    $pdo->prepare("DELETE FROM aktivnosti WHERE dogadjaj_id=?")->execute([$eid]);
                }
                if (tableExists($pdo, 'dodatne_informacije')) {
                    $pdo->prepare("DELETE FROM dodatne_informacije WHERE dogadjaj_id=?")->execute([$eid]);
                }
                if (tableExists($pdo, 'vlasnik')) {
                    $pdo->prepare("DELETE FROM vlasnik WHERE dogadjaj_id=?")->execute([$eid]);
                }

                $pdo->prepare("DELETE FROM dogadjaji WHERE id=?")->execute([$eid]);
            }
            $pdo->prepare("DELETE FROM korisnici WHERE id=?")->execute([$userId]);

            logAdmin($pdo, $adminId, "Obrisan korisnik #{$u['id']} ({$u['email']}) i svi njegovi događaji.");
            $pdo->commit();
            $flash = ['type'=>'success','msg'=>'Korisnik je obrisan.'];
        } else {
            $pdo->rollBack();
            $flash = ['type'=>'danger','msg'=>'Korisnik nije pronađen.'];
        }
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $flash = ['type'=>'danger','msg'=>'Greška: '.$e->getMessage()];
}

$events = $pdo->query("
    SELECT d.*, k.email AS vlasnik_email
    FROM dogadjaji d
    JOIN korisnici k ON k.id = d.korisnik_id
    ORDER BY d.kreiran DESC
")->fetchAll(PDO::FETCH_ASSOC);

$users = $pdo->query("
    SELECT id, email, uloga, status, kreiran, azuriran
    FROM korisnici
    ORDER BY kreiran DESC
")->fetchAll(PDO::FETCH_ASSOC);

$lastDeletes = $pdo->query("
    SELECT id, dogadjaj_id, administrator_id, naslov, vlasnik_email, 
           LEFT(razlog, 200) AS razlog_short, kreiran
    FROM brisanja_dogadjaja
    ORDER BY kreiran DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <title>Admin panel – EasyEvent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background:#0b0b0b; color:#fff; }
        .container-fluid { padding: 30px; }
        .card { background:#151515; border:1px solid #222; }
        .table thead th { color:#ccc; }
        .btn-xs { padding:.2rem .45rem; font-size:.8rem; }
        .badge-pending { background:#6c757d; }
        .badge-approved { background:#198754; }
        .badge-blocked { background:#7a7a7a; }
        .modal-content { background:#151515; color:#fff; border:1px solid #222; }
        .form-control { background:#0f0f0f; color:#fff; border:1px solid #333; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Admin panel</h2>
        <div>
            <a href="index.php" class="btn btn-outline-light me-2">Nazad na sajt</a>
            <a href="logout.php" class="btn btn-outline-danger">Odjava</a>
        </div>
    </div>

    <?php if ($flash['msg']): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="card mb-5">
        <div class="card-body">
            <h4 class="mb-3" style="color: #fff;">Svi događaji</h4>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Naslov</th>
                        <th>Vlasnik</th>
                        <th>Datum</th>
                        <th>Status</th>
                        <th>Kreiran</th>
                        <th>Akcije</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($events as $e): ?>
                        <tr>
                            <td><?= (int)$e['id'] ?></td>
                            <td><?= htmlspecialchars($e['naslov']) ?></td>
                            <td><?= htmlspecialchars($e['vlasnik_email']) ?></td>
                            <td><?= date('d.m.Y. H:i', strtotime($e['datum_vreme'])) ?></td>
                            <td>
                                <?php
                                $status = $e['status'];
                                $badge = $status === 'odobren' ? 'badge-approved' : ($status === 'blokiran' ? 'badge-blocked' : 'badge-pending');
                                ?>
                                <span class="badge <?= $badge ?>"><?= htmlspecialchars($status) ?></span>
                            </td>
                            <td><?= date('d.m.Y. H:i', strtotime($e['kreiran'])) ?></td>
                            <td class="d-flex flex-wrap gap-2">
                                <a href="event_details.php?id=<?= (int)$e['id'] ?>" class="btn btn-outline-light btn-xs">Pregled</a>
                                <a href="edit_event.php?id=<?= (int)$e['id'] ?>" class="btn btn-primary btn-xs">Izmeni</a>
                                <?php if ($status !== 'odobren'): ?>
                                    <a href="?event=<?= (int)$e['id'] ?>&set=odobren" class="btn btn-success btn-xs">Odobri</a>
                                <?php endif; ?>
                                <?php if ($status !== 'blokiran'): ?>
                                    <a href="?event=<?= (int)$e['id'] ?>&set=blokiran" class="btn btn-warning btn-xs">Blokiraj</a>
                                <?php endif; ?>

                                <button type="button"
                                        class="btn btn-danger btn-xs"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalDeleteEvent"
                                        data-event-id="<?= (int)$e['id'] ?>"
                                        data-event-title="<?= htmlspecialchars($e['naslov'], ENT_QUOTES) ?>">
                                    Obriši
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$events): ?>
                        <tr><td colspan="7" class="text-center text-muted">Nema događaja.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h4 class="mb-3" style="color: #fff;">Korisnici</h4>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Email</th>
                        <th>Uloga</th>
                        <th>Status</th>
                        <th>Kreiran</th>
                        <th>Poslednja izmena</th>
                        <th>Akcije</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php $isUserAdmin = (strtolower($u['uloga']) === 'administrator'); ?>
                        <tr>
                            <td><?= (int)$u['id'] ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['uloga']) ?></td>
                            <td>
                                <?php
                                $ust = $u['status'];
                                $ubadge = $ust === 'odobren' ? 'badge-approved' : ($ust === 'blokiran' ? 'badge-blocked' : 'badge-pending');
                                ?>
                                <span class="badge <?= $ubadge ?>"><?= htmlspecialchars($ust) ?></span>
                            </td>
                            <td><?= date('d.m.Y. H:i', strtotime($u['kreiran'])) ?></td>
                            <td><?= date('d.m.Y. H:i', strtotime($u['azuriran'])) ?></td>
                            <td class="d-flex flex-wrap gap-2">
                                <?php if ($ust !== 'odobren'): ?>
                                    <a href="?user=<?= (int)$u['id'] ?>&ustatus=odobren" class="btn btn-success btn-xs">Odobri</a>
                                <?php endif; ?>
                                <?php if ($ust !== 'blokiran'): ?>
                                    <a href="?user=<?= (int)$u['id'] ?>&ustatus=blokiran" class="btn btn-warning btn-xs">Blokiraj</a>
                                <?php endif; ?>

                                <?php if (!$isUserAdmin): ?>
                                    <a href="?promote_admin=<?= (int)$u['id'] ?>"
                                       class="btn btn-info btn-xs"
                                       onclick="return confirm('Postaviti korisnika #<?= (int)$u['id'] ?> za administratora?');">
                                        Postavi admina
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-info">Admin</span>
                                <?php endif; ?>

                                <a href="?delete_user=<?= (int)$u['id'] ?>" class="btn btn-danger btn-xs"
                                   onclick="return confirm('Obrisati korisnika #<?= (int)$u['id'] ?> i sve njegove događaje?');">Obriši</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$users): ?>
                        <tr><td colspan="7" class="text-center text-muted">Nema korisnika.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <small class="text-muted">Status korisnika: na čekanju / odobren / blokiran.</small>
        </div>
    </div>

    <div class="card mt-5">
      <div class="card-body">
        <h4 class="mb-3" style="color:#fff;">Skorašnja brisanja događaja</h4>
        <div class="table-responsive">
          <table class="table table-dark table-hover align-middle">
            <thead>
              <tr>
                <th>#</th><th>Dogadjaj ID</th><th>Naslov</th><th>Vlasnik</th><th>Admin ID</th><th>Razlog (skraćeno)</th><th>Vreme</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($lastDeletes as $d): ?>
              <tr>
                <td><?= (int)$d['id'] ?></td>
                <td><?= (int)$d['dogadjaj_id'] ?></td>
                <td><?= htmlspecialchars($d['naslov']) ?></td>
                <td><?= htmlspecialchars($d['vlasnik_email']) ?></td>
                <td><?= (int)$d['administrator_id'] ?></td>
                <td><?= htmlspecialchars($d['razlog_short']) ?><?= strlen($d['razlog_short'])===200?'…':'' ?></td>
                <td><?= date('d.m.Y. H:i', strtotime($d['kreiran'])) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (!$lastDeletes): ?>
                <tr><td colspan="7" class="text-center text-muted">Nema zapisa.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
</div>

<div class="modal fade" id="modalDeleteEvent" tabindex="-1" aria-labelledby="modalDeleteEventLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content" onsubmit="return confirm('Definitivno obrisati događaj?');">
      <div class="modal-header">
        <h5 class="modal-title" id="modalDeleteEventLabel">Obriši događaj</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Zatvori"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="delete_event" id="delete_event_id" value="">
        <div class="mb-2 small text-muted" id="delete_event_info"></div>
        <label for="razlog" class="form-label">Razlog brisanja <span class="text-danger">*</span></label>
        <textarea name="razlog" id="razlog" class="form-control" rows="4" minlength="5" maxlength="2000" required
                  placeholder="Kratko objasnite zašto se događaj briše..."></textarea>
        <small class="text-muted">Min 5, max 2000 karaktera.</small>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Odustani</button>
        <button type="submit" class="btn btn-danger">Obriši</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('modalDeleteEvent').addEventListener('show.bs.modal', function (event) {
  const button = event.relatedTarget;
  const id = button.getAttribute('data-event-id');
  const title = button.getAttribute('data-event-title');

  this.querySelector('#delete_event_id').value = id;
  this.querySelector('#delete_event_info').textContent = `Događaj #${id} — ${title}`;
  this.querySelector('#razlog').value = '';
});
</script>
</body>
<?php include 'footer.php'; ?>
</html>
