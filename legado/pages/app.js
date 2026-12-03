const sessionResponse = await fetch('/api/session', { cache: 'no-store' });
if (sessionResponse.status === 401) location.replace('/entrar');
if (!sessionResponse.ok) throw new Error('Não foi possível carregar a sessão.');
const account = await sessionResponse.json();
const STORAGE_KEY = `organizaestudos-tasks-v1:${account.id}`;
const $ = (selector) => document.querySelector(selector);
if (typeof account.name === 'string' && account.name.trim()) {
  const initials = account.name.trim().split(/\s+/).slice(0, 2).map((word) => word[0]).join('').toUpperCase();
  for (const avatar of document.querySelectorAll('.avatar, .top-avatar')) avatar.textContent = initials;
  $('.profile-info strong').textContent = account.name;
  $('.top-avatar').setAttribute('aria-label', account.name);
}
const picture = typeof account.picture === 'string' ? URL.parse(account.picture) : null;
if (picture?.protocol === 'https:' && picture.hostname.endsWith('.googleusercontent.com')) {
  for (const avatar of document.querySelectorAll('.avatar, .top-avatar')) {
    const photo = new Image();
    photo.className = 'profile-photo';
    photo.alt = '';
    photo.referrerPolicy = 'no-referrer';
    photo.addEventListener('load', () => avatar.replaceChildren(photo), { once: true });
    photo.src = picture.href;
  }
}
const taskList = $('#task-list');
const dialog = $('#task-dialog');
const confirmDialog = $('#confirm-dialog');
let tasks = loadTasks();
let filter = 'all';
let query = '';
let sortAscending = true;
let pendingDeleteId = null;
let toastTimer;
function loadTasks() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    const parsed = JSON.parse(saved ?? '[]');
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return [];
  }
}
function saveTasks() { localStorage.setItem(STORAGE_KEY, JSON.stringify(tasks)); }
function escapeHtml(value) { return String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]); }
function formatDate(value) {
  if (!value) return 'Sem prazo';
  const [year, month, day] = value.split('-').map(Number);
  return new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short' }).format(new Date(year, month - 1, day)).replace('.', '');
}
function dateToday() {
  const date = new Date();
  return new Date(date.getFullYear(), date.getMonth(), date.getDate()).toISOString().slice(0, 10);
}
function render() {
  const pending = tasks.filter((task) => !task.completed).length;
  const completed = tasks.length - pending;
  $('#all-count').textContent = tasks.length;
  $('#pending-count').textContent = pending;
  $('#total-stat').textContent = tasks.length;
  $('#pending-stat').textContent = pending;
  $('#complete-stat').textContent = completed;
  $('#tab-all-count').textContent = tasks.length;
  $('#tab-pending-count').textContent = pending;
  $('#section-count').textContent = tasks.length;
  const percent = tasks.length ? Math.round(completed / tasks.length * 100) : 0;
  $('#progress-percent').innerHTML = `${percent}<span>%</span>`;
  $('#progress-fill').style.width = `${percent}%`;
  $('#progress-message').textContent = percent === 100 && tasks.length ? 'Tudo em dia. Que conquista incrível!' : completed ? 'Continue assim, você está no caminho certo.' : 'Todo grande resultado começa com uma pequena tarefa.';
  const filtered = tasks.filter((task) => (filter === 'all' || (filter === 'pending' ? !task.completed : task.completed)) && `${task.title} ${task.subject}`.toLocaleLowerCase('pt-BR').includes(query.toLocaleLowerCase('pt-BR'))).sort((a, b) => sortAscending ? a.dueDate.localeCompare(b.dueDate) : b.dueDate.localeCompare(a.dueDate));
  document.querySelectorAll('.filter-tab').forEach((tab) => tab.classList.toggle('active', tab.dataset.filter === filter));
  taskList.innerHTML = filtered.length ? filtered.map((task) => {
    const overdue = !task.completed && task.dueDate < dateToday();
    return `<article class="task-card${task.completed ? ' is-complete' : ''}${overdue ? ' overdue' : ''}">
      <input class="task-check" type="checkbox" aria-label="${task.completed ? 'Marcar como pendente' : 'Marcar como concluída'}: ${escapeHtml(task.title)}" data-toggle="${escapeHtml(task.id)}" ${task.completed ? 'checked' : ''}>
      <div class="task-main"><div class="task-title">${escapeHtml(task.title)}</div><div class="task-meta"><span class="subject-tag">${escapeHtml(task.subject)}</span></div></div>
      <div class="task-deadline"><span class="deadline-icon">▦</span> ${formatDate(task.dueDate)}${overdue ? ' · atrasada' : ''}</div>
      <span class="status-badge ${task.completed ? 'badge-complete' : 'badge-pending'}">${task.completed ? 'Concluída' : 'Pendente'}</span>
      <div class="task-actions"><button class="task-action" data-edit="${escapeHtml(task.id)}" aria-label="Editar ${escapeHtml(task.title)}" title="Editar">✎</button><button class="task-action delete" data-delete="${escapeHtml(task.id)}" aria-label="Excluir ${escapeHtml(task.title)}" title="Excluir">⌫</button></div>
    </article>`;
  }).join('') : `<div class="empty-state"><div class="empty-icon">${query ? '⌕' : '✳'}</div><strong>${query ? 'Nenhuma tarefa encontrada' : filter === 'completed' ? 'Ainda sem tarefas concluídas' : filter === 'pending' ? 'Tudo em dia por aqui!' : 'Seu planejamento começa aqui'}</strong><p>${query ? 'Tente outro termo de busca.' : 'Adicione uma tarefa e acompanhe seu progresso.'}</p></div>`;
}
function showToast(message) {
  const toast = $('#toast'); toast.textContent = message; toast.classList.add('show');
  clearTimeout(toastTimer); toastTimer = setTimeout(() => toast.classList.remove('show'), 2300);
}
function openNewTask() {
  $('#task-form').reset(); $('#task-id').value = ''; $('#dialog-title').textContent = 'Nova tarefa';
  $('#task-date').value = dateToday(); dialog.showModal(); setTimeout(() => $('#task-title').focus(), 30);
}
function openEditTask(id) {
  const task = tasks.find((item) => item.id === id); if (!task) return;
  $('#task-id').value = task.id; $('#task-title').value = task.title; $('#task-subject').value = task.subject; $('#task-date').value = task.dueDate;
  $('#dialog-title').textContent = 'Editar tarefa'; dialog.showModal(); setTimeout(() => $('#task-title').focus(), 30);
}
$('#new-task-button').addEventListener('click', openNewTask);
$('#close-dialog').addEventListener('click', () => dialog.close());
$('#cancel-dialog').addEventListener('click', () => dialog.close());
dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
$('#task-form').addEventListener('submit', (event) => {
  event.preventDefault();
  const id = $('#task-id').value;
  const task = { id: id || (crypto.randomUUID ? crypto.randomUUID() : String(Date.now())), title: $('#task-title').value.trim(), subject: $('#task-subject').value.trim(), dueDate: $('#task-date').value, completed: id ? tasks.find((item) => item.id === id).completed : false };
  if (id) tasks = tasks.map((item) => item.id === id ? task : item); else tasks.push(task);
  saveTasks(); render(); dialog.close(); showToast(id ? 'Tarefa atualizada!' : 'Tarefa adicionada ao seu planejamento!');
});
taskList.addEventListener('change', (event) => {
  const id = event.target.dataset.toggle; if (!id) return;
  tasks = tasks.map((task) => task.id === id ? { ...task, completed: event.target.checked } : task);
  saveTasks(); render(); showToast(event.target.checked ? 'Mais uma conquista! Tarefa concluída.' : 'Tarefa voltou para suas pendências.');
});
taskList.addEventListener('click', (event) => {
  const edit = event.target.closest('[data-edit]');
  const remove = event.target.closest('[data-delete]');
  if (edit) openEditTask(edit.dataset.edit);
  if (remove) { pendingDeleteId = remove.dataset.delete; confirmDialog.showModal(); }
});
$('#cancel-delete').addEventListener('click', () => confirmDialog.close());
$('#confirm-delete').addEventListener('click', () => {
  if (pendingDeleteId === '__completed__') {
    tasks = tasks.filter((task) => !task.completed); pendingDeleteId = null; saveTasks(); render(); confirmDialog.close(); showToast('Tarefas concluídas removidas.'); return;
  }
  tasks = tasks.filter((task) => task.id !== pendingDeleteId); pendingDeleteId = null; saveTasks(); render(); confirmDialog.close(); showToast('Tarefa excluída.');
});
document.querySelectorAll('.filter-tab').forEach((tab) => tab.addEventListener('click', () => { filter = tab.dataset.filter; render(); }));
document.querySelectorAll('[data-nav-filter]').forEach((link) => link.addEventListener('click', () => { filter = link.dataset.navFilter; render(); }));
$('#search-input').addEventListener('input', (event) => {
  query = event.target.value;
  render();
});
$('#sort-button').addEventListener('click', () => { sortAscending = !sortAscending; $('#sort-button').innerHTML = `<span>↕</span> ${sortAscending ? 'Mais próximas' : 'Mais distantes'} <span class="chevron">⌄</span>`; render(); });
$('#clear-completed').addEventListener('click', () => {
  const count = tasks.filter((task) => task.completed).length;
  if (!count) { showToast('Você ainda não tem tarefas concluídas.'); return; }
  pendingDeleteId = '__completed__'; confirmDialog.querySelector('h2').textContent = `Excluir ${count} tarefa${count === 1 ? '' : 's'} concluída${count === 1 ? '' : 's'}?`;
  confirmDialog.querySelector('p').textContent = 'As tarefas concluídas serão removidas do seu planejamento.';
  confirmDialog.showModal();
});
confirmDialog.addEventListener('close', () => {
  confirmDialog.querySelector('h2').textContent = 'Excluir tarefa?';
  confirmDialog.querySelector('p').textContent = 'Essa tarefa será removida do seu planejamento. Não dá para desfazer essa ação.';
});
document.addEventListener('keydown', (event) => {
  if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); $('#search-input').focus(); }
});
$('#today-label').textContent = new Intl.DateTimeFormat('pt-BR', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }).format(new Date()).replace('.', '');
render();
