<?php
require_once __DIR__ . '/../functions.php';

$error = '';
$message = '';
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$request = null;

if ($token) {
    $request = get_password_reset_request($pdo, $token);
    if (!$request) {
        $error = 'Token inválido ou expirado. Solicite um novo link de recuperação.';
    }
} else {
    $error = 'Token de redefinição não encontrado. Verifique o link recebido por e-mail.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $request) {
    $password = trim($_POST['password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    if (!$password || !$confirm) {
        $error = 'Informe e confirme sua nova senha.';
    } elseif ($password !== $confirm) {
        $error = 'As senhas não coincidem.';
    } elseif (mb_strlen($password) < 8) {
        $error = 'A nova senha deve ter pelo menos 8 caracteres.';
    } else {
        $stmt = $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?');
        $stmt->execute([hash_password($password), $request['user_id']]);
        mark_password_reset_used($pdo, (int) $request['id']);
        $message = 'Senha atualizada com sucesso. Agora você pode entrar com sua nova senha.';
        $request = null;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Redefinir senha | Universidade Welwitshia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">
      <div class="rounded-[36px] bg-white p-10 shadow-soft">
        <div class="mb-8">
          <p class="text-xs uppercase tracking-[0.32em] text-indigo-600">Redefinir senha</p>
          <h1 class="mt-3 text-3xl font-semibold text-slate-950">Escolha uma nova senha</h1>
          <p class="mt-3 text-sm text-slate-600">Use o link de recuperação recebido para criar uma senha segura.</p>
        </div>

        <?php if ($error): ?>
          <div class="rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700 mb-6"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($message): ?>
          <div class="rounded-[20px] bg-emerald-50 border border-emerald-100 p-4 text-sm text-emerald-700 mb-6"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($request): ?>
          <form method="post" action="redefinir-senha.php" class="space-y-6">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>" />
            <label class="block space-y-2">
              <span class="text-sm font-semibold text-slate-700">Nova senha</span>
              <input type="password" name="password" class="input-field" placeholder="••••••••" />
            </label>
            <label class="block space-y-2">
              <span class="text-sm font-semibold text-slate-700">Confirme a nova senha</span>
              <input type="password" name="confirm_password" class="input-field" placeholder="••••••••" />
            </label>
            <button type="submit" class="rounded-3xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500">Redefinir senha</button>
          </form>
        <?php else: ?>
          <div class="rounded-[28px] bg-slate-50 p-6 text-slate-700">
            <p>Se tiver um link válido, use-o para redefinir sua senha. Caso contrário, solicite um novo link em <a href="esqueci-senha.php" class="text-indigo-600 hover:text-indigo-500">Esqueci minha senha</a>.</p>
          </div>
        <?php endif; ?>

        <div class="mt-8 text-sm text-slate-600">
          <a href="login.php" class="text-indigo-600 hover:text-indigo-500">Voltar ao login</a>
        </div>
      </div>
    </div>
  </body>
</html>
