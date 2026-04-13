document.addEventListener('DOMContentLoaded', () => {
  if (!Auth.requireRole('admin')) return;
  Auth.setUserName('#user-name');

  const logoutButton = document.getElementById('logout-button');
  const courseForm = document.getElementById('course-creation-form');
  const courseNameInput = document.getElementById('course-name');
  const courseCodeInput = document.getElementById('course-code');
  const courseList = document.getElementById('course-list');
  const examForm = document.getElementById('exam-schedule-form');
  const examCourseSelect = document.getElementById('exam-course');
  const examDateInput = document.getElementById('exam-date');
  const examTimeInput = document.getElementById('exam-time');
  const examScheduleList = document.getElementById('exam-schedule-list');
  const reportButtons = document.querySelectorAll('.report-button');
  const reportOutput = document.getElementById('report-output');
  const filterButtons = document.querySelectorAll('.pill-filter');
  const rows = document.querySelectorAll('.candidate-row');
  const actionButtons = document.querySelectorAll('.action-button');
  const modal = document.getElementById('modal');
  const modalBackdrop = document.querySelector('.modal-backdrop');
  const modalPanel = document.querySelector('.modal-panel');
  const candidateName = document.getElementById('candidate-name');
  const closeModal = document.getElementById('close-modal');
  const approveButton = document.getElementById('approve');
  const requestInfoButton = document.getElementById('request-info');
  const refreshMetrics = document.getElementById('refresh-metrics');

  const courses = [
    { id: 'ENG01', name: 'Engenharia de Software', schedule: '08/05/2025', time: '14:00' },
    { id: 'DES02', name: 'Design de Interação', schedule: '10/05/2025', time: '10:00' },
    { id: 'ADM01', name: 'Administração', schedule: '', time: '' },
  ];

  const candidates = [
    { name: 'Lucas Silva', course: 'Design Digital', status: 'Inscrito', report: 'registered' },
    { name: 'Mariana Costa', course: 'Engenharia', status: 'Aprovado para exame', report: 'exam-approved' },
    { name: 'Gabriel Nunes', course: 'Administração', status: 'Apurado para universidade', report: 'selected' },
  ];

  if (logoutButton) {
    logoutButton.addEventListener('click', () => Auth.logout('login.html'));
  }

  function renderCourseOptions() {
    if (!examCourseSelect) return;
    examCourseSelect.innerHTML = courses
      .map((course) => `<option value="${course.id}">${course.name} (${course.id})</option>`)
      .join('');
  }

  function renderCourses() {
    if (!courseList) return;
    courseList.innerHTML = courses
      .map(
        (course) => `
        <div class="rounded-3xl bg-slate-50 p-4">
          <div class="flex items-center justify-between gap-3">
            <div>
              <p class="text-sm font-semibold text-slate-900">${course.name}</p>
              <p class="mt-1 text-xs text-slate-500">Código: ${course.id}</p>
            </div>
            <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">Curso</span>
          </div>
          <p class="mt-4 text-sm text-slate-600">${course.schedule ? `Exame em ${course.schedule} às ${course.time}` : 'Nenhum exame agendado ainda.'}</p>
        </div>
      `
      )
      .join('');
  }

  function renderExamSchedule() {
    if (!examScheduleList) return;
    examScheduleList.innerHTML = courses
      .map((course) => `
        <div class="rounded-3xl bg-slate-50 p-4">
          <p class="text-sm font-semibold text-slate-900">${course.name}</p>
          <p class="mt-2 text-sm text-slate-600">${course.schedule ? `Prova marcada para ${course.schedule} às ${course.time}` : 'Nenhuma prova agendada'}</p>
        </div>
      `)
      .join('');
  }

  function renderReport(type) {
    if (!reportOutput) return;
    const selectedCandidates = candidates.filter((candidate) => candidate.report === type);
    if (!selectedCandidates.length) {
      reportOutput.innerHTML = '<p class="text-sm text-slate-500">Nenhum registro encontrado para este relatório.</p>';
      return;
    }

    reportOutput.innerHTML = `
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm text-slate-700">
          <thead class="bg-slate-100 text-left text-xs uppercase tracking-[0.2em] text-slate-500">
            <tr>
              <th class="px-4 py-3">Candidato</th>
              <th class="px-4 py-3">Curso</th>
              <th class="px-4 py-3">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 bg-white">
            ${selectedCandidates
              .map(
                (item) => `
                  <tr>
                    <td class="px-4 py-4 font-medium text-slate-900">${item.name}</td>
                    <td class="px-4 py-4">${item.course}</td>
                    <td class="px-4 py-4">${item.status}</td>
                  </tr>
                `
              )
              .join('')}
          </tbody>
        </table>
      </div>
    `;
  }

  function setActiveReport(button) {
    reportButtons.forEach((btn) => {
      const active = btn === button;
      btn.classList.toggle('bg-indigo-600', active);
      btn.classList.toggle('text-white', active);
      btn.classList.toggle('bg-slate-100', !active);
      btn.classList.toggle('text-slate-700', !active);
    });
  }

  courseForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    const name = courseNameInput?.value.trim();
    const code = courseCodeInput?.value.trim();
    if (!name || !code) {
      UI.showToast('Preencha nome e código do curso.', false);
      return;
    }
    courses.push({ id: code.toUpperCase(), name, schedule: '', time: '' });
    courseNameInput.value = '';
    courseCodeInput.value = '';
    renderCourseOptions();
    renderCourses();
    renderExamSchedule();
    UI.showToast('Curso criado com sucesso.');
  });

  examForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    const code = examCourseSelect?.value;
    const date = examDateInput?.value;
    const time = examTimeInput?.value;
    if (!code || !date || !time) {
      UI.showToast('Selecione curso, data e horário.', false);
      return;
    }
    const course = courses.find((item) => item.id === code);
    if (!course) {
      UI.showToast('Curso não encontrado.', false);
      return;
    }
    course.schedule = new Date(date).toLocaleDateString('pt-BR');
    course.time = time;
    renderCourses();
    renderExamSchedule();
    UI.showToast('Exame agendado com sucesso.');
  });

  reportButtons.forEach((button) => {
    button.addEventListener('click', () => {
      setActiveReport(button);
      renderReport(button.dataset.report);
    });
  });

  filterButtons.forEach((button) => {
    button.addEventListener('click', () => {
      filterButtons.forEach((btn) => btn.classList.toggle('active', btn === button));
      rows.forEach((row) => {
        row.classList.toggle('hidden', button.dataset.filter !== 'all' && row.dataset.status !== button.dataset.filter);
      });
    });
  });

  actionButtons.forEach((button) => {
    button.addEventListener('click', () => {
      openModal(button.dataset.name);
    });
  });

  function openModal(name) {
    if (!candidateName || !modal || !modalBackdrop || !modalPanel) return;
    candidateName.textContent = name;
    modal.classList.remove('hidden');
    modal.setAttribute('aria-hidden', 'false');
    requestAnimationFrame(() => {
      modalBackdrop.classList.add('opacity-70');
      modalPanel.classList.add('modal-open');
    });
  }

  function close() {
    if (!modal || !modalBackdrop || !modalPanel) return;
    modalBackdrop.classList.remove('opacity-70');
    modalPanel.classList.remove('modal-open');
    setTimeout(() => {
      modal.classList.add('hidden');
      modal.setAttribute('aria-hidden', 'true');
    }, 220);
  }

  closeModal?.addEventListener('click', close);
  modal?.addEventListener('click', (event) => {
    if (event.target === modal) close();
  });

  approveButton?.addEventListener('click', () => {
    close();
    UI.showToast('Candidatura aprovada com sucesso.');
  });

  requestInfoButton?.addEventListener('click', () => {
    close();
    UI.showToast('Solicitação de complemento enviada.');
  });

  refreshMetrics?.addEventListener('click', () => {
    UI.showToast('Indicadores atualizados.');
  });

  renderCourseOptions();
  renderCourses();
  renderExamSchedule();
  if (reportButtons.length) {
    setActiveReport(reportButtons[0]);
    renderReport('registered');
  }
});
