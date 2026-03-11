<?php $apiBasePath = $apiBasePath ?? '/admin/archivio-eventi'; ?>
<div class="row">
	<div class="col-md-12">
		<div class="d-flex justify-content-between align-items-center">
			<h1>
				<i class="bi bi-calendar-event"></i>
				Gestione Eventi
			</h1>
			<!--button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newEventModal">
                <i class="bi bi-plus-circle"></i>
                Nuovo Evento
            </button-->
		</div>
	</div>
</div>

<div class="row mb-4">
	<div class="col-md-4">
		<div class="input-group">
			<span class="input-group-text">
				<i class="bi bi-search"></i>
			</span>
			<input type="text" class="form-control" placeholder="Cerca eventi..." id="searchInput">
		</div>
	</div>
	<!--div class="col-md-3">
        <select class="form-select" id="filterType">
            <option value="">Tutti i tipi</option>
            <option value="presenza">In presenza</option>
            <option value="virtuale">Virtuale</option>
        </select>
    </div-->
	<div class="col-md-4">
		<select class="form-select" id="filterStatus">
			<option value="">Tutti gli stati</option>
			<!--option value="attivo">Attivi</option-->
			<option value="passato">Passati</option>
			<option value="futuro">Futuri</option>
			<option value="archiviati">Archiviati</option>
		</select>
	</div>
</div>

<div class="row">
	<div class="col-12">
		<div class="card">
			<div class="card-header">
				<h5 class="mb-0">
					<i class="bi bi-list-ul"></i>
					Lista Eventi
				</h5>
			</div>
			<div class="card-body">
				<div class="table-responsive">
					<table class="table table-striped table-hover" data-sort-table="archive-events">
						<thead>
							<tr>
								<th data-sort-key="id" class="sortable" role="button" tabindex="0" aria-sort="none">
									ID
									<i class="bi sort-indicator ms-1 d-none"></i>
								</th>
								<th data-sort-key="nome" class="sortable" role="button" tabindex="0" aria-sort="none">
									Nome Evento
									<i class="bi sort-indicator ms-1 d-none"></i>
								</th>
								<th data-sort-key="data" class="sortable" role="button" tabindex="0" aria-sort="none">
									Data e Ora
									<i class="bi sort-indicator ms-1 d-none"></i>
								</th>
								<th data-sort-key="iscrizioni" class="sortable" role="button" tabindex="0" aria-sort="none">
									Iscrizioni
									<i class="bi sort-indicator ms-1 d-none"></i>
								</th>
								<th data-sort-key="checkins" class="sortable" role="button" tabindex="0" aria-sort="none">
									Checkins
									<i class="bi sort-indicator ms-1 d-none"></i>
								</th>
								<th data-sort-key="stato" class="sortable" role="button" tabindex="0" aria-sort="none">
									Stato
									<i class="bi sort-indicator ms-1 d-none"></i>
								</th>
								<th>Azioni</th>
							</tr>
						</thead>
						<tbody id="eventsTable"></tbody>
					</table>
				</div>
				<nav class="mt-3" aria-label="Paginazione eventi">
					<ul class="pagination justify-content-center" id="eventsPagination"></ul>
				</nav>
			</div>
		</div>
	</div>
</div>

<!-- New Event Modal -->
<div class="modal fade" id="newEventModal" tabindex="-1">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">
					<i class="bi bi-plus-circle"></i>
					Nuovo Evento
				</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
			</div>
			<div class="modal-body">
				<form id="newEventForm">
					<div class="row">
						<div class="col-md-8">
							<div class="mb-3">
								<label for="nome" class="form-label">Nome Evento *</label>
								<input type="text" class="form-control" id="nome" name="nome" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="mb-3">
								<label for="categoria" class="form-label">Categoria *</label>
								<input type="text" class="form-control" id="categoria" name="categoria" required>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<div class="mb-3">
								<label for="dataEvento" class="form-label">Data e Ora *</label>
								<input type="datetime-local" class="form-control" id="dataEvento" name="dataEvento" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="mb-3">
								<label for="tipo" class="form-label">Tipo Evento *</label>
								<select class="form-select" id="tipo" name="tipo" required>
									<option value="">Seleziona tipo</option>
									<option value="presenza">In presenza</option>
									<option value="virtuale">Virtuale</option>
								</select>
							</div>
						</div>
					</div>
				</form>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
				<button type="button" class="btn btn-primary" onclick="saveNewEvent()">
					<i class="bi bi-check-circle"></i>
					Crea Evento
				</button>
			</div>
		</div>
	</div>
