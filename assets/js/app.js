// Small helpers: scroll chat to the bottom, confirm dangerous actions, preview a chosen photo.
document.querySelectorAll('.chat').forEach(c => c.scrollTop = c.scrollHeight);
document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', ev => { if (!confirm(f.dataset.confirm)) ev.preventDefault(); }));
const photo = document.getElementById('photo');
if (photo) photo.addEventListener('change', () => {
  const p = document.getElementById('preview'); if (!p || !photo.files[0]) return;
  p.src = URL.createObjectURL(photo.files[0]); p.style.display = 'block';
});