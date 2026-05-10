<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TaskFlow — Dashboard</title>
<link rel="stylesheet" href="<?= BASE_URL ?: '' ?>/css/style.css">
</head>
<body class="app-body">

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">TF</div>
    <nav class="sidebar-nav">
        <button class="nav-item active" data-filter="all">
            <span class="nav-icon">◈</span> Todas
        </button>
        <button class="nav-item" data-filter="pendente">
            <span class="nav-icon">◷</span> Pendentes
        </button>
        <button class="nav-item" data-filter="alta">
            <span class="nav-icon">⚡</span> Urgentes
        </button>
        <button class="nav-item" data-filter="concluida">
            <span class="nav-icon">✓</span> Concluídas
        </button>
    </nav>
    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr($user_name, 0, 1)) ?></div>
        <div class="user-info">
            <span class="user-name"><?= htmlspecialchars($user_name) ?></span>
            <a href="<?= BASE_URL ?: '' ?>/logout" class="user-logout">Sair</a>
        </div>
    </div>
</aside>

<!-- MAIN -->
<main class="main-content">
    <!-- Header -->
    <header class="app-header">
        <div class="header-left">
            <h1 class="page-title">As minhas tarefas</h1>
            <div class="stats-pills" id="statsPills">
                <span class="pill pill-all"><span id="statTotal">0</span> total</span>
                <span class="pill pill-pending"><span id="statPending">0</span> pendentes</span>
                <span class="pill pill-urgent"><span id="statUrgent">0</span> urgentes</span>
                <span class="pill pill-done"><span id="statDone">0</span> concluídas</span>
            </div>
        </div>
        <button class="btn-new" id="btnNewTask">
            <span>+</span> Nova tarefa
        </button>
    </header>

    <!-- Alert banner -->
    <div id="alertBanner" class="alert-banner hidden"></div>

    <!-- Task grid -->
    <div class="task-grid" id="taskGrid">
        <div class="empty-state" id="emptyState">
            <div class="empty-icon">◈</div>
            <p>Sem tarefas aqui.<br>Cria a tua primeira!</p>
        </div>
    </div>
</main>

<!-- MODAL: Create/Edit Task -->
<div class="modal-overlay hidden" id="taskModal">
    <div class="modal">
        <div class="modal-header">
            <h2 id="modalTitle">Nova Tarefa</h2>
            <button class="modal-close" id="closeTaskModal">✕</button>
        </div>
        <form id="taskForm" novalidate>
            <input type="hidden" id="taskId" name="task_id" value="">
            <div class="modal-body">
                <div class="field-group">
                    <label for="taskTitle">Título *</label>
                    <input type="text" id="taskTitle" name="title" placeholder="Nome da tarefa" required maxlength="120">
                </div>
                <div class="field-group">
                    <label for="taskDesc">Descrição</label>
                    <textarea id="taskDesc" name="description" rows="3" placeholder="Detalhes..."></textarea>
                </div>
                <div class="form-row">
                    <div class="field-group">
                        <label for="taskUrgency">Urgência *</label>
                        <select id="taskUrgency" name="urgency" required>
                            <option value="">Seleccionar...</option>
                            <option value="baixa">🟢 Baixa</option>
                            <option value="media">🟡 Média</option>
                            <option value="alta">🔴 Alta</option>
                        </select>
                    </div>
                    <div class="field-group">
                        <label for="taskDue">Data limite *</label>
                        <input type="datetime-local" id="taskDue" name="due_date" required>
                    </div>
                </div>
                <div class="form-error" id="taskFormError"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-ghost" id="cancelTaskModal">Cancelar</button>
                <button type="submit" class="btn-primary">
                    <span class="btn-text">Guardar</span>
                    <span class="btn-loader hidden">●●●</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: Files & Audio -->
<div class="modal-overlay hidden" id="filesModal">
    <div class="modal modal-wide">
        <div class="modal-header">
            <h2>Ficheiros & Áudio</h2>
            <button class="modal-close" id="closeFilesModal">✕</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="filesTaskId">

            <!-- Upload file -->
            <div class="upload-zone" id="uploadZone">
                <input type="file" id="fileInput" multiple accept="*/*" style="display:none">
                <div class="upload-prompt" id="uploadPrompt">
                    <span class="upload-icon">📎</span>
                    <p>Arrasta ficheiros aqui ou <span class="upload-link" id="uploadTrigger">clica para escolher</span></p>
                    <small>Máx. 10MB por ficheiro</small>
                </div>
                <div class="upload-progress hidden" id="uploadProgress">
                    <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
                    <span id="progressText">A carregar...</span>
                </div>
            </div>

            <!-- Audio recorder -->
            <div class="audio-section">
                <h3 class="section-label">🎙 Gravar áudio</h3>
                <div class="audio-controls">
                    <button class="btn-record" id="btnRecord">● Gravar</button>
                    <button class="btn-stop hidden" id="btnStop">■ Parar</button>
                    <div class="rec-timer hidden" id="recTimer">00:00</div>
                    <audio id="audioPreview" class="hidden" controls></audio>
                    <button class="btn-ghost hidden" id="btnSaveAudio">💾 Guardar gravação</button>
                </div>
            </div>

            <!-- File list -->
            <div class="file-list-section">
                <h3 class="section-label">Ficheiros anexados</h3>
                <div id="fileList" class="file-list">
                    <p class="no-files">Sem ficheiros.</p>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-ghost" id="closeFilesFooter">Fechar</button>
        </div>
    </div>
</div>

<!-- MODAL: Confirm delete -->
<div class="modal-overlay hidden" id="confirmModal">
    <div class="modal modal-sm">
        <div class="modal-header">
            <h2>Confirmar</h2>
        </div>
        <div class="modal-body">
            <p id="confirmText">Tens a certeza?</p>
        </div>
        <div class="modal-footer">
            <button class="btn-ghost" id="confirmCancel">Cancelar</button>
            <button class="btn-danger" id="confirmOk">Confirmar</button>
        </div>
    </div>
</div>

<script>
  window.APP_BASE_URL = '<?= BASE_URL ?>';
</script>
<script src="<?= BASE_URL ?: '' ?>/js/app.js"></script>
</body>
</html>
