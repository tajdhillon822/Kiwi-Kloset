<?php
// add.php — Add a new costume. The branch is chosen from the branches table.
require 'db.php';

$csrf   = csrf_token();   // starts the session; must run before any output
$ok     = false;
$errors = [];

// Branches for the dropdown
$branches = [];
try {
  $branches = db()->query("SELECT id, name FROM branches ORDER BY name")->fetchAll();
} catch (Throwable $e) {
  error_log('Kiwi Kloset add.php (branches): ' . $e->getMessage());
  $errors[] = "Could not load the branch list. Check the database setup.";
}
$branchIds = array_map('intval', array_column($branches, 'id'));

// Sticky form values (so the form repopulates after errors)
$vals = [
  'name'      => '',
  'category'  => '',
  'size'      => '',
  'rate'      => '',
  'branch_id' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach ($vals as $key => $_) {
    $raw = $_POST[$key] ?? '';
    $vals[$key] = is_string($raw) ? trim($raw) : '';
  }

  // ---- Validation
  if (!csrf_valid($_POST['csrf'] ?? '')) {
    $errors[] = "Your session expired. Please try again.";
  }

  if ($vals['name'] === '')     { $errors[] = "Name is required."; }
  if ($vals['category'] === '') { $errors[] = "Category is required."; }
  if ($vals['size'] === '')     { $errors[] = "Size is required."; }

  foreach (['name' => 'Name', 'category' => 'Category', 'size' => 'Size'] as $key => $label) {
    if (strlen($vals[$key]) > 255) { $errors[] = "$label must be 255 characters or fewer."; }
  }

  if ($vals['rate'] === '' || !is_numeric($vals['rate']) || (float)$vals['rate'] <= 0 || (float)$vals['rate'] > 99999999.99) {
    $errors[] = "Daily rate must be a positive number.";
  }

  if ($vals['branch_id'] === '' || !ctype_digit($vals['branch_id']) || !in_array((int)$vals['branch_id'], $branchIds, true)) {
    $errors[] = "Please choose a branch from the list.";
  }

  // ---- Insert if everything is valid
  if (!$errors) {
    try {
      $stmt = db()->prepare("
        INSERT INTO costumes (name, category, size, daily_rate, branch_id, is_available)
        VALUES (?, ?, ?, ?, ?, 1)
      ");
      $stmt->execute([
        $vals['name'],
        $vals['category'],
        $vals['size'],
        round((float)$vals['rate'], 2),
        (int)$vals['branch_id']
      ]);
      $ok = true;
      $_SESSION['csrf'] = bin2hex(random_bytes(32)); // one-time token: a refresh cannot resubmit
      $csrf = $_SESSION['csrf'];
    } catch (Throwable $e) {
      error_log('Kiwi Kloset add.php (insert): ' . $e->getMessage());
      $errors[] = "The costume could not be saved. Check the database setup.";
    }
  }
}

$branchName = '';
foreach ($branches as $b) {
  if ((string)$b['id'] === $vals['branch_id']) { $branchName = $b['name']; }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kiwi Kloset — Add Costume</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="bg-grid">
<?php nav('Add'); ?>

<section class="hero accent">
  <div class="container">
    <h1>Add a Costume</h1>
    <p class="lead">Register a new costume into the catalogue. All fields are required.</p>
  </div>
</section>

<main class="container">
  <div class="card elevation">
    <?php if ($ok): ?>
      <div class="alert success">✅ Costume added successfully.</div>
      <p class="m-sm">
        <strong>Name:</strong> <?=h($vals['name'])?> &nbsp;|&nbsp;
        <strong>Category:</strong> <?=h($vals['category'])?> &nbsp;|&nbsp;
        <strong>Size:</strong> <?=h($vals['size'])?> &nbsp;|&nbsp;
        <strong>Rate:</strong> $<?=h(number_format((float)$vals['rate'], 2))?> &nbsp;|&nbsp;
        <strong>Branch:</strong> <?=h($branchName)?>
      </p>
      <div class="actions">
        <a class="btn" href="add.php">Add Another</a>
        <a class="btn ghost" href="index.php">Back to Catalogue</a>
      </div>
    <?php else: ?>
      <?php if ($errors): ?>
        <div class="alert error">
          <strong>Please fix the following:</strong>
          <ul>
            <?php foreach ($errors as $e): ?>
              <li><?=h($e)?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="spacer"></div>
      <?php endif; ?>

      <form method="post" class="form-grid" novalidate>
        <input type="hidden" name="csrf" value="<?=h($csrf)?>">

        <div>
          <label for="name">Name</label>
          <input id="name" name="name" required maxlength="255" placeholder="e.g. Pirate Captain"
                 value="<?=h($vals['name'])?>">
        </div>

        <div>
          <label for="category">Category</label>
          <input id="category" name="category" required maxlength="255" placeholder="e.g. Historical"
                 value="<?=h($vals['category'])?>">
        </div>

        <div>
          <label for="size">Size</label>
          <input id="size" name="size" required maxlength="255" placeholder="e.g. Mens Medium"
                 value="<?=h($vals['size'])?>">
        </div>

        <div>
          <label for="rate">Daily Rate ($)</label>
          <input id="rate" name="rate" type="number" step="0.01" min="0.01" required
                 placeholder="e.g. 15.00" value="<?=h($vals['rate'])?>">
        </div>

        <div>
          <label for="branch_id">Branch</label>
          <select id="branch_id" name="branch_id" required>
            <option value="">Select a branch…</option>
            <?php foreach ($branches as $b): ?>
              <option value="<?=h($b['id'])?>"<?= (string)$b['id'] === $vals['branch_id'] ? ' selected' : '' ?>><?=h($b['name'])?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="actions">
          <button type="submit">Add Costume</button>
          <a class="btn ghost" href="index.php">Back to Catalogue</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
