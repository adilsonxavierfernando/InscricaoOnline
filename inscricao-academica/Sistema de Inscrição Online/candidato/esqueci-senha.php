<?php
require_once __DIR__ . '/../functions.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!$email) {
        $error = 'Informe o e-mail cadastrado para recuperar sua senha.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nome FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $token = create_password_reset_request($pdo, (int) $user['id']);
            $resetLink = sprintf('%s/redefinir-senha.php?token=%s', dirname($_SERVER['REQUEST_URI']), $token);
            $message = 'Um link de redefinição foi gerado. Use o link abaixo para criar uma nova senha.';
        } else {
            $message = 'Se o e-mail estiver cadastrado, você receberá instruções para redefinir a senha.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Esqueci minha senha | Universidade Welwitshia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">
      <div class="rounded-[36px] bg-white p-10 shadow-soft">
        <div class="mb-8">
          <p class="text-xs uppercase tracking-[0.32em] text-indigo-600">Recuperação de senha</p>
          <h1 class="mt-3 text-3xl font-semibold text-slate-950">Esqueceu sua senha?</h1>
          <p class="mt-3 text-sm text-slate-600">Digite o e-mail usado no cadastro para gerar um link seguro de redefinição.</p>
        </div>

        <?php if ($error): ?>
          <div class="rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700 mb-6"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($message): ?>
          <div class="rounded-[20px] bg-emerald-50 border border-emerald-100 p-4 text-sm text-emerald-700 mb-6"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="post" action="esqueci-senha.php" class="space-y-6">
          <label class="block space-y-2">
            <span class="text-sm font-semibold text-slate-700">E-mail cadastrado</span>
            <input type="email" name="email" class="input-field" placeholder="seu@exemplo.ao" />
          </label>
          <button type="submit" class="rounded-3xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500">Enviar link de recuperação</button>
        </form>

        <?php if (!empty($resetLink)): ?>
          <div class="mt-6 rounded-[20px] bg-slate-50 p-4 text-sm text-slate-700">
            <p class="font-semibold text-slate-900">Link de recuperação gerado</p>
            <p class="mt-2 break-all"><a href="<?= htmlspecialchars($resetLink) ?>" class="text-indigo-600 hover:text-indigo-500"><?= htmlspecialchars($resetLink) ?></a></p>
          </div>
        <?php endif; ?>

        <div class="mt-8 text-sm text-slate-600">
          <a href="login.php" class="text-indigo-600 hover:text-indigo-500">Voltar ao login</a>
        </div>
      </div>
    </div>
  </body>
</html>
