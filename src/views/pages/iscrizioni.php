<?php
$apiBasePath = $apiBasePath ?? '/admin/iscrizioni';
$showBackButton = strpos($apiBasePath, 'admin/') === false;
?>

<div class="row">
    <div class="col-md-12">
        <?php if ($showBackButton): ?>
            <a href="/" class="btn btn-outline-secondary mb-3">
                <i class="bi bi-arrow-left"></i>
                Torna alla home
            </a>
        <?php endif; ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h1>
                <i class="bi bi-person-plus"></i>
                Gestione Iscrizioni
            </h1>
            <div class="d-flex align-items-center gap-2">
                <button id="openNewRegistrationBtn" type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newRegistrationModal">
                    <i class="bi bi-person-plus"></i>
                    Aggiungi Iscrizione
                </button>
                <?php if (!$showBackButton): ?>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-download"></i>
                            Esporta
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><button class="dropdown-item" type="button" onclick="exportRegistrations('csv')"><i class="bi bi-file-earmark-text me-2"></i>CSV</button></li>
                            <li><button class="dropdown-item" type="button" onclick="exportRegistrations('xlsx')"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Excel</button></li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="input-group">
            <span class="input-group-text">
                <i class="bi bi-search"></i>
            </span>
            <input type="text" class="form-control" placeholder="Cerca per nome, email, azienda..." id="searchInput">
        </div>
    </div>
    <div class="col-md-3">
        <select class="form-select" id="filterEvent">
            <option value="">Tutti gli eventi</option>
            <?php if (!empty($events)): ?>
                <?php
                $selectedEventId = isset($_GET['eventId']) ? $_GET['eventId'] : '';
                ?>
                <?php foreach ($events as $event): ?>
                    <option value="<?php echo $event['ID']; ?>"
                            <?php echo ($selectedEventId == $event['ID']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($event['nome']); ?>
                    </option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" id="filterCheckin">
            <option value="">Tutti i check-in</option>
            <option value="NA">Non assegnato</option>
            <option value="presenza">Solo Presenza</option>
            <option value="virtuale">Solo Virtuale</option>
            <option value="assigned">Presenza/Virtuale</option>
        </select>
    </div>
    <div class="col-md-3">
        <div class="input-group">
            <input type="date" class="form-control" id="filterDate">
            <span class="input-group-text">
                <i class="bi bi-calendar"></i>
            </span>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-list-ul"></i>
                    Lista Iscrizioni
                    <span class="badge bg-primary ms-2" id="countRegistrations"><?php echo count($registrations ?? []); ?></span>
                </h5>
                <div class="d-flex align-items-center">
                    <div class="form-check form-switch me-3">
                        <input class="form-check-input" type="checkbox" id="onlyConfirmedSwitch">
                        <label class="form-check-label" for="onlyConfirmedSwitch">Solo confermate</label>
                    </div>
                    <div class="dropdown column-toggle">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-eye-slash"></i>
                            Colonne
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-3" style="min-width: 260px;">
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-id" type="checkbox" data-col="id"><label class="form-check-label ms-2" for="colOpt-id">ID</label></div>
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-partecipante" type="checkbox" data-col="partecipante"><label class="form-check-label ms-2" for="colOpt-partecipante">Partecipante</label></div>
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-email" type="checkbox" data-col="email"><label class="form-check-label ms-2" for="colOpt-email">Email</label></div>
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-azienda" type="checkbox" data-col="azienda"><label class="form-check-label ms-2" for="colOpt-azienda">Azienda</label></div>
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-evento" type="checkbox" data-col="evento"><label class="form-check-label ms-2" for="colOpt-evento">Evento</label></div>
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-ref" type="checkbox" data-col="ref"><label class="form-check-label ms-2" for="colOpt-ref">Ref</label></div>
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-ruolo" type="checkbox" data-col="ruolo"><label class="form-check-label ms-2" for="colOpt-ruolo">Ruolo</label></div>
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-status" type="checkbox" data-col="status"><label class="form-check-label ms-2" for="colOpt-status">Status</label></div>
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-checkin" type="checkbox" data-col="checkin"><label class="form-check-label ms-2" for="colOpt-checkin">Check-in</label></div>
                        <div class="form-check mb-2"><input class="form-check-input col-opt" id="colOpt-created" type="checkbox" data-col="created"><label class="form-check-label ms-2" for="colOpt-created">Data Iscrizione</label></div>
                        <div class="form-check"><input class="form-check-input col-opt" id="colOpt-actions" type="checkbox" data-col="actions"><label class="form-check-label ms-2" for="colOpt-actions">Azioni</label></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" data-sort-table="registrations">
                        <thead>
                            <tr>
                                <!--th width="40">
                                    <input type="checkbox" id="selectAllCheckbox" onchange="toggleAll()">
                                </th-->
                                <th data-col="id" data-sort-key="id" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    ID
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-col="partecipante" data-sort-key="partecipante" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Partecipante
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-col="email" data-sort-key="email" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Email
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-col="azienda" data-sort-key="azienda" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Azienda
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-col="evento" data-sort-key="evento" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Evento
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-col="ref" data-sort-key="ref" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Ref
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-col="ruolo" data-sort-key="ruolo" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Ruolo
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-col="status" data-sort-key="status" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Status
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-col="checkin" data-sort-key="checkin" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Check-in
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                    <?php
                                        $pendingCheckinsCount = 0;
                                        if (!empty($registrations) && is_array($registrations)) {
                                            foreach ($registrations as $r) {
                                                $ck = isset($r['checkin']) ? (string)$r['checkin'] : '';
                                                $ckLower = strtolower(trim($ck));
                                                if ($ck === '' || $ckLower === 'na') {
                                                    $pendingCheckinsCount++;
                                                }
                                            }
                                        }
                                    ?>
                                    <span class="badge bg-warning text-dark ms-2" id="countCheckinPending" title="Check-in da effettuare (non assegnati)"><?php echo (int)$pendingCheckinsCount; ?></span>
                                </th>
                                <th data-col="created" data-sort-key="created" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Data Iscrizione
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-col="actions">Azioni</th>
                            </tr>
                        </thead>
                        <tbody id="registrationsTable"></tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <nav aria-label="Paginazione iscrizioni">
                    <ul class="pagination justify-content-center" id="registrationsPagination"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Update Modal -->
<div class="modal fade" id="bulkUpdateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square"></i>
                    Aggiornamento Bulk
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="bulkCheckin" class="form-label">Nuovo Stato Check-in</label>
                    <select class="form-select" id="bulkCheckin">
                        <option value="">Seleziona stato</option>
                        <option value="NA">Non assegnato</option>
                        <option value="presenza">Presenza</option>
                        <option value="virtuale">Virtuale</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="bulkRuolo" class="form-label">Nuovo Ruolo (opzionale)</label>
                    <input type="text" class="form-control" id="bulkRuolo" placeholder="Es: Partecipante, Speaker, etc.">
                </div>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i>
                    Le modifiche verranno applicate a <span id="selectedCount">0</span> iscrizioni selezionate.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                <button type="button" class="btn btn-primary" onclick="applyBulkUpdate()">
                    <i class="bi bi-check-circle"></i>
                    Applica Modifiche
                </button>
            </div>
        </div>
    </div>
</div>

<!-- New Registration Modal -->
<div class="modal fade" id="newRegistrationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-person-plus"></i>
                    Nuova Iscrizione
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="newRegistrationForm">
                    <div class="row g-3">
                        <div class="col-md-12" id="eventSelectContainer">
                            <label for="eventId" class="form-label">Evento *</label>
                            <select class="form-select" id="eventId" name="eventId" required>
                                <option value="">Seleziona evento...</option>
                                <?php if (!empty($events)): ?>
                                    <?php foreach ($events as $event): ?>
                                        <option value="<?php echo $event['ID']; ?>"><?php echo htmlspecialchars($event['nome']); ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="reg_email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="reg_email" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="reg_nome" class="form-label">Nome *</label>
                            <input type="text" class="form-control" id="reg_nome" name="nome" required>
                        </div>
                        <div class="col-md-6">
                            <label for="reg_cognome" class="form-label">Cognome *</label>
                            <input type="text" class="form-control" id="reg_cognome" name="cognome" required>
                        </div>
                        <div class="col-md-6">
                            <label for="reg_azienda" class="form-label">Azienda *</label>
                            <input type="text" class="form-control" id="reg_azienda" name="azienda" required>
                        </div>
                    </div>
                </form>
                <div id="newRegistrationErrors" class="text-danger mt-2" style="display:none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                <button type="button" class="btn btn-primary" onclick="saveNewRegistration()">
                    <i class="bi bi-check-circle"></i>
                    Crea Iscrizione
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Consolidated: the check-in flow is part of View Participant Modal below -->

<!-- View Participant Modal -->
<div class="modal fade" id="viewParticipantModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-person-badge"></i>
                    Dettagli Iscritto
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="small text-muted">ID Iscrizione</div>
                        <div id="vpRegId" class="fw-semibold">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Nome e Cognome</div>
                        <div id="vpUserFullName" class="fw-semibold">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Email</div>
                        <div id="vpEmail">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Telefono</div>
                        <div id="vpTelefono">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Azienda</div>
                        <div id="vpAzienda">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Ruolo</div>
                        <div id="vpRuolo">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Status Iscrizione</div>
                        <div id="vpStatus">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Evento</div>
                        <div id="vpEventName">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Data Evento</div>
                        <div id="vpEventDate">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Check-in Attuale</div>
                        <div id="vpCheckinCurrent">NA</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Data Iscrizione</div>
                        <div id="vpCreated">-</div>
                    </div>
                </div>

                <hr class="my-3" />

                <div class="mb-2 fw-semibold">
                    <i class="bi bi-clipboard-check"></i>
                    Check-in
                </div>
                <div class="mb-1">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="vpCheckinType" id="vpTypePresenza" value="presenza">
                        <label class="form-check-label" for="vpTypePresenza">In presenza</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="vpCheckinType" id="vpTypeVirtuale" value="virtuale">
                        <label class="form-check-label" for="vpTypeVirtuale">Virtuale</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="vpCheckinType" id="vpTypeNA" value="NA">
                        <label class="form-check-label" for="vpTypeNA">Non assegnato</label>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="vpRuoloInput" class="form-label">Ruolo (facoltativo)</label>
                    <input type="text" class="form-control" id="vpRuoloInput" placeholder="Es. relatore, sponsor, partner">
                    <div class="form-text">Lascia vuoto per mantenere il ruolo attuale.</div>
                </div>
                <div class="mb-3">
                    <label for="vpNoteInput" class="form-label">Note (facoltative)</label>
                    <textarea class="form-control" id="vpNoteInput" rows="3" placeholder="Annotazioni visibili allo staff"></textarea>
                    <div class="form-text">Compila solo se vuoi aggiornare le note associate all'utente.</div>
                </div>
                <div id="vpErrors" class="text-danger mt-2" style="display:none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Chiudi</button>
                <button type="button" class="btn btn-primary" onclick="submitParticipantCheckin()">
                    <i class="bi bi-check-circle"></i>
                    Conferma Check-in
                </button>
            </div>
    </div>
    </div>
 </div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square"></i>
                    Modifica Dati Utente
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editUserForm">
                    <input type="hidden" id="edit_userId">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="edit_nome" class="form-label">Nome</label>
                            <input type="text" class="form-control" id="edit_nome" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_cognome" class="form-label">Cognome</label>
                            <input type="text" class="form-control" id="edit_cognome" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" required readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_telefono" class="form-label">Telefono</label>
                            <input type="text" class="form-control" id="edit_telefono" placeholder="es. 3331234567" maxlength="30">
                        </div>
                        <div class="col-md-6">
                            <label for="edit_azienda" class="form-label">Azienda</label>
                            <input type="text" class="form-control" id="edit_azienda" required>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_ruolo" class="form-label">Ruolo</label>
                            <input type="text" class="form-control" id="edit_ruolo" placeholder="Es: Marketing, Speaker">
                        </div>
                        <div class="col-12">
                            <label for="edit_note" class="form-label">Note</label>
                            <textarea class="form-control" id="edit_note" rows="3" placeholder="Annotazioni (visibili allo staff)"></textarea>
                        </div>
                    </div>
                </form>
                <div id="editUserErrors" class="text-danger mt-2" style="display:none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                <button type="button" class="btn btn-primary" onclick="submitEditUser()">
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

/* Keep normal size for header column toggle button */
.dropdown.column-toggle .btn {
    width: auto;
    height: auto;
    padding: .25rem .5rem;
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

@media (max-width: 991.98px) {
    /* Larger touch targets inside the columns dropdown on tablet */
    .dropdown-menu.p-3 .form-check-input { width: 1.15rem; height: 1.15rem; }
    .dropdown-menu.p-3 .form-check-label { font-size: 1rem; }
}
</style>

<script>
// Column visibility controls (tablet‑friendly)
const COL_KEYS = ['id','partecipante','email','azienda','evento','ruolo','status','checkin','created','actions'];

function readColState() {
    try {
        const s = localStorage.getItem('iscrizioni.colstate');
        if (s) return JSON.parse(s);
    } catch (e) {}
    return null;
}

function writeColState(state) {
    try { localStorage.setItem('iscrizioni.colstate', JSON.stringify(state)); } catch (e) {}
}

function defaultColState() {
    const width = window.innerWidth || document.documentElement.clientWidth || 1024;
    const st = {};
    for (const k of COL_KEYS) st[k] = true;
    // Optimize for tablet: hide less important cols by default if no saved state
    if (width <= 1024) {
        ['id','azienda','ruolo','status','created'].forEach(k => st[k] = false);
    }
    return st;
}

let colState = null;

let registrationsSortField = null;
let registrationsSortDir = 'asc';

function updateRegistrationsSortIndicators() {
    const headers = document.querySelectorAll('[data-sort-table="registrations"] th.sortable');
    headers.forEach(th => {
        const key = th.getAttribute('data-sort-key');
        const indicator = th.querySelector('.sort-indicator');
        if (key && key === registrationsSortField) {
            th.setAttribute('aria-sort', registrationsSortDir === 'desc' ? 'descending' : 'ascending');
            if (indicator) {
                indicator.classList.remove('d-none', 'bi-arrow-up-short', 'bi-arrow-down-short');
                indicator.classList.add(registrationsSortDir === 'desc' ? 'bi-arrow-down-short' : 'bi-arrow-up-short');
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

function renderRegistrationsRows(list) {
    const tbody = document.getElementById('registrationsTable');
    if (!tbody) return;
    if (!Array.isArray(list) || list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted">Nessuna iscrizione trovata</td></tr>';
        applyColumnVisibility();
        updateRegistrationsSortIndicators();
        return;
    }
    tbody.innerHTML = list.map(buildRegistrationRowHtml).join('');
    applyColumnVisibility();
    updateRegistrationsSortIndicators();
}

function handleRegistrationsSort(th) {
    const key = th ? th.getAttribute('data-sort-key') : null;
    if (!key) return;
    if (registrationsSortField === key) {
        if (registrationsSortDir === 'asc') {
            registrationsSortDir = 'desc';
        } else {
            registrationsSortField = null;
            registrationsSortDir = 'asc';
        }
    } else {
        registrationsSortField = key;
        registrationsSortDir = 'asc';
    }
    registrationsPage = 1;
    updateRegistrationsSortIndicators();
    filterRegistrations();
}

function initRegistrationsSortControls() {
    const headers = document.querySelectorAll('[data-sort-table="registrations"] th.sortable');
    headers.forEach(th => {
        th.addEventListener('click', () => handleRegistrationsSort(th));
        th.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                handleRegistrationsSort(th);
            }
        });
    });
    updateRegistrationsSortIndicators();
}

function applyColumnVisibility() {
    const st = colState || defaultColState();
    // Header
    document.querySelectorAll('th[data-col]').forEach(th => {
        const k = th.getAttribute('data-col');
        th.classList.toggle('d-none', st[k] === false);
    });
    // Cells
    document.querySelectorAll('td[data-col]').forEach(td => {
        const k = td.getAttribute('data-col');
        td.classList.toggle('d-none', st[k] === false);
    });
}

function syncColMenuFromState() {
    const st = colState || defaultColState();
    document.querySelectorAll('.col-opt[data-col]').forEach(inp => {
        const k = inp.getAttribute('data-col');
        inp.checked = (st[k] !== false);
    });
}

function initColumnVisibilityControls() {
    colState = readColState() || defaultColState();
    syncColMenuFromState();
    applyColumnVisibility();
    document.querySelectorAll('.col-opt[data-col]').forEach(inp => {
        inp.addEventListener('change', () => {
            const k = inp.getAttribute('data-col');
            colState[k] = !!inp.checked;
            writeColState(colState);
            applyColumnVisibility();
        });
    });
}
// Open unified participant details + check-in modal
function openCheckinModal(id) {
    // Reuse the participant modal for check-in interactions
    viewPartecipant(id);
}

// View participant modal state
let selectedViewRegistrationId = null;

function viewPartecipant(id) {
    selectedViewRegistrationId = id;
    const list = Array.isArray(window._registrationsCache) ? window._registrationsCache : [];
    const r = list.find(x => String(x.id) === String(id)) || {};
    const u = r.utente || {}; const e = r.evento || {};
    const regId = r.id != null ? String(r.id) : '-';
    const fullName = `${u.nome ?? ''} ${u.cognome ?? ''}`.trim() || '-';
    const email = u.email || '-';
    const telefono = u.telefono || '-';
    const azienda = u.azienda || '-';
    const ruoloRaw = (r.ruolo ?? '').toString();
    const ruoloValue = ruoloRaw.trim();
    const ruoloDisplay = ruoloValue !== '' ? ruoloValue : '-';
    const noteRaw = u.note != null ? String(u.note) : '';
    const noteTrimmed = noteRaw.trim();
    const statusRaw = r.status || r.registration_status || '';
    const statusDisplay = formatRegistrationStatusLabel(statusRaw);
    const eventName = e.nome || '-';
    const eventDate = e.dataEvento ? formatDateTime(e.dataEvento) : '-';
    const created = r.created_at ? formatDateTime(r.created_at) : '-';
    const current = (r.checkin || 'NA').toString();

    // Populate fields
    document.getElementById('vpRegId').textContent = regId;
    document.getElementById('vpUserFullName').textContent = fullName;
    document.getElementById('vpEmail').textContent = email;
    document.getElementById('vpTelefono').textContent = telefono;
    document.getElementById('vpAzienda').textContent = azienda;
    document.getElementById('vpRuolo').textContent = ruoloDisplay;
    document.getElementById('vpStatus').textContent = statusDisplay || '-';
    document.getElementById('vpEventName').textContent = eventName;
    document.getElementById('vpEventDate').textContent = eventDate;
    document.getElementById('vpCheckinCurrent').textContent = current;
    document.getElementById('vpCreated').textContent = created;

    // Preselect radios
    const ckl = current.toLowerCase();
    const r1 = document.getElementById('vpTypePresenza');
    const r2 = document.getElementById('vpTypeVirtuale');
    const r3 = document.getElementById('vpTypeNA');
    if (r1) r1.checked = (ckl === 'presenza');
    if (r2) r2.checked = (ckl === 'virtuale');
    if (r3) r3.checked = (ckl === 'na' || ckl === 'n/a');

    const ruoloInput = document.getElementById('vpRuoloInput');
    if (ruoloInput) {
        ruoloInput.value = ruoloValue;
        ruoloInput.dataset.originalValue = ruoloValue;
    }

    const noteInput = document.getElementById('vpNoteInput');
    if (noteInput) {
        noteInput.value = noteRaw;
        noteInput.dataset.originalValue = noteTrimmed;
    }

    // Reset error
    const err = document.getElementById('vpErrors');
    if (err) { err.style.display = 'none'; err.textContent = ''; }

    const modalEl = document.getElementById('viewParticipantModal');
    const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
    modal.show();
}

function submitParticipantCheckin() {
    const err = document.getElementById('vpErrors');
    if (err) { err.style.display = 'none'; err.textContent = ''; }
    const sel = document.querySelector('input[name="vpCheckinType"]:checked');
    if (!sel) {
        if (err) { err.textContent = 'Seleziona una tipologia.'; err.style.display = ''; }
        return;
    }
    const payload = { registrationId: selectedViewRegistrationId, checkin: sel.value };
    const ruoloInput = document.getElementById('vpRuoloInput');
    if (ruoloInput) {
        const ruoloVal = ruoloInput.value.trim();
        const ruoloOriginal = ruoloInput.dataset.originalValue ?? '';
        if (ruoloVal !== '' && ruoloVal !== ruoloOriginal) {
            payload.ruolo = ruoloVal;
        }
    }
    const noteInput = document.getElementById('vpNoteInput');
    if (noteInput) {
        const noteVal = noteInput.value.trim();
        const noteOriginal = noteInput.dataset.originalValue ?? '';
        if (noteVal !== noteOriginal) {
            payload.note = noteVal;
        }
    }
    const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
    const tok = getApiToken(); if (tok) headers['Authorization'] = `Bearer ${tok}`;
    fetch('/iscrizioni/checkin', { method: 'POST', headers, body: JSON.stringify(payload) })
        .then(r => r.json())
        .then(res => {
            if (res && res.success) {
                const modalEl = document.getElementById('viewParticipantModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
                // Refresh list to reflect new status
                filterRegistrations();
            } else {
                if (err) { err.textContent = (res && res.error) ? res.error : 'Errore aggiornamento check-in'; err.style.display = ''; }
            }
        })
        .catch(e => {
            console.error('submitParticipantCheckin error:', e);
            if (err) { err.textContent = 'Errore di rete durante aggiornamento'; err.style.display = ''; }
        });
}

// submitCheckinUpdate removed — handled by submitParticipantCheckin()
// Selection functions
function toggleAll() {
    const masterCheckbox = document.getElementById('selectAllCheckbox');
    const checkboxes = document.querySelectorAll('.registration-checkbox');

    checkboxes.forEach(checkbox => {
        checkbox.checked = masterCheckbox.checked;
    });

    updateSelectedCount();
}

function selectAll() {
    const checkboxes = document.querySelectorAll('.registration-checkbox');
    checkboxes.forEach(checkbox => checkbox.checked = true);
    document.getElementById('selectAllCheckbox').checked = true;
    updateSelectedCount();
}

function deselectAll() {
    const checkboxes = document.querySelectorAll('.registration-checkbox');
    checkboxes.forEach(checkbox => checkbox.checked = false);
    document.getElementById('selectAllCheckbox').checked = false;
    updateSelectedCount();
}

function updateSelectedCount() {
    const selected = document.querySelectorAll('.registration-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = selected;
}

// Action functions
function editRegistration(id) {
    const list = Array.isArray(window._registrationsCache) ? window._registrationsCache : [];
    const r = list.find(x => String(x.id) === String(id));
    if (!r || !r.utente) {
        alert('Impossibile recuperare i dati utente per questa iscrizione');
        return;
    }
    const u = r.utente;
    document.getElementById('edit_userId').value = u.id || '';
    document.getElementById('edit_nome').value = u.nome || '';
    document.getElementById('edit_cognome').value = u.cognome || '';
    document.getElementById('edit_email').value = u.email || '';
    document.getElementById('edit_telefono').value = u.telefono || '';
    document.getElementById('edit_azienda').value = u.azienda || '';
    document.getElementById('edit_ruolo').value = (r.ruolo || u.ruolo || '') || '';
    document.getElementById('edit_note').value = (u.note || '').toString();

    const err = document.getElementById('editUserErrors');
    err.style.display = 'none'; err.textContent = '';
    const modalEl = document.getElementById('editUserModal');
    const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
    modal.show();
}

function updateCheckin(id) {
    // TODO: Implementare aggiornamento check-in
    alert('Aggiorna check-in per iscrizione ID: ' + id);
}

function deleteRegistration(id) {
    if (confirm('Sei sicuro di voler eliminare questa iscrizione?')) {
        // TODO: Implementare eliminazione
        alert('Elimina iscrizione ID: ' + id);
    }
}

function exportRegistrations(format) {
    const type = (format === 'xlsx' || format === 'excel') ? 'excel' : 'csv';
    const params = new URLSearchParams();
    const q = document.getElementById('searchInput').value.trim();
    const ev = document.getElementById('filterEvent').value;
    const ck = document.getElementById('filterCheckin').value;
    const dt = document.getElementById('filterDate').value;
    const onlyConfEl = document.getElementById('onlyConfirmedSwitch');
    const onlyConfirmed = onlyConfEl && onlyConfEl.checked;

    if (q) params.set('search', q);
    if (ev) params.set('eventId', ev);
    if (ck) params.set('checkin', ck);
    if (dt) params.set('date', dt);
    if (onlyConfirmed) params.set('status', 'confirmed');

    const base = type === 'excel' ? '/iscrizioni/export/excel' : '/iscrizioni/export/csv';
    const url = params.toString() ? `${base}?${params.toString()}` : base;
    window.location.href = url;
}

function applyBulkUpdate() {
    const selected = Array.from(document.querySelectorAll('.registration-checkbox:checked'))
                          .map(cb => cb.value);

    if (selected.length === 0) {
        alert('Seleziona almeno una iscrizione per continuare.');
        return;
    }

    const checkin = document.getElementById('bulkCheckin').value;
    const ruolo = document.getElementById('bulkRuolo').value;

    if (!checkin && !ruolo) {
        alert('Specifica almeno un campo da aggiornare.');
        return;
    }

    // TODO: Implementare aggiornamento bulk tramite API
    console.log('Bulk update:', { selected, checkin, ruolo });
    alert(`Aggiornamento bulk applicato a ${selected.length} iscrizioni`);

    // Chiudi modal e ricarica pagina
    const modal = bootstrap.Modal.getInstance(document.getElementById('bulkUpdateModal'));
    modal.hide();
    location.reload();
}

function submitEditUser() {
    const err = document.getElementById('editUserErrors');
    err.style.display = 'none'; err.textContent = '';

    const form = document.getElementById('editUserForm');
    const userId = parseInt(document.getElementById('edit_userId').value || '0', 10);
    if (!userId) {
        err.textContent = 'ID utente mancante.'; err.style.display = '';
        return;
    }
    const payload = {
        userId,
        nome: form.querySelector('#edit_nome').value.trim(),
        cognome: form.querySelector('#edit_cognome').value.trim(),
        email: form.querySelector('#edit_email').value.trim(),
        telefono: form.querySelector('#edit_telefono').value.trim(),
        azienda: form.querySelector('#edit_azienda').value.trim(),
        ruolo: form.querySelector('#edit_ruolo').value.trim(),
        note: form.querySelector('#edit_note').value.trim(),
    };
    if (!payload.nome || !payload.cognome || !payload.email || !payload.azienda) {
        err.textContent = 'Nome, Cognome, Email e Azienda sono obbligatori.'; err.style.display = '';
        return;
    }
    if (payload.telefono && !/^[0-9\s+\-()]{0,30}$/.test(payload.telefono)) {
        err.textContent = 'Il telefono può contenere solo numeri, spazi, +, -, ( ).';
        err.style.display = '';
        return;
    }
    const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
    const tok = getApiToken(); if (tok) headers['Authorization'] = `Bearer ${tok}`;
    fetch('/utenti/update', { method: 'POST', headers, body: JSON.stringify(payload) })
        .then(r => r.json())
        .then(res => {
            if (res && res.success) {
                const modalEl = document.getElementById('editUserModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
                // refresh registrations to reflect updated user fields
                filterRegistrations();
            } else {
                err.textContent = (res && (res.error || res.message)) ? (res.error || res.message) : 'Errore salvataggio utente';
                err.style.display = '';
            }
        })
        .catch(e => {
            console.error('submitEditUser error:', e);
            err.textContent = 'Errore di rete durante il salvataggio'; err.style.display = '';
        });
}

// Filter functions (server-side)
let registrationsPage = 1;
const registrationsPerPage = 10;
document.getElementById('searchInput').addEventListener('input', () => { registrationsPage = 1; filterRegistrations(); });
document.getElementById('filterEvent').addEventListener('change', () => { registrationsPage = 1; filterRegistrations(); });
document.getElementById('filterCheckin').addEventListener('change', () => { registrationsPage = 1; filterRegistrations(); });
document.getElementById('filterDate').addEventListener('change', () => { registrationsPage = 1; filterRegistrations(); });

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
    let iso = value;
    if (typeof iso === 'string' && iso.indexOf(' ') > -1 && iso.indexOf('T') === -1) iso = iso.replace(' ', 'T');
    const d = new Date(iso);
    if (isNaN(d.getTime())) return escapeHtml(value);
    const pad = n => (n < 10 ? '0' + n : n);
    return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

function getApiToken() {
    try {
        const cookieStr = document.cookie || '';
        if (cookieStr) {
            for (const p of cookieStr.split(';')) {
                const [k, ...rest] = p.trim().split('=');
                if (k === 'apiToken' || k === 'API_TOKEN') return decodeURIComponent(rest.join('='));
            }
        }
    } catch (e) {}
    return null;
}

function normalizeStatusValue(status) {
    return (status ?? '').toString().trim().toLowerCase();
}

function formatRegistrationStatusLabel(status) {
    const normalized = normalizeStatusValue(status);
    switch (normalized) {
        case 'forced':
            return 'Confermata (forzata)';
        case 'confirmed':
            return 'Confermata';
        case 'cancelled':
            return 'Annullata';
        case 'pending':
            return 'Pending';
        case 'bounced':
            return 'Bounced';
        default:
            return (status ?? '').toString();
    }
}

function buildStatusBadge(status) {
    const normalized = normalizeStatusValue(status);
    const label = escapeHtml(formatRegistrationStatusLabel(status));
    if (normalized === 'pending') {
        return `<span class="badge bg-warning text-dark">${label}</span>`;
    }
    if (normalized === 'forced' || normalized === 'confirmed') {
        return `<span class="badge bg-success">${label}</span>`;
    }
    if (normalized === 'cancelled') {
        return `<span class="badge bg-danger">${label}</span>`;
    }
    if (normalized === 'bounced') {
        return `<span class="badge bg-secondary">${label}</span>`;
    }
    return label;
}

function buildRegistrationRowHtml(r) {
    const id = r.id ?? '';
    const utente = r.utente || {};
	const evento = r.evento || {};
	const fullName = escapeHtml(`${utente.nome ?? ''} ${utente.cognome ?? ''}`.trim());
	const email = escapeHtml(utente.email ?? '');
	const azienda = escapeHtml(utente.azienda ?? '');
	const eventoNome = escapeHtml(evento.nome ?? '');
	const refValue = escapeHtml((r.ref ?? 'adnkronos'));
	const ruolo = escapeHtml(r.ruolo ?? '');
    const status = r.status ?? '';
    const statusNormalized = normalizeStatusValue(status);
    const isCancelled = statusNormalized === 'cancelled';
    const statusHtml = buildStatusBadge(status);
    const disabledAttr = isCancelled ? ' disabled aria-disabled="true"' : '';
    const disabledClass = isCancelled ? ' disabled' : '';

    const rawCheckin = (r.checkin || 'NA').toString();
    const ckLower = rawCheckin.trim().toLowerCase();
    let checkinHtml = '';
    if (ckLower === 'presenza') {
        checkinHtml = `<button class="btn btn-sm btn-outline-success${disabledClass}" onclick="openCheckinModal(${id})" title="Modifica check-in"${disabledAttr}>in presenza</button>`;
    } else if (ckLower === 'virtuale') {
        checkinHtml = `<button class="btn btn-sm btn-outline-secondary${disabledClass}" onclick="openCheckinModal(${id})" title="Modifica check-in"${disabledAttr}>virtuale</button>`;
    } else {
        checkinHtml = `<button class="btn btn-sm btn-outline-primary${disabledClass}" title="Esegui check-in" onclick="openCheckinModal(${id})"${disabledAttr}><i class="bi bi-hand-index"></i> check-in</button>`;
    }


    const created = formatDateTime(r.created_at ?? '');

    return `
    <tr>
        <td data-col="id">${id}</td>
        <td data-col="partecipante"><strong>${fullName}</strong></td>
        <td data-col="email">${email}</td>
        <td data-col="azienda">${azienda}</td>
        <td data-col="evento">${eventoNome}</td>
        <td data-col="ref">${refValue}</td>
        <td data-col="ruolo">${ruolo}</td>
        <td data-col="status">${statusHtml}</td>
        <td data-col="checkin">${checkinHtml}</td>
        <td data-col="created">${created}</td>
        <td data-col="actions">
            <button class="btn btn-sm btn-outline-primary${disabledClass}" title='Iscritto' type="button" onclick="viewPartecipant(${id})"${disabledAttr}>
                <i class="bi bi-eye-fill"></i>
            </button>
            <button class="btn btn-sm btn-outline-dark${disabledClass}" title='Modifica' type="button" onclick="editRegistration(${id})"${disabledAttr}>
                <i class="bi bi-pencil-square"></i>
            </button>
        </td>
    </tr>`;
}

function filterRegistrations() {
    const tbody = document.getElementById('registrationsTable');
    const countBadge = document.getElementById('countRegistrations');
    const pendingBadge = document.getElementById('countCheckinPending');
    tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted">Caricamento...</td></tr>';

    const params = new URLSearchParams();
    const q = document.getElementById('searchInput').value.trim();
    const ev = document.getElementById('filterEvent').value;
    const ck = document.getElementById('filterCheckin').value;
    const dt = document.getElementById('filterDate').value;
    const onlyConfEl = document.getElementById('onlyConfirmedSwitch');
    const onlyConfirmed = onlyConfEl && onlyConfEl.checked;
    if (q) params.set('search', q);
    if (ev) params.set('eventId', ev);
    if (ck) params.set('checkin', ck);
    if (dt) params.set('date', dt);
    if (onlyConfirmed) params.set('status', 'confirmed');
    if (registrationsSortField) {
        params.set('sort', registrationsSortField);
        params.set('direction', registrationsSortDir);
    }
    params.set('page', String(registrationsPage));

    const url = '/iscrizioni' + (params.toString() ? ('?' + params.toString()) : '');
    const headers = { 'Accept': 'application/json' };
    const tok = getApiToken();
    if (tok) headers['Authorization'] = `Bearer ${tok}`;

    fetch(url, { headers })
      .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(data => {
          const list = Array.isArray(data) ? data : (data.items || []);
          // cache for modal lookup
          window._registrationsCache = list;
          countBadge.textContent = data && typeof data === 'object' ? (data.total ?? list.length) : list.length;

          // Update pending (NA) check-in badge using same filters + checkin=NA
          try {
              if (pendingBadge) {
                  const paramsPending = new URLSearchParams(params.toString());
                  // Always compute NA count regardless of current checkin filter
                  paramsPending.delete('checkin');
                  paramsPending.set('checkin', 'NA');
                  const urlPending = '/iscrizioni' + (paramsPending.toString() ? ('?' + paramsPending.toString()) : '');
                  fetch(urlPending, { headers })
                    .then(r2 => { if (!r2.ok) throw new Error('HTTP ' + r2.status); return r2.json(); })
                    .then(d2 => {
                        let totalNA = 0;
                        if (d2 && typeof d2 === 'object') {
                            if (typeof d2.total === 'number') totalNA = d2.total;
                            else if (Array.isArray(d2.items)) totalNA = d2.items.length;
                        } else if (Array.isArray(d2)) {
                            totalNA = d2.length;
                        }
                        pendingBadge.textContent = String(totalNA);
                    })
                    .catch(() => { /* ignore badge update errors */ });
              }
          } catch (_) { /* no-op */ }
          renderRegistrationsRows(list);
          if (!Array.isArray(list) || list.length === 0) {
              return;
          }

          const total = data && typeof data === 'object' ? (data.total ?? list.length) : list.length;
          const page = data && typeof data === 'object' ? (data.page ?? registrationsPage) : registrationsPage;
          const per  = data && typeof data === 'object' ? (data.per_page ?? registrationsPerPage) : registrationsPerPage;
          renderRegistrationsPagination(total, page, per);
      })
      .catch(err => {
          console.error('filterRegistrations error:', err);
        tbody.innerHTML = '<tr><td colspan="11" class="text-center text-danger">Errore durante il caricamento</td></tr>';
      });
}

function renderRegistrationsPagination(total, page, per) {
    const ul = document.getElementById('registrationsPagination');
    if (!ul) return;
    const pages = Math.max(1, Math.ceil(total / per));
    ul.innerHTML = '';
    const mk = (label, p, disabled=false, active=false) =>
        `<li class="page-item ${disabled?'disabled':''} ${active?'active':''}"><a class="page-link ${active?'bg-primary text-white':'text-dark'}" href="#" data-page="${p}">${label}</a></li>`;
    ul.insertAdjacentHTML('beforeend', mk('«', Math.max(1, page-1), page<=1, false));
    for (let i = 1; i <= pages; i++) {
        ul.insertAdjacentHTML('beforeend', mk(String(i), i, false, i===page));
    }
    ul.insertAdjacentHTML('beforeend', mk('»', Math.min(pages, page+1), page>=pages, false));
    ul.querySelectorAll('a.page-link').forEach(a => a.addEventListener('click', (e) => {
        e.preventDefault();
        const p = parseInt(a.getAttribute('data-page')) || 1;
        if (p === registrationsPage) return;
        registrationsPage = p;
        filterRegistrations();
    }));
}

function saveNewRegistration() {
    const form = document.getElementById('newRegistrationForm');
    const errBox = document.getElementById('newRegistrationErrors');
    errBox.style.display = 'none';
    errBox.textContent = '';

    const evId = form.eventId && form.eventId.value ? parseInt(form.eventId.value, 10) : null;
    const payload = {
        eventId: evId,
        firstName: form.nome ? form.nome.value : '',
        lastName: form.cognome ? form.cognome.value : '',
        email: form.email ? form.email.value : '',
        company: form.azienda ? form.azienda.value : ''
    };

    if (!evId || evId <= 0) {
        errBox.textContent = 'Event ID mancante o non valido nella URL.';
        errBox.style.display = '';
        return;
    }
    if (!payload.firstName || !payload.lastName || !payload.email || !payload.company) {
        errBox.textContent = 'Nome, Cognome, Email e Azienda sono obbligatori.';
        errBox.style.display = '';
        return;
    }

    const headers = {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    };
    const tok = getApiToken();
    if (tok) headers['Authorization'] = `Bearer ${tok}`;

    fetch('/event-registration', {
        method: 'POST',
        headers,
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(res => {
        if (res && res.success) {
            const modalEl = document.getElementById('newRegistrationModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.hide();
            registrationsPage = 1;
            filterRegistrations();
            alert(res.message || 'Iscrizione creata con successo');
            form.reset();
        } else {
            const msg = (res && res.message) ? res.message : 'Errore creazione iscrizione';
            errBox.textContent = msg;
            errBox.style.display = '';
        }
    })
    .catch(err => {
        console.error('saveNewRegistration error:', err);
        errBox.textContent = 'Errore durante la creazione dell\'iscrizione';
        errBox.style.display = '';
    });
}

// Update selected count when checkboxes change
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('registration-checkbox')) {
        updateSelectedCount();
    }
});

// Auto-filter on page load if URL parameters are present
document.addEventListener('DOMContentLoaded', function() {
    // Gestione unica: select evento sempre visibile; se eventId è in URL la disabilitiamo
    try {
        const params = new URLSearchParams(window.location.search);
        const ev = params.get('eventId');
        const selectEl = document.getElementById('eventId');
        const evNum = ev ? parseInt(ev, 10) : 0;
        const fe = document.getElementById('filterEvent');

        if (selectEl) {
            if (evNum > 0) {
                const want = String(evNum);
                selectEl.value = want;
                if (selectEl.value !== want) {
                    const opt = document.createElement('option');
                    opt.value = want;
                    opt.textContent = `Evento #${want}`;
                    selectEl.appendChild(opt);
                    selectEl.value = want;
                }
                selectEl.setAttribute('disabled', 'disabled');
            } else if (fe && fe.value) {
                selectEl.value = fe.value;
                selectEl.removeAttribute('disabled');
            } else {
                selectEl.removeAttribute('disabled');
            }
        }

        // Se eventId è in query, disabilita anche il filtro pagina
        if (fe && evNum > 0) {
            fe.setAttribute('disabled', 'disabled');
            fe.title = 'Filtro bloccato: eventId presente nella URL';
        }
    } catch (e) { /* noop */ }

    initColumnVisibilityControls();
    initRegistrationsSortControls();
    // Carica la prima pagina (10 elementi) o applica i filtri da URL
    filterRegistrations();
    const sw = document.getElementById('onlyConfirmedSwitch');
    if (sw) sw.addEventListener('change', () => { registrationsPage = 1; filterRegistrations(); });
});
</script>
