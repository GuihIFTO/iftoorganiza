const sessionResponse = await fetch('/api/session', { cache: 'no-store' });
if (sessionResponse.status === 401) location.replace('/entrar');
if (!sessionResponse.ok) throw new Error('Não foi possível carregar a sessão.');
const account = await sessionResponse.json();
// Só administradores criam, editam e excluem tarefas. A tela apenas esconde os botões;
// quem barra de verdade é o servidor.
const canManage = account.admin === true;
document.body.classList.toggle('read-only', !canManage);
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
let tasks = [];
let loading = true;
let loadFailed = false;
let filter = 'all';
let query = '';
let sortAscending = true;
let pendingDeleteId = null;
let toastTimer;
let admin = null;
async function api(path, method = 'GET', data) {
  const options = { method, cache: 'no-store', headers: { Accept: 'application/json' } };
  if (data) {
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(data);
  }
  let response;
  try {
    response = await fetch(path, options);
  } catch {
    throw new Error('Sem conexão. Confira a internet e tente de novo.');
  }
  if (response.status === 401) {
    location.replace('/entrar');
    throw new Error('Entre novamente.');
  }
  if (response.status === 503) throw new Error('O servidor está iniciando. Aguarde um minuto e recarregue a página.');
  if (response.status === 204) return null;
  const result = await response.json().catch(() => null);
  if (!response.ok || result === null) {
    throw new Error(response.status === 422 && result?.message ? result.message : 'Não foi possível completar a operação.');
  }
  return result;
}
// A versão anterior guardava as tarefas no navegador. Elas são enviadas ao banco uma vez,
// e uma cópia continua no navegador por segurança.
async function importBrowserTasks() {
  if (!canManage) return;
  const saved = localStorage.getItem(STORAGE_KEY);
  if (!saved) return;
  let old;
  try { old = JSON.parse(saved); } catch { return; }
  if (!Array.isArray(old)) return;
  for (let start = 0; start < old.length; start += 500) {
    await api('/api/tasks/import', 'POST', { tasks: old.slice(start, start + 500) });
  }
  localStorage.setItem(`${STORAGE_KEY}:copia`, saved);
  localStorage.removeItem(STORAGE_KEY);
}
async function loadTasks() {
  let importError = null;
  try {
    await importBrowserTasks();
  } catch (error) {
    importError = error;
  }
  try {
    tasks = await api('/api/tasks');
    loadFailed = false;
  } catch (error) {
    loadFailed = true;
    showToast(error.message);
  }
  loading = false;
  render();
  if (importError && !loadFailed) showToast('Algumas tarefas antigas ainda não foram enviadas. Recarregue a página para tentar de novo.');
}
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
  if (loading || loadFailed) {
    taskList.innerHTML = `<div class="empty-state"><div class="empty-icon">✳</div><strong>${loading ? 'Carregando suas tarefas…' : 'Não foi possível carregar as tarefas'}</strong><p>${loading ? 'Só um instante.' : 'Recarregue a página para tentar de novo.'}</p></div>`;
    return;
  }
  taskList.innerHTML = filtered.length ?filtered.map((task) => {
    const overdue = !task.completed && task.dueDate < dateToday();
    return `<article class="task-card${task.completed ? ' is-complete' : ''}${overdue ? ' overdue' : ''}">
      <input class="task-check" type="checkbox" aria-label="${task.completed ? 'Marcar como pendente' : 'Marcar como concluída'}: ${escapeHtml(task.title)}" data-toggle="${escapeHtml(task.id)}" ${task.completed ? 'checked' : ''}>
      <div class="task-main"><div class="task-title">${escapeHtml(task.title)}</div><div class="task-meta"><span class="subject-tag">${escapeHtml(task.subject)}</span></div></div>
      <div class="task-deadline"><span class="deadline-icon">▦</span> ${formatDate(task.dueDate)}${overdue ? ' · atrasada' : ''}</div>
      <span class="status-badge ${task.completed ? 'badge-complete' : 'badge-pending'}">${task.completed ? 'Concluída' : 'Pendente'}</span>
      <div class="task-actions"><button class="task-action" data-edit="${escapeHtml(task.id)}" aria-label="Editar ${escapeHtml(task.title)}" title="Editar">✎</button><button class="task-action delete" data-delete="${escapeHtml(task.id)}" aria-label="Excluir ${escapeHtml(task.title)}" title="Excluir">⌫</button></div>
    </article>`;
  }).join('') : `<div class="empty-state"><div class="empty-icon">${query ? '⌕' : '✳'}</div><strong>${query ? 'Nenhuma tarefa encontrada' : filter === 'completed' ? 'Ainda sem tarefas concluídas' : filter === 'pending' ? 'Tudo em dia por aqui!' : 'Seu planejamento começa aqui'}</strong><p>${query ? 'Tente outro termo de busca.' : canManage ? 'Adicione uma tarefa e acompanhe seu progresso.' : 'As tarefas enviadas pelos professores aparecem aqui.'}</p></div>`;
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
$('#new-task-list-button').addEventListener('click', openNewTask);
$('#close-dialog').addEventListener('click', () => dialog.close());
$('#cancel-dialog').addEventListener('click', () => dialog.close());
dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
$('#task-form').addEventListener('submit', async (event) => {
  event.preventDefault();
  const button = event.target.querySelector('[type="submit"]');
  if (button.disabled) return;
  const id = $('#task-id').value;
  const data = { title: $('#task-title').value.trim(), subject: $('#task-subject').value.trim(), dueDate: $('#task-date').value };
  button.disabled = true;
  try {
    const task = await api(id ? `/api/tasks/${encodeURIComponent(id)}` : '/api/tasks', id ? 'PUT' : 'POST', data);
    if (id) tasks = tasks.map((item) => item.id === id ? task : item); else tasks.push(task);
    render(); dialog.close(); showToast(id ? 'Tarefa atualizada!' : 'Tarefa adicionada ao seu planejamento!');
  } catch (error) {
    // A janela continua aberta para não perder o que foi digitado.
    showToast(error.message);
  } finally {
    button.disabled = false;
  }
});
taskList.addEventListener('change', async (event) => {
  const id = event.target.dataset.toggle; if (!id) return;
  const current = tasks.find((item) => item.id === id); if (!current) return;
  const completed = event.target.checked;
  event.target.disabled = true;
  try {
    const saved = await api(`/api/tasks/${encodeURIComponent(id)}`, 'PUT', { ...current, completed });
    tasks = tasks.map((task) => task.id === id ? saved : task);
    render(); showToast(completed ? 'Mais uma conquista! Tarefa concluída.' : 'Tarefa voltou para suas pendências.');
  } catch (error) {
    render(); showToast(error.message);
  }
});
taskList.addEventListener('click', (event) => {
  const edit = event.target.closest('[data-edit]');
  const remove = event.target.closest('[data-delete]');
  if (edit) openEditTask(edit.dataset.edit);
  if (remove) { pendingDeleteId = remove.dataset.delete; confirmDialog.showModal(); }
});
$('#cancel-delete').addEventListener('click', () => confirmDialog.close());
$('#confirm-delete').addEventListener('click', async (event) => {
  const button = event.currentTarget;
  const target = pendingDeleteId;
  if (button.disabled || !target) return;
  button.disabled = true;
  try {
    if (target === '__completed__') {
      await api('/api/tasks/completed', 'DELETE');
      tasks = tasks.filter((task) => !task.completed);
    } else {
      await api(`/api/tasks/${encodeURIComponent(target)}`, 'DELETE');
      tasks = tasks.filter((task) => task.id !== target);
    }
    pendingDeleteId = null; render(); confirmDialog.close();
    showToast(target === '__completed__' ? 'Tarefas concluídas removidas.' : 'Tarefa excluída.');
  } catch (error) {
    confirmDialog.close(); showToast(error.message);
  } finally {
    button.disabled = false;
  }
});
// Cada botão do menu abre uma tela própria. O endereço (#pendentes, por exemplo) guarda a tela,
// então o botão Voltar do navegador e o F5 continuam funcionando.
const views = {
  inicio: { title: 'Visão geral' },
  todas: { title: 'Todas as tarefas', filter: 'all' },
  pendentes: { title: 'Pendentes', filter: 'pending' },
  concluidas: { title: 'Concluídas', filter: 'completed' },
  admin: { title: 'Administração' },
};
function showView() {
  const hash = location.hash.slice(1);
  let name = Object.hasOwn(views, hash) ? hash : 'inicio';
  if (name === 'admin' && !admin) name = 'inicio';
  const view = views[name];
  $('.main-content').dataset.view = view.filter ? 'lista' : name;
  document.querySelectorAll('.nav-link').forEach((link) => link.classList.toggle('active', link.dataset.view === name));
  $('#view-title').textContent = view.title;
  filter = view.filter ?? 'all';
  render();
  if (name === 'admin') admin.load();
  window.scrollTo({ top: 0, behavior: 'instant' });
}
window.addEventListener('hashchange', showView);
document.querySelectorAll('.filter-tab').forEach((tab) => tab.addEventListener('click', () => {
  location.hash = Object.keys(views).find((name) => views[name].filter === tab.dataset.filter);
}));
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
// A sessão dura pouco (vence sozinha, mesmo sem recarregar a página). Sem isso, quem
// deixa a tela aberta e parada só percebe que saiu ao tentar fazer alguma coisa.
async function checkSession() {
  if (document.hidden) return;
  let response;
  try {
    response = await fetch('/api/session', { cache: 'no-store' });
  } catch {
    return; // Sem internet agora: tenta de novo na próxima checagem.
  }
  if (response.status === 401) location.replace('/entrar');
}
setInterval(checkSession, 60000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) checkSession(); });
$('#today-label').textContent = new Intl.DateTimeFormat('pt-BR', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }).format(new Date()).replace('.', '');
showView();
// As tarefas são carregadas primeiro: o primeiro pedido é o que cria a conta no banco.
await loadTasks();
if (account.admin) {
  const { initAdmin } = await import('./admin.js?v=2');
  admin = initAdmin({ api, showToast, escapeHtml, formatDate, today: dateToday, reloadTasks: loadTasks });
  if (location.hash === '#admin') showView();
}
