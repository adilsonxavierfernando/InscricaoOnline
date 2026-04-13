<?php
require_once __DIR__ . '/../functions.php';
require_role('candidate', 'login.php');
$user = get_user();
$inscription = get_candidate_inscription($pdo, $user['id']);

if (!$inscription) {
    redirect('inscricao.php');
}

$stmt = $pdo->prepare('SELECT referencia, valor, pago_em FROM pagamentos WHERE inscricao_id = ? ORDER BY pago_em DESC, id DESC LIMIT 1');
$stmt->execute([(int) $inscription['id']]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

$type = $_GET['type'] ?? 'comprovante';
$entity = '00200';
$reference = $payment['referencia'] ?? ($inscription['bilhete'] ?? '---');
$amount = number_format((float) ($payment['valor'] ?? $inscription['course_price'] ?? 0), 2, ',', '.');
$status = htmlspecialchars($inscription['payment_status'] ?? 'Pendente');
$examResult = $inscription['exam_result'] ?? 'Pendente';
$issueDate = date('d/m/Y');
$code = str_pad((string) ($inscription['id'] ?? 0), 8, '0', STR_PAD_LEFT);
$isFicha = $type === 'ficha' && $examResult === 'Aprovado';
if ($type === 'ficha' && $examResult !== 'Aprovado') {
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $isFicha ? 'Ficha de Matrícula' : 'Comprovante de Inscrição' ?> | Universidade Welwitshia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
    <style>
      .print-only { display: none; }
      .document-header { border-bottom: 2px solid #0f172a; }
      .document-header h1 { letter-spacing: 0.04em; }
      .document-section { border: 1px solid #e2e8f0; background: #f8fafc; }
      @media print {
        @page { size: auto; margin: 1cm; }
        body { background: #fff !important; color: #000 !important; margin: 0; }
        .no-print { display: none !important; }
        .print-only { display: block !important; }
        .shadow-soft { box-shadow: none !important; }
        .bg-slate-50, .bg-white, .bg-indigo-600, .bg-emerald-50, .bg-rose-50, .bg-indigo-100, .bg-emerald-100, .bg-rose-100 { background: #fff !important; }
        .text-slate-500, .text-indigo-600, .text-emerald-700, .text-rose-700, .text-indigo-700 { color: #000 !important; }
        .border-slate-200, .border-indigo-200, .border-emerald-200, .border-rose-200 { border-color: rgba(0,0,0,.35) !important; }
        .rounded-[36px], .rounded-[32px], .rounded-[28px], .rounded-3xl, .rounded-full, .rounded-[20px], .rounded-[16px] { border-radius: 0 !important; }
        .print-card { border: 1px solid #000 !important; background: #fff !important; }
        .print-page { padding: 1rem !important; box-shadow: none !important; }
        .document-header { border-color: #000 !important; }
        .document-header h1 { letter-spacing: 0.08em !important; }
        .page-break { page-break-after: always; }
      }
    </style>
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[16px] bg-white p-6 shadow-soft document-header">
        <div class="grid gap-6 lg:grid-cols-[1fr_auto] lg:items-center">
          <div>
            <p class="text-xs uppercase tracking-[0.32em] text-indigo-600">Universidade Welwitshia de Luanda</p>
            <h1 class="mt-3 text-3xl font-semibold text-slate-950"><?= $isFicha ? 'Ficha de Matrícula' : 'Comprovante de Inscrição' ?></h1>
            <p class="mt-2 text-sm text-slate-600"><?= $isFicha ? 'Documento oficial para matrícula da Universidade Welwitshia de Luanda.' : 'Documento oficial de pagamento e inscrição da Universidade Welwitshia de Luanda.' ?></p>
          </div>
          <div class="space-y-2 text-right">
            <p class="text-xs uppercase tracking-[0.24em] text-slate-500">N.º de documento</p>
            <p class="text-lg font-semibold text-slate-900"><?= htmlspecialchars($code) ?></p>
            <p class="text-xs uppercase tracking-[0.24em] text-slate-500">Emitido em</p>
            <p class="text-sm text-slate-700"><?= htmlspecialchars($issueDate) ?></p>
          </div>
        </div>
        <div class="mt-6 text-right no-print">
          <a href="dashboard.php" class="inline-flex items-center justify-center rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Voltar ao dashboard</a>
          <button type="button" onclick="window.print()" class="ml-3 inline-flex items-center justify-center rounded-3xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500"><?= $isFicha ? 'Imprimir ficha de matrícula' : 'Imprimir comprovante' ?></button>
        </div>
      </header>

      <main class="rounded-[16px] bg-white p-8 shadow-soft print-page">
        <section class="grid gap-8 lg:grid-cols-[1.05fr_0.95fr]">
          <div class="space-y-6">
            <div class="rounded-[28px] bg-slate-50 p-6 print-card border border-slate-200">
              <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                  <p class="text-sm uppercase tracking-[0.24em] text-slate-500 print-only">Dados do candidato</p>
                  <h2 class="mt-3 text-2xl font-semibold text-slate-950"><?= htmlspecialchars($user['name']) ?></h2>
                </div>
                <span class="rounded-full bg-indigo-100 px-4 py-2 text-sm font-semibold text-indigo-700"><?= $status ?></span>
              </div>
            </div>

            <div class="rounded-[28px] bg-slate-50 p-6 print-card border border-slate-200">
              <div class="grid gap-6 md:grid-cols-2">
                <div>
                  <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Bilhete</p>
                  <p class="mt-2 text-sm text-slate-900"><?= htmlspecialchars($inscription['bilhete'] ?? '---') ?></p>
                </div>
                <div>
                  <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Curso</p>
                  <p class="mt-2 text-sm text-slate-900"><?= htmlspecialchars($inscription['course_name'] ?? '---') ?></p>
                </div>
                <div>
                  <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Valor</p>
                  <p class="mt-2 text-sm text-slate-900">AKZ <?= $amount ?></p>
                </div>
                <div>
                  <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Código</p>
                  <p class="mt-2 text-sm text-slate-900"><?= htmlspecialchars($code) ?></p>
                </div>
              </div>
            </div>

            <?php if (!$isFicha): ?>
            <div class="rounded-[28px] bg-slate-50 p-6">
              <h3 class="text-lg font-semibold text-slate-900">Instruções de pagamento</h3>
              <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="rounded-3xl bg-white p-5 border border-slate-200">
                  <p class="text-sm uppercase tracking-[0.18em] text-slate-500">Banco</p>
                  <p class="mt-2 text-sm text-slate-900">Banco BAI</p>
                </div>
                <div class="rounded-3xl bg-white p-5 border border-slate-200">
                  <p class="text-sm uppercase tracking-[0.18em] text-slate-500">Entidade</p>
                  <p class="mt-2 text-sm text-slate-900"><?= htmlspecialchars($entity) ?></p>
                </div>
                <div class="rounded-3xl bg-white p-5 border border-slate-200">
                  <p class="text-sm uppercase tracking-[0.18em] text-slate-500">Referência</p>
                  <p class="mt-2 text-sm text-slate-900"><?= htmlspecialchars($reference) ?></p>
                </div>
                <div class="rounded-3xl bg-white p-5 border border-slate-200">
                  <p class="text-sm uppercase tracking-[0.18em] text-slate-500">Emitido em</p>
                  <p class="mt-2 text-sm text-slate-900"><?= htmlspecialchars($issueDate) ?></p>
                </div>
              </div>
            </div>
            <?php else: ?>
            <div class="rounded-[28px] bg-emerald-50 p-6 border border-emerald-200">
              <h3 class="text-lg font-semibold text-emerald-900">Ficha de Matrícula</h3>
              <p class="mt-3 text-sm text-emerald-700">Use este documento para apresentar na matrícula. Verifique os dados do curso e do candidato antes de imprimir.</p>
              <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="rounded-3xl bg-white p-5 border border-emerald-200">
                  <p class="text-sm uppercase tracking-[0.18em] text-emerald-500">Curso</p>
                  <p class="mt-2 text-sm text-emerald-900"><?= htmlspecialchars($inscription['course_name'] ?? '---') ?></p>
                </div>
                <div class="rounded-3xl bg-white p-5 border border-emerald-200">
                  <p class="text-sm uppercase tracking-[0.18em] text-emerald-500">Resultado do exame</p>
                  <p class="mt-2 text-sm text-emerald-900"><?= htmlspecialchars($examResult) ?></p>
                </div>
                <div class="rounded-3xl bg-white p-5 border border-emerald-200">
                  <p class="text-sm uppercase tracking-[0.18em] text-emerald-500">Turma</p>
                  <p class="mt-2 text-sm text-emerald-900"><?= htmlspecialchars($inscription['turma'] ?? '---') ?></p>
                </div>
                <div class="rounded-3xl bg-white p-5 border border-emerald-200">
                  <p class="text-sm uppercase tracking-[0.18em] text-emerald-500">Data de emissão</p>
                  <p class="mt-2 text-sm text-emerald-900"><?= htmlspecialchars($issueDate) ?></p>
                </div>
              </div>
            </div>
            <?php endif; ?>
          </div>

          <aside class="space-y-6">
            <div class="rounded-[24px] bg-slate-50 p-6 shadow-soft print-card border border-slate-200">
              <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Dados do candidato</p>
              <div class="mt-6 space-y-3 text-sm leading-7 text-slate-900">
                <p><strong>Nome:</strong> <?= htmlspecialchars($user['name']) ?></p>
                <p><strong>E-mail:</strong> <?= htmlspecialchars($user['email']) ?></p>
                <p><strong>Telefone:</strong> <?= htmlspecialchars($inscription['telefone'] ?? '---') ?></p>
                <p><strong>NIF:</strong> <?= htmlspecialchars($inscription['nif'] ?? '---') ?></p>
                <p><strong>Província:</strong> <?= htmlspecialchars($inscription['provincia_id'] ?? '---') ?></p>
              </div>
            </div>
            <div class="rounded-[24px] bg-slate-50 p-6 shadow-soft print-card border border-slate-200">
              <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Detalhes</p>
              <div class="mt-5 space-y-4 text-sm text-slate-700">
                <p><strong>Referência usada:</strong> <?= htmlspecialchars($reference) ?></p>
                <p><strong>Entidade fixa:</strong> <?= htmlspecialchars($entity) ?></p>
                <p><strong>Status atual:</strong> <?= $status ?></p>
              </div>
            </div>
          </aside>
        </section>
      </main>
    </div>
  </body>
</html>
