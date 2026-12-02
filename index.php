<?php
require 'db.php';
$q = in_get_string('q');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kiwi Kloset — All Costumes</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="bg-grid">
<?php nav('Home'); ?>

<section class="hero">
  <div class="container">
    <h1>Costume Catalogue</h1>
    <p class="lead">Browse the full inventory. Use <strong>Rentals</strong> to view history or <strong>Add</strong> to register a new costume.</p>
  </div>
</section>

<main class="container">
  <div class="card elevation">
    <form method="get" class="search-form">
      <label for="q">Search by name or category</label>
      <div class="actions">
        <input type="search" id="q" name="q" maxlength="100" value="<?=h($q)?>" placeholder="e.g. Halloween or Jedi">
        <button type="submit">Search</button>
        <?php if ($q !== ''): ?><a class="btn ghost" href="index.php">Clear</a><?php endif; ?>
      </div>
    </form>
  </div>

  <div class="spacer"></div>

  <div class="card elevation">
    <?php
    try {
      if ($q !== '') {
        // Escape % and _ so they are searched literally, then bind the value as a parameter.
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $st = db()->prepare("
          SELECT id, name, category, size, daily_rate, is_available
          FROM costumes
          WHERE name LIKE ? OR category LIKE ?
          ORDER BY id ASC
        ");
        $st->execute([$like, $like]);
      } else {
        $st = db()->query("SELECT id, name, category, size, daily_rate, is_available FROM costumes ORDER BY id ASC");
      }
      $rows = $st->fetchAll();
      if ($rows) {
        echo '<p class="muted small">' . count($rows) . ' costume(s)' . ($q !== '' ? ' matching "' . h($q) . '"' : '') . '</p>';
        echo '<div class="table-wrap"><table class="table fancy"><thead><tr>
          <th>ID</th><th>Name</th><th>Category</th><th>Size</th><th>Rate</th><th>Status</th>
        </tr></thead><tbody>';
        foreach ($rows as $r) {
          $badge = $r['is_available'] ? '<span class="chip success">Available</span>' : '<span class="chip">Unavailable</span>';
          echo '<tr>
            <td>' . h($r['id']) . '</td>
            <td>' . h($r['name']) . '</td>
            <td>' . h($r['category']) . '</td>
            <td>' . h($r['size']) . '</td>
            <td>$' . h(number_format((float)$r['daily_rate'], 2)) . '</td>
            <td>' . $badge . '</td>
          </tr>';
        }
        echo '</tbody></table></div>';
      } else {
        echo '<div class="empty">No costumes found.</div>';
      }
    } catch (Throwable $e) {
      error_log('Kiwi Kloset index.php: ' . $e->getMessage());
      echo '<div class="alert error">Could not load costumes. Check the database setup.</div>';
    }
    ?>
  </div>
</main>
</body>
</html>