</div>

<!-- Edit Event Modal -->
<div class="modal fade" id="editEventModal" tabindex="-1">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">
					<i class="bi bi-pencil-square"></i>
					Modifica Evento
				</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
			</div>
			<div class="modal-body">
				<form id="editEventForm">
					<input type="hidden" id="edit_id" name="id">
					<div class="row">
						<div class="col-md-8">
							<div class="mb-3">
								<label for="edit_nome" class="form-label">Nome Evento *</label>
								<input type="text" class="form-control" id="edit_nome" name="nome" required>
							</div>
						</div>
						<div class="col-md-4">
							<div class="mb-3">
								<label for="edit_categoria" class="form-label">Categoria *</label>
								<input type="text" class="form-control" id="edit_categoria" name="categoria" required>
							</div>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<div class="mb-3">
								<label for="edit_dataEvento" class="form-label">Data e Ora *</label>
								<input type="datetime-local" class="form-control" id="edit_dataEvento" name="dataEvento" required>
							</div>
						</div>
						<div class="col-md-6">
							<div class="mb-3">
								<label for="edit_tipo" class="form-label">Tipo Evento *</label>
								<select class="form-select" id="edit_tipo" name="tipo" required>
									<option value="">Seleziona tipo</option>
									<option value="presenza">In presenza</option>
									<option value="virtuale">Virtuale</option>
								</select>
							</div>
						</div>
					</div>
				</form>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
				<button type="button" class="btn btn-primary" onclick="saveEditedEvent()">
					<i class="bi bi-check-circle"></i>
					Salva Modifiche
				</button>
			</div>
		</div>
	</div>

</div>

<style>
	/* Custom styles for dropdown actions */
	.dropdown-toggle::after {
		display: none;
	}

	.dropdown-menu {
		min-width: 180px;
		box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.1);
		border: 1px solid rgba(0, 0, 0, 0.1);
	}

	.dropdown-item {
		padding: 0.5rem 1rem;
		font-size: 1rem;
	}

	.dropdown-item:hover {
		background-color: #f8f9fa;
	}

	.dropdown-item.text-danger:hover {
		background-color: #f8d7da;
		color: #721c24;
	}

	.dropdown-item i {
		width: 16px;
	}

	/* Ensure dropdown button has consistent width */
	.dropdown .btn {
		width: 32px;
		height: 32px;
		display: flex;
		align-items: center;
		justify-content: center;
	}

	th.sortable {
		cursor: pointer;
		user-select: none;
	}

	th.sortable:focus {
		outline: none;
	}

	th.sortable:focus-visible {
		box-shadow: inset 0 -2px 0 rgba(13, 110, 253, 0.45);
	}

	th.sortable .sort-indicator {
		transition: opacity 0.2s ease;
	}
</style>

