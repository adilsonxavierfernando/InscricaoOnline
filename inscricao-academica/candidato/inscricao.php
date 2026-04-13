<?php
require_once __DIR__ . '/../functions.php';
require_role('candidate', 'login.php');
$user = get_user();

$inscription = get_candidate_inscription($pdo, $user['id']);
$courses = fetch_courses($pdo);
$provinces = $pdo->query('SELECT id, nome FROM provincias ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);
$flash = $_SESSION['flash'] ?? '';
if (!empty($_SESSION['flash'])) {
    unset($_SESSION['flash']);
}

function validate_bilhete(string $value): bool
{
    return (bool) preg_match('/^[A-Za-z0-9\s-]{4,30}$/u', $value);
}

function validate_nif(string $value): bool
{
    return (bool) preg_match('/^(?:\d{9}|[A-Za-z0-9\s-]{4,30})$/u', $value);
}

function validate_phone(string $value): bool
{
    return (bool) preg_match('/^[0-9+\s-]{8,25}$/', $value);
}

function validate_birthdate(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value && $date <= new DateTime('today');
}

function validate_motivation(string $value): bool
{
    return mb_strlen(trim($value)) >= 20;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_inscricao') {
    if ($inscription && ($inscription['payment_status'] ?? '') === 'Pago') {
        set_flash('Sua inscrição já foi paga e não pode ser alterada.');
        redirect('dashboard.php');
    }

    $bilhete = trim($_POST['bilhete'] ?? '');
    $nif = trim($_POST['nif'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $birthdate = trim($_POST['birthdate'] ?? '');
    $fatherName = trim($_POST['fatherName'] ?? '');
    $motherName = trim($_POST['motherName'] ?? '');
    $provinceId = (int) ($_POST['province_id'] ?? 0);
    $courseId = (int) ($_POST['course'] ?? 0);
    $motivation = trim($_POST['motivation'] ?? '');
    $terms = isset($_POST['terms']);

    $errors = [];

    if (!$bilhete || !validate_bilhete($bilhete)) {
        $errors[] = 'Informe um número de bilhete válido (4 a 30 caracteres).';
    }
    if (!$nif || !validate_nif($nif)) {
        $errors[] = 'Informe um NIF ou número de bilhete válido.';
    }
    if (!$phone || !validate_phone($phone)) {
        $errors[] = 'Informe um telefone válido.';
    }
    if (!$birthdate || !validate_birthdate($birthdate)) {
        $errors[] = 'Informe uma data de nascimento válida.';
    }
    if (!$fatherName) {
        $errors[] = 'Informe o nome do pai.';
    }
    if (!$motherName) {
        $errors[] = 'Informe o nome da mãe.';
    }
    if (!$provinceId) {
        $errors[] = 'Informe a província de nascimento.';
    }
    $validProvinceIds = array_column($provinces, 'id');
    if (!in_array($provinceId, $validProvinceIds, true)) {
        $errors[] = 'Escolha uma província válida.';
    }
    $validCourseIds = array_column($courses, 'id');
    if (!$courseId || !in_array($courseId, $validCourseIds, true)) {
        $errors[] = 'Escolha um curso válido.';
    }
    if (!$motivation || !validate_motivation($motivation)) {
        $errors[] = 'Descreva sua motivação em pelo menos 20 caracteres.';
    }
    if (!$terms) {
        $errors[] = 'Aceite os termos para prosseguir.';
    }

    $uploadFields = [
        'bilhete' => ['field' => 'bilhete-file', 'label' => 'Bilhete de Identidade', 'allowed' => ['pdf']],
        'foto' => ['field' => 'foto-file', 'label' => 'Foto 4x4 recente', 'allowed' => ['jpg', 'jpeg', 'png']],
        'atestado' => ['field' => 'atestado-file', 'label' => 'Atestado Médico', 'allowed' => ['pdf']],
        'certificado' => ['field' => 'certificado-file', 'label' => 'Certificado do Ensino Médio', 'allowed' => ['pdf']],
    ];
    $filePaths = [];

    foreach ($uploadFields as $key => $info) {
        if (!empty($_FILES[$info['field']]['name'])) {
            $savedPath = save_uploaded_file($_FILES[$info['field']], 'inscricoes/' . $user['id'], $info['allowed']);
            if (!$savedPath) {
                $errors[] = "Envie o {$info['label']} em PDF, JPG ou PNG com até 4 MB.";
            } else {
                if ($inscription && !empty($inscription["{$key}_doc"])) {
                    delete_uploaded_file($inscription["{$key}_doc"]);
                }
                $filePaths["{$key}_doc"] = $savedPath;
            }
        } elseif (!$inscription) {
            $errors[] = "Envie o {$info['label']}.";
        }
    }

    if ($errors) {
        $flash = implode(' ', $errors);
    } else {
        $bilheteDoc = $filePaths['bilhete_doc'] ?? $inscription['bilhete_doc'] ?? null;
        $fotoDoc = $filePaths['foto_doc'] ?? $inscription['foto_doc'] ?? null;
        $atestadoDoc = $filePaths['atestado_doc'] ?? $inscription['atestado_doc'] ?? null;
        $certificadoDoc = $filePaths['certificado_doc'] ?? $inscription['certificado_doc'] ?? null;

        if ($inscription) {
            $stmt = $pdo->prepare('UPDATE inscricoes SET bilhete = ?, nif = ?, telefone = ?, data_nascimento = ?, nome_pai = ?, nome_mae = ?, provincia_id = ?, curso_id = ?, motivacao = ?, bilhete_doc = ?, foto_doc = ?, atestado_doc = ?, certificado_doc = ?, atualizado_em = NOW() WHERE id = ?');
            $stmt->execute([$bilhete, $nif, $phone, $birthdate, $fatherName, $motherName, $provinceId, $courseId, $motivation, $bilheteDoc, $fotoDoc, $atestadoDoc, $certificadoDoc, $inscription['id']]);
            set_flash('Inscrição atualizada com sucesso.');
        } else {
            $statusPagamentoId = get_lookup_id($pdo, 'status_pagamento', 'Pendente');
            $statusInscricaoId = get_lookup_id($pdo, 'status_inscricao', 'Em análise');
            $resultadoExameId = get_lookup_id($pdo, 'resultado_exame', 'Pendente');

            if (!$statusPagamentoId || !$statusInscricaoId || !$resultadoExameId) {
                set_flash('Erro interno: configuração de status inválida. Contate o suporte.');
                redirect('inscricao.php');
            }

            $stmt = $pdo->prepare('INSERT INTO inscricoes (usuario_id, bilhete, nif, telefone, data_nascimento, nome_pai, nome_mae, provincia_id, curso_id, motivacao, status_pagamento_id, status_inscricao_id, resultado_exame_id, bilhete_doc, foto_doc, atestado_doc, certificado_doc) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$user['id'], $bilhete, $nif, $phone, $birthdate, $fatherName, $motherName, $provinceId, $courseId, $motivation, $statusPagamentoId, $statusInscricaoId, $resultadoExameId, $bilheteDoc, $fotoDoc, $atestadoDoc, $certificadoDoc]);
            set_flash('Inscrição enviada com sucesso. Aguarde a confirmação administrativa e o envio de dados para pagamento.');
        }

        redirect('dashboard.php');
    }
}

function old_value($key, $default = '') {
    return htmlspecialchars($_POST[$key] ?? $_GET[$key] ?? $default);
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Inscrição do Candidato | Universidade Welwitshia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css" />
  </head>
  <body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
      <header class="mb-8 rounded-[36px] bg-gradient-to-br from-slate-950 via-indigo-900 to-violet-700 p-6 text-white shadow-soft">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.32em] text-slate-300">Universidade Welwitshia</p>
            <h1 class="mt-3 text-3xl font-semibold">Formulário de Inscrição Acadêmica</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-200">Complete o processo de candidatura com documentos oficiais e obtenha o comprovante de inscrição.</p>
          </div>
          <div class="flex flex-wrap gap-3">
            <a href="dashboard.php" class="rounded-3xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/20">Voltar ao dashboard</a>
            <a href="../logout.php?redirect=candidato/login.php" class="rounded-3xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/20">Sair</a>
          </div>
        </div>
      </header>

      <?php if ($flash): ?>
        <div class="rounded-[20px] bg-rose-50 border border-rose-100 p-4 text-sm text-rose-700 shadow-soft mb-6"><?= htmlspecialchars($flash) ?></div>
      <?php endif; ?>

      <form id="inscricao-form" method="post" action="inscricao.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="submit_inscricao" />
        <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>" />
        <input type="hidden" name="fullName" value="<?= htmlspecialchars($user['name']) ?>" />
        <main class="space-y-8">
          <div class="overflow-hidden rounded-[32px] bg-white p-6 shadow-soft">
            <div class="step-progress">
              <div class="grid gap-4 sm:grid-cols-4 relative z-10">
                <div class="step-pill active">Dados Pessoais</div>
                <div class="step-pill">Documentos</div>
                <div class="step-pill">Curso</div>
                <div class="step-pill">Confirmação</div>
              </div>
            </div>

            <section class="mt-10 space-y-8">
              <div class="step-section rounded-[28px] bg-slate-50 p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900 mb-6">Dados Pessoais</h3>
                <div class="grid gap-6 lg:grid-cols-2">
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">Número do bilhete</span>
                    <input id="bilhete-field" name="bilhete" type="text" class="input-field" value="<?= old_value('bilhete', $inscription['bilhete'] ?? '') ?>" placeholder="Ex: 004517028MO049" />
                  </label>
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">Nome do candidato</span>
                    <input id="candidate-name-display" type="text" class="input-field bg-slate-100 cursor-not-allowed" value="<?= htmlspecialchars($user['name']) ?>" readonly />
                  </label>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">NIF</span>
                    <input id="nif-field" type="text" name="nif" class="input-field" value="<?= old_value('nif', $inscription['nif'] ?? '') ?>" placeholder="Ex: 123456789 ou 004517028MO049" />
                  </label>
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">Telefone</span>
                    <input type="tel" name="phone" class="input-field" value="<?= old_value('phone', $inscription['telefone'] ?? '') ?>" placeholder="+244 923 123 456" />
                  </label>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">Data de nascimento</span>
                    <input type="date" name="birthdate" class="input-field" value="<?= old_value('birthdate', $inscription['data_nascimento'] ?? '') ?>" />
                  </label>
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">Província de nascimento</span>
                    <select name="province_id" class="input-field">
                      <option value="">Selecione a província</option>
                      <?php foreach ($provinces as $prov): ?>
                        <option value="<?= htmlspecialchars($prov['id']) ?>" <?= (old_value('province_id', $inscription['provincia_id'] ?? '') == $prov['id']) ? 'selected' : '' ?>><?= htmlspecialchars($prov['nome']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">Nome do pai</span>
                    <input id="father-name-field" type="text" name="fatherName" class="input-field" value="<?= old_value('fatherName', $inscription['nome_pai'] ?? '') ?>" placeholder="Ex: Manuel Silva" />
                  </label>
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">Nome da mãe</span>
                    <input id="mother-name-field" type="text" name="motherName" class="input-field" value="<?= old_value('motherName', $inscription['nome_mae'] ?? '') ?>" placeholder="Ex: Maria Silva" />
                  </label>
                  <div class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">E-mail cadastrado</span>
                    <input type="text" class="input-field bg-slate-100 cursor-not-allowed" value="<?= htmlspecialchars($user['email']) ?>" readonly />
                  </div>
                </div>
              </div>

              <div class="step-section hidden rounded-[28px] bg-white p-6 shadow-soft form-panel">
                <h3 class="text-lg font-semibold text-slate-900 mb-6">Documentos</h3>
                <div class="grid gap-6 lg:grid-cols-[1.1fr_1fr]">
                  <div class="rounded-[28px] bg-violet-50 p-6 text-slate-700 border border-violet-200">
                    <p class="text-sm uppercase tracking-[0.24em] text-violet-700">Anexos essenciais</p>
                    <h4 class="mt-3 text-xl font-semibold text-slate-950">Envie um documento por vez</h4>
                    <p class="mt-4 text-sm leading-7">Para reduzir erros, cada etapa libera o próximo documento somente depois que o anterior for carregado.</p>
                    <div class="mt-6 space-y-4 rounded-[24px] bg-white p-5">
                      <p class="text-sm font-semibold text-slate-900">Dicas rápidas</p>
                      <ul class="list-disc space-y-2 pl-5 text-sm text-slate-600">
                        <li>Bilhete, atestado e certificado devem ser PDF.</li>
                        <li>Foto 4x4 deve ser JPG ou PNG.</li>
                        <li>Garanta que o documento esteja legível.</li>
                        <li>Você pode substituir um arquivo já enviado antes de submeter.</li>
                      </ul>
                    </div>
                  </div>

                  <div class="space-y-4">
                    <div class="rounded-[24px] border border-slate-200 bg-slate-50 p-5">
                      <div class="flex items-center justify-between gap-4">
                        <div>
                          <p class="text-sm font-semibold text-slate-700">Progresso dos uploads</p>
                          <p id="document-step-counter" class="mt-1 text-sm text-slate-500">0 de 4 documentos enviados</p>
                        </div>
                        <span id="document-progress-label" class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">Comece pelo BI</span>
                      </div>
                      <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-200">
                        <div id="document-progress-bar" class="h-full rounded-full bg-indigo-600 w-0 transition-all duration-300"></div>
                      </div>
                    </div>

                    <div class="document-upload-card rounded-[28px] border border-indigo-500 bg-indigo-50 p-6" data-index="1">
                      <div class="flex items-center justify-between gap-4">
                        <div>
                          <p class="text-lg font-semibold text-slate-900">Bilhete de Identidade</p>
                          <p class="text-sm text-slate-500">PDF obrigatório. Máximo 4 MB.</p>
                        </div>
                        <span class="rounded-full border border-indigo-200 bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">1</span>
                      </div>
                      <div class="mt-6 space-y-3">
                        <input type="file" name="bilhete-file" accept=".pdf" data-max-size="4194304" data-doc-key="bilhete" class="document-upload-input" />
                        <?php if (!empty($inscription['bilhete_doc'])): ?>
                          <p class="text-xs text-slate-500 current-file">Arquivo atual: <a href="../<?= htmlspecialchars($inscription['bilhete_doc']) ?>" target="_blank" class="text-indigo-600 hover:underline"><?= htmlspecialchars(basename($inscription['bilhete_doc'])) ?></a></p>
                        <?php endif; ?>
                      </div>
                    </div>

                    <div class="document-upload-card hidden rounded-[28px] border border-slate-200 bg-white p-6" data-index="2">
                      <div class="flex items-center justify-between gap-4">
                        <div>
                          <p class="text-lg font-semibold text-slate-900">Foto 4x4 recente</p>
                          <p class="text-sm text-slate-500">Imagem JPG ou PNG. Máximo 4 MB.</p>
                        </div>
                        <span class="rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">2</span>
                      </div>
                      <div class="mt-6 space-y-3">
                        <input type="file" name="foto-file" accept=".jpg,.jpeg,.png" data-max-size="4194304" data-doc-key="foto" class="document-upload-input" />
                        <?php if (!empty($inscription['foto_doc'])): ?>
                          <p class="text-xs text-slate-500 current-file">Arquivo atual: <a href="../<?= htmlspecialchars($inscription['foto_doc']) ?>" target="_blank" class="text-indigo-600 hover:underline"><?= htmlspecialchars(basename($inscription['foto_doc'])) ?></a></p>
                        <?php endif; ?>
                      </div>
                    </div>

                    <div class="document-upload-card hidden rounded-[28px] border border-slate-200 bg-white p-6" data-index="3">
                      <div class="flex items-center justify-between gap-4">
                        <div>
                          <p class="text-lg font-semibold text-slate-900">Atestado Médico</p>
                          <p class="text-sm text-slate-500">PDF obrigatório. Máximo 4 MB.</p>
                        </div>
                        <span class="rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">3</span>
                      </div>
                      <div class="mt-6 space-y-3">
                        <input type="file" name="atestado-file" accept=".pdf" data-max-size="4194304" data-doc-key="atestado" class="document-upload-input" />
                        <?php if (!empty($inscription['atestado_doc'])): ?>
                          <p class="text-xs text-slate-500 current-file">Arquivo atual: <a href="../<?= htmlspecialchars($inscription['atestado_doc']) ?>" target="_blank" class="text-indigo-600 hover:underline"><?= htmlspecialchars(basename($inscription['atestado_doc'])) ?></a></p>
                        <?php endif; ?>
                      </div>
                    </div>

                    <div class="document-upload-card hidden rounded-[28px] border border-slate-200 bg-white p-6" data-index="4">
                      <div class="flex items-center justify-between gap-4">
                        <div>
                          <p class="text-lg font-semibold text-slate-900">Certificado do Ensino Médio</p>
                          <p class="text-sm text-slate-500">PDF obrigatório. Máximo 4 MB.</p>
                        </div>
                        <span class="rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">4</span>
                      </div>
                      <div class="mt-6 space-y-3">
                        <input type="file" name="certificado-file" accept=".pdf" data-max-size="4194304" data-doc-key="certificado" class="document-upload-input" />
                        <?php if (!empty($inscription['certificado_doc'])): ?>
                          <p class="text-xs text-slate-500 current-file">Arquivo atual: <a href="../<?= htmlspecialchars($inscription['certificado_doc']) ?>" target="_blank" class="text-indigo-600 hover:underline"><?= htmlspecialchars(basename($inscription['certificado_doc'])) ?></a></p>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="step-section hidden rounded-[28px] bg-slate-50 p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900 mb-6">Seleção de Curso</h3>
                <div class="space-y-6">
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">Curso desejado</span>
                    <select name="course" class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition">
                      <option value="">Selecione um curso</option>
                      <?php foreach ($courses as $courseOption): ?>
                        <option value="<?= htmlspecialchars($courseOption['id']) ?>" <?= (old_value('course', $inscription['course_id'] ?? '') == $courseOption['id']) ? 'selected' : '' ?>><?= htmlspecialchars($courseOption['name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <label class="space-y-2">
                    <span class="text-sm font-semibold text-slate-700">Motivação para o curso</span>
                    <textarea name="motivation" rows="4" class="w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition" placeholder="Descreva brevemente por que escolheu este curso..."><?= old_value('motivation', $inscription['motivation'] ?? '') ?></textarea>
                  </label>
                </div>
              </div>

              <div class="step-section hidden rounded-[28px] bg-white p-6 shadow-soft">
                <h3 class="text-lg font-semibold text-slate-900 mb-6">Confirmação</h3>
                <div class="space-y-6">
                  <div class="rounded-[28px] bg-slate-50 p-5">
                    <p class="text-sm font-semibold text-slate-700 mb-4">Resumo da inscrição</p>
                    <div id="summary-content" class="text-sm text-slate-600 space-y-2"></div>
                  </div>
                  <div class="flex items-center gap-3">
                    <input type="checkbox" id="terms" name="terms" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                    <label for="terms" class="text-sm text-slate-700">Aceito os termos e condições da Universidade Welwitshia</label>
                  </div>
                </div>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-3 rounded-[32px] bg-slate-50 p-6 shadow-sm">
                <span class="text-sm text-slate-500">Clique em avançar para seguir para a próxima etapa.</span>
                <div class="flex flex-wrap gap-3">
                  <button id="preview-proof" type="button" class="hidden preview-button rounded-2xl px-5 py-3 text-sm font-semibold transition hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">Pré-visualizar comprovante</button>
                  <button id="step-back" type="button" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-500/20">Anterior</button>
                  <button id="step-next" type="button" class="rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">Avançar</button>

                </div>
              </div>
            </section>
          </div>
        </main>
      </form>
    </div>

    <script src="../assets/js/ui.js"></script>
    <script src="../assets/js/candidate.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const maxBytes = 4 * 1024 * 1024;
        const form = document.getElementById('inscricao-form');
        if (!form) return;

        const fileInputs = document.querySelectorAll('input[type="file"][data-max-size]');
        fileInputs.forEach(input => {
          const status = document.createElement('p');
          status.className = 'text-xs text-slate-500 mt-2';
          status.textContent = 'Nenhum arquivo selecionado.';
          const wrapper = input.closest('label') || input.parentElement || input;
          wrapper.appendChild(status);
          input.addEventListener('change', () => {
            const file = input.files[0];
            status.textContent = file ? `${file.name} (${Math.round(file.size / 1024)} KB)` : 'Nenhum arquivo selecionado.';
          });
        });

        form.addEventListener('submit', function (event) {
          let invalid = false;
          fileInputs.forEach(input => {
            const file = input.files[0];
            if (file && file.size > maxBytes) {
              invalid = true;
              alert('Cada arquivo deve ter no máximo 4 MB. Remova ou escolha outro arquivo para ' + input.name + '.');
            }
          });
          if (invalid) {
            event.preventDefault();
          }
        });
      });
    </script>
  </body>
</html>
