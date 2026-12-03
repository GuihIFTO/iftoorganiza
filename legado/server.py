"""Servidor local do IFTO Organiza, feito somente com a biblioteca padrão Python."""
from __future__ import annotations

import json
import mimetypes
import uuid
from datetime import date, timedelta
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import unquote, urlparse

ROOT = Path(__file__).resolve().parent
DATA_FILE = ROOT / "tarefas.json"
APP_SCRIPT = r'''const $ = (selector) => document.querySelector(selector);
const taskList = $('#task-list');
const dialog = $('#task-dialog');
const confirmDialog = $('#confirm-dialog');
let tasks = [];
let filter = 'all';
let query = '';
let sortAscending = true;
let pendingDeleteId = null;
let toastTimer;
const THEME_KEY = 'organizaestudos-theme';
function setTheme(theme) {
  const dark = theme === 'dark';
  document.body.classList.toggle('theme-dark', dark);
  const button = $('#theme-toggle');
  button.setAttribute('aria-pressed', String(dark));
  button.setAttribute('aria-label', dark ? 'Ativar modo claro' : 'Ativar modo escuro');
  $('#theme-color-meta').setAttribute('content', dark ? '#171c19' : '#f5f8f4');
}
function escapeHtml(value) { return String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]); }
function formatDate(value) { if (!value) return 'Sem prazo'; const [year, month, day] = value.split('-').map(Number); return new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short' }).format(new Date(year, month - 1, day)).replace('.', ''); }
function dateToday() { const date = new Date(); return new Date(date.getFullYear(), date.getMonth(), date.getDate()).toISOString().slice(0, 10); }
async function api(path, method = 'GET', data) { const options = { method, headers: { 'Content-Type': 'application/json' } }; if (data) options.body = JSON.stringify(data); const response = await fetch(path, options); const result = await response.json(); if (!response.ok) throw new Error(result.error || 'Não foi possível completar a operação.'); return result; }
async function refreshTasks() { tasks = await api('/api/tasks'); render(); }
function render() {
  const pending = tasks.filter((task) => !task.completed).length, completed = tasks.length - pending;
  $('#all-count').textContent = tasks.length; $('#pending-count').textContent = pending; $('#total-stat').textContent = tasks.length; $('#pending-stat').textContent = pending; $('#complete-stat').textContent = completed; $('#tab-all-count').textContent = tasks.length; $('#tab-pending-count').textContent = pending; $('#section-count').textContent = tasks.length;
  const percent = tasks.length ? Math.round(completed / tasks.length * 100) : 0;
  $('#progress-percent').innerHTML = `${percent}<span>%</span>`; $('#progress-fill').style.width = `${percent}%`;
  $('#progress-message').textContent = percent === 100 && tasks.length ? 'Tudo em dia. Que conquista incrível!' : completed ? 'Continue assim, você está no caminho certo.' : 'Todo grande resultado começa com uma pequena tarefa.';
  const filtered = tasks.filter((task) => (filter === 'all' || (filter === 'pending' ? !task.completed : task.completed)) && `${task.title} ${task.subject}`.toLocaleLowerCase('pt-BR').includes(query.toLocaleLowerCase('pt-BR'))).sort((a,b) => sortAscending ? a.dueDate.localeCompare(b.dueDate) : b.dueDate.localeCompare(a.dueDate));
  document.querySelectorAll('.filter-tab').forEach((tab) => tab.classList.toggle('active', tab.dataset.filter === filter));
  taskList.innerHTML = filtered.length ? filtered.map((task) => {
    const overdue = !task.completed && task.dueDate < dateToday();
    return `<article class="task-card${task.completed ? ' is-complete' : ''}${overdue ? ' overdue' : ''}"><input class="task-check" type="checkbox" aria-label="${task.completed ? 'Marcar como pendente' : 'Marcar como concluída'}: ${escapeHtml(task.title)}" data-toggle="${escapeHtml(task.id)}" ${task.completed ? 'checked' : ''}><div class="task-main"><div class="task-title">${escapeHtml(task.title)}</div><div class="task-meta"><span class="subject-tag">${escapeHtml(task.subject)}</span></div></div><div class="task-deadline"><span class="deadline-icon">▦</span> ${formatDate(task.dueDate)}${overdue ? ' · atrasada' : ''}</div><span class="status-badge ${task.completed ? 'badge-complete' : 'badge-pending'}">${task.completed ? 'Concluída' : 'Pendente'}</span><div class="task-actions"><button class="task-action" data-edit="${escapeHtml(task.id)}" aria-label="Editar ${escapeHtml(task.title)}" title="Editar">✎</button><button class="task-action delete" data-delete="${escapeHtml(task.id)}" aria-label="Excluir ${escapeHtml(task.title)}" title="Excluir">⌫</button></div></article>`;
  }).join('') : `<div class="empty-state"><div class="empty-icon">${query ? '⌕' : '✳'}</div><strong>${query ? 'Nenhuma tarefa encontrada' : filter === 'completed' ? 'Ainda sem tarefas concluídas' : filter === 'pending' ? 'Tudo em dia por aqui!' : 'Seu planejamento começa aqui'}</strong><p>${query ? 'Tente outro termo de busca.' : 'Adicione uma tarefa e acompanhe seu progresso.'}</p></div>`;
}
function showToast(message) { const toast = $('#toast'); toast.textContent = message; toast.classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(() => toast.classList.remove('show'), 2300); }
function openNewTask() { $('#task-form').reset(); $('#task-id').value = ''; $('#dialog-title').textContent = 'Nova tarefa'; $('#task-date').value = dateToday(); dialog.showModal(); setTimeout(() => $('#task-title').focus(), 30); }
function openEditTask(id) { const task = tasks.find((item) => item.id === id); if (!task) return; $('#task-id').value = task.id; $('#task-title').value = task.title; $('#task-subject').value = task.subject; $('#task-date').value = task.dueDate; $('#dialog-title').textContent = 'Editar tarefa'; dialog.showModal(); setTimeout(() => $('#task-title').focus(), 30); }
$('#new-task-button').addEventListener('click', openNewTask); $('#close-dialog').addEventListener('click', () => dialog.close()); $('#cancel-dialog').addEventListener('click', () => dialog.close());
dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
$('#task-form').addEventListener('submit', async (event) => { event.preventDefault(); const id = $('#task-id').value, current = tasks.find((item) => item.id === id); const payload = { title: $('#task-title').value.trim(), subject: $('#task-subject').value.trim(), dueDate: $('#task-date').value, completed: current?.completed || false }; try { await api(id ? `/api/tasks/${encodeURIComponent(id)}` : '/api/tasks', id ? 'PUT' : 'POST', payload); await refreshTasks(); dialog.close(); showToast(id ? 'Tarefa atualizada!' : 'Tarefa adicionada ao seu planejamento!'); } catch (error) { showToast(error.message); } });
taskList.addEventListener('change', async (event) => { const id = event.target.dataset.toggle; if (!id) return; const task = tasks.find((item) => item.id === id); if (!task) return; try { await api(`/api/tasks/${encodeURIComponent(id)}`, 'PUT', { ...task, completed: event.target.checked }); await refreshTasks(); showToast(event.target.checked ? 'Mais uma conquista! Tarefa concluída.' : 'Tarefa voltou para suas pendências.'); } catch (error) { showToast(error.message); } });
taskList.addEventListener('click', (event) => { const edit = event.target.closest('[data-edit]'), remove = event.target.closest('[data-delete]'); if (edit) openEditTask(edit.dataset.edit); if (remove) { pendingDeleteId = remove.dataset.delete; confirmDialog.showModal(); } });
$('#cancel-delete').addEventListener('click', () => confirmDialog.close());
$('#confirm-delete').addEventListener('click', async () => { try { if (pendingDeleteId === '__completed__') { await api('/api/tasks/completed','DELETE'); pendingDeleteId = null; await refreshTasks(); confirmDialog.close(); showToast('Tarefas concluídas removidas.'); return; } await api(`/api/tasks/${encodeURIComponent(pendingDeleteId)}`,'DELETE'); pendingDeleteId = null; await refreshTasks(); confirmDialog.close(); showToast('Tarefa excluída.'); } catch (error) { showToast(error.message); } });
document.querySelectorAll('.filter-tab').forEach((tab) => tab.addEventListener('click', () => { filter = tab.dataset.filter; render(); })); document.querySelectorAll('[data-nav-filter]').forEach((link) => link.addEventListener('click', () => { filter = link.dataset.navFilter; render(); }));
$('#search-input').addEventListener('input', (event) => { query = event.target.value; render(); const input = $('#search-input'); input.focus(); input.setSelectionRange(query.length, query.length); });
$('#sort-button').addEventListener('click', () => { sortAscending = !sortAscending; $('#sort-button').innerHTML = `<span>↕</span> ${sortAscending ? 'Mais próximas' : 'Mais distantes'} <span class="chevron">⌄</span>`; render(); });
$('#clear-completed').addEventListener('click', () => { const count = tasks.filter((task) => task.completed).length; if (!count) { showToast('Você ainda não tem tarefas concluídas.'); return; } pendingDeleteId = '__completed__'; confirmDialog.querySelector('h2').textContent = `Excluir ${count} tarefa${count === 1 ? '' : 's'} concluída${count === 1 ? '' : 's'}?`; confirmDialog.querySelector('p').textContent = 'As tarefas concluídas serão removidas do seu planejamento.'; confirmDialog.showModal(); });
confirmDialog.addEventListener('close', () => { confirmDialog.querySelector('h2').textContent = 'Excluir tarefa?'; confirmDialog.querySelector('p').textContent = 'Essa tarefa será removida do seu planejamento. Não dá para desfazer essa ação.'; });
document.addEventListener('keydown', (event) => { if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); $('#search-input').focus(); } });
$('#today-label').textContent = new Intl.DateTimeFormat('pt-BR', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }).format(new Date()).replace('.', '');
if (!window.organizaThemeReady) { setTheme(localStorage.getItem(THEME_KEY) || 'light'); $('#theme-toggle').addEventListener('click', () => { const next = document.body.classList.contains('theme-dark') ? 'light' : 'dark'; localStorage.setItem(THEME_KEY, next); setTheme(next); }); }
refreshTasks().catch((error) => { console.error(error); showToast('Não foi possível conectar ao servidor Python.'); });
'''


