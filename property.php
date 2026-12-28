<?php
require 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$st = $conn->prepare("SELECT * FROM properties WHERE property_id = ?");
$st->bind_param("i", $id); $st->execute();
$p = $st->get_result()->fetch_assoc();

$base = ''; $area = 'public';
if (!$p) {
    http_response_code(404); $title = 'Not found'; include 'includes/header.php';
    echo '<main class="container py-5 empty"><h2>Property not found</h2><a href="index.php">Back to listings</a></main>';
    include 'includes/footer.php'; exit;
}
$si = $conn->prepare("SELECT image_path FROM property_images WHERE property_id = ? ORDER BY image_id");
$si->bind_param("i", $id); $si->execute();
$imgs = array_column($si->get_result()->fetch_all(MYSQLI_ASSOC), 'image_path');
// keep only photos whose file really exists
$imgs = array_values(array_filter($imgs, fn($x) => is_file(__DIR__ . '/' . $x)));
if (!$imgs) $imgs = ['images/none.jpg'];

// ---- Enquiry form (server-side validation) ----
$err = []; $old = ['name' => '', 'email' => '', 'phone' => '', 'message' => ''];
$uid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
if ($uid && $_SERVER['REQUEST_METHOD'] !== 'POST') {   // logged-in user: pre-fill the form
    $su = $conn->prepare("SELECT full_name, email, phone FROM users WHERE user_id = ?");
    $su->bind_param("i", $uid); $su->execute();
    if ($u = $su->get_result()->fetch_assoc()) { $old['name'] = $u['full_name']; $old['email'] = $u['email']; $old['phone'] = (string)$u['phone']; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $_) $old[$k] = trim($_POST[$k] ?? '');
    if ($old['name'] === '') $err['name'] = 'Please enter your name.';
    if ($old['message'] === '') $err['message'] = 'Please enter a message.';
    if ($old['email'] === '' && $old['phone'] === '') {
        $err['email'] = $err['phone'] = 'Enter an email or a phone number.';
    } else {
        if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Please enter a valid email.';
        if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $old['phone'])) $err['phone'] = 'Phone may contain digits only.';
    }
    if (!$err) {
        $ins = $conn->prepare("INSERT INTO enquiries (property_id, user_id, name, email, phone, message) VALUES (?,?,?,?,?,?)");
        $ins->bind_param("iissss", $id, $uid, $old['name'], $old['email'], $old['phone'], $old['message']);
        $ins->execute();
        flash('Enquiry sent. We will contact you soon.');
        header("Location: property.php?id=$id"); exit;
    }
}
$title = $p['title'];
include 'includes/header.php';
$cls = fn($k) => isset($err[$k]) ? 'is-invalid' : '';
?>
<main class="container py-4">
<a href="index.php">&larr; All properties</a>
<div class="row g-4 mt-1">
  <div class="col-lg-7">
    <img id="main-img" class="gallery-main mb-2" src="<?= e($imgs[0]) ?>" onerror="fallback(this)" alt="<?= e($p['title']) ?>">
    <div class="thumbs d-flex gap-2 flex-wrap">
      <?php foreach ($imgs as $i => $im): ?><img src="<?= e($im) ?>" onerror="fallback(this)" class="<?= $i === 0 ? 'on' : '' ?>" alt="Photo <?= $i + 1 ?>"><?php endforeach; ?>
    </div>
    <h1 class="h2 mt-4"><?= e($p['title']) ?></h1>
    <p class="text-muted"><?= e($p['address'] ?: $p['location']) ?> &middot; <?= e(ucfirst($p['property_type'])) ?> &middot; <?= e(ucfirst($p['status'])) ?></p>
    <div class="price fs-3 mb-3"><?= money($p['price']) ?></div>
    <p><?= nl2br(e($p['description'])) ?></p>
    <h2 class="h5 mt-4">Location</h2>
    <p class="mb-2"><?= e($p['address'] ?: $p['location']) ?></p>
    <iframe title="Map" class="w-100 border-0 rounded" height="300" loading="lazy"
      src="https://maps.google.com/maps?q=<?= urlencode($p['address'] ?: $p['location']) ?>&output=embed"></iframe>
  </div>
  <div class="col-lg-5">
    <form id="enq" method="POST" class="panel" novalidate>
      <?= csrf_field() ?>
      <h2 class="h4">Ask about this property</h2>
      <?php if ($uid): ?>
        <p class="small text-muted">Logged in as <?= e($_SESSION['user_name']) ?>. You can follow your enquiries under <a href="my_enquiries.php">My enquiries</a>.</p>
      <?php else: ?>
        <p class="small text-muted"><a href="login.php?next=<?= urlencode('property.php?id=' . $id) ?>">Log in</a> or
          <a href="register.php?next=<?= urlencode('property.php?id=' . $id) ?>">register</a> to track your enquiries.</p>
      <?php endif; ?>
      <div class="mb-3"><label class="form-label" for="name">Name</label>
        <input class="form-control <?= $cls('name') ?>" id="name" name="name" value="<?= e($old['name']) ?>">
        <div class="invalid-feedback"><?= e($err['name'] ?? 'Please enter your name.') ?></div></div>
      <div class="mb-3"><label class="form-label" for="email">Email</label>
        <input class="form-control <?= $cls('email') ?>" id="email" name="email" type="email" value="<?= e($old['email']) ?>">
        <div class="invalid-feedback"><?= e($err['email'] ?? 'Please enter a valid email.') ?></div></div>
      <div class="mb-3"><label class="form-label" for="phone">Phone</label>
        <input class="form-control <?= $cls('phone') ?>" id="phone" name="phone" value="<?= e($old['phone']) ?>">
        <div class="invalid-feedback"><?= e($err['phone'] ?? 'Enter an email or a phone number (digits only).') ?></div></div>
      <div class="mb-3"><label class="form-label" for="message">Message</label>
        <textarea class="form-control <?= $cls('message') ?>" id="message" name="message" rows="4"><?= e($old['message']) ?></textarea>
        <div class="invalid-feedback"><?= e($err['message'] ?? 'Please enter a message.') ?></div></div>
      <button class="btn btn-main w-100">Send enquiry</button>
    </form>
  </div>
</div>
</main>
<?php include 'includes/footer.php'; ?>
