<?php
require_once __DIR__ . '/../functions.php';
require_role('admin', 'login.php');

$error = '';
$success = '';
$editingExam = false;
$examId = 0;
$courseId = 0;
$date = '';
$time = '';
$modalidade = '';
$turma = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_exam' || $action === 'update_exam') {
        $examId = (int) ($_POST['exam_id'] ?? 0);
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $date = trim($_POST['date'] ?? '');
        $time = trim($_POST['time'] ?? '');
        $modalidade = trim($_POST['modalidade'] ?? '');
        $turma = trim($_POST['turma'] ?? '');

        if (!$courseId || !$date || !$time) {
            $error = 'Preencha o curso, a data e a hora do exame.';
        } else {
            if (!$turma && $courseId) {
                $turma = generate_exam_turma($pdo, $courseId);
            }
            try {
                if ($action === 'add_exam') {
                    $stmt = $pdo->prepare('INSERT INTO exames (curso_id, data_exame, hora_exame, modalidade, turma) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute([$courseId, $date, $time, $modalidade, $turma]);
                    $success = 'Exame agendado com sucesso.';
                    $courseId = 0;
                    $date = '';
                    $time = '';
                    $modalidade = '';
                    $turma = '';
                } else {
                    $stmt = $pdo->prepare('UPDATE exames SET curso_id = ?, data_exame = ?, hora_exame = ?, modalidade = ?, turma = ? WHERE id = ?');
                    $stmt->execute([$courseId, $date, $time, $modalidade, $turma, $examId]);
                    $success = 'Agendamento de exame atualizado com sucesso.';
                    $editingExam = false;
                }
            } catch (PDOException $e) {
                $error = 'Não foi possível salvar o exame. Verifique os dados e tente novamente.';
            }
        }
    }

    if ($action === 'delete_exam') {
        $examId = (int) ($_POST['exam_id'] ?? 0);
        if ($examId > 0) {
            $stmt = $pdo->prepare('DELETE FROM exames WHERE id = ?');
            $stmt->execute([$examId]);
            $success = 'Exame removido com sucesso.';
        }
    }

    if ($action === 'update_exam_result') {
        $inscriptionId = (int) ($_POST['inscription_id'] ?? 0);
        $examResult = trim($_POST['exam_result'] ?? '');
        update_inscription_exam_result($pdo, $inscriptionId, $examResult);
        set_flash("Resultado de exame atualizado para '{$examResult}' com sucesso.");
        redirect('exames.php');
    }
}

if (isset($_GET['edit_exam_id'])) {
    $examId = (int) $_GET['edit_exam_id'];
    $stmt = $pdo->prepare('SELECT id, curso_id, data_exame, hora_exame, modalidade, turma FROM exames WHERE id = ? LIMIT 1');
    $stmt->execute([$examId]);
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($exam) {
        $editingExam = true;
        $courseId = $exam['curso_id'];
        $date = $exam['data_exame'];
        $time = $exam['hora_exame'];
        $modalidade = $exam['modalidade'];
        $turma = $exam['turma'];
    }
}