def example_tasks() -> list[dict]:
    today = date.today()
    return [
        {"id": "demo-1", "title": "Trabalho de LTP III", "subject": "LTP III", "dueDate": (today + timedelta(days=7)).isoformat(), "completed": False},
        {"id": "demo-2", "title": "Lista de exercícios de matemática", "subject": "Matemática", "dueDate": (today + timedelta(days=3)).isoformat(), "completed": False},
        {"id": "demo-3", "title": "Leitura do capítulo 4", "subject": "Banco de Dados", "dueDate": (today + timedelta(days=1)).isoformat(), "completed": True},
    ]


def load_tasks() -> list[dict]:
    if not DATA_FILE.exists():
        tasks = example_tasks()
        save_tasks(tasks)
        return tasks
    try:
        content = json.loads(DATA_FILE.read_text(encoding="utf-8"))
        return content if isinstance(content, list) else []
    except (OSError, json.JSONDecodeError):
        return []


def save_tasks(tasks: list[dict]) -> None:
    DATA_FILE.write_text(json.dumps(tasks, ensure_ascii=False, indent=2), encoding="utf-8")


class OrganizaHandler(BaseHTTPRequestHandler):
    def send_json(self, value: object, status: int = 200) -> None:
        body = json.dumps(value, ensure_ascii=False).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def read_json(self) -> dict:
        length = int(self.headers.get("Content-Length", "0"))
        data = json.loads(self.rfile.read(length) or b"{}")
        if not isinstance(data, dict):
            raise ValueError("Os dados enviados precisam ser um objeto JSON.")
        return data

    def do_GET(self) -> None:
        parsed = urlparse(self.path)
        if parsed.path == "/api/tasks":
            self.send_json(load_tasks())
            return
        if parsed.path in ("/", "/index.html"):
            self.serve_file(ROOT / "index.html")
            return
        if parsed.path.startswith("/static/"):
            name = unquote(parsed.path.removeprefix("/static/"))
            if name == "app.js":
                self.send_bytes(APP_SCRIPT.encode("utf-8"), "application/javascript; charset=utf-8")
                return
            if name == "styles.css":
                self.serve_file(ROOT / name)
                return
        self.send_json({"error": "Página não encontrada."}, 404)

    def do_POST(self) -> None:
        if urlparse(self.path).path != "/api/tasks":
            self.send_json({"error": "Endereço não encontrado."}, 404)
            return
        try:
            data = self.read_json()
            task = self.validate_task(data)
            task["id"] = uuid.uuid4().hex
            task["completed"] = False
            tasks = load_tasks()
            tasks.append(task)
            save_tasks(tasks)
            self.send_json(task, 201)
        except (ValueError, json.JSONDecodeError) as error:
            self.send_json({"error": str(error)}, 400)

    def do_PUT(self) -> None:
        task_id = self.task_id_from_path()
        if task_id is None:
            self.send_json({"error": "Endereço não encontrado."}, 404)
            return
        try:
            data = self.read_json()
            updated = self.validate_task(data)
            tasks = load_tasks()
            for index, task in enumerate(tasks):
                if task.get("id") == task_id:
                    updated["id"] = task_id
                    updated["completed"] = bool(data.get("completed", task.get("completed", False)))
                    tasks[index] = updated
                    save_tasks(tasks)
                    self.send_json(updated)
                    return
            self.send_json({"error": "Tarefa não encontrada."}, 404)
        except (ValueError, json.JSONDecodeError) as error:
            self.send_json({"error": str(error)}, 400)

    def do_DELETE(self) -> None:
        path = urlparse(self.path).path
        tasks = load_tasks()
        if path == "/api/tasks/completed":
            remaining = [task for task in tasks if not task.get("completed")]
            save_tasks(remaining)
            self.send_json({"removed": len(tasks) - len(remaining)})
            return
        task_id = self.task_id_from_path()
        if task_id is None:
            self.send_json({"error": "Endereço não encontrado."}, 404)
            return
        remaining = [task for task in tasks if task.get("id") != task_id]
        if len(remaining) == len(tasks):
            self.send_json({"error": "Tarefa não encontrada."}, 404)
            return
        save_tasks(remaining)
        self.send_json({"removed": 1})

    def validate_task(self, data: dict) -> dict:
        title = str(data.get("title", "")).strip()
        subject = str(data.get("subject", "")).strip()
        due_date = str(data.get("dueDate", "")).strip()
        if not title or not subject or not due_date:
            raise ValueError("Preencha título, disciplina e prazo de entrega.")
        if len(title) > 100 or len(subject) > 60:
            raise ValueError("Confira o tamanho dos campos e tente novamente.")
        try:
            date.fromisoformat(due_date)
        except ValueError as error:
            raise ValueError("Informe um prazo válido.") from error
        return {"title": title, "subject": subject, "dueDate": due_date}

    def task_id_from_path(self) -> str | None:
        parts = urlparse(self.path).path.strip("/").split("/")
        return unquote(parts[2]) if len(parts) == 3 and parts[:2] == ["api", "tasks"] else None

    def serve_file(self, file_path: Path) -> None:
        try:
            body = file_path.read_bytes()
        except OSError:
            self.send_json({"error": "Arquivo não encontrado."}, 404)
            return
        content_type = mimetypes.guess_type(file_path.name)[0] or "application/octet-stream"
        if content_type.startswith("text/") or content_type in {"application/javascript"}:
            content_type += "; charset=utf-8"
        self.send_response(200)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def send_bytes(self, body: bytes, content_type: str) -> None:
        self.send_response(200)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def log_message(self, format_string: str, *args: object) -> None:
        print(f"[{self.log_date_time_string()}] {format_string % args}")


def main() -> None:
    address = ("127.0.0.1", 8000)
    server = ThreadingHTTPServer(address, OrganizaHandler)
    print("IFTO Organiza em Python está disponível em http://127.0.0.1:8000")
    print("Mantenha esta janela aberta enquanto usa o site. Pressione Ctrl+C para encerrar.")
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nServidor encerrado.")
    finally:
        server.server_close()


if __name__ == "__main__":
    main()

