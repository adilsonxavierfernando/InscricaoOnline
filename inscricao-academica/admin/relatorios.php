<?php
require_once __DIR__ . '/../functions.php';
require_role('admin', 'login.php');
$user = get_user();

$stmt = $pdo->query(
    "SELECT u.nome AS candidate_name, u.email AS candidate_email, c.nome AS course_name, er.nome AS exam_result, i.criado_em
     FROM inscricoes i
     JOIN usuarios u ON i.usuario_id = u.id
     JOIN cursos c ON i.curso_id = c.id
     JOIN resultado_exame er ON i.resultado_exame_id = er.id
     WHERE er.nome = 'Aprovado'
     ORDER BY i.criado_em DESC"
);
$approvedStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Relatórios | Universidade Welwitshia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[36px] bg-white p-6 shadow-soft">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-indigo-600">Relatórios</p>
            <h1 class="mt-3 text-3xl font-semibold text-slate-950">Lista de aprovados em exame</h1>
            <p class="mt-2 text-sm text-slate-500">Use este relatório para baixar ou imprimir a planilha de candidatos com resultado aprovado.</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <button id="print-report" class="rounded-3xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500">Imprimir relatório</button>
            <button id="download-csv" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Exportar CSV</button>
            <a href="dashboard.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Voltar ao dashboard</a>
            <a href="usuarios.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Usuários</a>
          </div>
        </div>
      </header>

      <main class="rounded-[32px] bg-white p-6 shadow-soft">
        <div class="overflow-x-auto">
          <table id="approved-report" class="min-w-full text-left text-sm text-slate-700">
            <thead class="bg-slate-50 text-slate-500">
              <tr>
                <th class="px-4 py-4">Nome</th>
                <th class="px-4 py-4">E-mail</th>
                <th class="px-4 py-4">Curso</th>
                <th class="px-4 py-4">Resultado</th>
                <th class="px-4 py-4">Data de inscrição</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              <?php foreach ($approvedStudents as $student): ?>
                <tr>
                  <td class="px-4 py-4"><?= htmlspecialchars($student['candidate_name']) ?></td>
                  <td class="px-4 py-4"><?= htmlspecialchars($student['candidate_email']) ?></td>
                  <td class="px-4 py-4"><?= htmlspecialchars($student['course_name']) ?></td>
                  <td class="px-4 py-4"><?= htmlspecialchars($student['exam_result']) ?></td>
                  <td class="px-4 py-4"><?= htmlspecialchars($student['criado_em']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </main>
    </div>

    <script>
      const approvedRows = <?= json_encode($approvedStudents, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
      document.getElementById('print-report').addEventListener('click', () => window.print());
      document.getElementById('download-csv').addEventListener('click', () => {
        const headers = ['Nome', 'E-mail', 'Curso', 'Resultado', 'Data de inscrição'];
        const csvRows = [headers.join(',')];
        approvedRows.forEach(row => {
          const values = [row.candidate_name, row.candidate_email, row.course_name, row.exam_result, row.criado_em];
          csvRows.push(values.map(value => `"${String(value).replace(/"/g, '""')}"`).join(','));
        });
        const blob = new Blob([csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'aprovados_exame.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
      });
    </script>
  </body>
</html>

