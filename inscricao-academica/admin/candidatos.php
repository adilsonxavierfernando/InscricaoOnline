<?php
require_once __DIR__ . '/../functions.php';
require_role('admin', 'login.php');
$user = get_user();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'schedule_exam') {
        $selectedIds = array_map('intval', $_POST['selected'] ?? []);
        $examId = (int) ($_POST['exam_id'] ?? 0);

        if (empty($selectedIds)) {
            $error = 'Selecione ao menos um candidato para agendar o exame.';
        } elseif ($examId <= 0) {
            $error = 'Selecione um exame existente para associar aos candidatos.';
        } else {
            $count = schedule_exams_for_candidates($pdo, $selectedIds, $examId);
            if ($count > 0) {
                $success = "Exame associado a {$count} candidato(s) com sucesso.";
            } else {
                $error = 'Não foi possível associar o exame aos candidatos selecionados. Verifique se o exame corresponde ao curso dos inscritos.';
            }
        }
    }
}

$exams = fetch_exams($pdo);
$hasExameId = column_exists($pdo, 'inscricoes', 'exame_id');

if ($hasExameId) {
    $query = 'SELECT i.id, u.nome AS candidate_name, u.email, c.nome AS course_name, ps.nome AS payment_status, a.nome AS application_status, er.nome AS exam_result, i.data_exame, i.hora_exame, i.modalidade, i.turma, e.id AS exame_id, e.data_exame AS exam_data_exame, e.hora_exame AS exam_hora_exame, e.modalidade AS exam_modalidade, e.turma AS exam_turma, i.criado_em
         FROM inscricoes i
         JOIN usuarios u ON i.usuario_id = u.id
         JOIN cursos c ON i.curso_id = c.id
         JOIN status_pagamento ps ON i.status_pagamento_id = ps.id
         JOIN status_inscricao a ON i.status_inscricao_id = a.id
         JOIN resultado_exame er ON i.resultado_exame_id = er.id
         LEFT JOIN exames e ON i.exame_id = e.id
         ORDER BY i.criado_em DESC';
} else {
    $query = 'SELECT i.id, u.nome AS candidate_name, u.email, c.nome AS course_name, ps.nome AS payment_status, a.nome AS application_status, er.nome AS exam_result, i.data_exame, i.hora_exame, i.modalidade, i.turma, NULL AS exame_id, NULL AS exam_data_exame, NULL AS exam_hora_exame, NULL AS exam_modalidade, NULL AS exam_turma, i.criado_em
         FROM inscricoes i
         JOIN usuarios u ON i.usuario_id = u.id
         JOIN cursos c ON i.curso_id = c.id
         JOIN status_pagamento ps ON i.status_pagamento_id = ps.id
         JOIN status_inscricao a ON i.status_inscricao_id = a.id
         JOIN resultado_exame er ON i.resultado_exame_id = er.id
         ORDER BY i.criado_em DESC';
}

$stmt = $pdo->query($query);
$inscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin | Candidatos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[36px] bg-white p-6 shadow-soft">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-indigo-600">Administração</p>
            <h1 class="mt-3 text-3xl font-semibold text-slate-950">Candidatos</h1>
            <p class="mt-2 text-sm text-slate-500">Veja as inscrições, status de pagamento e resultados de exame para avaliação administrativa.</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a href="dashboard.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Dashboard</a>
            <a href="cursos.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Cursos</a>
            <a href="exames.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Exames</a>
            <a href="usuarios.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Usuários</a>
            <a href="../logout.php?redirect=admin/login.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Sair</a>
          </div>
        </div>
      </header>

      <main class="rounded-[32px] bg-white p-6 shadow-soft">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
          <div>
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Lista de candidatos</p>
            <h2 class="mt-3 text-2xl font-semibold text-slate-950">Acompanhamento de inscrições</h2>
          </div>
        </div>

        <?php if ($error): ?>
          <div class="mb-6 rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
          <div class="mb-6 rounded-[20px] bg-emerald-50 border border-emerald-100 p-4 text-sm text-emerald-700"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (empty($inscriptions)): ?>
          <div class="rounded-[24px] bg-slate-50 p-6 text-slate-700">Nenhuma inscrição encontrada.</div>
        <?php else: ?>
          <form method="post">
            <input type="hidden" name="action" value="schedule_exam" />
            <div class="grid gap-4 md:grid-cols-2 mb-6 rounded-[28px] border border-slate-200 bg-slate-50 p-6">
              <label class="block space-y-2">
                <span class="text-sm font-semibold text-slate-700">Exame existente</span>
                <select name="exam_id" class="input-field">
                  <option value="">Selecione um exame</option>
                  <?php foreach ($exams as $exam): ?>
                    <option value="<?= (int) $exam['id'] ?>"><?= htmlspecialchars($exam['course_name']) ?> — <?= htmlspecialchars($exam['data_exame']) ?> <?= htmlspecialchars($exam['hora_exame']) ?><?= $exam['modalidade'] ? ' / ' . htmlspecialchars($exam['modalidade']) : '' ?><?= $exam['turma'] ? ' / ' . htmlspecialchars($exam['turma']) : '' ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <div class="rounded-[24px] border border-slate-200 bg-white p-4">
                <p class="text-sm font-semibold text-slate-700">Observação</p>
                <p class="mt-2 text-sm text-slate-500">Este fluxo apenas associa o exame existente aos candidatos. O exame deve ter sido previamente criado em <strong>Exames</strong>.</p>
              </div>
            </div>

            <div class="overflow-hidden rounded-[24px] border border-slate-200">
              <table class="min-w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50 text-slate-500">
                  <tr>
                    <th class="px-4 py-4"><input type="checkbox" id="select-all" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" /></th>
                    <th class="px-4 py-4">Candidato</th>
                    <th class="px-4 py-4">Email</th>
                    <th class="px-4 py-4">Curso</th>
                    <th class="px-4 py-4">Pagamento</th>
                    <th class="px-4 py-4">Inscrição</th>
                    <th class="px-4 py-4">Exame</th>
                    <th class="px-4 py-4">Data Exame</th>
                    <th class="px-4 py-4">Hora</th>
                    <th class="px-4 py-4">Modalidade</th>
                    <th class="px-4 py-4">Turma</th>
                    <th class="px-4 py-4">Criado em</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                  <?php foreach ($inscriptions as $item): ?>
                    <tr>
                      <td class="px-4 py-4">
                        <input type="checkbox" name="selected[]" value="<?= (int) $item['id'] ?>" class="select-item h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                      </td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['candidate_name']) ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['email']) ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['course_name']) ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['payment_status']) ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['application_status']) ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['exam_result']) ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['data_exame'] ?? '---') ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['hora_exame'] ?? '---') ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['modalidade'] ?? '---') ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['turma'] ?? '---') ?></td>
                      <td class="px-4 py-4"><?= htmlspecialchars($item['criado_em']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div class="mt-4 flex flex-wrap gap-3">
              <button type="submit" class="rounded-3xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500">Agendar exame para selecionados</button>
            </div>
          </form>
          <script>
            document.addEventListener('DOMContentLoaded', function () {
              var selectAll = document.getElementById('select-all');
              if (!selectAll) return;
              selectAll.addEventListener('change', function () {
                document.querySelectorAll('.select-item').forEach(function (checkbox) {
                  checkbox.checked = selectAll.checked;
                });
              });
            });
          </script>
        <?php endif; ?>
      </main>
    </div>
  </body>
</html>
