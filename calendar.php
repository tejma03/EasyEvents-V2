<?php
session_start();
require_once 'db.php';
date_default_timezone_set('Europe/Belgrade');
setlocale(LC_TIME, 'sr_RS.UTF-8', 'sr_RS.utf8', 'sr_RS', 'Serbian');

$month = isset($_GET['month']) ? max(1, min(12, intval($_GET['month']))) : intval(date('n'));
$year  = isset($_GET['year'])  ? intval($_GET['year']) : intval(date('Y'));

$timestamp      = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth    = intval(date("t", $timestamp));
$startDayOfWeek = intval(date("w", $timestamp));
$monthTitle     = strftime('%B %Y', $timestamp);

$isGuest = (isset($_SESSION['uloga']) && $_SESSION['uloga'] === 'gost');

$stmt = $pdo->prepare("
  SELECT id, datum_vreme, naslov, opis
  FROM dogadjaji
  WHERE MONTH(datum_vreme) = ? AND YEAR(datum_vreme) = ?
");
$stmt->execute([$month, $year]);
$eventData = $stmt->fetchAll(PDO::FETCH_ASSOC);
$eventsByDate = [];
foreach ($eventData as $event) {
    $dateKey = date('Y-m-d', strtotime($event['datum_vreme']));
    $eventsByDate[$dateKey][] = $event;
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
  <meta charset="UTF-8">
  <title>Kalendar Događaja</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <style>
    body {
      background: url('pozadinaa.png') no-repeat center center fixed;
      background-size: cover;
      font-family: 'Segoe UI', sans-serif;
      color: #fff;
    }

    .back-btn {
      position: absolute;
      top: 20px;
      left: 20px;
      z-index: 10;
    }

    .calendar-wrapper {
      max-width: 1000px;
      margin: 80px auto 50px auto;
      padding: 40px;
      background: rgba(0, 0, 0, 0.6);
      border-radius: 15px;
      box-shadow: 0 0 30px rgba(0,0,0,0.8);
    }

    .calendar-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
    }

    .calendar-header h2 {
      font-size: 28px;
      text-transform: capitalize;
    }

    .calendar-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 10px;
    }

    .calendar-grid .day-name,
    .calendar-grid .day {
      display: flex;
      justify-content: center;
      align-items: center;
      height: 70px;
      border: 1px solid rgba(255, 255, 255, 0.3);
      border-radius: 10px;
      font-size: 18px;
      transition: 0.2s;
      user-select: none;
    }

    .calendar-grid .day-name {
      background: rgba(255,255,255,0.1);
      font-weight: bold;
    }

    .calendar-grid .day:hover {
      background: rgba(255,255,255,0.15);
      cursor: pointer;
    }

    .calendar-grid .today {
      background: #0d6efd;
      font-weight: bold;
      color: #fff;
    }

    .calendar-grid .has-event {
      background-color: #28a745 !important;
      color: #fff;
      font-weight: bold;
    }

    .calendar-grid .event-past {
      background-color: #dc3545 !important; 
      color: #fff;
      font-weight: bold;
    }

    @media (max-width: 768px) {
      .calendar-grid .day-name,
      .calendar-grid .day {
        font-size: 14px;
        height: 60px;
      }
      .calendar-header h2 {
        font-size: 22px;
      }
    }
  </style>
</head>
<body>

<div class="back-btn">
  <a href="index.php" class="btn btn-outline-light">&larr; Nazad</a>
</div>

<div class="calendar-wrapper">
  <div class="calendar-header">
    <a href="?month=<?= ($month == 1 ? 12 : $month - 1) ?>&year=<?= ($month == 1 ? $year - 1 : $year) ?>" class="btn btn-primary">
      Prethodni mesec
    </a>
    <h2><?= htmlspecialchars($monthTitle, ENT_QUOTES, 'UTF-8') ?></h2>
    <a href="?month=<?= ($month == 12 ? 1 : $month + 1) ?>&year=<?= ($month == 12 ? $year + 1 : $year) ?>" class="btn btn-primary">
      Sledeći mesec
    </a>
  </div>

  <div class="calendar-grid">
    <?php
      $days = ['Ned', 'Pon', 'Uto', 'Sre', 'Čet', 'Pet', 'Sub'];
      foreach ($days as $d) {
          echo "<div class='day-name'>$d</div>";
      }
      for ($i = 0; $i < $startDayOfWeek; $i++) {
          echo "<div class='day'></div>";
      }
      $today = date('Y-m-d');
      $nowTs = time();
      for ($day = 1; $day <= $daysInMonth; $day++) {
          $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
          $classes = ['day'];

          if ($today === $dateStr) {
              $classes[] = 'today';
          }

          if (isset($eventsByDate[$dateStr])) {
              if ($dateStr < $today) {
                  $classes[] = 'event-past';
              } elseif ($dateStr === $today) {
                  $allPast = true;
                  foreach ($eventsByDate[$dateStr] as $e) {
                      if (strtotime($e['datum_vreme']) >= $nowTs) {
                          $allPast = false; break;
                      }
                  }
                  $classes[] = $allPast ? 'event-past' : 'has-event';
              } else {
                  $classes[] = 'has-event';
              }
          }

          echo "<div class='" . implode(' ', $classes) . "' data-date='$dateStr'>$day</div>";
      }
    ?>
  </div>

  <div id="event-details" class="text-center mt-4">
    <h3>Detalji Događaja</h3>
    <p>Odaberite datum da vidite informacije o događajima.</p>
  </div>
</div>

<script>
  document.querySelectorAll('.day').forEach(day => {
    day.addEventListener('click', () => {
      const date = day.getAttribute('data-date');
      const eventData = <?php echo json_encode($eventsByDate, JSON_UNESCAPED_UNICODE); ?>;
      const isGuest   = <?php echo json_encode($isGuest); ?>;
      const container = document.getElementById('event-details');

      if (eventData[date]) {
        const details = eventData[date].map(e => {
          return `
            <h5>Naslov: ${e.naslov}</h5>
            <p><strong>Opis:</strong> ${e.opis}</p>
            <p><strong>Datum:</strong> ${date}</p>
            ${
              isGuest
                ? `<div class="alert alert-warning mt-2 text-center">
                     <p>Morate se registrovati kako biste videli detalje.</p>
                     <a href="register.php" class="btn btn-sm btn-primary mt-2">Registruj se</a>
                   </div>`
                : `<a href="event_details.php?id=${e.id}" class="btn btn-primary mt-2">Više detalja</a>`
            }
          `;
        }).join("<hr>");
        container.innerHTML = `<h3>Detalji Događaja</h3>${details}`;
      } else {
        container.innerHTML = `<h3>Detalji Događaja</h3><p>Nema događaja za izabrani datum.</p>`;
      }
    });
  });
</script>
</body>
<?php include 'footer.php'; ?>
</html>
