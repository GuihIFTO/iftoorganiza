<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f8f4" id="theme-color-meta">
  <meta name="description" content="Organize trabalhos, provas e atividades acadêmicas em um só lugar.">
  <title>IFTO Organiza — organização acadêmica</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css?v=4">
</head>
<body class="read-only">
  <div class="app-shell">
    <aside class="sidebar">
      <a class="brand" href="#inicio" aria-label="IFTO Organiza, início">
        <span class="brand-icon"><svg viewBox="0 0 44 44" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="9" fill="#CF2027"/><rect x="23" y="2" width="19" height="18" rx="4" fill="#2D9B4B"/><rect x="2" y="23" width="18" height="19" rx="4" fill="#2D9B4B"/><rect x="23" y="23" width="19" height="19" rx="4" fill="#2D9B4B"/></svg></span>
        <span class="brand-name"><span class="brand-ifto">IFTO</span><span class="brand-product">organiza</span></span>
      </a>

      <div class="sidebar-label">ESPAÇO DE ESTUDO</div>
      <nav class="main-nav" aria-label="Navegação principal">
        <a class="nav-link active" href="#inicio" data-view="inicio"><span class="nav-icon">⌂</span> Visão geral</a>
        <a class="nav-link" href="#todas" data-view="todas"><span class="nav-icon">▤</span> Todas as tarefas <span class="nav-count" id="all-count">0</span></a>
        <a class="nav-link" href="#pendentes" data-view="pendentes"><span class="nav-icon">◷</span> Pendentes <span class="nav-count" id="pending-count">0</span></a>
        <a class="nav-link" href="#concluidas" data-view="concluidas"><span class="nav-icon">✓</span> Concluídas</a>
        <a class="nav-link" href="#admin" data-view="admin" id="admin-link" hidden><span class="nav-icon">⚙</span> Administração</a>
      </nav>

      <div class="sidebar-bottom">
        <div class="sidebar-tip"><span class="tip-spark">✳</span><p>Um passo de cada vez.<br><strong>Você chega lá.</strong></p><span class="tip-doodle">↗</span></div>
        <div class="profile"><div class="avatar">GB</div><div class="profile-info"><strong>Meu espaço</strong><span>Estudante</span></div><span class="profile-dots">•••</span></div>
      </div>
    </aside>

    <main id="inicio" class="main-content" data-view="inicio">
      <header class="topbar"><div class="breadcrumb">Meu espaço <span>/</span> <strong id="view-title">Visão geral</strong></div><div class="topbar-right"><span class="today-pill"><span class="calendar-icon">▦</span> <span id="today-label"></span></span><button class="theme-toggle" id="theme-toggle" type="button" aria-label="Ativar modo escuro" aria-pressed="false" title="Alternar modo claro e escuro"><span class="theme-sun" aria-hidden="true">☼</span><span class="theme-knob"><span class="theme-moon" aria-hidden="true">☾</span></span></button><div class="top-avatar" aria-label="Perfil">GB</div><form action="/api/logout" method="post"><button class="logout-button" type="submit">Sair</button></form></div></header>

      <section class="welcome-row"><div><div class="eyebrow"><span class="eyebrow-line"></span> SEU CANTINHO DE ESTUDOS</div><h1>Oi, estudante <span class="wave">✳</span></h1><p class="welcome-copy">Cada tarefa concluída é um passo mais perto dos seus objetivos.</p></div><button class="primary-button" id="new-task-button"><span class="plus">＋</span> Nova tarefa</button></section>

      <section class="stats-grid" aria-label="Resumo das tarefas">
        <article class="stat-card stat-total"><div class="stat-top"><span>Total de tarefas</span><span class="stat-icon icon-purple">▤</span></div><div class="stat-number" id="total-stat">0</div><div class="stat-note">no seu planejamento</div><div class="stat-decoration deco-total">▱</div></article>
        <article class="stat-card stat-pending"><div class="stat-top"><span>Em andamento</span><span class="stat-icon icon-amber">◷</span></div><div class="stat-number" id="pending-stat">0</div><div class="stat-note"><span class="note-dot amber-dot"></span> esperando por você</div><div class="stat-decoration deco-pending">◌</div></article>
        <article class="stat-card stat-complete"><div class="stat-top"><span>Concluídas</span><span class="stat-icon icon-green">✓</span></div><div class="stat-number" id="complete-stat">0</div><div class="stat-note"><span class="note-dot green-dot"></span> bom trabalho!</div><div class="stat-decoration deco-complete">✳</div></article>
      </section>

      <section class="progress-card"><div class="progress-copy"><div class="progress-title">Seu progresso <span class="progress-spark">✳</span></div><p id="progress-message">Todo grande resultado começa com uma pequena tarefa.</p></div><div class="progress-meter"><div class="progress-percent" id="progress-percent">0<span>%</span></div><div class="progress-track"><div class="progress-fill" id="progress-fill"></div></div><div class="progress-caption">das tarefas concluídas</div></div><div class="progress-flower">✿</div></section>

      <section class="task-section" id="lista">
        <div class="section-heading"><div><div class="eyebrow"><span class="eyebrow-line"></span> MÃO NA MASSA</div><h2>Suas tarefas <span class="heading-count" id="section-count">0</span></h2></div><div class="heading-actions"><button class="text-button" id="clear-completed" title="Excluir todas as tarefas concluídas">Limpar concluídas <span>↗</span></button><button class="primary-button" id="new-task-list-button"><span class="plus">＋</span> Nova tarefa</button></div></div>
        <div class="toolbar"><div class="filter-tabs" role="group" aria-label="Filtrar tarefas"><button class="filter-tab active" data-filter="all">Todas <span id="tab-all-count">0</span></button><button class="filter-tab" data-filter="pending">Pendentes <span id="tab-pending-count">0</span></button><button class="filter-tab" data-filter="completed">Concluídas</button></div><label class="search-box"><span>⌕</span><input id="search-input" type="search" placeholder="Buscar tarefa..." aria-label="Buscar tarefa ou disciplina"><kbd>⌘ K</kbd></label><button class="sort-button" id="sort-button"><span>↕</span> Mais próximas <span class="chevron">⌄</span></button></div>
        <div class="task-list" id="task-list" aria-live="polite"></div>
        <div class="footer-note"><span class="footer-spark">✳</span> Pequenos passos também levam longe. <span>Você está indo bem!</span></div>
      </section>
      <section class="admin-section" aria-labelledby="admin-title">
        <div class="section-heading"><div><div class="eyebrow"><span class="eyebrow-line"></span> SOMENTE ADMINISTRADORES</div><h2 id="admin-title">Administração</h2></div></div>
        <p class="admin-summary" id="admin-summary" aria-live="polite"></p>
        <form class="admin-card" id="share-form">
          <h3>Nova tarefa para todos</h3>
          <p>Aparece na lista de cada conta, inclusive de quem entrar pela primeira vez até o prazo.</p>
          <div class="share-fields">
            <label>Título<input class="form-input" name="title" placeholder="Ex.: Prova de recuperação" maxlength="100" required></label>
            <label>Disciplina<input class="form-input" name="subject" placeholder="Ex.: Matemática" maxlength="60" required></label>
            <label>Prazo<input class="form-input" name="dueDate" type="date" required></label>
            <button class="primary-button" type="submit">Enviar para todos</button>
          </div>
        </form>
        <div class="admin-card"><h3>Tarefas enviadas</h3><div id="shared-list" aria-live="polite"></div></div>
        <div class="admin-card"><h3>Usuários</h3><div id="user-list" aria-live="polite"></div></div>
      </section>
      <footer class="page-footer">Feito para facilitar sua jornada de estudos <span>·</span> IFTO Organiza</footer>
    </main>
  </div>

  <dialog class="task-dialog" id="task-dialog" aria-labelledby="dialog-title"><form id="task-form"><div class="dialog-head"><div><div class="eyebrow"><span class="eyebrow-line"></span> ORGANIZE-SE</div><h2 id="dialog-title">Nova tarefa</h2></div><button class="icon-button" type="button" id="close-dialog" aria-label="Fechar">×</button></div><input type="hidden" id="task-id"><label class="field-label" for="task-title">Título da tarefa <span>*</span></label><input class="form-input" id="task-title" name="title" placeholder="Ex.: Trabalho de pesquisa" maxlength="100" required><label class="field-label" for="task-subject">Disciplina <span>*</span></label><input class="form-input" id="task-subject" name="subject" placeholder="Ex.: Língua Portuguesa" maxlength="60" required><label class="field-label" for="task-date">Prazo de entrega <span>*</span></label><input class="form-input" id="task-date" name="dueDate" type="date" required><div class="form-actions"><button class="secondary-button" type="button" id="cancel-dialog">Cancelar</button><button class="primary-button" type="submit"><span class="plus">✓</span> Salvar tarefa</button></div></form></dialog>
  <dialog class="confirm-dialog" id="confirm-dialog"><div class="confirm-mark">!</div><h2>Excluir tarefa?</h2><p>Essa tarefa será removida do seu planejamento. Não dá para desfazer essa ação.</p><div class="form-actions"><button class="secondary-button" id="cancel-delete">Manter tarefa</button><button class="danger-button" id="confirm-delete">Sim, excluir</button></div></dialog>
  <dialog class="task-dialog" id="user-tasks-dialog" aria-labelledby="user-tasks-title"><div class="dialog-body"><div class="dialog-head"><div><div class="eyebrow"><span class="eyebrow-line"></span> TAREFAS DE</div><h2 id="user-tasks-title"></h2></div><button class="icon-button" type="button" id="close-user-tasks" aria-label="Fechar">×</button></div><div class="user-tasks" id="user-tasks-list"></div></div></dialog>
  <dialog class="confirm-dialog" id="admin-confirm" aria-labelledby="admin-confirm-title"><form method="dialog"><div class="confirm-mark">!</div><h2 id="admin-confirm-title"></h2><p></p><div class="form-actions"><button class="secondary-button" value="no">Cancelar</button><button id="admin-confirm-ok" value="yes"></button></div></form></dialog>
  <div class="toast" id="toast" role="status" aria-live="polite"></div>
  <script>
    (() => {
      const key = 'organizaestudos-theme';
      const button = document.getElementById('theme-toggle');
      const apply = (theme) => {
        const dark = theme === 'dark';
        document.body.classList.toggle('theme-dark', dark);
        button.setAttribute('aria-pressed', String(dark));
        button.setAttribute('aria-label', dark ? 'Ativar modo claro' : 'Ativar modo escuro');
        document.getElementById('theme-color-meta').content = dark ? '#0c110e' : '#f1f5ef';
      };
      apply(localStorage.getItem(key) || 'light');
      button.addEventListener('click', () => {
        const next = document.body.classList.contains('theme-dark') ? 'light' : 'dark';
        localStorage.setItem(key, next);
        apply(next);
      });
      window.organizaThemeReady = true;
    })();
  </script>
  <script type="module" src="app.js?v=4"></script>
</body>
</html>

