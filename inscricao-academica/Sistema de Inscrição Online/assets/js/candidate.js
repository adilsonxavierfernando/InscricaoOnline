const initializeCandidateForm = () => {
  window.UI = window.UI || { showToast: () => {} };
  const stepPills = document.querySelectorAll('.step-pill');
  const stepNext = document.getElementById('step-next');

  const stepBack = document.getElementById('step-back');
  const bilheteField = document.getElementById('bilhete-field');
  const verifyButton = document.getElementById('verify-bilhete');
  const bilheteStatus = document.getElementById('bilhete-status');
  const bilheteStatusText = document.getElementById('bilhete-status-text');
  const previewProofButton = document.getElementById('preview-proof');
  const proofButton = document.getElementById('download-proof');
  const statusCard = document.getElementById('application-status-card');
  const statusLabel = document.getElementById('application-status-label');
  const statusTag = document.getElementById('application-status-tag');
  const stepSections = document.querySelectorAll('#inscricao-form .step-section');
  const summaryContent = document.getElementById('summary-content');
  const paymentStatusCard = document.getElementById('payment-status-card');
  const paymentStatusLabel = document.getElementById('payment-status-label');
  const paymentStatusTag = document.getElementById('payment-status-tag');
  const parentNameField = document.getElementById('parent-name-field');
  const documentUploadCards = document.querySelectorAll('.document-upload-card');
  const documentUploadInputs = document.querySelectorAll('.document-upload-input');
  const documentStepCounter = document.getElementById('document-step-counter');
  const documentProgressBar = document.getElementById('document-progress-bar');
  const documentProgressLabel = document.getElementById('document-progress-label');
  const applicationStatus = document.body.dataset.applicationStatus || 'em análise';
  let paymentStatus = localStorage.getItem('paymentStatus') || document.body.dataset.paymentStatus || 'Pendente';
  const bilhetePattern = /^[0-9]{9}[A-Z]{2}[0-9]{3}$/;
  const sampleRegistry = {
    '004517028MO049': {
      fullName: 'Luiza Pereira',
      email: 'luiza.pereira@welwitshia.edu.br',
      phone: '+244 923 123 456',
      birthdate: '2003-08-17',
      course: 'Engenharia de Software',
    },
    '004517028LU128': {
      fullName: 'Rafael Castro',
      email: 'rafael.castro@welwitshia.edu.br',
      phone: '+244 923 987 654',
      birthdate: '2002-02-26',
      course: 'Design de Interação',
    },
  };

  const getValue = (selector) => {
    const element = document.querySelector(selector);
    return element ? element.value : '';
  };

  const getSelectedText = (selector) => {
    const element = document.querySelector(selector);
    if (element && element.selectedOptions && element.selectedOptions.length) {
      return element.selectedOptions[0].text;
    }
    return '';
  };

  let currentStep = 0;
  const totalSteps = stepPills.length;

  function updateStepper() {
    stepPills.forEach((pill, index) => {
      pill.classList.toggle('active', index === currentStep);
      pill.classList.toggle('completed', index < currentStep);
    });
    stepSections.forEach((section, index) => {
      section.classList.toggle('hidden', index !== currentStep);
    });
    if (stepBack) stepBack.disabled = currentStep === 0;
    if (stepNext) stepNext.textContent = currentStep === totalSteps - 1 ? 'Finalizar inscrição' : 'Avançar';
    if (previewProofButton) previewProofButton.classList.toggle('hidden', currentStep !== totalSteps - 1);
  }

  function showStatus(message, success = true) {
    if (!bilheteStatus || !bilheteStatusText) return;
    bilheteStatusText.textContent = message;
    bilheteStatus.classList.remove('hidden');
    bilheteStatus.classList.toggle('bg-emerald-50', success);
    bilheteStatus.classList.toggle('text-emerald-700', success);
    bilheteStatus.classList.toggle('bg-amber-50', !success);
    bilheteStatus.classList.toggle('text-amber-700', !success);
  }

  function renderStatusCard() {
    if (!statusCard || !statusLabel || !statusTag) return;
    const approved = applicationStatus.toLowerCase().includes('aprov');
    statusLabel.textContent = approved ? 'Comprovante disponível' : 'Status da candidatura';
    statusTag.textContent = approved ? 'Aprovado' : applicationStatus;
    statusTag.classList.toggle('bg-emerald-100', approved);
    statusTag.classList.toggle('text-emerald-700', approved);
    statusTag.classList.toggle('bg-amber-100', !approved);
    statusTag.classList.toggle('text-amber-700', !approved);
    if (proofButton) {
      proofButton.classList.toggle('hidden', !approved);
    }
    statusCard.classList.toggle('hidden', paymentStatus !== 'Pago');
  }

  function renderPaymentStatusCard() {
    if (!paymentStatusCard || !paymentStatusLabel || !paymentStatusTag) return;
    const isPaid = paymentStatus === 'Pago';
    paymentStatusLabel.textContent = isPaid ? 'Pagamento recebido' : 'Pagamento em aberto';
    paymentStatusTag.textContent = isPaid ? 'Pago' : 'Pendente';
    paymentStatusTag.classList.toggle('bg-emerald-100', isPaid);
    paymentStatusTag.classList.toggle('text-emerald-700', isPaid);
    paymentStatusTag.classList.toggle('bg-amber-100', !isPaid);
    paymentStatusTag.classList.toggle('text-amber-700', !isPaid);
    paymentStatusCard.classList.toggle('border', true);
    paymentStatusCard.classList.toggle('border-emerald-100', isPaid);
    paymentStatusCard.classList.toggle('border-amber-100', !isPaid);
  }

  function getComprovanteMarkup() {
    const bilhete = getValue('[name="bilhete"]') || 'Não informado';
    const candidateName = getValue('[name="fullName"]') || getValue('#candidate-name-display') || 'Candidato Welwitshia';
    const email = getValue('[name="email"]') || 'Não informado';
    const phone = getValue('[name="phone"]') || 'Não informado';
    const nif = getValue('[name="nif"]') || 'Não informado';
    const parentName = getValue('[name="parentName"]') || 'Não informado';
    const province = getSelectedText('[name="province_id"]') || 'Não informado';
    const birthdate = getValue('[name="birthdate"]') || 'Não informado';
    const course = getSelectedText('[name="course"]') || 'Não selecionado';
    const motivation = getValue('[name="motivation"]') || 'Não informado';
    const entidade = String(Math.floor(10000 + Math.random() * 90000));
    const referencia = String(Math.floor(10000000 + Math.random() * 90000000));
    const valor = '50.000 AOA';
    const codigoInscricao = String(Math.floor(100000000 + Math.random() * 900000000));

    return `<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8" /><title>Comprovante de Inscrição</title><style>body{margin:0;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,Segoe UI,Helvetica,Arial,sans-serif;background:#f3f6fb;color:#0f172a}main{max-width:860px;margin:32px auto;padding:36px;background:#ffffff;border-radius:32px;box-shadow:0 30px 80px rgba(15,23,42,.12)}header{display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #e2e8f0;padding-bottom:24px;margin-bottom:28px}h1{font-size:1.85rem;margin:0;color:#111827}p.lead{margin:0;color:#475569}section{margin-top:28px}h2{font-size:1.05rem;margin-bottom:14px;color:#111827;letter-spacing:.02em;text-transform:uppercase}dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}dt{font-size:.75rem;color:#64748b;text-transform:uppercase;letter-spacing:.12em;margin-bottom:8px}dd{margin:0;font-size:.95rem;color:#0f172a;line-height:1.75}footer{margin-top:32px;padding-top:24px;border-top:1px solid #e2e8f0;color:#475569;font-size:.95rem;display:flex;justify-content:space-between;flex-wrap:wrap}strong{color:#111827}</style></head><body><main><header><div><p class="lead">Universidade Welwitshia</p><h1>Comprovante de Inscrição</h1></div><div style="text-align:right"><p style="margin:0;color:#64748b;font-size:.85rem">Emitido em</p><p style="margin:.3rem 0 0;font-size:1rem;font-weight:700">${new Date().toLocaleDateString('pt-BR')}</p></div></header><section><h2>Dados do Candidato</h2><dl><div><dt>Nome</dt><dd>${candidateName}</dd></div><div><dt>Bilhete de Identidade</dt><dd>${bilhete}</dd></div><div><dt>E-mail</dt><dd>${email}</dd></div><div><dt>Telefone</dt><dd>${phone}</dd></div><div><dt>NIF</dt><dd>${nif}</dd></div><div><dt>Nome do pai/mãe</dt><dd>${parentName}</dd></div><div><dt>Província de nascimento</dt><dd>${province}</dd></div><div><dt>Data de nascimento</dt><dd>${birthdate}</dd></div><div style="grid-column:span 2"><dt>Curso escolhido</dt><dd>${course}</dd></div><div style="grid-column:span 2"><dt>Motivação</dt><dd>${motivation}</dd></div></dl></section><section><h2>Dados de Pagamento</h2><dl><div><dt>Banco</dt><dd>Banco BAI</dd></div><div><dt>Entidade</dt><dd>${entidade}</dd></div><div><dt>Referência</dt><dd>${referencia}</dd></div><div><dt>Código de inscrição</dt><dd>${codigoInscricao}</dd></div><div style="grid-column:span 2"><dt>Valor a pagar</dt><dd>${valor}</dd></div></dl></section><footer><div><p><strong>Instruções:</strong> Utilize estes dados no seu banco angolano para efetuar o pagamento da inscrição.</p></div><div><p><strong>Importante:</strong> Após a operação bancária, o portal atualizará o estado de pagamento para liberar os procedimentos administrativos.</p></div></footer></main></body></html>`;
  }

  function updateSummary() {
    if (!summaryContent) return;
    const bilhete = getValue('[name="bilhete"]') || 'Não informado';
    const name = getValue('[name="fullName"]') || getValue('#candidate-name-display') || 'Não informado';
    const email = getValue('[name="email"]') || 'Não informado';
    const phone = getValue('[name="phone"]') || 'Não informado';
    const birthdate = getValue('[name="birthdate"]') || 'Não informado';
    const nif = getValue('[name="nif"]') || 'Não informado';
    const parentName = getValue('[name="parentName"]') || 'Não informado';
    const province = getSelectedText('[name="province_id"]') || 'Não informado';
    const course = getSelectedText('[name="course"]') || 'Não selecionado';
    const motivation = getValue('[name="motivation"]') || 'Não informado';

    summaryContent.innerHTML = `
      <p><strong>Bilhete:</strong> ${bilhete}</p>
      <p><strong>Nome:</strong> ${name}</p>
      <p><strong>E-mail:</strong> ${email}</p>
      <p><strong>Telefone:</strong> ${phone}</p>
      <p><strong>NIF:</strong> ${nif}</p>
      <p><strong>Nome do pai/mãe:</strong> ${parentName}</p>
      <p><strong>Província:</strong> ${province}</p>
      <p><strong>Data de nascimento:</strong> ${birthdate}</p>
      <p><strong>Curso:</strong> ${course}</p>
      <p><strong>Motivação:</strong> ${motivation}</p>
    `;
  }

  if (verifyButton) {
    verifyButton.addEventListener('click', () => {
      const code = bilheteField ? bilheteField.value.trim().toUpperCase() : '';
    if (!code) {
      showStatus('Informe o número do bilhete para verificar.', false);
      return;
    }

    if (!bilhetePattern.test(code)) {
      showStatus('Bilhete inválido. Use o padrão 004517028MO049 (9 números + 2 letras + 3 números).', false);
      return;
    }

    showStatus('Consultando dados do bilhete...', true);
    setTimeout(() => {
      const registry = sampleRegistry[code];
      if (!registry) {
        showStatus('Bilhete não encontrado, continue preenchendo manualmente.', false);
        return;
      }

      const phoneField = document.querySelector('[name="phone"]');
      if (phoneField) {
        phoneField.value = registry.phone;
      }
      const birthdateField = document.querySelector('[name="birthdate"]');
      if (birthdateField) {
        birthdateField.value = registry.birthdate;
      }
      const courseSelect = document.querySelector('[name="course"]');
      if (courseSelect) {
        const match = Array.from(courseSelect.options).find((option) => option.text === registry.course);
        if (match) {
          courseSelect.value = match.value;
        }
      }
      showStatus('Dados encontrados e preenchidos automaticamente.', true);
      UI.showToast('Dados do bilhete carregados com sucesso.');
    }, 900);
  });
  }

  if (previewProofButton) {
    previewProofButton.addEventListener('click', () => {
      const content = getComprovanteMarkup();
      const blob = new Blob([content], { type: 'text/html' });
      const url = URL.createObjectURL(blob);
      window.open(url, '_blank');
      setTimeout(() => URL.revokeObjectURL(url), 5000);
      UI.showToast('Pré-visualização do comprovante aberta em nova aba.');
    });
  }

  if (proofButton) {
    proofButton.addEventListener('click', () => {
      const content = getComprovanteMarkup();
      const blob = new Blob([content], { type: 'text/html' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'comprovante-inscricao.html';
      document.body.appendChild(link);
      link.click();
      link.remove();
      URL.revokeObjectURL(url);
      UI.showToast('Comprovante de inscrição gerado.');
    });
  }

  

  if (stepNext) {
    stepNext.addEventListener('click', () => {
    UI.showToast('Processando etapa, aguarde um momento...');
    if (currentStep < totalSteps - 1) {
      currentStep += 1;
      updateStepper();
      if (currentStep === totalSteps - 1) {
        updateSummary();
      }
      UI.showToast(`Etapa ${currentStep + 1} de ${totalSteps} ativada.`);
    } else {
      // Validar termos
      const termsElement = document.getElementById('terms');
      const termsChecked = termsElement ? termsElement.checked : false;
      if (!termsChecked) {
        UI.showToast('Aceite os termos e condições para prosseguir.', false);
        return;
      }
      const form = document.getElementById('inscricao-form');
      if (form) {
        form.submit();
      }
    }
  });
  }

  if (stepBack) {
    stepBack.addEventListener('click', () => {
      if (currentStep > 0) {
        currentStep -= 1;
        updateStepper();
        UI.showToast(`Retornando para etapa ${currentStep + 1}.`);
      }
    });
  }

  function updateDocumentProgress() {
    const total = documentUploadInputs.length;
    const filled = Array.from(documentUploadInputs).filter((input) => input.files.length > 0).length;
    if (documentStepCounter) {
      documentStepCounter.textContent = `${filled} de ${total} documentos enviados`;
    }
    if (documentProgressBar) {
      documentProgressBar.style.width = `${Math.round((filled / total) * 100)}%`;
    }
    if (documentProgressLabel) {
      if (filled === 0) {
        documentProgressLabel.textContent = 'Comece pelo BI';
      } else if (filled < total) {
        const nextCard = documentUploadCards[filled];
        const nextTitle = nextCard?.querySelector('p.text-lg')?.textContent || 'Próximo documento';
        documentProgressLabel.textContent = `Próximo: ${nextTitle}`;
      } else {
        documentProgressLabel.textContent = 'Todos os documentos foram carregados';
      }
    }
  }

  documentUploadInputs.forEach((input, index) => {
    input.addEventListener('change', () => {
      const card = documentUploadCards[index];
      if (input.files.length > 0) {
        card?.classList.remove('border-slate-200', 'bg-white');
        card?.classList.add('border-emerald-500', 'bg-emerald-50');
        const nextCard = documentUploadCards[index + 1];
        nextCard?.classList.remove('hidden');
      } else {
        card?.classList.remove('border-emerald-500', 'bg-emerald-50');
        card?.classList.add('border-slate-200', 'bg-white');
        const nextCard = documentUploadCards[index + 1];
        nextCard?.classList.add('hidden');
      }
      updateDocumentProgress();
    });
  });

  documentUploadCards.forEach((card, index) => {
    if (card.querySelector('.current-file')) {
      card.classList.remove('hidden');
      if (index > 0) {
        documentUploadCards[index - 1]?.classList.remove('hidden');
      }
    }
  });

  updateDocumentProgress();

  if (stepPills.length) {
    updateStepper();
  }
  renderStatusCard();
  renderPaymentStatusCard();

  // Verificar status de pagamento periodicamente
  setInterval(() => {
    const currentPaymentStatus = localStorage.getItem('paymentStatus') || 'Pendente';
    if (currentPaymentStatus !== paymentStatus) {
      paymentStatus = currentPaymentStatus;
      renderPaymentStatusCard();
      renderStatusCard();
    }
  }, 2000);
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeCandidateForm);
} else {
  initializeCandidateForm();
}

