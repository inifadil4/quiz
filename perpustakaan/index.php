<?php
spl_autoload_register(fn($c) => require __DIR__ . "/classes/$c.php");
Auth::start();
Auth::requireLogin();

$user    = Auth::user();
$isAdmin = Authorization::isAdmin();

$loan    = new Loan();
$members = $loan->members();
$books   = $loan->books();

// Izin yang dibutuhkan untuk tiap aksi 
const ACTION_PERM = [
    'member_add' => 'member.manage', 'member_update' => 'member.manage', 'member_delete' => 'member.manage',
    'book_add'   => 'book.manage',   'book_update'   => 'book.manage',   'book_delete'   => 'book.manage',
    'loan_add'   => 'loan.create',   'loan_return'   => 'loan.return',
    'loan_update' => 'loan.manage',  'loan_delete'   => 'loan.manage',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['id'] ?? 0);
    $ok     = false;
    $err    = '';

    $perm = ACTION_PERM[$action] ?? null;
    if ($perm === null || !Authorization::can($perm)) {
        $err = 'Akses ditolak.';
    } elseif ($action === 'loan_add' && !$isAdmin) {
        $_POST['member_id'] = $user['member_id'];            
    } elseif ($action === 'loan_return' && !Authorization::ownsLoan($loan->find($id))) {
        $err = 'Itu bukan pinjaman Anda.';
    }

    if ($err === '') {
        try {
            $ok = match ($action) {
                'member_add'    => $members->create($_POST),
                'member_update' => $members->update($id, $_POST),
                'member_delete' => $members->delete($id),
                'book_add'      => $books->create($_POST),
                'book_update'   => $books->update($id, $_POST),
                'book_delete'   => $books->delete($id),
                'loan_add'      => $loan->create($_POST),
                'loan_update'   => $loan->update($id, $_POST),
                'loan_return'   => $loan->giveBack($id),
                'loan_delete'   => $loan->delete($id),
            };
            $err = $members->firstError() ?: $books->firstError() ?: $loan->error();
        } catch (PDOException $e) {
            $err = 'Data masih dipakai data lain atau tidak valid.';
        }
    }
    header('Location: index.php?' . http_build_query($ok ? ['ok' => 1] : ['err' => $err ?: 'Gagal.']));
    exit;
}

$h = fn($s) => htmlspecialchars((string) $s);
$editMember = ($isAdmin && isset($_GET['em'])) ? $members->find((int) $_GET['em']) : null;
$editBook   = ($isAdmin && isset($_GET['eb'])) ? $books->find((int) $_GET['eb']) : null;
$editLoan   = ($isAdmin && isset($_GET['el'])) ? $loan->find((int) $_GET['el']) : null;

function del(string $action, int $id): string {
    return '<form method="post" onsubmit="return confirm(\'Hapus data ini?\')" class="inline">'
         . '<input type="hidden" name="action" value="' . $action . '">'
         . '<input type="hidden" name="id" value="' . $id . '"><button class="' . BTN_DANGER . '">Hapus</button></form>';
}

// Anggota hanya melihat pinjamannya sendiri.
$rows = array_filter($loan->report(), function ($r) use ($isAdmin, $user, $loan) {
    if ($isAdmin) return true;
    $mid = $r['member_id'] ?? ($loan->find((int) $r['id'])['member_id'] ?? 0);
    return (int) $mid === $user['member_id'];
});
?>

<?php
$activeCount = count(array_filter($rows, fn($r) => !$r['returned_at']));
$allBooks    = $books->all();
?>
<?php require __DIR__ . '/partials/ui.php'; pageHead('Dashboard'); ?>
<body class="bg-slate-900 text-slate-100">

<nav class="border-b border-slate-700 bg-slate-800">
  <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3">
    <span class="text-lg font-bold text-indigo-400">Perpustakaan Mini</span>
    <div class="flex items-center gap-3 text-sm">
      <span><?= $h($user['name']) ?></span>
      <span class="rounded-full px-2 py-0.5 text-xs font-medium <?= $isAdmin ? 'bg-indigo-500/30 text-indigo-200' : 'bg-slate-600 text-slate-200' ?>"><?= $isAdmin ? 'Admin' : 'Anggota' ?></span>
      <a href="logout.php" class="<?= BTN_LIGHT ?>">Keluar</a>
    </div>
  </div>
</nav>

<main class="mx-auto max-w-5xl space-y-6 px-4 py-6">

<?php if (isset($_GET['ok'])): ?><div class="rounded-md bg-emerald-500/20 px-4 py-3 text-sm text-emerald-300">Berhasil disimpan.</div><?php endif; ?>
<?php if (isset($_GET['err'])): ?><div class="rounded-md bg-rose-500/20 px-4 py-3 text-sm text-rose-300"><?= $h($_GET['err']) ?></div><?php endif; ?>

