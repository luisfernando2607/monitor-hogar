// ============================================================
// app.js — Monitor Hogar
// Comportamiento global del layout y helpers JS
// ============================================================

// ---- Sidebar toggle ----
(function initSidebar() {
  const sidebar     = document.getElementById('sidebar');
  const toggleBtn   = document.getElementById('btnSidebarToggle');   // botón colapsar (desktop)
  const mobileBtn   = document.getElementById('btnMobileMenu');       // botón hamburguesa (mobile)

  if (!sidebar) return;

  const COLLAPSED_KEY = 'mh-sidebar-collapsed';

  // Restaurar estado de colapso (solo desktop)
  if (window.innerWidth >= 992 && localStorage.getItem(COLLAPSED_KEY) === '1') {
    sidebar.classList.add('collapsed');
  }

  // Toggle colapso desktop
  if (toggleBtn) {
    // Sincronizar ícono al cargar
    const icon = toggleBtn.querySelector('i');
    if (icon) {
      icon.className = sidebar.classList.contains('collapsed')
        ? 'bi bi-chevron-right'
        : 'bi bi-chevron-left';
    }

    toggleBtn.addEventListener('click', () => {
      if (window.innerWidth < 992) {
        // En mobile el botón del footer colapsa igual que hamburguesa
        sidebar.classList.toggle('show');
        return;
      }
      sidebar.classList.toggle('collapsed');
      const isCollapsed = sidebar.classList.contains('collapsed');
      localStorage.setItem(COLLAPSED_KEY, isCollapsed ? '1' : '0');

      const ic = toggleBtn.querySelector('i');
      if (ic) ic.className = isCollapsed ? 'bi bi-chevron-right' : 'bi bi-chevron-left';
    });
  }

  // Hamburguesa mobile
  if (mobileBtn) {
    mobileBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      sidebar.classList.toggle('show');
    });
  }

  // Overlay: click fuera cierra sidebar en mobile
  document.addEventListener('click', (e) => {
    if (window.innerWidth >= 992) return;
    const isOutside = !sidebar.contains(e.target) &&
                      !(mobileBtn && mobileBtn.contains(e.target));
    if (isOutside && sidebar.classList.contains('show')) {
      sidebar.classList.remove('show');
    }
  });

  // Al redimensionar: quitar 'show' si vuelve a desktop
  window.addEventListener('resize', () => {
    if (window.innerWidth >= 992) {
      sidebar.classList.remove('show');
    }
  });
})();

// ---- Toast helper ----
function toast(type, message) {
  const colors = {
    success: '#34d399',
    error:   '#f87171',
    warning: '#fbbf24',
    info:    '#38bdf8',
  };
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      toast: true,
      position: 'bottom-end',
      icon: type,
      title: message,
      showConfirmButton: false,
      timer: 3500,
      timerProgressBar: true,
      background: '#131b27',
      color: '#e2e8f0',
      iconColor: colors[type] || '#94a3b8',
      customClass: { popup: 'mh-toast' },
    });
  } else {
    console.log(`[${type.toUpperCase()}]`, message);
  }
}

// ---- Confirm delete helper ----
async function confirmDelete(text = '¿Estás seguro?') {
  if (typeof Swal === 'undefined') return window.confirm(text);
  const result = await Swal.fire({
    title: '¿Eliminar?',
    text,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#f87171',
    cancelButtonColor: '#475569',
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    background: '#131b27',
    color: '#e2e8f0',
  });
  return result.isConfirmed;
}

// ---- Badge helpers (usados en múltiples páginas) ----
function eventTypeBadge(type) {
  const map = {
    internet: '<span class="badge bg-info"><i class="bi bi-wifi me-1"></i>Internet</span>',
    luz:      '<span class="badge bg-warning text-dark"><i class="bi bi-lightning-charge me-1"></i>Luz</span>',
    otro:     '<span class="badge bg-secondary"><i class="bi bi-three-dots me-1"></i>Otro</span>',
  };
  return map[type] || `<span class="badge bg-secondary">${type}</span>`;
}

function eventStatusBadge(status) {
  if (status === 'activo') return '<span class="badge badge-activo">Activo</span>';
  return '<span class="badge badge-resuelto">Resuelto</span>';
}

