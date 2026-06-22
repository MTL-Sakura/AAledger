document.addEventListener('click', async (event) => {
  const copyButton = event.target.closest('[data-copy]');
  if (copyButton) {
    const value = copyButton.getAttribute('data-copy');
    try {
      await navigator.clipboard.writeText(value);
      const oldText = copyButton.textContent;
      copyButton.textContent = '已复制';
      setTimeout(() => {
        copyButton.textContent = oldText;
      }, 1400);
    } catch (error) {
      window.prompt('复制链接', value);
    }
  }
});

document.addEventListener('submit', (event) => {
  const form = event.target;
  const message = form.getAttribute('data-confirm');
  if (message && !window.confirm(message)) {
    event.preventDefault();
  }
});

