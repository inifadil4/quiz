<?php
spl_autoload_register(fn($c) => require __DIR__ . "/classes/$c.php");
Auth::start();
if (Auth::check()) { header('Location: index.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new Auth();
    if ($auth->login($_POST['email'] ?? '', $_POST['password'] ?? '')) {
        header('Location: index.php');
        exit;
    }
    $err = $auth->firstError();
}
$h = fn($s) => htmlspecialchars((string) $s);
?>
<?php require __DIR__ . '/partials/ui.php'; pageHead('Masuk'); ?>
<body class="grid min-h-screen place-items-center bg-slate-900 p-4 text-slate-100">
<main class="w-full max-w-sm">
  <h1 class="mb-1 text-center text-2xl font-bold">Perpustakaan Mini</h1>
  <p class="mb-6 text-center text-sm text-slate-400">Masuk ke akun Anda</p>
  <div class="<?= CARD ?>">
    <?php if (isset($_GET['registered'])): ?><div class="mb-4 rounded-md bg-emerald-500/20 px-3 py-2 text-sm text-emerald-300">Akun dibuat. Silakan masuk.</div><?php endif; ?>
    <?php if ($err): ?><div class="mb-4 rounded-md bg-rose-500/20 px-3 py-2 text-sm text-rose-300"><?= $h($err) ?></div><?php endif; ?>
    <form method="post" class="space-y-4">
      <label class="block text-sm">Email
        <input type="email" name="email" value="<?= $h($_POST['email'] ?? '') ?>" required autofocus class="<?= INPUT ?> mt-1 block w-full"></label>
      <label class="block text-sm">Password
        <input type="password" name="password" required class="<?= INPUT ?> mt-1 block w-full"></label>
      <button class="<?= BTN ?> w-full justify-center">Masuk</button>
    </form>
  </div>
  <p class="mt-4 text-center text-sm text-slate-400">Belum punya akun? <a href="register.php" class="text-indigo-400 hover:underline">Daftar</a></p>
</main>
</body>
</html>