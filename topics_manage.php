<?php
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/topics.php';
requireLoginPage();

$msg = '';
$err = '';
$editName = trim((string)($_GET['edit'] ?? ''));
$editNewName = null;
$editDef = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add') {
        $name = trim((string)($_POST['name'] ?? ''));
        $def = trim((string)($_POST['definition'] ?? ''));
        $exists = false;
        foreach (topicsAll() as $t) {
            if (topicsMatchKey((string)$t['name']) === topicsMatchKey($name)) $exists = true;
        }
        if ($name === '') $err = 'نام موضوع را وارد کنید.';
        elseif ($exists) $err = 'این موضوع از قبل وجود دارد.';
        else { topicAdd($name, $def); $msg = 'موضوع «' . $name . '» اضافه شد.'; }
    } elseif ($action === 'edit') {
        $oldName = trim((string)($_POST['old_name'] ?? ''));
        $name = trim((string)($_POST['name'] ?? ''));
        $def = trim((string)($_POST['definition'] ?? ''));
        $found = false;
        $exists = false;
        foreach (topicsAll() as $t) {
            if ((string)$t['name'] === $oldName) $found = true;
            elseif (topicsMatchKey((string)$t['name']) === topicsMatchKey($name)) $exists = true;
        }
        if (!$found) $err = 'موضوع پیدا نشد.';
        elseif ($name === '') $err = 'نام موضوع را وارد کنید.';
        elseif ($exists) $err = 'موضوع دیگری با این نام وجود دارد.';
        elseif (!function_exists('topicUpdate')) $err = 'تابع topicUpdate هنوز در includes/topics.php اضافه نشده است.';
        elseif (topicUpdate($oldName, $name, $def)) $msg = 'موضوع «' . $name . '» ویرایش شد.';
        else $err = 'ذخیره تغییرات انجام نشد.';

        // در صورت خطا، فرم ویرایش با مقادیر واردشده باز می‌ماند
        $editName = ($err !== '' && $found) ? $oldName : '';
        if ($editName !== '') { $editNewName = $name; $editDef = $def; }
    } elseif ($action === 'delete') {
        $name = trim((string)($_POST['name'] ?? ''));
        if (topicDelete($name)) $msg = 'موضوع «' . $name . '» حذف شد.';
        else $err = 'موضوع پیدا نشد.';
    }
}

$topics = topicsAll();
$usage = topicUsageCounts();

require __DIR__ . '/includes/layout_top.php';
?>
<div class="card shadow-sm p-4 mb-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">مدیریت موضوعات ارزیابی موضوعی</h5>
    <a href="topic_evaluation.php" class="btn btn-outline-secondary btn-sm">بازگشت به ارزیابی موضوعی</a>
  </div>
  <?php if ($msg): ?><div class="alert alert-success py-2"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($err) ?></div><?php endif; ?>

  <form method="post" class="row g-2 align-items-end">
    <input type="hidden" name="action" value="add">
    <div class="col-md-4">
      <label class="form-label">نام موضوع جدید</label>
      <input class="form-control" name="name" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">تعریف (اختیاری)</label>
      <input class="form-control" name="definition">
    </div>
    <div class="col-md-2"><button class="btn btn-success w-100">افزودن</button></div>
  </form>
</div>

<div class="card shadow-sm p-4">
  <div class="text-muted small mb-2">حذف یک موضوع فقط آن را از لیست انتخاب برمی‌دارد؛ ارزیابی‌های قبلاً ثبت‌شده تغییری نمی‌کنند.</div>
  <form method="post" action="topics_manage.php" id="edit-form">
    <input type="hidden" name="action" value="edit">
    <input type="hidden" name="old_name" value="<?= htmlspecialchars($editName) ?>">
  </form>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead><tr><th>#</th><th>موضوع</th><th>تعریف</th><th>تعداد اخبار</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($topics as $i => $t): ?>
        <?php if ($editName !== '' && (string)$t['name'] === $editName): ?>
        <tr class="table-warning">
          <td><?= $i + 1 ?></td>
          <td><input class="form-control form-control-sm" name="name" form="edit-form" required autofocus value="<?= htmlspecialchars($editNewName ?? (string)$t['name']) ?>"></td>
          <td><textarea class="form-control form-control-sm" name="definition" form="edit-form" rows="3"><?= htmlspecialchars($editDef ?? (string)($t['definition'] ?? '')) ?></textarea></td>
          <td><?= (int)($usage[$t['name']] ?? 0) ?></td>
          <td class="text-nowrap">
            <button class="btn btn-sm btn-success" form="edit-form">ذخیره</button>
            <a class="btn btn-sm btn-outline-secondary" href="topics_manage.php">انصراف</a>
          </td>
        </tr>
        <?php else: ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= htmlspecialchars($t['name']) ?></td>
          <td class="small text-muted"><?= nl2br(htmlspecialchars((string)($t['definition'] ?? ''))) ?></td>
          <td><?= (int)($usage[$t['name']] ?? 0) ?></td>
          <td class="text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="topics_manage.php?edit=<?= urlencode((string)$t['name']) ?>">ویرایش</a>
            <form method="post" action="topics_manage.php" class="d-inline" onsubmit="return confirm(<?= htmlspecialchars(json_encode('موضوع «' . $t['name'] . '» حذف شود؟', JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>);">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="name" value="<?= htmlspecialchars($t['name']) ?>">
              <button class="btn btn-sm btn-outline-danger">حذف</button>
            </form>
          </td>
        </tr>
        <?php endif; ?>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