<div class="grid gap-4 <?= $isAdmin ? 'sm:grid-cols-3' : 'sm:grid-cols-2' ?>">
  <?php if ($isAdmin): ?><div class="<?= CARD ?>"><p class="text-3xl font-bold"><?= count($members->all()) ?></p><p class="text-sm text-slate-400">Anggota</p></div><?php endif; ?>
  <div class="<?= CARD ?>"><p class="text-3xl font-bold"><?= count($allBooks) ?></p><p class="text-sm text-slate-400">Judul buku</p></div>
  <div class="<?= CARD ?>"><p class="text-3xl font-bold"><?= $activeCount ?></p><p class="text-sm text-slate-400"><?= $isAdmin ? 'Sedang dipinjam' : 'Pinjaman aktif Anda' ?></p></div>
</div>

<?php if (Authorization::can('member.manage')): ?>
<section class="<?= CARD ?>">
  <h2 class="mb-4 text-lg font-semibold">Anggota</h2>
  <form method="post" class="mb-4 flex flex-wrap gap-2">
    <input type="hidden" name="action" value="<?= $editMember ? 'member_update' : 'member_add' ?>">
    <input type="hidden" name="id" value="<?= $editMember['id'] ?? 0 ?>">
    <input name="name" placeholder="Nama" value="<?= $h($editMember['name'] ?? '') ?>" class="<?= INPUT ?> w-full sm:w-52">
    <input name="email" placeholder="Email" value="<?= $h($editMember['email'] ?? '') ?>" class="<?= INPUT ?> w-full sm:w-64">
    <button class="<?= BTN ?>"><?= $editMember ? 'Update' : 'Tambah' ?></button>
    <?php if ($editMember): ?><a class="<?= BTN_LIGHT ?>" href="index.php">Batal</a><?php endif; ?>
  </form>
  <div class="overflow-x-auto rounded-md border border-slate-700"><table class="w-full text-sm">
    <thead><tr><th class="<?= TH ?>">ID</th><th class="<?= TH ?>">Nama</th><th class="<?= TH ?>">Email</th><th class="<?= TH ?>">Pinjam Aktif</th><th class="<?= TH ?>">Aksi</th></tr></thead>
    <?php foreach ($members->all() as $m): ?>
    <tr class="hover:bg-slate-700/50"><td class="<?= TD ?>"><?= $m['id'] ?></td><td class="<?= TD ?>"><?= $h($m['name']) ?></td><td class="<?= TD ?>"><?= $h($m['email']) ?></td>
    <td class="<?= TD ?>"><?= $members->activeLoans((int) $m['id']) ?> / <?= $members->getMaxLoan() ?></td>
    <td class="<?= TD ?> whitespace-nowrap"><a class="<?= BTN_LIGHT ?>" href="?em=<?= $m['id'] ?>">Edit</a> <?= del('member_delete', (int) $m['id']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</section>
<?php endif; ?>

<section class="<?= CARD ?>">
  <h2 class="mb-4 text-lg font-semibold">Buku</h2>
  <?php if (Authorization::can('book.manage')): ?>
  <form method="post" class="mb-4 flex flex-wrap gap-2">
    <input type="hidden" name="action" value="<?= $editBook ? 'book_update' : 'book_add' ?>">
    <input type="hidden" name="id" value="<?= $editBook['id'] ?? 0 ?>">
    <input name="title" placeholder="Judul" value="<?= $h($editBook['title'] ?? '') ?>" class="<?= INPUT ?> w-full sm:w-56">
    <input name="author" placeholder="Penulis" value="<?= $h($editBook['author'] ?? '') ?>" class="<?= INPUT ?> w-full sm:w-48">
    <input name="stock" type="number" min="0" value="<?= $h($editBook['stock'] ?? 1) ?>" class="<?= INPUT ?> w-24">
    <button class="<?= BTN ?>"><?= $editBook ? 'Update' : 'Tambah' ?></button>
    <?php if ($editBook): ?><a class="<?= BTN_LIGHT ?>" href="index.php">Batal</a><?php endif; ?>
  </form>
  <?php endif; ?>
  <div class="overflow-x-auto rounded-md border border-slate-700"><table class="w-full text-sm">
    <thead><tr><th class="<?= TH ?>">ID</th><th class="<?= TH ?>">Judul</th><th class="<?= TH ?>">Penulis</th><th class="<?= TH ?>">Stok</th><?php if ($isAdmin): ?><th class="<?= TH ?>">Aksi</th><?php endif; ?></tr></thead>
    <?php foreach ($allBooks as $b): ?>
    <tr class="hover:bg-slate-700/50"><td class="<?= TD ?>"><?= $b['id'] ?></td><td class="<?= TD ?>"><?= $h($b['title']) ?></td><td class="<?= TD ?>"><?= $h($b['author']) ?></td>
    <td class="<?= TD ?>"><span class="rounded-full px-2.5 py-0.5 text-xs font-medium <?= (int) $b['stock'] > 0 ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' ?>"><?= Book::stockLabel((int) $b['stock']) ?></span></td>
    <?php if ($isAdmin): ?><td class="<?= TD ?> whitespace-nowrap"><a class="<?= BTN_LIGHT ?>" href="?eb=<?= $b['id'] ?>">Edit</a> <?= del('book_delete', (int) $b['id']) ?></td><?php endif; ?></tr>
    <?php endforeach; ?>
  </table></div>
</section>

<section class="<?= CARD ?>">
  <h2 class="mb-4 text-lg font-semibold">Peminjaman</h2>
  <?php if ($editLoan): ?>
  <form method="post" class="mb-4 flex flex-wrap items-center gap-2">
    <input type="hidden" name="action" value="loan_update">
    <input type="hidden" name="id" value="<?= $editLoan['id'] ?>">
    <label class="text-sm">Jatuh tempo</label>
    <input type="date" name="due_at" value="<?= $h($editLoan['due_at']) ?>" class="<?= INPUT ?>">
    <button class="<?= BTN ?>">Update</button><a class="<?= BTN_LIGHT ?>" href="index.php">Batal</a>
  </form>
  <?php else: ?>
  <form method="post" class="mb-4 flex flex-wrap gap-2">
    <input type="hidden" name="action" value="loan_add">
    <?php if ($isAdmin): ?>
    <select name="member_id" class="<?= INPUT ?>"><?php foreach ($members->all() as $m): ?>
      <option value="<?= $m['id'] ?>"><?= $h($m['name']) ?></option><?php endforeach; ?></select>
    <?php endif; ?>
    <select name="book_id" class="<?= INPUT ?> w-full sm:w-72"><?php foreach ($allBooks as $b): ?>
      <option value="<?= $b['id'] ?>"><?= $h($b['title']) ?> (<?= Book::stockLabel((int) $b['stock']) ?>)</option><?php endforeach; ?></select>
    <button class="<?= BTN ?>">Pinjam</button>
  </form>
  <?php endif; ?>
  <div class="overflow-x-auto rounded-md border border-slate-700"><table class="w-full text-sm">
    <thead><tr><th class="<?= TH ?>">ID</th><th class="<?= TH ?>">Anggota</th><th class="<?= TH ?>">Buku</th><th class="<?= TH ?>">Jatuh Tempo</th><th class="<?= TH ?>">Status</th><th class="<?= TH ?>">Denda</th><th class="<?= TH ?>">Aksi</th></tr></thead>
    <?php foreach ($rows as $r): ?>
    <tr class="hover:bg-slate-700/50"><td class="<?= TD ?>"><?= $r['id'] ?></td><td class="<?= TD ?>"><?= $h($r['member_name']) ?></td><td class="<?= TD ?>"><?= $h($r['book_title']) ?></td>
    <td class="<?= TD ?>"><?= $h($r['due_at']) ?></td>
    <td class="<?= TD ?>"><?php if ($r['returned_at']): ?><span class="rounded-full bg-slate-600 px-2.5 py-0.5 text-xs font-medium text-slate-200">Kembali <?= $h($r['returned_at']) ?></span><?php else: ?><span class="rounded-full bg-amber-500/20 px-2.5 py-0.5 text-xs font-medium text-amber-300">Dipinjam</span><?php endif; ?></td>
    <td class="<?= TD ?>">Rp <?= number_format((int) $r['fee'], 0, ',', '.') ?></td>
    <td class="<?= TD ?> whitespace-nowrap">
      <?php if (!$r['returned_at']): ?>
      <form method="post" class="inline"><input type="hidden" name="action" value="loan_return"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="<?= BTN ?>">Kembalikan</button></form>
      <?php if ($isAdmin): ?><a class="<?= BTN_LIGHT ?>" href="?el=<?= $r['id'] ?>">Edit</a><?php endif; ?>
      <?php endif; ?>
      <?php if ($isAdmin) echo del('loan_delete', (int) $r['id']); ?></td></tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="py-3 text-sm text-slate-400">Belum ada peminjaman.</p><?php endif; ?>
</section>

</main>
</body>
</html>