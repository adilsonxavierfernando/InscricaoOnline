<?php
require_once __DIR__ . '/../functions.php';

$loginError = '';
$adminEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adminEmail = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$adminEmail || !$password) {
        $loginError = 'Informe e-mail e senha para acessar.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT u.id, u.nome, u.email, u.senha_hash
             FROM usuarios u
             JOIN perfis p ON u.perfil_id = p.id
             WHERE u.email = ? AND p.nome = ?
             LIMIT 1'
        );
        $stmt->execute([$adminEmail, 'admin']);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && verify_password($password, $user['senha_hash'])) {
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'name' => $user['nome'],
                'email' => $user['email'],
                'role' => 'admin',
            ];
            redirect('dashboard.php');
        }

        $loginError = 'E-mail ou senha inválidos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login Administrativo | Universidade Welwitshia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
      <div class="grid gap-8 lg:grid-cols-[1.35fr_0.95fr] lg:items-center">
        <div class="space-y-8">
          <p class="text-xs uppercase tracking-[0.32em] text-indigo-600">Universidade Welwitshia</p>
          <h1 class="text-5xl font-semibold tracking-tight text-slate-950">Acesso administrativo</h1>
          <p class="max-w-xl text-lg leading-8 text-slate-600">Ponto de entrada interno para gestão de cursos, provas e relatórios do processo seletivo.</p>
        </div>

        <div class="rounded-[36px] border border-slate-200 bg-white p-8 shadow-soft">
          <div class="space-y-4">
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Acesso seguro</p>
            <h2 class="text-3xl font-semibold text-slate-950">Painel administrativo</h2>
            <p class="text-sm leading-6 text-slate-600">Use seu e-mail e senha de administrador para acessar o painel interno.</p>
          </div>

          <?php if ($loginError): ?>
            <div class="rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700 mb-6"><?= htmlspecialchars($loginError) ?></div>
          <?php endif; ?>

          <form id="login-form" class="mt-8 space-y-5" method="post" action="login.php">
            <label class="block space-y-2">
              <span class="text-sm font-semibold text-slate-700">E-mail</span>
              <input type="email" name="email" value="<?= htmlspecialchars($adminEmail) ?>" class="input-field" placeholder="admin@welwitshia.edu" />
            </label>
            <label class="block space-y-2">
              <span class="text-sm font-semibold text-slate-700">Senha</span>
              <input type="password" name="password" class="input-field" placeholder="••••••••" />
            </label>
            <button type="submit" class="w-full rounded-3xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500">Entrar</button>
          </form>
        </div>
      </div>
    </div>
  </body>
</html>
