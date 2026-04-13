<?php
require_once __DIR__ . '/../functions.php';

$loginError = '';
$registerError = '';
$loginEmail = '';
$registerName = '';
$registerEmail = '';
$registerBilhete = '';
$activeMode = $_GET['modo'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $loginEmail = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (!$loginEmail || !$password) {
            $loginError = 'Informe e-mail e senha para entrar.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT u.id, u.nome, u.email, u.senha_hash
                 FROM usuarios u
                 JOIN perfis p ON u.perfil_id = p.id
                 WHERE u.email = ? AND p.nome = ?
                 LIMIT 1'
            );
            $stmt->execute([$loginEmail, 'candidato']);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && verify_password($password, $user['senha_hash'])) {
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['nome'],
                    'email' => $user['email'],
                    'role' => 'candidate',
                ];
                redirect('dashboard.php');
            }

            $loginError = 'E-mail ou senha inválidos.';
        }
    }

    if ($action === 'register') {
        $registerName = trim($_POST['name'] ?? '');
        $registerEmail = trim($_POST['email'] ?? '');
        $registerBilhete = trim($_POST['bilhete'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (!$registerName || !$registerEmail || !$registerBilhete || !$password) {
            $registerError = 'Informe nome, e-mail, bilhete e senha para criar conta.';
        } elseif (!filter_var($registerEmail, FILTER_VALIDATE_EMAIL)) {
            $registerError = 'Informe um e-mail válido para cadastro.';
        } elseif (!preg_match('/^[A-Za-z0-9\s-]{4,30}$/u', $registerBilhete)) {
            $registerError = 'Informe um número de bilhete válido (4 a 30 caracteres).';
        } elseif (mb_strlen($password) < 6) {
            $registerError = 'A senha deve ter pelo menos 6 caracteres.';
        } else {
            $stmt = $pdo->prepare('SELECT id, email, bilhete FROM usuarios WHERE email = ? OR bilhete = ? LIMIT 1');
            $stmt->execute([$registerEmail, $registerBilhete]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                if ($existing['email'] === $registerEmail) {
                    $registerError = 'Este e-mail já está cadastrado. Faça login.';
                } else {
                    $registerError = 'Já existe uma conta registrada com este bilhete de identidade.';
                }
            } else {
                $roleId = get_role_id($pdo, 'candidato');
                if ($roleId === null) {
                    $registerError = 'Erro interno: função de cadastro indisponível.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO usuarios (perfil_id, nome, email, senha_hash, bilhete) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute([$roleId, $registerName, $registerEmail, hash_password($password), $registerBilhete]);
                    $userId = $pdo->lastInsertId();
                    $_SESSION['user'] = [
                        'id' => (int) $userId,
                        'name' => $registerName,
                        'email' => $registerEmail,
                        'role' => 'candidate',
                    ];
                    redirect('dashboard.php');
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login do Candidato | Universidade Welwitshia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
      <div class="grid gap-10 lg:grid-cols-[1.2fr_0.95fr] lg:items-center">
        <div class="space-y-8">
          <p class="text-xs uppercase tracking-[0.32em] text-indigo-600">Universidade Welwitshia</p>
          <h1 class="text-5xl font-semibold tracking-tight text-slate-950">Acesso do candidato</h1>
          <p class="max-w-xl text-lg leading-8 text-slate-600">Entre com seu e-mail ou crie uma conta rápida para acessar o painel de inscrição.</p>
          <div class="rounded-[36px] bg-gradient-to-br from-indigo-900 via-violet-900 to-slate-950 p-8 text-white shadow-soft">
            <p class="text-sm uppercase tracking-[0.28em] text-indigo-200">Vantagens</p>
            <ul class="mt-5 space-y-3 text-sm leading-7 text-indigo-100">
              <li>• Acompanhe o progresso da inscrição.</li>
              <li>• Gere comprovantes e dados de pagamento.</li>
              <li>• Atualize documentos quando precisar.</li>
            </ul>
          </div>
        </div>

        <div class="rounded-[36px] bg-white p-8 shadow-soft">
          <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
              <div>
                <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Acesso do candidato</p>
                <h2 class="text-3xl font-semibold text-slate-950">Acesse sua candidatura</h2>
              </div>
              <div class="inline-flex overflow-hidden rounded-full border border-slate-200 bg-slate-50">
                <button type="button" id="tab-login" class="tab-button rounded-full bg-indigo-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500">Já tenho conta</button>
                <button type="button" id="tab-register" class="tab-button rounded-full px-5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Criar conta</button>
              </div>
            </div>
            <p class="text-sm text-slate-500">Entre para ver seu status ou crie uma conta nova para iniciar a inscrição.</p>
          </div>

          <?php if ($loginError): ?>
            <div class="rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700 mb-6"><?= htmlspecialchars($loginError) ?></div>
          <?php endif; ?>
          <?php if ($registerError): ?>
            <div class="rounded-[20px] bg-amber-50 border border-amber-100 p-4 text-sm text-amber-700 mb-6"><?= htmlspecialchars($registerError) ?></div>
          <?php endif; ?>

          <div id="login-panel" class="mt-8 space-y-5">
            <form id="candidate-login-form" class="space-y-5" method="post" action="login.php">
              <input type="hidden" name="action" value="login" />
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">E-mail</span>
                <input type="email" name="email" value="<?= htmlspecialchars($loginEmail) ?>" class="input-field" placeholder="seu@exemplo.ao" />
              </label>
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">Senha</span>
                <input type="password" name="password" class="input-field" placeholder="••••••••" />
              </label>
              <div class="flex items-center justify-between gap-4 text-sm">
                <a href="esqueci-senha.php" class="text-indigo-600 transition hover:text-indigo-500">Esqueci minha senha</a>
              </div>
              <button type="submit" class="w-full rounded-3xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500">Entrar</button>
            </form>
          </div>

          <div id="register-panel" class="mt-8 hidden space-y-5">
            <form id="candidate-register-form" class="space-y-5" method="post" action="login.php">
              <input type="hidden" name="action" value="register" />
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">Nome completo</span>
                <input type="text" name="name" value="<?= htmlspecialchars($registerName) ?>" class="input-field" placeholder="Ana Costa" />
              </label>
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">E-mail</span>
                <input type="email" name="email" value="<?= htmlspecialchars($registerEmail) ?>" class="input-field" placeholder="ana.costa@exemplo.ao" />
              </label>
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">Bilhete de Identidade</span>
                <input type="text" name="bilhete" value="<?= htmlspecialchars($registerBilhete) ?>" class="input-field" placeholder="Ex: 004517028MO049" />
              </label>
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">Senha</span>
                <input type="password" name="password" class="input-field" placeholder="Crie uma senha segura" />
              </label>
              <button type="submit" class="w-full rounded-3xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Criar conta</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <script>
      document.addEventListener('DOMContentLoaded', () => {
        const loginPanel = document.getElementById('login-panel');
        const registerPanel = document.getElementById('register-panel');
        const tabLogin = document.getElementById('tab-login');
        const tabRegister = document.getElementById('tab-register');

        const showPanel = (panel) => {
          const isLogin = panel === 'login';
          loginPanel.classList.toggle('hidden', !isLogin);
          registerPanel.classList.toggle('hidden', isLogin);
          tabLogin.classList.toggle('bg-indigo-600', isLogin);
          tabLogin.classList.toggle('text-white', isLogin);
          tabLogin.classList.toggle('bg-slate-50', !isLogin);
          tabLogin.classList.toggle('text-slate-700', !isLogin);
          tabRegister.classList.toggle('bg-indigo-600', !isLogin);
          tabRegister.classList.toggle('text-white', !isLogin);
          tabRegister.classList.toggle('bg-slate-50', isLogin);
          tabRegister.classList.toggle('text-slate-700', isLogin);
        };

        const urlParams = new URLSearchParams(window.location.search);
        const defaultMode = urlParams.get('modo') === 'registro' ? 'register' : 'login';
        showPanel(defaultMode);
        tabLogin.addEventListener('click', () => showPanel('login'));
        tabRegister.addEventListener('click', () => showPanel('register'));
      });
    </script>
  </body>
</html>
