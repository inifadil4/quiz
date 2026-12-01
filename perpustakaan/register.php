<?php
spl_autoload_register(fn($c) => require __DIR__ . "/classes/$c.php");
Auth::start();
if (Auth::check()) { header('Location: index.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new Auth();
    if ($auth->create($_POST)) {
        header('Location: login.php?registered=1');
        exit;
    }
    $err = $auth->firstError();
}
$h = fn($s) => htmlspecialchars((string) $s);
?>
<?php require __DIR__ . '/partials/ui.php'; pageHead('Daftar'); ?>
<body class="grid min-h-screen place-items-center bg-slate-900 p-4 text-slate-100">
<main class="w-full max-w-sm">
  <h1 class="mb-1 text-center text-2xl font-bold">Daftar Akun</h1>
  <p class="mb-6 text-center text-sm text-slate-400">Buat akun untuk mulai meminjam buku</p>
  <div class="<?= CARD ?>">
    <?php if ($err): ?><div class="mb-4 rounded-md bg-rose-500/20 px-3 py-2 text-sm text-rose-300"><?= $h($err) ?></div><?php endif; ?>
    <form method="post" class="space-y-4">
      <label class="block text-sm">Nama
        <input name="name" value="<?= $h($_POST['name'] ?? '') ?>" required autofocus class="<?= INPUT ?> mt-1 block w-full"></label>
      <label class="block text-sm">Email
        <input type="email" name="email" value="<?= $h($_POST['email'] ?? '') ?>" required class="<?= INPUT ?> mt-1 block w-full"></label>
      <label class="block text-sm">Password (min. 6 karakter)
        <input type="password" name="password" required class="<?= INPUT ?> mt-1 block w-full"></label>
      <label class="block text-sm">Ulangi password
        <input type="password" name="confirm" required class="<?= INPUT ?> mt-1 block w-full"></label>
      <button class="<?= BTN ?> w-full justify-center">Daftar</button>
    </form>
  </div>
  <p class="mt-4 text-center text-sm text-slate-400">Sudah punya akun? <a href="login.php" class="text-indigo-400 hover:underline">Masuk</a></p>
</main>
</body>
</html>