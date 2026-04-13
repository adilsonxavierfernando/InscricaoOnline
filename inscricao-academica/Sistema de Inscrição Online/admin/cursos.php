<?php
require_once __DIR__ . '/../functions.php';
require_role('admin', 'login.php');
$user = get_user();
$error = '';
$success = '';
$editingCourse = false;
$courseId = 0;
$name = '';
$code = '';
$price = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_course' || $action === 'update_course') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $price = trim($_POST['price'] ?? '');

        if ($name === '' || $code === '' || $price === '') {
            $error = 'Preencha o nome, o código e o valor do curso.';
        } elseif (!is_numeric($price) || (float) $price < 0) {
            $error = 'Insira um valor válido para o preço do curso.';
        } else {
            try {
                if ($action === 'add_course') {
                    $statement = $pdo->prepare('INSERT INTO cursos (nome, codigo, preco) VALUES (?, ?, ?)');
                    $statement->execute([$name, $code, (float) $price]);
                    $success = 'Curso cadastrado com sucesso.';
                    $name = '';
                    $code = '';
                    $price = '';
                } else {
                    $statement = $pdo->prepare('UPDATE cursos SET nome = ?, codigo = ?, preco = ? WHERE id = ?');
                    $statement->execute([$name, $code, (float) $price, $courseId]);
                    $success = 'Curso atualizado com sucesso.';
                    $editingCourse = false;
                }
            } catch (PDOException $e) {
                $error = 'Não foi possível salvar o curso. Verifique se o código já existe.';
            }
        }
    }

    if ($action === 'delete_course') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        if ($courseId > 0) {
            $statement = $pdo->prepare('DELETE FROM cursos WHERE id = ?');
            $statement->execute([$courseId]);
            $success = 'Curso excluído com sucesso.';
        }
    }
}

if (isset($_GET['edit_course_id'])) {
    $courseId = (int) $_GET['edit_course_id'];
    $stmt = $pdo->prepare('SELECT id, nome, codigo, preco FROM cursos WHERE id = ? LIMIT 1');
    $stmt->execute([$courseId]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($course) {
        $editingCourse = true;
        $name = $course['nome'];
        $code = $course['codigo'];
        $price = $course['preco'];
    }
}

$courses = $pdo->query('SELECT id, nome AS name, codigo AS code, preco AS price, criado_em AS created_at FROM cursos ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin | Gestão de Cursos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[36px] bg-white p-6 shadow-soft">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-indigo-600">Administração</p>
            <h1 class="mt-3 text-3xl font-semibold text-slate-950">Gestão de Cursos</h1>
            <p class="mt-2 text-sm text-slate-500">Cadastre, edite e exclua cursos diretamente do painel administrativo.</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a href="dashboard.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Dashboard</a>
            <a href="exames.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Exames</a>
            <a href="candidatos.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Candidatos</a>
            <a href="usuarios.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Usuários</a>
            <a href="../logout.php?redirect=admin/login.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Sair</a>
          </div>
        </div>
      </header>

      <?php if ($error): ?>
        <div class="mb-6 rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="mb-6 rounded-[20px] bg-emerald-50 border border-emerald-100 p-4 text-sm text-emerald-700"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <main class="grid gap-6 lg:grid-cols-[1.4fr_0.9fr]">
        <section class="rounded-[32px] bg-white p-6 shadow-soft">
          <div class="flex items-center justify-between gap-4 mb-6">
            <div>
              <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Cadastro de curso</p>
              <h2 class="mt-3 text-2xl font-semibold text-slate-950"><?= $editingCourse ? 'Editar curso existente' : 'Adicionar novo curso' ?></h2>
            </div>
          </div>

          <form method="post" class="space-y-4">
            <input type="hidden" name="action" value="<?= $editingCourse ? 'update_course' : 'add_course' ?>" />
            <input type="hidden" name="course_id" value="<?= $editingCourse ? (int) $courseId : 0 ?>" />
            <label class="block space-y-2">
              <span class="text-sm font-semibold text-slate-700">Nome do curso</span>
              <input name="name" type="text" class="input-field" placeholder="Engenharia de Software" value="<?= htmlspecialchars($name) ?>" />
            </label>
            <label class="block space-y-2">
              <span class="text-sm font-semibold text-slate-700">Código</span>
              <input name="code" type="text" class="input-field" placeholder="ENG01" value="<?= htmlspecialchars($code) ?>" />
            </label>
            <label class="block space-y-2">
              <span class="text-sm font-semibold text-slate-700">Preço do curso</span>
              <input name="price" type="number" step="0.01" min="0" class="input-field" placeholder="50000.00" value="<?= htmlspecialchars($price) ?>" />
            </label>
            <div class="flex flex-wrap gap-3">
              <button type="submit" class="rounded-3xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500"><?= $editingCourse ? 'Salvar alterações' : 'Adicionar curso' ?></button>
              <?php if ($editingCourse): ?>
                <a href="cursos.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancelar</a>
              <?php endif; ?>
            </div>
          </form>

          <div class="mt-10">
            <div class="flex items-center justify-between gap-4 mb-4">
              <div>
                <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Cursos cadastrados</p>
                <h3 class="mt-2 text-xl font-semibold text-slate-950">Lista completa de cursos</h3>
              </div>
            </div>
            <div class="overflow-hidden rounded-[24px] border border-slate-200">
              <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50 text-slate-500">
                  <tr>
                    <th class="px-4 py-4">Nome</th>
                    <th class="px-4 py-4">Código</th>
                    <th class="px-4 py-4">Preço</th>
                    <th class="px-4 py-4">Criado em</th>
                    <th class="px-4 py-4">Ações</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                  <?php foreach ($courses as $course): ?>
                    <tr>
                      <td class="px-4 py-4"><?= htmlspecialchars($course['name']) ?></td>
                      <td class="px-4 py-4 uppercase"><?= htmlspecialchars($course['code']) ?></td>
                      <td class="px-4 py-4">AKZ <?= number_format((float) $course['price'], 2, ',', '.') ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($course['created_at']) ?></td>
                      <td class="px-4 py-4 space-x-2">
                        <a href="cursos.php?edit_course_id=<?= (int) $course['id'] ?>" class="rounded-2xl border border-indigo-600 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50">Editar</a>
                        <form method="post" class="inline-block" onsubmit="return confirm('Tem certeza que deseja excluir este curso?');">
                          <input type="hidden" name="action" value="delete_course" />
                          <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>" />
                          <button type="submit" class="rounded-2xl bg-rose-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-rose-500">Excluir</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <aside class="space-y-6">
          <div class="rounded-[32px] bg-white p-6 shadow-soft">
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Ajuda rápida</p>
            <p class="mt-4 text-sm leading-7 text-slate-600">Use o formulário acima para cadastrar cursos e mantenha o campo código único para evitar duplicidades.</p>
          </div>
          <div class="rounded-[32px] bg-gradient-to-br from-indigo-600 to-violet-700 p-6 text-white shadow-soft shadow-indigo-200/30">
            <p class="text-sm uppercase tracking-[0.24em] text-indigo-100">Importante</p>
            <p class="mt-4 text-base leading-7">Os cursos adicionados serão exibidos automaticamente no formulário de inscrição dos candidatos.</p>
          </div>
        </aside>
      </main>
    </div>
  </body>
</html>