<script>
    const apiBasePath = <?php echo json_encode($apiBasePath, JSON_UNESCAPED_SLASHES); ?>;
	const isAdminContext = (typeof window !== 'undefined' && window.location && typeof window.location.pathname === 'string' && window.location.pathname.indexOf('/admin') === 0)
	    || (typeof apiBasePath === 'string' && apiBasePath.indexOf('/admin') === 0);
	const registrationsPath = isAdminContext ? '/admin/iscrizioni' : '/iscrizioni';
	let eventsPage = 1;
	const eventsPerPage = 10;
	// Mappa eventi correnti (per precompilare la modale di edit)
	const eventsMap = {};
	let archiveEventsSortField = null;
	let archiveEventsSortDir = 'asc';

	function parseArchiveEventDate(value) {
		if (!value) return null;
		let iso = value;
		if (typeof iso === 'string' && iso.indexOf(' ') > -1 && iso.indexOf('T') === -1) iso = iso.replace(' ', 'T');
		const time = Date.parse(iso);
		return Number.isNaN(time) ? null : time;
	}

	function getArchiveEventStatus(ev) {
		const archivedAt = ev && (ev.archivedAt ?? ev.archived_at ?? ev.archived ?? null);
		if (archivedAt) return 'archiviato';
		const eventTime = parseArchiveEventDate(ev && (ev.dataEvento ?? ev.date ?? ev.datetime ?? ''));
		if (eventTime !== null && eventTime > Date.now()) return 'futuro';
		return 'passato';
	}
	function updateArchiveEventsSortIndicators() {
		const headers = document.querySelectorAll('[data-sort-table="archive-events"] th.sortable');
		headers.forEach(th => {
			const key = th.getAttribute('data-sort-key');
			const indicator = th.querySelector('.sort-indicator');
			if (key && key === archiveEventsSortField) {
				th.setAttribute('aria-sort', archiveEventsSortDir === 'desc' ? 'descending' : 'ascending');
				if (indicator) {
					indicator.classList.remove('d-none', 'bi-arrow-up-short', 'bi-arrow-down-short');
					indicator.classList.add(archiveEventsSortDir === 'desc' ? 'bi-arrow-down-short' : 'bi-arrow-up-short');
				}
			} else {
				th.setAttribute('aria-sort', 'none');
				if (indicator) {
					indicator.classList.add('d-none');
					indicator.classList.remove('bi-arrow-up-short', 'bi-arrow-down-short');
				}
			}
		});
	}

	function renderArchiveEventsRows(list) {
		const tbody = document.getElementById('eventsTable');
		if (!tbody) return;
		if (!Array.isArray(list) || list.length === 0) {
			tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Nessun evento trovato</td></tr>';
			updateArchiveEventsSortIndicators();
			return;
		}
		tbody.innerHTML = list.map(buildEventRowHtml).join('');
		updateArchiveEventsSortIndicators();
	}

	function handleArchiveEventsSort(th) {
		const key = th ? th.getAttribute('data-sort-key') : null;
		if (!key) return;
		if (archiveEventsSortField === key) {
			if (archiveEventsSortDir === 'asc') {
				archiveEventsSortDir = 'desc';
			} else {
				archiveEventsSortField = null;
				archiveEventsSortDir = 'asc';
			}
		} else {
			archiveEventsSortField = key;
			archiveEventsSortDir = 'asc';
		}
		eventsPage = 1;
		updateArchiveEventsSortIndicators();
		filterEvents();
	}

	function initArchiveEventsSortControls() {
		const headers = document.querySelectorAll('[data-sort-table="archive-events"] th.sortable');
		headers.forEach(th => {
			th.addEventListener('click', () => handleArchiveEventsSort(th));
			th.addEventListener('keydown', (event) => {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					handleArchiveEventsSort(th);
				}
			});
		});
		updateArchiveEventsSortIndicators();
	}

	function viewEvent(eventID) {
		const url = `${registrationsPath}?eventId=${eventID}`;
		window.location.href = url;
	}

	function editEvent(eventId) {
		// Recupera dati evento dalla mappa (se presente)
		const ev = eventsMap[eventId];
		if (!ev) {
			// Se non in mappa, mostra modale vuota con solo ID per sicurezza (fallback)
			document.getElementById('edit_id').value = eventId;
			document.getElementById('edit_nome').value = '';
			document.getElementById('edit_categoria').value = '';
			document.getElementById('edit_dataEvento').value = '';
			document.getElementById('edit_tipo').value = '';
		} else {
			document.getElementById('edit_id').value = ev.ID ?? ev.id ?? eventId;
			document.getElementById('edit_nome').value = ev.nome ?? ev.name ?? '';
			document.getElementById('edit_categoria').value = ev.categoria ?? ev.category ?? '';
			document.getElementById('edit_dataEvento').value = toInputLocal(ev.dataEvento ?? ev.date ?? '');
			const t = (ev.tipo ?? ev.type ?? '').toString().trim().toLowerCase();
			document.getElementById('edit_tipo').value = t === 'presenza' || t === 'virtuale' ? t : '';
		}

		const modalEl = document.getElementById('editEventModal');
		const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
		modal.show();
	}

	function viewRegistrations(eventId) {
		window.location.href = '/events/' + eventId + '/checkins';
	}

	// Rimosso: gestione manuale token da UI (token iniettato dal server)

	function saveNewEvent() {
		const form = document.getElementById('newEventForm');
		const formData = new FormData(form);

		// Convert to JSON format expected by API
		const eventData = {
			nome: formData.get('nome'),
			dataEvento: formData.get('dataEvento'),
			categoria: formData.get('categoria'),
			tipo: formData.get('tipo')
		};

		fetch('/events', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json'
				},
				body: JSON.stringify(eventData)
			})
			.then(response => response.json())
			.then(data => {
				if (data.success) {
					alert('Evento creato con successo!');
					location.reload();
				} else {
					alert('Errore: ' + (data.error || 'Errore sconosciuto'));
				}
			})
			.catch(error => {
				console.error('Error:', error);
				alert('Errore durante la creazione dell\'evento');
			});
	}

	// Search and filter functionality
	document.getElementById('searchInput').addEventListener('input', () => {
		eventsPage = 1;
		filterEvents();
	});
	//document.getElementById('filterType').addEventListener('change', () => { eventsPage = 1; filterEvents(); });
	document.getElementById('filterStatus').addEventListener('change', () => {
		eventsPage = 1;
		filterEvents();
	});

	document.addEventListener('DOMContentLoaded', function() {
		// Carica la prima pagina (10 elementi) al load
		initArchiveEventsSortControls();
		filterEvents();
	});

	// Util per prevenire XSS quando si inseriscono stringhe in HTML
	function escapeHtml(str) {
		if (str === null || str === undefined) return '';
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function formatDateTime(value) {
		if (!value) return '';
		// Supporta sia "YYYY-MM-DDTHH:mm" sia "YYYY-MM-DD HH:mm:ss"
		let iso = value;
		if (typeof iso === 'string' && iso.indexOf(' ') > -1 && iso.indexOf('T') === -1) {
			iso = iso.replace(' ', 'T');
		}
		const d = new Date(iso);
		if (isNaN(d.getTime())) return escapeHtml(value);
		const pad = n => (n < 10 ? '0' + n : n);
		return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
	}

	// Converte stringa data da DB/ISO a formato richiesto da input type="datetime-local"
	function toInputLocal(value) {
		if (!value) return '';
		let s = value;
		if (typeof s === 'string') {
			if (s.indexOf(' ') > -1 && s.indexOf('T') === -1) s = s.replace(' ', 'T');
			// rimuovi secondi, se presenti
			if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/.test(s)) s = s.slice(0, 16);
		}
		const d = new Date(s);
		if (isNaN(d.getTime())) return '';
		const pad = n => (n < 10 ? '0' + n : n);
		return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
	}

	function buildEventRowHtml(ev) {
		const id = ev.ID ?? ev.id ?? '';
		const nome = escapeHtml(ev.nome ?? ev.name ?? '');
		const dataEvento = ev.dataEvento ?? ev.date ?? '';
		const categoria = escapeHtml(ev.categoria ?? ev.category ?? '');
		const tipo = (ev.tipo ?? ev.type ?? '').toString();
		const tipoLabel = escapeHtml(tipo);
		const iscrizioniCount = Number(ev.iscrizioni_count ?? ev.iscrizioni ?? ev.registrations_count ?? 0) || 0;
		const checkinsValidi = Number(ev.checkins_validi ?? ev.checkins_valid ?? ev.checkinsCompletati ?? 0) || 0;
		const checkinsNa = Number(ev.checkins_na ?? ev.checkinsNonAssegnati ?? ev.checkins_na_count ?? 0) || 0;
		const checkinsLabel = `${checkinsValidi}/${checkinsNa}`;
		const status = getArchiveEventStatus(ev);
		const statusLabel = status.charAt(0).toUpperCase() + status.slice(1);

		const typeBadgeClass = tipo.trim().toLowerCase() === 'presenza' ? 'bg-primary' : 'bg-secondary';
		let statusBadgeClass = 'bg-secondary';
		if (status === 'futuro') {
			statusBadgeClass = 'bg-warning text-dark';
		} else if (status === 'archiviato') {
			statusBadgeClass = 'bg-dark';
		}

		return `
        <tr>
            <td>${id}</td>
            <td><strong>${nome}</strong></td>
            <td>${formatDateTime(dataEvento)}</td>
            <!--td><span class="badge bg-info">${categoria}</span></td-->
            <!--td><span class="badge ${typeBadgeClass}">${tipoLabel}</span></td-->
            <td><span class="badge bg-success">${iscrizioniCount}</span></td>
			<td><span class="badge bg-info text-dark">${checkinsLabel}</span></td>
            <td><span class="badge ${statusBadgeClass}">${statusLabel}</span></td>
            <td>
                <button class="btn btn-sm btn-outline-primary" title='Iscritti' type="button" onclick="viewEvent(${id})">
                    <i class="bi bi-people"></i>
                </button>
                <button class="btn btn-sm btn-outline-dark" title='Modifica evento' type="button" onclick="editEvent(${id})">
                    <i class="bi bi-pencil-square"></i>
                </button>
            </td>
        </tr>
    `;
	}

	function filterEvents() {
		const q = document.getElementById('searchInput').value.trim();
		//const filterType = document.getElementById('filterType').value;
		const filterStatus = document.getElementById('filterStatus').value;
		const tbody = document.getElementById('eventsTable');

		// Stato di caricamento
		tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Caricamento...</td></tr>';

		const params = new URLSearchParams();
		if (q) params.set('search', q);
		//if (filterType) params.set('type', filterType);
		if (filterStatus) params.set('status', filterStatus);
		if (archiveEventsSortField) {
			params.set('sort', archiveEventsSortField);
			params.set('direction', archiveEventsSortDir);
		}

		// Esegue richiesta asincrona: si assume un endpoint GET /events che restituisce JSON
		params.set('page', String(eventsPage));
		const url = apiBasePath + (params.toString() ? ('?' + params.toString()) : '');

		// Recupera API token dal cookie inviato dal server
		function getApiToken() {
			try {
				const cookieStr = document.cookie || '';
				if (cookieStr) {
					const parts = cookieStr.split(';');
					for (const p of parts) {
						const [k, ...rest] = p.trim().split('=');
						if (!k) continue;
						if (k === 'apiToken' || k === 'API_TOKEN') {
							return decodeURIComponent(rest.join('='));
						}
					}
				}
			} catch (e) {
				/* ignore */
			}
			return null;
		}

		const headers = {
			'Accept': 'application/json'
		};
		const token = getApiToken();
		if (token) headers['Authorization'] = `Bearer ${token}`;

		fetch(url, {
				headers
			})
			.then(resp => {
				if (!resp.ok) throw new Error('Errore rete ' + resp.status);
				return resp.json();
			})
			.then(data => {
				const list = Array.isArray(data) ? data : (data.items || data.events || []);
				window._archiveEventsCache = list;

				if (!Array.isArray(list) || list.length === 0) {
					renderArchiveEventsRows(list);
					return;
				}

				// Popola mappa eventi corrente
				for (const ev of list) {
					const id = ev.ID ?? ev.id;
					if (id != null) {
						eventsMap[id] = ev;
					}
				}

				renderArchiveEventsRows(list);

				// Pagination
				const total = data && typeof data === 'object' ? (data.total ?? list.length) : list.length;
				const page = data && typeof data === 'object' ? (data.page ?? eventsPage) : eventsPage;
				const per = data && typeof data === 'object' ? (data.per_page ?? eventsPerPage) : eventsPerPage;
				renderEventsPagination(total, page, per);
			})
			.catch(err => {
				console.error('filterEvents error:', err);
				tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Errore durante il caricamento</td></tr>';
			});
	}

	function renderEventsPagination(total, page, per) {
		const ul = document.getElementById('eventsPagination');
		if (!ul) return;
		const pages = Math.max(1, Math.ceil(total / per));
		ul.innerHTML = '';
		const mk = (label, p, disabled = false, active = false) =>
			`<li class="page-item ${disabled?'disabled':''} ${active?'active':''}"><a class="page-link ${active?'bg-primary text-white':'text-dark'}" href="#" data-page="${p}">${label}</a></li>`;
		ul.insertAdjacentHTML('beforeend', mk('«', Math.max(1, page - 1), page <= 1, false));
		for (let i = 1; i <= pages; i++) {
			ul.insertAdjacentHTML('beforeend', mk(String(i), i, false, i === page));
		}
		ul.insertAdjacentHTML('beforeend', mk('»', Math.min(pages, page + 1), page >= pages, false));
		ul.querySelectorAll('a.page-link').forEach(a => a.addEventListener('click', (e) => {
			e.preventDefault();
			const p = parseInt(a.getAttribute('data-page')) || 1;
			if (p === eventsPage) return;
			eventsPage = p;
			filterEvents();
		}));
	}

	// Salvataggio modifiche evento
	function saveEditedEvent() {
		const form = document.getElementById('editEventForm');
		const id = form.querySelector('#edit_id').value;
		const payload = {
			nome: form.querySelector('#edit_nome').value.trim(),
			categoria: form.querySelector('#edit_categoria').value.trim(),
			dataEvento: form.querySelector('#edit_dataEvento').value,
			tipo: form.querySelector('#edit_tipo').value
		};

		if (!id) {
			alert('ID evento mancante.');
			return;
		}
		if (!payload.nome || !payload.categoria || !payload.dataEvento || !payload.tipo) {
			alert('Compila tutti i campi obbligatori.');
			return;
		}

		// Recupera token da cookie per Authorization
		function getApiToken() {
			try {
				const cookieStr = document.cookie || '';
				if (cookieStr) {
					const parts = cookieStr.split(';');
					for (const p of parts) {
						const [k, ...rest] = p.trim().split('=');
						if (!k) continue;
						if (k === 'apiToken' || k === 'API_TOKEN') {
							return decodeURIComponent(rest.join('='));
						}
					}
				}
			} catch (e) {
				/* ignore */
			}
			return null;
		}

		const headers = {
			'Content-Type': 'application/json',
			'Accept': 'application/json'
		};
		const token = getApiToken();
		if (token) headers['Authorization'] = `Bearer ${token}`;

		fetch(`/events/${id}`, {
				method: 'PUT',
				headers,
				body: JSON.stringify(payload)
			})
			.then(r => r.json())
			.then(data => {
				if (data && data.success) {
					// Chiudi modale e ricarica lista
					const modalEl = document.getElementById('editEventModal');
					const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
					modal.hide();
					// Aggiorna la tabella
					filterEvents();
				} else {
					alert('Errore salvataggio: ' + (data && (data.error || data.message) || 'Errore sconosciuto'));
				}
			})
			.catch(err => {
				console.error('saveEditedEvent error:', err);
				alert("Errore durante l'aggiornamento dell'evento");
			});
	}
</script>
