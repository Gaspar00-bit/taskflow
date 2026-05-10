/* app.js — TaskFlow SPA logic */
(function () {
  'use strict';

  const BASE_URL = window.APP_BASE_URL || '';
  function withBase(url) {
    if (!url || url.startsWith('http://') || url.startsWith('https://') || url.startsWith('//')) {
      return url;
    }
    if (!BASE_URL) {
      return url;
    }
    if (url.startsWith(BASE_URL + '/')) {
      return url;
    }
    return url.startsWith('/') ? BASE_URL + url : BASE_URL + '/' + url;
  }

  /* ════════════════════════════════════════
     STATE
  ════════════════════════════════════════ */
  let allTasks     = [];
  let currentFilter = 'all';
  let mediaRecorder = null;
  let audioChunks   = [];
  let timerInterval = null;
  let recSeconds    = 0;
  let audioBlob     = null;

  /* ════════════════════════════════════════
     UTILS
  ════════════════════════════════════════ */
  function ajax(method, url, body = null, isFormData = false) {
    const opts = {
      method,
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    };
    if (body) {
      if (isFormData) {
        opts.body = body;
      } else {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
      }
    }
    return fetch(withBase(url), opts).then(r => r.json());
  }

  function toast(msg, type = 'success') {
    const t = document.getElementById('toast') || document.createElement('div');
    t.id = 'toast';
    t.className = 'toast-' + type;
    t.textContent = msg;
    document.body.appendChild(t);
    clearTimeout(t._timeout);
    t._timeout = setTimeout(() => t.remove(), 3500);
  }

  function formatBytes(b) {
    if (b < 1024) return b + ' B';
    if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
    return (b / 1048576).toFixed(1) + ' MB';
  }

  function formatDate(str) {
    if (!str) return '—';
    const d = new Date(str.replace(' ', 'T'));
    return d.toLocaleDateString('pt-PT', { day:'2-digit', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' });
  }

  function daysUntil(str) {
    if (!str) return null;
    const now = new Date();
    const due = new Date(str.replace(' ', 'T'));
    return (due - now) / 36e5; // hours
  }

  function dueDateClass(task) {
    if (task.status === 'concluida') return '';
    const h = daysUntil(task.due_date);
    if (h === null) return 'ok';
    if (h < 0) return 'overdue';
    if (h < 48) return 'near';
    return 'ok';
  }

  function urgencyLabel(u) {
    return { alta: '⚡ Alta', media: '◑ Média', baixa: '○ Baixa' }[u] || u;
  }

  function fileIcon(name, type) {
    if (type === 'audio') return '🎙';
    const ext = name.split('.').pop().toLowerCase();
    const map = { pdf:'📄', doc:'📝', docx:'📝', xls:'📊', xlsx:'📊', png:'🖼', jpg:'🖼', jpeg:'🖼', gif:'🖼', zip:'🗜', txt:'📃', mp4:'🎬' };
    return map[ext] || '📎';
  }

  /* ════════════════════════════════════════
     ALERTS ENGINE
  ════════════════════════════════════════ */
  function evaluateAlerts(tasks) {
    const banner = document.getElementById('alertBanner');
    const pending = tasks.filter(t => t.status === 'pendente');

    const overdue = pending.filter(t => daysUntil(t.due_date) < 0);
    const nearHigh = pending.filter(t => { const h = daysUntil(t.due_date); return h >= 0 && h < 24 && t.urgency === 'alta'; });
    const nearMed  = pending.filter(t => { const h = daysUntil(t.due_date); return h >= 0 && h < 48 && t.urgency === 'media'; });

    const lines = [];

    if (overdue.length) {
      lines.push({ cls: 'alert-alta', title: `🚨 ${overdue.length} tarefa(s) VENCIDA(S)!`, items: overdue.map(t => t.title) });
    }
    if (nearHigh.length) {
      lines.push({ cls: 'alert-alta', title: `⚡ ${nearHigh.length} tarefa(s) urgente(s) vencem em menos de 24h`, items: nearHigh.map(t => t.title) });
    }
    if (nearMed.length) {
      lines.push({ cls: 'alert-media', title: `⚠ ${nearMed.length} tarefa(s) de urgência média vencem em menos de 48h`, items: nearMed.map(t => t.title) });
    }

    if (!lines.length) { banner.className = 'alert-banner hidden'; return; }

    // Pick highest severity
    const top = lines[0];
    banner.className = 'alert-banner ' + top.cls;

    const allItems = lines.flatMap(l => l.items);
    banner.innerHTML =
      `<strong>${lines.map(l => l.title).join(' &nbsp;|&nbsp; ')}</strong>` +
      `<div class="alert-items">${allItems.map(i => `<span class="alert-item">${i}</span>`).join('')}</div>`;
  }

  /* ════════════════════════════════════════
     TASK LIST RENDERING
  ════════════════════════════════════════ */
  function applyFilter(tasks) {
    if (currentFilter === 'all')       return tasks;
    if (currentFilter === 'pendente')  return tasks.filter(t => t.status === 'pendente');
    if (currentFilter === 'concluida') return tasks.filter(t => t.status === 'concluida');
    if (currentFilter === 'alta')      return tasks.filter(t => t.urgency === 'alta' && t.status === 'pendente');
    return tasks;
  }

  function renderTasks(tasks) {
    const grid  = document.getElementById('taskGrid');
    const empty = document.getElementById('emptyState');
    const list  = applyFilter(tasks);

    // Clear cards only
    grid.querySelectorAll('.task-card').forEach(c => c.remove());

    if (!list.length) { empty.style.display = 'flex'; return; }
    empty.style.display = 'none';

    list.forEach((task, i) => {
      const ddClass = dueDateClass(task);
      const isPending = task.status === 'pendente';
      const card = document.createElement('div');
      card.className = `task-card urgency-${task.urgency} status-${task.status}`;
      card.style.animationDelay = (i * 40) + 'ms';
      card.dataset.id = task.id;

      card.innerHTML = `
        <div class="task-card-top">
          <div class="task-title">${escHtml(task.title)}</div>
          <span class="urgency-badge badge-${isPending ? task.urgency : 'done'}">
            ${isPending ? urgencyLabel(task.urgency) : '✓ Concluída'}
          </span>
        </div>
        ${task.description ? `<p class="task-desc">${escHtml(task.description)}</p>` : ''}
        <div class="task-meta">
          <span class="due-date ${ddClass}">
            ${ddClass === 'overdue' ? '🔴' : ddClass === 'near' ? '🟡' : '🟢'}
            ${formatDate(task.due_date)}
          </span>
          <span class="task-attachments">
            ${parseInt(task.file_count) > 0 ? `📎 ${task.file_count}` : ''}
            ${parseInt(task.audio_count) > 0 ? `🎙 ${task.audio_count}` : ''}
          </span>
        </div>
        <div class="task-actions">
          ${isPending ? `<button class="action-btn complete-btn" data-id="${task.id}">✓ Concluir</button>` : ''}
          ${isPending ? `<button class="action-btn edit-btn" data-id="${task.id}">✎ Editar</button>` : ''}
          <button class="action-btn files-btn" data-id="${task.id}">📎 Ficheiros</button>
          <button class="action-btn delete-btn" data-id="${task.id}">🗑</button>
        </div>
      `;
      grid.appendChild(card);
    });
  }

  function escHtml(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  function updateStats(stats) {
    document.getElementById('statTotal').textContent   = stats.total   || 0;
    document.getElementById('statPending').textContent = stats.pendente || 0;
    document.getElementById('statUrgent').textContent  = stats.urgente  || 0;
    document.getElementById('statDone').textContent    = stats.concluida || 0;
  }

  async function loadTasks() {
    try {
      const data = await ajax('GET', '/api/tasks');
      allTasks = data.tasks || [];
      renderTasks(allTasks);
      updateStats(data.stats || {});
      evaluateAlerts(allTasks);
    } catch {
      toast('Erro ao carregar tarefas', 'error');
    }
  }

  /* ════════════════════════════════════════
     MODAL HELPERS
  ════════════════════════════════════════ */
  function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
  function closeModal(id){ document.getElementById(id).classList.add('hidden'); }

  /* ════════════════════════════════════════
     TASK FORM MODAL
  ════════════════════════════════════════ */
  function openTaskModal(task = null) {
    const form    = document.getElementById('taskForm');
    const title   = document.getElementById('modalTitle');
    const taskId  = document.getElementById('taskId');
    const errEl   = document.getElementById('taskFormError');
    errEl.textContent = '';
    form.reset();

    if (task) {
      title.textContent = 'Editar Tarefa';
      taskId.value = task.id;
      document.getElementById('taskTitle').value   = task.title;
      document.getElementById('taskDesc').value    = task.description || '';
      document.getElementById('taskUrgency').value = task.urgency;
      // Format for datetime-local
      const d = new Date(task.due_date.replace(' ','T'));
      document.getElementById('taskDue').value = d.toISOString().slice(0,16);
    } else {
      title.textContent = 'Nova Tarefa';
      taskId.value = '';
      // Default: tomorrow
      const tmr = new Date(Date.now() + 86400000);
      document.getElementById('taskDue').value = tmr.toISOString().slice(0,16);
    }
    openModal('taskModal');
  }

  document.getElementById('btnNewTask').addEventListener('click', () => openTaskModal());
  document.getElementById('closeTaskModal').addEventListener('click', () => closeModal('taskModal'));
  document.getElementById('cancelTaskModal').addEventListener('click', () => closeModal('taskModal'));

  document.getElementById('taskModal').addEventListener('click', e => {
    if (e.target === e.currentTarget) closeModal('taskModal');
  });

  document.getElementById('taskForm').addEventListener('submit', async e => {
    e.preventDefault();
    const errEl   = document.getElementById('taskFormError');
    const form    = e.target;
    const btnText = form.querySelector('.btn-text');
    const btnLoad = form.querySelector('.btn-loader');
    errEl.textContent = '';
    btnText.classList.add('hidden');
    btnLoad.classList.remove('hidden');

    const taskId = document.getElementById('taskId').value;
    const fd = new FormData(form);

    try {
      const url = taskId ? `/api/tasks/${taskId}` : '/api/tasks';
      const data = await ajax('POST', url, fd, true);
      if (data.success) {
        closeModal('taskModal');
        toast(taskId ? 'Tarefa actualizada!' : 'Tarefa criada!');
        await loadTasks();
      } else {
        errEl.textContent = data.error || 'Erro.';
      }
    } catch {
      errEl.textContent = 'Erro de rede.';
    } finally {
      btnText.classList.remove('hidden');
      btnLoad.classList.add('hidden');
    }
  });

  /* ════════════════════════════════════════
     CARD DELEGATED EVENTS
  ════════════════════════════════════════ */
  document.getElementById('taskGrid').addEventListener('click', async e => {
    const btn = e.target.closest('[data-id]');
    if (!btn) return;
    const id = btn.dataset.id;

    if (btn.classList.contains('complete-btn')) {
      confirmAction('Marcar tarefa como concluída?', async () => {
        await ajax('POST', `/api/tasks/${id}/complete`);
        toast('Tarefa concluída! ✓');
        loadTasks();
      });
    }

    if (btn.classList.contains('edit-btn')) {
      const task = allTasks.find(t => String(t.id) === String(id));
      if (task) openTaskModal(task);
    }

    if (btn.classList.contains('files-btn')) {
      openFilesModal(id);
    }

    if (btn.classList.contains('delete-btn')) {
      confirmAction('Eliminar esta tarefa e todos os seus ficheiros?', async () => {
        await ajax('POST', `/api/tasks/${id}/delete`);
        toast('Tarefa eliminada.');
        loadTasks();
      });
    }
  });

  /* ════════════════════════════════════════
     CONFIRM MODAL
  ════════════════════════════════════════ */
  let _confirmCb = null;
  function confirmAction(text, cb) {
    document.getElementById('confirmText').textContent = text;
    _confirmCb = cb;
    openModal('confirmModal');
  }
  document.getElementById('confirmCancel').addEventListener('click', () => closeModal('confirmModal'));
  document.getElementById('confirmOk').addEventListener('click', () => {
    closeModal('confirmModal');
    if (_confirmCb) { _confirmCb(); _confirmCb = null; }
  });

  /* ════════════════════════════════════════
     FILES MODAL
  ════════════════════════════════════════ */
  function openFilesModal(taskId) {
    document.getElementById('filesTaskId').value = taskId;
    resetAudioUI();
    loadFiles(taskId);
    openModal('filesModal');
  }

  document.getElementById('closeFilesModal').addEventListener('click', () => closeModal('filesModal'));
  document.getElementById('closeFilesFooter').addEventListener('click', () => closeModal('filesModal'));
  document.getElementById('filesModal').addEventListener('click', e => {
    if (e.target === e.currentTarget) closeModal('filesModal');
  });

  async function loadFiles(taskId) {
    const list = document.getElementById('fileList');
    list.innerHTML = '<p class="no-files">A carregar...</p>';
    try {
      const data = await ajax('GET', `/api/tasks/${taskId}/files`);
      renderFileList(data.files || []);
    } catch {
      list.innerHTML = '<p class="no-files">Erro ao carregar.</p>';
    }
  }

  function renderFileList(files) {
    const list = document.getElementById('fileList');
    if (!files.length) { list.innerHTML = '<p class="no-files">Sem ficheiros anexados.</p>'; return; }
    list.innerHTML = files.map(f => `
      <div class="file-item" data-fid="${f.id}">
        <span class="file-icon">${fileIcon(f.original_name, f.type)}</span>
        <div class="file-info">
          <div class="file-name">${escHtml(f.original_name)}</div>
          <div class="file-size">${formatBytes(f.size)} · ${formatDate(f.created_at)}</div>
        </div>
        <div class="file-actions">
          ${f.type === 'audio'
            ? `<button class="file-btn play-btn" data-fid="${f.id}" data-name="${escHtml(f.original_name)}">▶ Ouvir</button>`
            : `<a class="file-btn" href="${withBase(`/files/${f.id}`)}" target="_blank">⬇ Ver</a>`
          }
          <button class="file-btn del-btn" data-fid="${f.id}">✕</button>
        </div>
      </div>
    `).join('');
  }

  /* File delete delegation */
  document.getElementById('fileList').addEventListener('click', async e => {
    const delBtn = e.target.closest('.del-btn');
    if (delBtn) {
      const fid = delBtn.dataset.fid;
      confirmAction('Eliminar este ficheiro?', async () => {
        await ajax('POST', `/api/files/${fid}/delete`);
        const tid = document.getElementById('filesTaskId').value;
        loadFiles(tid);
        loadTasks();
        toast('Ficheiro eliminado.');
      });
    }

    const playBtn = e.target.closest('.play-btn');
    if (playBtn) {
      const fid = playBtn.dataset.fid;
      // Open audio in new tab/play inline
      window.open(withBase(`/files/${fid}`), '_blank');
    }
  });

  /* ── DRAG & DROP ── */
  const uploadZone = document.getElementById('uploadZone');
  uploadZone.addEventListener('dragover', e => { e.preventDefault(); uploadZone.classList.add('drag-over'); });
  uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('drag-over'));
  uploadZone.addEventListener('drop', e => {
    e.preventDefault();
    uploadZone.classList.remove('drag-over');
    uploadFiles(e.dataTransfer.files);
  });

  document.getElementById('uploadTrigger').addEventListener('click', () => {
    document.getElementById('fileInput').click();
  });

  document.getElementById('fileInput').addEventListener('change', e => {
    uploadFiles(e.target.files);
    e.target.value = '';
  });

  async function uploadFiles(files) {
    const taskId = document.getElementById('filesTaskId').value;
    if (!taskId) return;
    const prog   = document.getElementById('uploadProgress');
    const fill   = document.getElementById('progressFill');
    const txt    = document.getElementById('progressText');
    const prompt = document.getElementById('uploadPrompt');

    prompt.classList.add('hidden');
    prog.classList.remove('hidden');

    for (let i = 0; i < files.length; i++) {
      const file = files[i];
      txt.textContent = `A enviar: ${file.name} (${i+1}/${files.length})`;
      fill.style.width = Math.round(((i) / files.length) * 100) + '%';

      const fd = new FormData();
      fd.append('file', file);
      try {
        const data = await ajax('POST', `/api/tasks/${taskId}/upload`, fd, true);
        if (!data.success) toast(data.error || 'Erro no upload', 'error');
      } catch {
        toast('Erro ao enviar ficheiro', 'error');
      }
    }

    fill.style.width = '100%';
    txt.textContent = 'Concluído!';
    setTimeout(() => {
      prog.classList.add('hidden');
      prompt.classList.remove('hidden');
    }, 800);

    loadFiles(taskId);
    loadTasks();
    toast('Ficheiro(s) enviado(s)!');
  }

  /* ════════════════════════════════════════
     AUDIO RECORDER
  ════════════════════════════════════════ */
  const btnRecord  = document.getElementById('btnRecord');
  const btnStop    = document.getElementById('btnStop');
  const recTimer   = document.getElementById('recTimer');
  const audioPreview = document.getElementById('audioPreview');
  const btnSave    = document.getElementById('btnSaveAudio');

  function resetAudioUI() {
    btnRecord.classList.remove('hidden', 'recording');
    btnStop.classList.add('hidden');
    recTimer.classList.add('hidden');
    audioPreview.classList.add('hidden');
    btnSave.classList.add('hidden');
    audioBlob = null;
    if (timerInterval) { clearInterval(timerInterval); timerInterval = null; }
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
      mediaRecorder.stop();
    }
  }

  function updateTimer() {
    recSeconds++;
    const m = String(Math.floor(recSeconds / 60)).padStart(2, '0');
    const s = String(recSeconds % 60).padStart(2, '0');
    recTimer.textContent = `${m}:${s}`;
  }

  btnRecord.addEventListener('click', async () => {
    if (!navigator.mediaDevices) {
      toast('Microfone não disponível neste browser', 'error'); return;
    }
    try {
      const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      audioChunks = [];
      recSeconds  = 0;
      mediaRecorder = new MediaRecorder(stream);
      mediaRecorder.ondataavailable = e => { if (e.data.size > 0) audioChunks.push(e.data); };
      mediaRecorder.onstop = () => {
        audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
        audioPreview.src = URL.createObjectURL(audioBlob);
        audioPreview.classList.remove('hidden');
        btnSave.classList.remove('hidden');
        stream.getTracks().forEach(t => t.stop());
      };
      mediaRecorder.start();
      btnRecord.classList.add('recording');
      btnStop.classList.remove('hidden');
      recTimer.classList.remove('hidden');
      timerInterval = setInterval(updateTimer, 1000);
    } catch {
      toast('Sem permissão para o microfone', 'error');
    }
  });

  btnStop.addEventListener('click', () => {
    if (mediaRecorder) mediaRecorder.stop();
    clearInterval(timerInterval);
    btnRecord.classList.remove('recording');
    btnStop.classList.add('hidden');
    recTimer.classList.add('hidden');
  });

  btnSave.addEventListener('click', async () => {
    if (!audioBlob) return;
    const taskId = document.getElementById('filesTaskId').value;
    btnSave.disabled = true;
    btnSave.textContent = 'A guardar...';

    const reader = new FileReader();
    reader.onload = async () => {
      const fd = new FormData();
      fd.append('audio_blob', reader.result);
      try {
        const data = await ajax('POST', `/api/tasks/${taskId}/upload`, fd, true);
        if (data.success) {
          toast('Áudio guardado! 🎙');
          resetAudioUI();
          loadFiles(taskId);
          loadTasks();
        } else {
          toast(data.error || 'Erro', 'error');
        }
      } catch {
        toast('Erro ao guardar áudio', 'error');
      } finally {
        btnSave.disabled = false;
        btnSave.textContent = '💾 Guardar gravação';
      }
    };
    reader.readAsDataURL(audioBlob);
  });

  /* ════════════════════════════════════════
     SIDEBAR FILTERS
  ════════════════════════════════════════ */
  document.querySelectorAll('.nav-item').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.nav-item').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      currentFilter = btn.dataset.filter;
      renderTasks(allTasks);
    });
  });

  /* ════════════════════════════════════════
     PERIODIC ALERT CHECK (every 60s)
  ════════════════════════════════════════ */
  setInterval(() => evaluateAlerts(allTasks), 60000);

  /* ════════════════════════════════════════
     INIT
  ════════════════════════════════════════ */
  loadTasks();
})();
