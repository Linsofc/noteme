document.querySelectorAll('.copy').forEach(button => {
  button.addEventListener('click', async () => {
    const pre = button.parentElement.querySelector('pre');
    const text = pre ? pre.textContent : '';
    try {
      await navigator.clipboard.writeText(text);
    } catch {
      const area = document.createElement('textarea');
      area.value = text;
      area.style.position = 'fixed';
      area.style.opacity = '0';
      document.body.append(area);
      area.select();
      document.execCommand('copy');
      area.remove();
    }
    button.textContent = 'Tersalin';
    setTimeout(() => {
      button.textContent = 'Salin';
    }, 1300);
  });
});

const filterInput = document.querySelector('#filter');
const emptyNotice = document.querySelector('#filter-empty');
if (filterInput) {
  filterInput.addEventListener('input', () => {
    const query = filterInput.value.trim().toLowerCase();
    let visibleCount = 0;
    document.querySelectorAll('[data-searchable]').forEach(section => {
      const haystack = (section.dataset.search || '') + ' ' + section.textContent.toLowerCase();
      const matched = !query || haystack.includes(query);
      section.hidden = !matched;
      if (matched) visibleCount++;
    });
    if (emptyNotice) {
      emptyNotice.hidden = visibleCount > 0;
    }
  });
}
