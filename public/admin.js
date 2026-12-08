// Tela de administração. Só é carregada para administradores, e o servidor confere
// a permissão em cada pedido.
export function initAdmin({ api, showToast, escapeHtml, formatDate, today, reloadTasks }) {
  const $ = (selector) => document.querySelector(selector);
  const plural = (count, one, many) => `${count} ${count === 1 ? one : many}`;
  const form = $('#share-form');
  const userList = $('#user-list');
  const sharedList = $('#shared-list');
  let shared = [];
  const tasksDialog = $('#user-tasks-dialog');
  const confirmDialog = $('#admin-confirm');
  let users = [];

  function ask(title, text, label, buttonClass) {
    confirmDialog.querySelector('h2').textContent = title;
    confirmDialog.querySelector('p').textContent = text;
    const ok = $('#admin-confirm-ok');
    ok.textContent = label;
    ok.className = buttonClass;
    confirmDialog.returnValue = '';
    confirmDialog.showModal();
    return new Promise((resolve) => confirmDialog.addEventListener('close', () => resolve(confirmDialog.returnValue === 'yes'), { once: true }));
  }

  function renderUsers() {
    const total = users.reduce((sum, user) => sum + user.total, 0);
    const completed = users.reduce((sum, user) => sum + user.completed, 0);
    $('#admin-summary').textContent = `${plural(users.length, 'usuário', 'usuários')} · ${plural(total, 'tarefa', 'tarefas')} · ${plural(total - completed, 'pendente', 'pendentes')} · ${plural(completed, 'concluída', 'concluídas')}`;
    userList.innerHTML = users.map((user) => `<article class="user-row">
      <div class="user-info"><strong>${escapeHtml(user.name)}${user.admin ? ' <span class="admin-badge">Admin</span>' : ''}</strong><span>${escapeHtml(user.email)}</span></div>
      <div class="user-count">${plural(user.total - user.completed, 'pendente', 'pendentes')} · ${plural(user.completed, 'concluída', 'concluídas')}</div>
      <div class="user-actions"><button type="button" class="text-button" data-view-user="${escapeHtml(user.id)}">Ver tarefas</button>${user.admin ? '' : `<button type="button" class="text-button" data-delete-user="${escapeHtml(user.id)}">Excluir</button>`}</div>
    </article>`).join('');
  }

  function renderShared() {
    sharedList.innerHTML = shared.length ? shared.map((task) => `<article class="user-row">
      <div class="user-info"><strong>${escapeHtml(task.title)}</strong><span>${escapeHtml(task.subject)}</span></div>
      <div class="user-count">Prazo: ${formatDate(task.dueDate)}</div>
      <div class="user-actions"><button type="button" class="text-button" data-delete-shared="${escapeHtml(task.id)}">Remover</button></div>
    </article>`).join('') : '<p class="admin-empty">Nenhuma tarefa enviada ainda.</p>';
  }

  async function load() {
    form.elements.dueDate.min = today();
    try {
      [users, shared] = await Promise.all([api('/api/admin/users'), api('/api/admin/tasks')]);
      renderUsers();
      renderShared();
    } catch (error) {
      userList.textContent = error.message;
    }
  }

  async function removeShared(task) {
    const confirmed = await ask(`Remover "${task.title}"?`, 'A tarefa sai da lista de todas as contas, inclusive de quem já concluiu.', 'Sim, remover', 'danger-button');
    if (!confirmed) return;
    try {
      await api(`/api/admin/tasks/${encodeURIComponent(task.id)}`, 'DELETE');
      showToast('Tarefa removida de todas as listas.');
    } catch (error) {
      showToast(error.message);
    }
    await Promise.all([load(), reloadTasks()]);
  }

  sharedList.addEventListener('click', (event) => {
    const id = event.target.closest('[data-delete-shared]')?.dataset.deleteShared;
    const task = shared.find((item) => item.id === id);
    if (task) removeShared(task);
  });

  async function showTasks(user) {
    const list = $('#user-tasks-list');
    $('#user-tasks-title').textContent = user.name;
    list.textContent = 'Carregando…';
    tasksDialog.showModal();
    try {
      const tasks = await api(`/api/admin/users/${encodeURIComponent(user.id)}/tasks`);
      list.innerHTML = tasks.length ? tasks.map((task) => `<div class="user-task"><strong>${escapeHtml(task.title)}</strong><span>${escapeHtml(task.subject)} · ${formatDate(task.dueDate)} · ${task.completed ? 'Concluída' : 'Pendente'}</span></div>`).join('') : 'Nenhuma tarefa.';
    } catch (error) {
      list.textContent = error.message;
    }
  }

  async function removeUser(user) {
    const confirmed = await ask(`Excluir ${user.name}?`, 'A conta e todas as tarefas dela serão apagadas. Não dá para desfazer.', 'Sim, excluir', 'danger-button');
    if (!confirmed) return;
    try {
      await api(`/api/admin/users/${encodeURIComponent(user.id)}`, 'DELETE');
      showToast('Usuário excluído.');
    } catch (error) {
      showToast(error.message);
    }
    await load();
  }

  userList.addEventListener('click', (event) => {
    const view = event.target.closest('[data-view-user]');
    const remove = event.target.closest('[data-delete-user]');
    const id = view?.dataset.viewUser ?? remove?.dataset.deleteUser;
    const user = users.find((item) => item.id === id);
    if (!user) return;
    if (view) showTasks(user); else removeUser(user);
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = form.querySelector('[type="submit"]');
    if (button.disabled) return;
    const data = Object.fromEntries(new FormData(form));
    if (!await ask('Enviar para todos?', `"${data.title.trim()}" vai aparecer na lista de todas as contas.`, 'Enviar', 'primary-button')) return;
    button.disabled = true;
    try {
      const result = await api('/api/admin/tasks', 'POST', data);
      form.reset();
      showToast(`Tarefa enviada para ${plural(result.users, 'conta', 'contas')}.`);
      await Promise.all([load(), reloadTasks()]);
    } catch (error) {
      showToast(error.message);
    } finally {
      button.disabled = false;
    }
  });

  $('#close-user-tasks').addEventListener('click', () => tasksDialog.close());
  tasksDialog.addEventListener('click', (event) => { if (event.target === tasksDialog) tasksDialog.close(); });
  $('#admin-link').hidden = false;

  return { load };
}
