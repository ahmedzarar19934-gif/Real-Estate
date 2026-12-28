<?php
require 'includes/functions.php';

$sql = "SELECT p.*, (SELECT GROUP_CONCAT(image_path ORDER BY image_id SEPARATOR '|') FROM property_images WHERE property_id = p.property_id) AS all_images
        FROM properties p WHERE p.status = 'available'";
$params = []; $types = "";
$q = trim($_GET['q'] ?? ''); $loc = trim($_GET['location'] ?? ''); $type = $_GET['type'] ?? '';
$min = $_GET['min_price'] ?? ''; $max = $_GET['max_price'] ?? '';

if ($q !== '') { $sql .= " AND (p.title LIKE ? OR p.location LIKE ? OR p.address LIKE ?)"; $like = "%$q%"; array_push($params, $like, $like, $like); $types .= "sss"; }
if ($loc !== '') { $sql .= " AND p.location = ?"; $params[] = $loc; $types .= "s"; }
if (in_array($type, ['house','apartment','plot','commercial'], true)) { $sql .= " AND p.property_type = ?"; $params[] = $type; $types .= "s"; }
if (is_numeric($min)) { $sql .= " AND p.price >= ?"; $params[] = $min; $types .= "d"; }
if (is_numeric($max)) { $sql .= " AND p.price <= ?"; $params[] = $max; $types .= "d"; }
$sql .= " ORDER BY p.created_at DESC, p.property_id DESC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
// Cover = first photo whose file really exists on disk
foreach ($rows as &$r) {
    $r['cover'] = '';
    foreach (explode('|', (string)$r['all_images']) as $path) {
        if ($path !== '' && is_file(__DIR__ . '/' . $path)) { $r['cover'] = $path; break; }
    }
}
unset($r);
$locations = $conn->query("SELECT DISTINCT location FROM properties ORDER BY location")->fetch_all(MYSQLI_ASSOC);

$base = ''; $area = 'public'; $title = 'Properties';
include 'includes/header.php';
?>
<main>
<section class="hero"><div class="container">
  <h1>Find the property that suits you</h1>
  <p>Houses, apartments, plots and commercial properties in one place. Search, filter and send an enquiry directly.</p>
</div></section>
<div class="container">
<form method="GET" class="filter-bar row g-3 align-items-end">
  <div class="col-lg-3"><label for="f-q">Search</label><input id="f-q" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Title or location"></div>
  <div class="col-6 col-lg-2"><label for="f-location">Location</label>
    <select id="f-location" name="location" class="form-select"><option value="">All</option>
      <?php foreach ($locations as $l): ?><option value="<?= e($l['location']) ?>" <?= $loc === $l['location'] ? 'selected' : '' ?>><?= e($l['location']) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-lg-2"><label for="f-type">Type</label>
    <select id="f-type" name="type" class="form-select"><option value="">All</option>
      <?php foreach (['house','apartment','plot','commercial'] as $t): ?><option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-lg-2"><label for="f-min">Min price</label><input id="f-min" type="number" min="0" name="min_price" value="<?= e($min) ?>" class="form-control"></div>
  <div class="col-6 col-lg-2"><label for="f-max">Max price</label><input id="f-max" type="number" min="0" name="max_price" value="<?= e($max) ?>" class="form-control"></div>
  <div class="col-lg-1 d-grid gap-1"><button class="btn btn-main">Search</button></div>
  <div class="col-12 text-end"><a href="index.php" class="small">Reset filters</a></div>
</form>

<div class="d-flex justify-content-between align-items-center my-4">
  <h2 class="h4 m-0">Available properties</h2>
  <span class="text-muted"><?= count($rows) ?> <?= count($rows) === 1 ? 'property' : 'properties' ?></span>
</div>
<div class="row g-4">
<?php if (!$rows): ?>
  <div class="col-12 empty"><h3>No properties found</h3><p>Try removing some filters.</p></div>
<?php endif; ?>
<?php foreach ($rows as $p): ?>
  <div class="col-md-6 col-lg-4"><article class="prop-card">
    <img src="<?= e($p['cover'] ?: 'images/none.jpg') ?>" onerror="fallback(this)" alt="<?= e($p['title']) ?>">
    <div class="body">
      <div class="mb-2"><span class="badge badge-type"><?= e(ucfirst($p['property_type'])) ?></span></div>
      <h3><?= e($p['title']) ?></h3>
      <p class="text-muted mb-2"><?= e($p['address'] ?: $p['location']) ?></p>
      <div class="price mb-3"><?= money($p['price']) ?></div>
      <a class="btn btn-main mt-auto" href="property.php?id=<?= (int)$p['property_id'] ?>">View details</a>
    </div>
  </article></div>
<?php endforeach; ?>
</div>
</div></main>
<?php include 'includes/footer.php'; ?>