$courses = fetch_courses($pdo);
$exams = $pdo->query('SELECT e.id, c.nome AS course_name, e.data_exame, e.hora_exame, e.modalidade, e.turma, e.criado_em FROM exames e JOIN cursos c ON e.curso_id = c.id ORDER BY e.data_exame DESC, e.hora_exame DESC')->fetchAll(PDO::FETCH_ASSOC);
$inscriptions = fetch_inscriptions_with_users($pdo);
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin | Exames</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[36px] bg-white p-6 shadow-soft">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-indigo-600">Administração</p>
            <h1 class="mt-3 text-3xl font-semibold text-slate-950">Gestão de Exames</h1>
            <p class="mt-2 text-sm text-slate-500">Agende exames e atualize resultados de inscrições a partir de um único painel.</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a href="dashboard.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Dashboard</a>
            <a href="cursos.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Cursos</a>
            <a href="candidatos.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Candidatos</a>
            <a href="usuarios.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Usuários</a>
            <a href="../logout.php?redirect=admin/login.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Sair</a>
          </div>
        </div>
      </header>

      <?php render_flash(); ?>
      <?php if ($error): ?>
        <div class="mb-6 rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="mb-6 rounded-[20px] bg-emerald-50 border border-emerald-100 p-4 text-sm text-emerald-700"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <main class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <section class="space-y-6">
          <div class="rounded-[32px] bg-white p-6 shadow-soft">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Agenda de exames</p>
                <h2 class="mt-3 text-2xl font-semibold text-slate-950"><?= $editingExam ? 'Editar agendamento' : 'Novo agendamento' ?></h2>
              </div>
            </div>

            <form method="post" class="mt-6 space-y-4 rounded-[28px] border border-slate-200 bg-slate-50 p-6">
              <input type="hidden" name="action" value="<?= $editingExam ? 'update_exam' : 'add_exam' ?>" />
              <input type="hidden" name="exam_id" value="<?= $editingExam ? (int) $examId : 0 ?>" />
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">Curso</span>
                <select name="course_id" class="input-field">
                  <option value="">Selecione um curso</option>
                  <?php foreach ($courses as $course): ?>
                    <option value="<?= (int) $course['id'] ?>" data-code="<?= htmlspecialchars($course['codigo'] ?? '') ?>" <?= $courseId === (int) $course['id'] ? 'selected' : '' ?>><?= htmlspecialchars($course['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <div class="grid gap-4 sm:grid-cols-2">
                <label class="block space-y-2">
                  <span class="text-sm font-semibold text-slate-700">Data do exame</span>
                  <input type="date" name="date" class="input-field" value="<?= htmlspecialchars($date) ?>" />
                </label>
                <label class="block space-y-2">
                  <span class="text-sm font-semibold text-slate-700">Hora do exame</span>
                  <input type="time" name="time" class="input-field" value="<?= htmlspecialchars($time) ?>" />
                </label>
              </div>
              <div class="grid gap-4 sm:grid-cols-2">
                <label class="block space-y-2">
                  <span class="text-sm font-semibold text-slate-700">Modalidade</span>
                  <select name="modalidade" class="input-field">
                    <option value="">Selecione</option>
                    <option value="Presencial"<?= $modalidade === 'Presencial' ? ' selected' : '' ?>>Presencial</option>
                    <option value="Online"<?= $modalidade === 'Online' ? ' selected' : '' ?>>Online</option>
                  </select>
                </label>
                <label class="block space-y-2">
                  <span class="text-sm font-semibold text-slate-700">Turma</span>
                  <input type="text" name="turma" readonly class="input-field bg-slate-100 cursor-not-allowed" value="<?= htmlspecialchars($turma) ?>" placeholder="Ex: A1 / Manhã" />
                </label>
              </div>
              <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-3xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500"><?= $editingExam ? 'Salvar agendamento' : 'Agendar exame' ?></button>
                <?php if ($editingExam): ?>
                  <a href="exames.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancelar</a>
                <?php endif; ?>
              </div>
            </form>
            <script>
              (function () {
                var courseSelect = document.querySelector('select[name="course_id"]');
                var turmaInput = document.querySelector('input[name="turma"]');

                function generatePlaceholder() {
                  if (!courseSelect || !turmaInput) return;
                  var selected = courseSelect.selectedOptions[0];
                  var code = selected?.dataset?.code || 'CUR';
                  if (!code) code = 'CUR';
                  if (!turmaInput.value.trim()) {
                    turmaInput.value = code.toUpperCase().slice(0, 3) + '-A12';
                  }
                }

                if (courseSelect && turmaInput) {
                  courseSelect.addEventListener('change', function () {
                    turmaInput.value = '';
                    generatePlaceholder();
                  });
                  generatePlaceholder();
                }
              })();
            </script>

            <div class="mt-10 overflow-hidden rounded-[24px] border border-slate-200">
              <table class="min-w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50 text-slate-500">
                  <tr>
                    <th class="px-4 py-4">Curso</th>
                    <th class="px-4 py-4">Data</th>
                    <th class="px-4 py-4">Hora</th>
                    <th class="px-4 py-4">Modalidade</th>
                    <th class="px-4 py-4">Turma</th>
                    <th class="px-4 py-4">Criado em</th>
                    <th class="px-4 py-4">Ações</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                  <?php foreach ($exams as $exam): ?>
                    <tr>
                      <td class="px-4 py-4"><?= htmlspecialchars($exam['course_name']) ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($exam['data_exame']) ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($exam['hora_exame']) ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($exam['modalidade'] ?? '---') ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($exam['turma'] ?? '---') ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($exam['criado_em']) ?></td>
                      <td class="px-4 py-4 space-x-2">
                        <a href="exames.php?edit_exam_id=<?= (int) $exam['id'] ?>" class="rounded-2xl border border-indigo-600 px-3 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-50">Editar</a>
                        <form method="post" class="inline-block" onsubmit="return confirm('Deseja realmente excluir este agendamento de exame?');">
                          <input type="hidden" name="action" value="delete_exam" />
                          <input type="hidden" name="exam_id" value="<?= (int) $exam['id'] ?>" />
                          <button type="submit" class="rounded-2xl bg-rose-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-rose-500">Excluir</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="rounded-[32px] bg-white p-6 shadow-soft">
            <div class="flex items-center justify-between gap-4 mb-6">
              <div>
                <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Resultados de exame</p>
                <h2 class="mt-3 text-2xl font-semibold text-slate-950">Atualize os resultados das inscrições</h2>
              </div>
            </div>
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-700">
                  <tr>
                    <th class="px-4 py-3 text-left font-semibold">Candidato</th>
                    <th class="px-4 py-3 text-left font-semibold">Curso</th>
                    <th class="px-4 py-3 text-left font-semibold">Pagamento</th>
                    <th class="px-4 py-3 text-left font-semibold">Inscrição</th>
                    <th class="px-4 py-3 text-left font-semibold">Resultado</th>
                    <th class="px-4 py-3 text-left font-semibold">Data Exame</th>
                    <th class="px-4 py-3 text-left font-semibold">Hora</th>
                    <th class="px-4 py-3 text-left font-semibold">Modalidade</th>
                    <th class="px-4 py-3 text-left font-semibold">Turma</th>
                    <th class="px-4 py-3 text-left font-semibold">Ação</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                  <?php foreach ($inscriptions as $inscription): ?>
                    <tr>
                      <td class="px-4 py-4">
                        <p class="font-semibold text-slate-900"><?= htmlspecialchars($inscription['candidate_name']) ?></p>
                        <p class="text-slate-500"><?= htmlspecialchars($inscription['candidate_email']) ?></p>
                      </td>
                      <td class="px-4 py-4 text-slate-700"><?= htmlspecialchars($inscription['course_name']) ?></td>
                      <td class="px-4 py-4 text-slate-700"><?= htmlspecialchars($inscription['payment_status']) ?></td>
                      <td class="px-4 py-4 text-slate-700"><?= htmlspecialchars($inscription['application_status']) ?></td>
                      <td class="px-4 py-4 text-slate-700"><?= htmlspecialchars($inscription['exam_result']) ?></td>
                      <td class="px-4 py-4 text-slate-700"><?= htmlspecialchars($inscription['data_exame'] ?? '---') ?></td>
                      <td class="px-4 py-4 text-slate-700"><?= htmlspecialchars($inscription['hora_exame'] ?? '---') ?></td>
                      <td class="px-4 py-4 text-slate-700"><?= htmlspecialchars($inscription['modalidade'] ?? '---') ?></td>
                      <td class="px-4 py-4 text-slate-700"><?= htmlspecialchars($inscription['turma'] ?? '---') ?></td>
                      <td class="px-4 py-4">
                        <form method="post" class="flex flex-wrap gap-2 items-center">
                          <input type="hidden" name="action" value="update_exam_result" />
                          <input type="hidden" name="inscription_id" value="<?= (int) $inscription['id'] ?>" />
                          <select name="exam_result" class="rounded-2xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                            <option value="Pendente"<?= $inscription['exam_result'] === 'Pendente' ? ' selected' : '' ?>>Pendente</option>
                            <option value="Aprovado"<?= $inscription['exam_result'] === 'Aprovado' ? ' selected' : '' ?>>Aprovado</option>
                            <option value="Reprovado"<?= $inscription['exam_result'] === 'Reprovado' ? ' selected' : '' ?>>Reprovado</option>
                          </select>
                          <button type="submit" class="rounded-3xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500">Salvar</button>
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
          <div class="rounded-[32px] bg-gradient-to-br from-indigo-600 to-violet-600 p-6 text-white shadow-soft shadow-indigo-200/30">
            <p class="text-sm uppercase tracking-[0.24em] text-indigo-100">Visão geral</p>
            <p class="mt-4 text-base leading-7">Gerencie o calendário de exames e mantenha os resultados sincronizados com o perfil de inscrição dos candidatos.</p>
          </div>
          <div class="rounded-[32px] bg-white p-6 shadow-soft">
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Dica</p>
            <p class="mt-4 text-sm leading-7 text-slate-600">Mantenha as datas de exame atualizadas para que os candidatos recebam o status correto de resultado e pagamento.</p>
          </div>
        </aside>
      </main>
    </div>
  </body>
</html>
