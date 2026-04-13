<?php
require_once __DIR__ . '/../functions.php';
require_role('admin', 'login.php');
$user = get_user();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_user') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $active = isset($_POST['ativo']) ? 1 : 0;

        if (!$userId) {
            $errors[] = 'Usuário inválido.';
        }
        if (!$name) {
            $errors[] = 'Informe o nome do usuário.';
        }
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Informe um e-mail válido.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? AND id != ? LIMIT 1');
            $stmt->execute([$email, $userId]);
            $duplicate = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($duplicate) {
                $errors[] = 'Já existe outro usuário com este e-mail.';
            } else {
                $stmt = $pdo->prepare('UPDATE usuarios SET nome = ?, email = ?, ativo = ?, atualizado_em = NOW() WHERE id = ?');
                $stmt->execute([$name, $email, $active, $userId]);
                $success = 'Dados do usuário atualizados com sucesso.';
            }
        }
    }
}

$editUser = null;
if (isset($_GET['edit_user_id'])) {
    $editId = (int) $_GET['edit_user_id'];
    $stmt = $pdo->prepare('SELECT u.id, u.nome, u.email, u.bilhete, u.ativo, p.nome AS role FROM usuarios u JOIN perfis p ON u.perfil_id = p.id WHERE u.id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$users = $pdo->query(
    'SELECT u.id, u.nome, u.email, u.bilhete, u.ativo, u.criado_em, p.nome AS role
     FROM usuarios u
     JOIN perfis p ON u.perfil_id = p.id
     ORDER BY u.criado_em DESC'
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin | Usuários</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[36px] bg-white p-6 shadow-soft">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-indigo-600">Administração</p>
            <h1 class="mt-3 text-3xl font-semibold text-slate-950">Usuários</h1>
            <p class="mt-2 text-sm text-slate-500">Gerencie contas, e-mail e status de ativação dos usuários do sistema.</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a href="dashboard.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Dashboard</a>
            <a href="cursos.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Cursos</a>
            <a href="exames.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Exames</a>
            <a href="candidatos.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Candidatos</a>
            <a href="relatorios.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Relatórios</a>
            <a href="../logout.php?redirect=admin/login.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Sair</a>
          </div>
        </div>
      </header>

      <?php if (!empty($errors)): ?>
        <div class="rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700 mb-6">
          <ul class="space-y-2">
            <?php foreach ($errors as $error): ?>
              <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php elseif (!empty($success)): ?>
        <div class="rounded-[20px] bg-emerald-50 border border-emerald-100 p-4 text-sm text-emerald-700 mb-6">
          <?= htmlspecialchars($success) ?>
        </div>
      <?php endif; ?>

      <?php if ($editUser): ?>
        <main class="rounded-[32px] bg-white p-6 shadow-soft mb-8">
          <div class="mb-6">
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Editar usuário</p>
            <h2 class="mt-3 text-2xl font-semibold text-slate-950"><?= htmlspecialchars($editUser['nome']) ?></h2>
          </div>
          <form method="post" action="usuarios.php">
            <input type="hidden" name="action" value="update_user" />
            <input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>" />
            <div class="grid gap-5 md:grid-cols-2">
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">Nome</span>
                <input type="text" name="name" value="<?= htmlspecialchars($editUser['nome']) ?>" class="input-field" />
              </label>
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">E-mail</span>
                <input type="email" name="email" value="<?= htmlspecialchars($editUser['email']) ?>" class="input-field" />
              </label>
            </div>
            <div class="mt-5 flex flex-wrap items-center gap-4">
              <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                <input type="checkbox" name="ativo" value="1" <?= $editUser['ativo'] ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                Ativo
              </label>
              <span class="text-sm text-slate-500">Perfil: <strong><?= htmlspecialchars($editUser['role']) ?></strong></span>
            </div>
            <div class="mt-6 flex flex-wrap gap-3">
              <button type="submit" class="rounded-3xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500">Salvar alterações</button>
              <a href="usuarios.php" class="rounded-3xl border border-slate-200 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancelar</a>
            </div>
          </form>
        </main>
      <?php endif; ?>

      <main class="rounded-[32px] bg-white p-6 shadow-soft">
        <div class="flex items-center justify-between gap-4 mb-6">
          <div>
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Lista de usuários</p>
            <h2 class="mt-3 text-2xl font-semibold text-slate-950">Contas do sistema</h2>
          </div>
        </div>

        <?php if (empty($users)): ?>
          <div class="rounded-[24px] bg-slate-50 p-6 text-slate-700">Nenhum usuário encontrado.</div>
        <?php else: ?>
          <div class="overflow-hidden rounded-[24px] border border-slate-200">
            <table class="min-w-full text-left text-sm text-slate-700">
              <thead class="bg-slate-50 text-slate-500">
                <tr>
                  <th class="px-4 py-4">Nome</th>
                  <th class="px-4 py-4">E-mail</th>
                  <th class="px-4 py-4">Bilhete</th>
                  <th class="px-4 py-4">Perfil</th>
                  <th class="px-4 py-4">Ativo</th>
                  <th class="px-4 py-4">Criado em</th>
                  <th class="px-4 py-4">Ações</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 bg-white">
                <?php foreach ($users as $item): ?>
                  <tr>
                    <td class="px-4 py-4"><?= htmlspecialchars($item['nome']) ?></td>
                    <td class="px-4 py-4"><?= htmlspecialchars($item['email']) ?></td>
                    <td class="px-4 py-4"><?= htmlspecialchars($item['bilhete']) ?></td>
                    <td class="px-4 py-4"><?= htmlspecialchars($item['role']) ?></td>
                    <td class="px-4 py-4"><?= $item['ativo'] ? 'Sim' : 'Não' ?></td>
                    <td class="px-4 py-4"><?= htmlspecialchars($item['criado_em']) ?></td>
                    <td class="px-4 py-4">
                      <a href="usuarios.php?edit_user_id=<?= (int) $item['id'] ?>" class="rounded-full border border-indigo-600 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50">Editar</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </main>
    </div>
  </body>
</html>
