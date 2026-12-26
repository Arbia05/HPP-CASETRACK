<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireRole('legal_admin');
$user = currentUser();
$db   = getDB();

$id = (int)($_GET['complaint_id'] ?? 0);
$stmt = $db->prepare("SELECT c.*, u.name AS client_name FROM complaints c JOIN users u ON c.client_id=u.id WHERE c.id=? AND c.status='verified'");
$stmt->execute([$id]);
$complaint = $stmt->fetch();
if (!$complaint) redirect(getBasePath() . 'legal-admin/complaints.php');

// Cegah kasus dobel
$check = $db->prepare("SELECT case_number FROM cases WHERE complaint_id=?");
$check->execute([$id]);
$existing = $check->fetch();

$pjList = $db->query("SELECT id, name FROM users WHERE role='pengacara_pj' AND is_active=1 ORDER BY name")->fetchAll();

$error = '';
if (isPost() && !$existing) {
    $pjId = (int)($_POST['pj_id'] ?? 0);

    if (!in_array($pjId, array_map('intval', array_column($pjList, 'id')), true)) {
        $error = 'Pilih Pengacara PJ.';
    } else {
        // Nomor kasus: HPP-TAHUN-0001
        $prefix = 'HPP-' . date('Y') . '-';
        $last = $db->prepare("SELECT case_number FROM cases WHERE case_number LIKE ? ORDER BY case_number DESC LIMIT 1");
        $last->execute([$prefix . '%']);
        $row = $last->fetch();
        $next = $row ? (int)substr($row['case_number'], -4) + 1 : 1;
        $caseNumber = $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);

        $db->prepare("INSERT INTO cases (case_number, complaint_id, client_id, assigned_pj_id, case_type, title, description, status, opened_at) VALUES (?,?,?,?,?,?,?,'active',NOW())")
           ->execute([$caseNumber, $id, $complaint['client_id'], $pjId, $complaint['category'], $complaint['title'], $complaint['description']]);

        createNotification($complaint['client_id'], 'Kasus Dibuat', 'Pengaduan Anda telah menjadi kasus ' . $caseNumber, 'complaint', $id, 'complaint');
        redirect(getBasePath() . 'legal-admin/cases.php');
    }
}

$pageTitle = 'Buat Kasus';
$base = getBasePath();
include __DIR__ . '/../includes/header.php';
?>
<div id="app-wrapper">
<?php include __DIR__ . '/../includes/sidebar.php'; ?>
<div id="page-content">
<div class="p-6 md:p-8 max-w-2xl mx-auto">
  <div class="page-header">
    <h1>Buat Kasus</h1>
    <p><?= sanitize(html_entity_decode($complaint['title'], ENT_QUOTES)) ?> — <?= sanitize($complaint['client_name']) ?></p>
  </div>

  <?php if ($error): ?><div class="alert alert-error mb-6"><?= $error ?></div><?php endif; ?>

  <div class="card p-6">
    <?php if ($existing): ?>
      <p>Pengaduan ini sudah punya kasus: <strong><?= sanitize($existing['case_number']) ?></strong></p>
    <?php elseif (!$pjList): ?>
      <p>Belum ada akun Pengacara PJ yang aktif.</p>
    <?php else: ?>
      <form method="POST" class="space-y-4">
        <div>
          <label class="form-label" for="pj_id">Pengacara PJ</label>
          <select id="pj_id" name="pj_id" required class="form-input">
            <option value="">-- Pilih --</option>
            <?php foreach ($pjList as $pj): ?>
            <option value="<?= (int)$pj['id'] ?>"><?= sanitize($pj['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn-primary w-full justify-center py-2.5">Buat Kasus</button>
      </form>
    <?php endif; ?>
  </div>
</div>
</div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
