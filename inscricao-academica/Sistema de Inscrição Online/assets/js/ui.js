const UI = (() => {
  const toastContainer = document.getElementById('toast-container');

  function showToast(message) {
    if (!toastContainer) return;
    const toast = document.createElement('div');
    toast.className = 'toast-card';
    toast.innerHTML = `<p class="text-sm font-semibold text-slate-900">${message}</p>`;
    toastContainer.appendChild(toast);
    toastContainer.classList.remove('hidden');
    requestAnimationFrame(() => toast.classList.add('toast-show'));

    setTimeout(() => {
      toast.classList.remove('toast-show');
      toast.classList.add('toast-hide');
      toast.addEventListener('transitionend', () => {
        toast.remove();
        if (!toastContainer.children.length) {
          toastContainer.classList.add('hidden');
        }
      });
    }, 2600);
  }

  return { showToast };
})();
