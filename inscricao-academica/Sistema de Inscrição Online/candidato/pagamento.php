<?php
require_once __DIR__ . '/../functions.php';
require_role('candidate', 'login.php');
$user = get_user();
$inscription = get_candidate_inscription($pdo, $user['id']);

if (!$inscription) {
    redirect('inscricao.php');
}

$paymentError = '';
$entity = '00200';
$reference = $inscription['bilhete'] ?? '';
$coursePrice = isset($inscription['course_price']) ? number_format((float) $inscription['course_price'], 2, '.', '') : '0.00';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reference = trim($_POST['reference'] ?? $reference);
    $entity = trim($_POST['entity'] ?? $entity);

    if ($entity === '') {
        $paymentError = 'A entidade de pagamento não pode ficar em branco.';
    } elseif ($reference === '') {
        $paymentError = 'Informe a referência de pagamento antes de simular o envio.';
    } else {
        $success = record_payment_reference($pdo, (int) $inscription['id'], $reference, (float) $coursePrice);
        if ($success) {
            set_flash('Pagamento simulado com sucesso. O status foi atualizado para Pago.');
            redirect('dashboard.php');
        }
        $paymentError = 'A inscrição já está marcada como paga ou não pode ser alterada.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Simular Pagamento | Universidade Welwitshia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[36px] bg-white p-6 shadow-soft">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.32em] text-indigo-600">Simulação de pagamento</p>
            <h1 class="text-3xl font-semibold text-slate-950">Registrar pagamento fictício</h1>
            <p class="mt-2 text-sm text-slate-600">Preencha a entidade e a referência para validar a inscrição e liberar o status Pago.</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a href="dashboard.php" class="rounded-3xl bg-slate-100 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-200">Voltar ao dashboard</a>
            <a href="../logout.php?redirect=candidato/login.php" class="rounded-3xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Sair</a>
          </div>
        </div>
      </header>

      <div class="rounded-[32px] bg-white p-6 shadow-soft">
        <?php if ($paymentError): ?>
          <div class="rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700 mb-6"><?= htmlspecialchars($paymentError) ?></div>
        <?php endif; ?>

        <div class="grid gap-8 lg:grid-cols-[1.3fr_0.9fr]">
          <div class="space-y-6">
            <div class="rounded-[28px] bg-slate-50 p-6">
              <p class="text-sm uppercase tracking-[0.24em] text-slate-500">Detalhes da inscrição</p>
              <div class="mt-6 space-y-4 text-sm text-slate-700">
                <div class="flex items-center justify-between gap-3">
                  <span class="font-semibold">Candidato</span>
                  <span><?= htmlspecialchars($user['name']) ?></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                  <span class="font-semibold">Curso</span>
                  <span><?= htmlspecialchars($inscription['course_name']) ?></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                  <span class="font-semibold">Valor da inscrição</span>
                  <span>AKZ <?= number_format((float) $coursePrice, 2, ',', '.') ?></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                  <span class="font-semibold">Pagamento atual</span>
                  <span><?= htmlspecialchars($inscription['payment_status']) ?></span>
                </div>
              </div>
            </div>

            <form method="post" action="pagamento.php" class="space-y-6">
              <input type="hidden" name="action" value="simulate_payment" />
              <input type="hidden" name="entity" value="<?= htmlspecialchars($entity) ?>" />
              <div class="space-y-3">
                <label class="block space-y-2">
                  <span class="text-sm font-semibold text-slate-700">Entidade de pagamento</span>
                  <input type="text" name="entity" readonly class="input-field bg-slate-100 cursor-not-allowed" value="<?= htmlspecialchars($entity) ?>" />
                </label>
                <p class="text-sm text-slate-500">A entidade é fixa e deve ser usada como <strong>00200</strong>.</p>
              </div>
              <div class="space-y-3">
                <label class="block space-y-2">
                  <span class="text-sm font-semibold text-slate-700">Referência de pagamento</span>
                  <input type="text" name="reference" class="input-field" placeholder="Seu bilhete de identidade" value="<?= htmlspecialchars($reference) ?>" />
                </label>
                <p class="text-sm text-slate-500">Use o número do bilhete como referência para registrar o pagamento.</p>
              </div>
              <button type="submit" class="rounded-3xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-emerald-500">Simular pagamento</button>
            </form>
          </div>

          <div class="rounded-[28px] bg-indigo-600 p-6 text-white shadow-soft">
            <p class="text-sm uppercase tracking-[0.24em] text-indigo-200">Fluxo de pagamento</p>
            <p class="mt-4 text-sm leading-7">1) Informe a entidade. 2) Confirme o valor. 3) Insira a referência fictícia. O sistema irá marcar sua inscrição como paga.</p>
            <p class="mt-4 text-sm text-indigo-100">O valor mostrado vem do cadastro de curso e deve ser usado para validação administrativa.</p>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
