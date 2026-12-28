<?php
require 'includes/functions.php';
if (empty($_SESSION['user_id'])) { header('Location: login.php?next=my_enquiries.php'); exit; }

$uid = (int)$_SESSION['user_id'];
$st = $conn->prepare("SELECT e.*, p.title FROM enquiries e JOIN properties p ON p.property_id = e.property_id
                      WHERE e.user_id = ? ORDER BY e.created_at DESC, e.enquiry_id DESC");
$st->bind_param("i", $uid); $st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);

// status => [label shown to the user, badge colour]
$labels = ['new' => ['Pending', 'text-bg-warning'], 'replied' => ['Answered', 'text-bg-success'], 'rejected' => ['Rejected', 'text-bg-danger']];

$base = ''; $area = 'public'; $title = 'My enquiries';
include 'includes/header.php';
?>
<main class="container py-4">
<h1 class="h3 mb-3">My enquiries <span class="text-muted fs-6">(<?= count($rows) ?>)</span></h1>
<div class="table-responsive"><table class="table table-bordered bg-white align-middle">
<thead><tr><th>Date</th><th>Property</th><th>Your message</th><th>Status</th></tr></thead>
<tbody>
<?php if (!$rows): ?><tr><td colspan="4" class="empty">You have not sent any enquiries yet. <a href="index.php">Browse properties</a>.</td></tr><?php endif; ?>
<?php foreach ($rows as $r):
    $s = $r['status'] ?? 'new';
    if (!isset($labels[$s])) $s = 'new'; ?>
<tr><td class="text-nowrap"><?= e(substr($r['created_at'], 0, 10)) ?></td>
<td><a href="property.php?id=<?= (int)$r['property_id'] ?>"><?= e($r['title']) ?></a></td>
<td><?= nl2br(e($r['message'])) ?></td>
<td><span class="badge <?= $labels[$s][1] ?>"><?= $labels[$s][0] ?></span></td></tr>
<?php endforeach; ?>
</tbody></table></div></main>
<?php include 'includes/footer.php'; ?>