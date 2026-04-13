<?php
require_once __DIR__ . '/../functions.php';
require_role('candidate', 'login.php');
$user = get_user();
$inscription = get_candidate_inscription($pdo, $user['id']);

$stageNumber = 1;
$stageLabel = 'Inscrição enviada';
$examResult = $inscription['exam_result'] ?? 'Pendente';
$showExamDetails = false;
$dashboardVariant = 'neutral';
if ($inscription) {
    if ($inscription['application_status'] === 'Marcado para exame') {
        $stageNumber = 2;
        $stageLabel = 'Marcado para exame';
        $showExamDetails = true;
    } elseif ($inscription['application_status'] === 'Exame feito') {
        $stageNumber = 3;
        $stageLabel = 'Exame feito';
        $showExamDetails = true;
    } elseif (in_array($inscription['application_status'], ['Aprovado', 'Reprovado'], true) || in_array($examResult, ['Aprovado', 'Reprovado'], true)) {
        $stageNumber = 4;
        $stageLabel = $inscription['application_status'] !== 'Em análise' ? $inscription['application_status'] : $examResult;
        $showExamDetails = false;
        if ($examResult === 'Aprovado') {
            $dashboardVariant = 'approved';
        } elseif ($examResult === 'Reprovado') {
            $dashboardVariant = 'rejected';
        }
    } else {
        $showExamDetails = !empty($inscription['data_exame']) || !empty($inscription['hora_exame']) || !empty($inscription['modalidade']) || !empty($inscription['turma']);
    }
}
$statusBadgeClass = 'text-indigo-700 bg-amber-100';
$stageCardClass = 'bg-emerald-100 text-emerald-900';
if ($dashboardVariant === 'approved') {
    $statusBadgeClass = 'text-emerald-700 bg-emerald-100';
    $stageCardClass = 'bg-emerald-100 text-emerald-900';
} elseif ($dashboardVariant === 'rejected') {
    $statusBadgeClass = 'text-rose-700 bg-rose-100';
    $stageCardClass = 'bg-rose-100 text-rose-900';
} else {
    $stageCardClass = 'bg-slate-50 text-slate-900';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Área do Candidato | Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[36px] bg-white p-6 shadow-soft">
        <nav class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-indigo-600">Candidato</p>
            <h1 class="mt-3 text-3xl font-semibold text-slate-950">Dashboard de inscrição</h1>
            <p class="mt-2 text-sm text-slate-500">Olá, <strong><?= htmlspecialchars($user['name']) ?></strong>. Acompanhe seu progresso com dados reais do sistema.</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <?php if (!$inscription): ?>
              <a href="inscricao.php" class="rounded-3xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow transition hover:bg-indigo-500">Continuar inscrição</a>
            <?php endif; ?>
            <a href="../index.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Voltar ao portal</a>
            <a href="../logout.php?redirect=candidato/login.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Sair</a>
          </div>
        </nav>
      </header>

      <?php render_flash(); ?>

      <main class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <section class="space-y-6">
          <div class="rounded-[32px] bg-white p-6 shadow-soft">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <p class="text-sm font-semibold uppercase tracking-[0.24em] text-slate-500">Resumo da inscrição</p>
                <h2 class="mt-3 text-2xl font-semibold text-slate-950">Seu progresso atual</h2>
              </div>
              <div class="rounded-[32px] <?= $stageCardClass ?> px-4 py-3 text-sm font-semibold text-center">
                <p>Etapa <?= htmlspecialchars($stageNumber) ?> de 4</p>
                <p class="mt-1 text-[0.8rem] font-normal"><?= htmlspecialchars($stageLabel) ?></p>
              </div>
            </div>
            <div class="mt-8 space-y-4">
              <div class="rounded-[28px] bg-slate-50 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                  <div>
                    <p class="text-sm font-semibold text-slate-700">Status da inscrição</p>
                    <p class="mt-1 text-sm text-slate-500">O sistema mostra o estado atual do seu processo.</p>
                  </div>
                  <p class="text-sm font-semibold text-slate-900"><?= htmlspecialchars($inscription['application_status'] ?? 'Sem inscrição') ?></p>
                </div>
              </div>
              <div class="rounded-[28px] bg-slate-50 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                  <div>
                    <p class="text-sm font-semibold text-slate-700">Pagamento</p>
                    <p class="mt-1 text-sm text-slate-500">Acompanhe quando o pagamento estiver confirmado.</p>
                  </div>
                  <p class="text-sm font-semibold text-indigo-700"><?= htmlspecialchars($inscription['payment_status'] ?? 'Pendente') ?></p>
                </div>
              </div>
              <div class="rounded-[28px] bg-slate-50 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                  <div>
                    <p class="text-sm font-semibold text-slate-700">Resultado do exame</p>
                    <p class="mt-1 text-sm text-slate-500">Veja sua situação após a correção da prova.</p>
                  </div>
                  <span class="rounded-full px-4 py-2 text-sm font-semibold <?= $dashboardVariant === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($dashboardVariant === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-indigo-100 text-indigo-700') ?>"><?= htmlspecialchars($inscription['exam_result'] ?? 'Pendente') ?></span>
                </div>
              </div>
              <?php if ($showExamDetails): ?>
                <div class="rounded-[28px] bg-white p-5 shadow-sm border border-indigo-100">
                  <p class="text-sm font-semibold text-slate-700">Agendamento de exame</p>
                  <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div>
                      <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Data</p>
                      <p class="mt-1 text-sm text-slate-900"><?= htmlspecialchars($inscription['data_exame'] ?? '---') ?></p>
                    </div>
                    <div>
                      <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Hora</p>
                      <p class="mt-1 text-sm text-slate-900"><?= htmlspecialchars($inscription['hora_exame'] ?? '---') ?></p>
                    </div>
                    <div>
                      <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Modalidade</p>
                      <p class="mt-1 text-sm text-slate-900"><?= htmlspecialchars($inscription['modalidade'] ?? '---') ?></p>
                    </div>
                    <div>
                      <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Turma</p>
                      <p class="mt-1 text-sm text-slate-900"><?= htmlspecialchars($inscription['turma'] ?? '---') ?></p>
                    </div>
                  </div>
                </div>
              <?php elseif ($dashboardVariant === 'approved'): ?>
                <div class="rounded-[28px] bg-emerald-50 p-5 shadow-sm border border-emerald-200">
                  <p class="text-sm font-semibold text-emerald-700">Parabéns, você foi aprovado!</p>
                  <p class="mt-3 text-sm text-emerald-700">Seu exame já foi realizado e o resultado foi aprovado. Use a ficha de matrícula para garantir sua vaga.</p>
                  <div class="mt-5 flex flex-wrap gap-3">
                    <a href="comprovante.php?type=ficha" class="rounded-3xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-500">Imprimir ficha de matrícula</a>
                  </div>
                </div>
              <?php elseif ($dashboardVariant === 'rejected'): ?>
                <div class="rounded-[28px] bg-rose-50 p-5 shadow-sm border border-rose-200">
                  <p class="text-sm font-semibold text-rose-700">Infelizmente você não foi aprovado</p>
                  <p class="mt-3 text-sm text-rose-700">O exame já foi concluído e o resultado não foi favorável. Consulte o suporte para os próximos passos.</p>
                </div>
              <?php endif; ?>
              <div class="rounded-[28px] bg-slate-50 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-4">
                  <div>
                    <p class="text-sm font-semibold text-slate-700">Curso selecionado</p>
                    <p class="mt-1 text-sm text-slate-500">O curso escolhido na sua inscrição.</p>
                  </div>
                  <p class="text-sm font-semibold text-slate-900"><?= htmlspecialchars($inscription['course_name'] ?? 'Nenhum curso') ?></p>
                </div>
              </div>
            </div>
          </div>

          <div class="grid gap-5 sm:grid-cols-2">
            <div class="rounded-[32px] bg-white p-6 shadow-soft">
              <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Dados da inscrição</p>
              <div class="mt-4 space-y-4">
                <div class="rounded-3xl bg-slate-50 p-4">
                  <p class="font-semibold text-slate-900">Curso escolhido</p>
                  <p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($inscription['course_name'] ?? 'Nenhum curso selecionado') ?></p>
                </div>
                <div class="rounded-3xl bg-slate-50 p-4">
                  <p class="font-semibold text-slate-900">Bilhete</p>
                  <p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($inscription['bilhete'] ?? '---') ?></p>
                </div>
                <div class="rounded-3xl bg-slate-50 p-4">
                  <p class="font-semibold text-slate-900">Última atualização</p>
                  <p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($inscription['updated_at'] ?? $inscription['created_at'] ?? '---') ?></p>
                </div>
              </div>
            </div>
            <div class="rounded-[32px] bg-white p-6 shadow-soft">
              <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Ação</p>
              <div class="mt-4 grid gap-3">
                <a href="inscricao.php" class="rounded-3xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500">Editar inscrição</a>
                <?php if ($inscription && ($inscription['payment_status'] ?? 'Pendente') === 'Pendente'): ?>
                  <a href="pagamento.php" class="rounded-3xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-emerald-500">Simular pagamento</a>
                <?php endif; ?>
                <a href="comprovante.php" class="rounded-3xl border border-indigo-600 bg-white px-4 py-3 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-50">Ver comprovante</a>
              </div>
            </div>
          </div>
        </section>

        <aside class="space-y-6">
          <div class="rounded-[32px] bg-white p-6 shadow-soft">
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Seu progresso</p>
            <div class="mt-6 space-y-4">
              <div class="rounded-3xl bg-slate-50 p-4">
                <p class="text-sm text-slate-600">Nome</p>
                <p class="mt-2 text-xl font-semibold text-slate-950"><?= htmlspecialchars($user['name']) ?></p>
              </div>
              <div class="rounded-3xl bg-slate-50 p-4">
                <p class="text-sm text-slate-600">E-mail</p>
                <p class="mt-2 text-xl font-semibold text-slate-950"><?= htmlspecialchars($user['email']) ?></p>
              </div>
            </div>
          </div>
          <div class="rounded-[32px] bg-gradient-to-br from-indigo-600 to-violet-600 p-6 text-white shadow-soft shadow-indigo-200/30">
            <p class="text-sm uppercase tracking-[0.24em] text-indigo-100">Dica de sucesso</p>
            <p class="mt-4 text-base leading-7">Mantenha seus documentos atualizados e retorne ao formulário sempre que precisar corrigir algo.</p>
          </div>
        </aside>
      </main>
    </div>
  </body>
</html>