function deviceIcon(type) {
  const map = {
    router:   'bi-router',
    pc:       'bi-pc-display',
    laptop:   'bi-laptop',
    phone:    'bi-phone',
    tablet:   'bi-tablet',
    tv:       'bi-tv',
    smart_tv: 'bi-tv',
    printer:  'bi-printer',
    camera:   'bi-camera-video',
    other:    'bi-hdd-network',
    otro:     'bi-hdd-network',
  };
  return map[type] || 'bi-hdd-network';
}

// ---- Ping button (topbar) ----
(function initPingBtn() {
  const btn = document.getElementById('btnPingNow');
  if (!btn) return;

  btn.addEventListener('click', async () => {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    try {
      const APP_URL = window.APP_URL || '';
      const res = await axios.post(`${APP_URL}/api/network.php`, { action: 'ping' });
      const d   = res.data;
      toast(
        d.status === 'online' ? 'success' : 'error',
        d.status === 'online' ? `✅ Online · ${d.latency_ms}ms` : '❌ Sin conexión'
      );
    } catch (e) {
      toast('error', 'Error al verificar conexión');
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-wifi"></i>';
    }
  });
})();

// ---- Modal Nuevo / Editar Evento (global) ----
(function initNewEventModal() {
  const form = document.getElementById('formNewEvent');
  if (!form) return;

  // Highlight del tipo seleccionado
  function syncTypeButtons() {
    document.querySelectorAll('input[name="eventType"]').forEach(radio => {
      const btn = radio.nextElementSibling;
      if (!btn) return;
      if (radio.checked) {
        btn.style.background    = 'rgba(56,189,248,0.12)';
        btn.style.borderColor   = 'var(--accent-blue)';
        btn.style.color         = 'var(--accent-blue)';
      } else {
        btn.style.background    = '';
        btn.style.borderColor   = '';
        btn.style.color         = '';
      }
    });
  }

  // Inicializar y escuchar cambios
  document.querySelectorAll('input[name="eventType"]').forEach(radio => {
    radio.addEventListener('change', syncTypeButtons);
  });
  syncTypeButtons();

  // Envío del formulario
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const submitBtn = form.querySelector('[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando...';

    const eventIdVal = document.getElementById('eventId')?.value?.trim();
    const payload = {
      action:      eventIdVal ? 'update' : 'create',
      id:          eventIdVal || null,
      type:        document.querySelector('input[name="eventType"]:checked')?.value || 'otro',
      description: document.getElementById('eventDescription')?.value?.trim(),
      notes:       document.getElementById('eventNotes')?.value?.trim(),
    };

    if (!payload.description) {
      toast('warning', 'La descripción es obligatoria');
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="bi bi-save me-1"></i>Guardar evento';
      return;
    }

    try {
      const APP_URL_val = window.APP_URL || '';
      const res = await axios.post(`${APP_URL_val}/api/events.php`, payload);
      if (res.data.success) {
        const modal = bootstrap.Modal.getInstance(document.getElementById('modalNewEvent'));
        modal?.hide();
        toast('success', payload.action === 'create' ? '✅ Evento registrado' : '✅ Evento actualizado');
        form.reset();
        syncTypeButtons();
        // Recargar tabla de eventos si está disponible en la página
        if (typeof loadEvents === 'function') loadEvents();
      } else {
        toast('error', res.data.message || 'Error al guardar el evento');
      }
    } catch (err) {
      toast('error', 'Error de conexión');
    } finally {
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="bi bi-save me-1"></i>Guardar evento';
    }
  });

  // Limpiar form al abrir en modo "nuevo" (cuando se usa el botón del topbar)
  const modalEl = document.getElementById('modalNewEvent');
  modalEl?.addEventListener('show.bs.modal', (e) => {
    // Solo resetear si el trigger es el botón "Nuevo evento" (no edición programática)
    if (e.relatedTarget) {
      form.reset();
      const idField = document.getElementById('eventId');
      if (idField) idField.value = '';
      syncTypeButtons();
      // Restaurar título del modal
      const title = document.getElementById('modalNewEventLabel');
      if (title) title.innerHTML = '<i class="bi bi-plus-circle me-2 text-warning"></i>Nuevo evento';
    }
  });
})();
