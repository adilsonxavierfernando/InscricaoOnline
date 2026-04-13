<?php
require_once __DIR__ . '/../functions.php';
require_role('admin', 'login.php');
$user = get_user();
$counts = get_admin_counts($pdo);
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Painel Administrativo | Universidade Welwitshia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[36px] bg-white p-6 shadow-soft">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.3em] text-indigo-600">Administração</p>
            <h1 class="mt-3 text-3xl font-semibold text-slate-950">Painel de controle</h1>
            <p class="mt-2 text-sm text-slate-500">Olá, <strong><?= htmlspecialchars($user['name']) ?></strong>. Use o painel para gerenciar cursos, exames e candidatos.</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a href="cursos.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Cursos</a>
            <a href="exames.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Exames</a>
            <a href="candidatos.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Candidatos</a>
            <a href="usuarios.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Usuários</a>
            <a href="relatorios.php" class="rounded-3xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500">Relatórios</a>
            <a href="../logout.php?redirect=admin/login.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Sair</a>
          </div>
        </div>
      </header>

      <main class="space-y-6">
        <section class="grid gap-6 sm:grid-cols-3 lg:grid-cols-4">
          <article class="rounded-[32px] bg-white p-6 shadow-soft">
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Inscrições</p>
            <p class="mt-4 text-3xl font-semibold text-slate-950"><?= $counts['total_inscriptions'] ?></p>
            <p class="mt-2 text-sm text-slate-500">Processos ativos no sistema.</p>
          </article>
          <article class="rounded-[32px] bg-white p-6 shadow-soft">
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Pagamentos pendentes</p>
            <p class="mt-4 text-3xl font-semibold text-slate-950"><?= $counts['pending'] ?></p>
            <p class="mt-2 text-sm text-slate-500">Candidaturas aguardando confirmação de pagamento.</p>
          </article>
          <article class="rounded-[32px] bg-white p-6 shadow-soft">
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Aprovados</p>
            <p class="mt-4 text-3xl font-semibold text-slate-950"><?= $counts['approved'] ?></p>
            <p class="mt-2 text-sm text-slate-500">Candidatos aprovados para matrícula.</p>
          </article>
          <article class="rounded-[32px] bg-white p-6 shadow-soft">
            <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Exames aprovados</p>
            <p class="mt-4 text-3xl font-semibold text-slate-950"><?= $counts['exam_approved'] ?></p>
            <p class="mt-2 text-sm text-slate-500">Resultados positivos registrados no sistema.</p>
          </article>
        </section>

        <section class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
          <article class="rounded-[32px] bg-white p-6 shadow-soft">
            <div class="flex items-center justify-between gap-4 mb-6">
              <div>
                <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Resumo rápido</p>
                <h2 class="mt-3 text-2xl font-semibold text-slate-950">Atuação atual</h2>
              </div>
            </div>
            <div class="mt-6 grid gap-4 sm:grid-cols-2">
              <div class="rounded-3xl bg-slate-50 p-5">
                <p class="text-sm text-slate-500">Cursos ativos</p>
                <p class="mt-3 text-2xl font-semibold text-slate-950"><?= $counts['courses'] ?></p>
              </div>
              <div class="rounded-3xl bg-slate-50 p-5">
                <p class="text-sm text-slate-500">Exames agendados</p>
                <p class="mt-3 text-2xl font-semibold text-slate-950"><?= $counts['exams'] ?></p>
              </div>
            </div>
          </article>
          <article class="rounded-[32px] bg-indigo-600 p-6 text-white shadow-soft">
            <p class="text-sm uppercase tracking-[0.24em] text-indigo-200">Insight</p>
            <h2 class="mt-3 text-2xl font-semibold">Administração eficiente</h2>
            <p class="mt-4 text-sm leading-7 text-indigo-100">Centralize cursos, provas e candidatos em páginas separadas e mantenha a operação do processo seletivo fluida.</p>
          </article>
        </section>
      </main>
    </div>
  </body>
</html>
