<?php
$usersApiBasePath = $usersApiBasePath ?? '/admin/utenti';
$usersUpdatePath = $usersUpdatePath ?? '/admin/utenti/update';
?>
<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1>
                <i class="bi bi-people"></i>
                Gestione Utenti
            </h1>
            <!--div>
                <button type="button" class="btn btn-outline-primary me-2" onclick="exportUsers()">
                    <i class="bi bi-download"></i>
                    Esporta CSV
                </button>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newUserModal">
                    <i class="bi bi-person-plus"></i>
                    Nuovo Utente
                </button>
            </div-->
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Utenti Totali</h6>
                        <h4 class="mb-0 text-white"><?php echo count($users ?? []); ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-people display-6"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Attivi</h6>
                        <h4 class="mb-0 text-white"><?php echo $stats['active_users'] ?? 0; ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-person-check display-6"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Nuovi (30g)</h6>
                        <h4 class="mb-0"><?php echo $stats['new_users'] ?? 0; ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-person-plus display-6"></i>
                    </div>
                </div>
            </div>
        </div>
    </div-->
    <div class="col-md-4">
        <div class="card bg-secondary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Inattivi</h6>
                        <h4 class="mb-0 text-white"><?php echo $stats['unactive_users'] ?? 0; ?></h4>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-person-x display-6"></i>
                    </div>
                </div>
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
    <div class="col-md-4">
        <select class="form-select" id="filterCompany">
            <option value="">Tutte le aziende</option>
            <?php if (!empty($companies)): ?>
                <?php foreach ($companies as $company): ?>
                    <option value="<?php echo htmlspecialchars($company); ?>"><?php echo htmlspecialchars($company); ?></option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
    </div>
    <div class="col-md-4">
        <select class="form-select" id="filterStatus">
            <option value="">Tutti gli stati</option>
            <option value="active">Attivo</option>
            <option value="unactive">Inattivo</option>
        </select>
    </div>
    <!--div class="col-md-2">
        <button class="btn btn-outline-secondary w-100" onclick="resetFilters()">
            <i class="bi bi-arrow-clockwise"></i>
            Reset
        </button>
    </div-->
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-list-ul"></i>
                    Lista Utenti
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover" data-sort-table="users">
                        <thead>
                            <tr>
                                <th data-sort-key="id" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    ID
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-sort-key="nome" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Nome Completo
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-sort-key="email" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Email
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-sort-key="azienda" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Azienda
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-sort-key="telefono" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Telefono
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-sort-key="ruolo" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Ruolo
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-sort-key="registrazioni" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Eventi Iscritti
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th data-sort-key="status" class="sortable" role="button" tabindex="0" aria-sort="none">
                                    Stato
                                    <i class="bi sort-indicator ms-1 d-none"></i>
                                </th>
                                <th>Azioni</th>
                            </tr>
                        </thead>
                        <tbody id="usersTable">
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['ID']); ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="me-2">
                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                                        style="width: 32px; height: 32px; font-size: 14px;">
                                                    <?php echo strtoupper(substr($user['nome'], 0, 1) . substr($user['cognome'], 0, 1)); ?>
                                                </div>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($user['nome'] . ' ' . $user['cognome']); ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['azienda']); ?></td>
                                    <td><?php echo htmlspecialchars($user['telefono'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($user['ruolo'] ?? ''); ?></td>
                                    <td>
                                        <span class="badge bg-info events-clickable" role="button" tabindex="0"
                                              data-user-name="<?php echo htmlspecialchars(($user['nome'] ?? '') . ' ' . ($user['cognome'] ?? '')); ?>"
                                              onclick="viewUserRegistrations(<?php echo (int)$user['ID']; ?>, this)"
                                              onkeydown="if(event.key==='Enter'){viewUserRegistrations(<?php echo (int)$user['ID']; ?>, this)}">
                                            <?php echo (int)($user['registrations_count'] ?? 0); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo (strtolower($user['status'] ?? 'active') === 'active') ? 'bg-success' : 'bg-secondary'; ?>">
                                            <?php echo ucfirst($user['status'] ?? 'active'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" title='Visualizza' type="button"
                                                onclick="viewUser(<?php echo (int)$user['ID']; ?>, this)"
                                                data-id="<?php echo (int)$user['ID']; ?>"
                                                data-nome="<?php echo htmlspecialchars($user['nome'] ?? ''); ?>"
                                                data-cognome="<?php echo htmlspecialchars($user['cognome'] ?? ''); ?>"
                                                data-email="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                                data-telefono="<?php echo htmlspecialchars($user['telefono'] ?? ''); ?>"
                                                data-azienda="<?php echo htmlspecialchars($user['azienda'] ?? ''); ?>"
                                                data-ruolo="<?php echo htmlspecialchars($user['ruolo'] ?? ''); ?>"
                                                data-status="<?php echo htmlspecialchars($user['status'] ?? 'active'); ?>"
                                                data-registrazioni="<?php echo (int)($user['registrations_count'] ?? 0); ?>"
                                                data-created="<?php echo htmlspecialchars($user['createdAt'] ?? ''); ?>"
                                                data-updated="<?php echo htmlspecialchars($user['updatedAt'] ?? ''); ?>">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-dark" title='Modifica' type="button"
                                                onclick="editUser(<?php echo (int)$user['ID']; ?>, this)"
                                                data-id="<?php echo (int)$user['ID']; ?>"
                                                data-nome="<?php echo htmlspecialchars($user['nome'] ?? ''); ?>"
                                                data-cognome="<?php echo htmlspecialchars($user['cognome'] ?? ''); ?>"
                                                data-email="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                                data-telefono="<?php echo htmlspecialchars($user['telefono'] ?? ''); ?>"
                                                data-azienda="<?php echo htmlspecialchars($user['azienda'] ?? ''); ?>"
                                                data-ruolo="<?php echo htmlspecialchars($user['ruolo'] ?? ''); ?>"
                                                data-note="<?php echo htmlspecialchars($user['note'] ?? ''); ?>">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    </td>
                                    <!--td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                    onclick="viewUser(<?php echo $user['ID']; ?>)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                                    onclick="editUser(<?php echo $user['ID']; ?>)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-info"
                                                    onclick="viewUserRegistrations(<?php echo $user['ID']; ?>)">
                                                <i class="bi bi-calendar-event"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                    onclick="toggleUserStatus(<?php echo $user['ID']; ?>, '<?php echo $user['status'] ?? 'active'; ?>')">
                                                <i class="bi bi-power"></i>
                                            </button>
                                        </div>
                                    </td-->
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <nav class="mt-3" aria-label="Paginazione utenti">
                    <ul class="pagination justify-content-center" id="usersPagination"></ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- New User Modal -->
<div class="modal fade" id="newUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-person-plus"></i>
                    Nuovo Utente
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="newUserForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome *</label>
                                <input type="text" class="form-control" id="nome" name="nome" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="cognome" class="form-label">Cognome *</label>
                                <input type="text" class="form-control" id="cognome" name="cognome" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="telefono" class="form-label">Telefono</label>
                                <input type="tel" class="form-control" id="telefono" name="telefono" maxlength="30" pattern="[0-9\s+\-()]*">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="azienda" class="form-label">Azienda *</label>
                        <input type="text" class="form-control" id="azienda" name="azienda" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="ruolo" class="form-label">Ruolo</label>
                                <input type="text" class="form-control" id="ruolo" name="ruolo">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="status" class="form-label">Stato</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="active">Attivo</option>
                                    <option value="inactive">Inattivo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                <button type="button" class="btn btn-primary" onclick="saveNewUser()">
                    <i class="bi bi-check-circle"></i>
                    Crea Utente
                </button>
            </div>
        </div>
    </div>
</div>

<!-- User Events Modal -->
<div class="modal fade" id="userEventsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title d-flex align-items-center">
                    <i class="bi bi-calendar-event me-2"></i>
                    <span id="userEventsModalTitle">&nbsp;</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Chiudi"></button>
            </div>
            <div class="modal-body">
                <div id="userEventsLoading" class="text-center text-muted">Caricamento...</div>
                <ul id="userEventsList" class="list-group"></ul>
                <div id="userEventsEmpty" class="text-center text-muted d-none">Nessun evento trovato</div>
                <div id="userEventsError" class="alert alert-danger d-none">Errore durante il caricamento</div>
            </div>
            <div class="modal-footer d-flex justify-content-between align-items-center">
                <nav aria-label="Paginazione eventi">
                    <ul class="pagination mb-0" id="userEventsPagination"></ul>
                </nav>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Chiudi</button>
            </div>
        </div>
    </div>
</div>

<!-- View User Modal -->
<div class="modal fade" id="viewUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title d-flex align-items-center">
                    <i class="bi bi-person-badge me-2"></i>
                    <span id="vuTitle">Dettagli Utente</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Chiudi"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="small text-muted">ID</div>
                        <div id="vuId" class="fw-semibold">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Nome e Cognome</div>
                        <div id="vuFullName" class="fw-semibold">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Email</div>
                        <div id="vuEmail">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Telefono</div>
                        <div id="vuTelefono">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Azienda</div>
                        <div id="vuAzienda">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Ruolo</div>
                        <div id="vuRuolo">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Stato</div>
                        <div id="vuStatus">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Eventi Iscritti</div>
                        <div id="vuRegistrations">0</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Creato</div>
                        <div id="vuCreated">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Aggiornato</div>
                        <div id="vuUpdated">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Chiudi</button>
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
                            <input type="email" class="form-control" id="edit_email" disabled aria-disabled="true" readonly>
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

/* Click target limited to the badge */
.events-clickable { cursor: pointer; }
.events-clickable:hover { filter: brightness(0.95); }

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
    const usersApiBasePath = <?php echo json_encode($usersApiBasePath, JSON_UNESCAPED_SLASHES); ?>;
    const usersUpdatePath = <?php echo json_encode($usersUpdatePath, JSON_UNESCAPED_SLASHES); ?>;

let usersSortField = null;
let usersSortDir = 'asc';

function updateUsersSortIndicators() {
    const headers = document.querySelectorAll('[data-sort-table="users"] th.sortable');
    headers.forEach(th => {
        const key = th.getAttribute('data-sort-key');
        const indicator = th.querySelector('.sort-indicator');
        if (key && key === usersSortField) {
            th.setAttribute('aria-sort', usersSortDir === 'desc' ? 'descending' : 'ascending');
            if (indicator) {
                indicator.classList.remove('d-none', 'bi-arrow-up-short', 'bi-arrow-down-short');
                indicator.classList.add(usersSortDir === 'desc' ? 'bi-arrow-down-short' : 'bi-arrow-up-short');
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

function renderUsersRows(list) {
    const tbody = document.getElementById('usersTable');
    if (!tbody) return;
    if (!Array.isArray(list) || list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">Nessun utente trovato</td></tr>';
        updateUsersSortIndicators();
        return;
    }
    tbody.innerHTML = list.map(buildUserRowHtml).join('');
    updateUsersSortIndicators();
}

function handleUsersSort(th) {
    const key = th ? th.getAttribute('data-sort-key') : null;
    if (!key) return;
    if (usersSortField === key) {
        if (usersSortDir === 'asc') {
            usersSortDir = 'desc';
        } else {
            usersSortField = null;
            usersSortDir = 'asc';
        }
    } else {
        usersSortField = key;
        usersSortDir = 'asc';
    }
    usersPage = 1;
    updateUsersSortIndicators();
    filterUsers();
}

function initUsersSortControls() {
    const headers = document.querySelectorAll('[data-sort-table="users"] th.sortable');
    headers.forEach(th => {
        th.addEventListener('click', () => handleUsersSort(th));
        th.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                handleUsersSort(th);
            }
        });
    });
    updateUsersSortIndicators();
}

// Action functions
function viewUser(userId, el) {
    // Prefer dataset from the clicked element
    const ds = (el && el.dataset) ? el.dataset : {};
    const id = Number(userId || ds.id || 0) || 0;
    const nome = ds.nome || '';
    const cognome = ds.cognome || '';
    const email = ds.email || '';
    const telefono = ds.telefono || '';
    const azienda = ds.azienda || '';
    const ruolo = ds.ruolo || '';
    const status = ds.status || '';
    const registrazioni = ds.registrazioni || '';
    const created = ds.created || '';
    const updated = ds.updated || '';

    const fullName = `${nome} ${cognome}`.trim();

    // Set modal content
    const setText = (id, val) => { const n = document.getElementById(id); if (n) n.textContent = val || ''; };
    setText('vuTitle', fullName || `Utente #${id}`);
    setText('vuId', String(id));
    setText('vuFullName', fullName);
    setText('vuEmail', email);
    setText('vuTelefono', telefono);
    setText('vuAzienda', azienda);
    setText('vuRuolo', ruolo);
    setText('vuStatus', status ? status.charAt(0).toUpperCase() + status.slice(1) : '');
    setText('vuRegistrations', String(registrazioni || '0'));
    setText('vuCreated', formatDateTimeItFull(created));
    setText('vuUpdated', formatDateTimeItFull(updated));

    // Open modal
    const modalEl = document.getElementById('viewUserModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
}

function editUser(userId, el) {
    const ds = (el && el.dataset) ? el.dataset : {};
    const id = Number(userId || ds.id || 0) || 0;
    const form = document.getElementById('editUserForm');
    if (!form) return;

    form.querySelector('#edit_userId').value = String(id || '');
    form.querySelector('#edit_nome').value = (ds.nome || '').trim();
    form.querySelector('#edit_cognome').value = (ds.cognome || '').trim();
    form.querySelector('#edit_email').value = (ds.email || '').trim();
    form.querySelector('#edit_telefono').value = (ds.telefono || '').trim();
    form.querySelector('#edit_azienda').value = (ds.azienda || '').trim();
    form.querySelector('#edit_ruolo').value = (ds.ruolo || '').trim();
    form.querySelector('#edit_note').value = (ds.note || '').toString();

    const err = document.getElementById('editUserErrors');
    if (err) { err.style.display = 'none'; err.textContent = ''; }

    const modalEl = document.getElementById('editUserModal');
    const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
    modal.show();
}

function submitEditUser() {
    const err = document.getElementById('editUserErrors');
    if (err) { err.style.display = 'none'; err.textContent = ''; }

    const form = document.getElementById('editUserForm');
    const userId = parseInt(document.getElementById('edit_userId').value || '0', 10);
    if (!userId) { if (err) { err.textContent = 'ID utente mancante.'; err.style.display = ''; } return; }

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
        if (err) { err.textContent = 'Nome, Cognome, Email e Azienda sono obbligatori.'; err.style.display = ''; }
        return;
    }
    if (payload.telefono && !/^[0-9\s+\-()]{0,30}$/.test(payload.telefono)) {
        if (err) { err.textContent = 'Il telefono può contenere solo numeri, spazi, +, -, ( ).'; err.style.display = ''; }
        return;
    }
    const headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
    const tok = getApiToken(); if (tok) headers['Authorization'] = `Bearer ${tok}`;
    fetch(usersUpdatePath, { method: 'POST', headers, body: JSON.stringify(payload) })
        .then(r => r.json())
        .then(res => {
            if (res && res.success) {
                const modalEl = document.getElementById('editUserModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
                filterUsers();
            } else {
                if (err) { err.textContent = (res && (res.error || res.message)) ? (res.error || res.message) : 'Errore salvataggio utente'; err.style.display = ''; }
            }
        })
        .catch(e => {
            console.error('submitEditUser error:', e);
            if (err) { err.textContent = 'Errore di rete durante il salvataggio'; err.style.display = ''; }
        });
}

// Modal state for user events
let userEventsState = {
    userId: null,
    page: 1,
    perPage: 10,
};

function viewUserRegistrations(userId, el) {
    userEventsState.userId = Number(userId) || 0;
    userEventsState.page = 1;

    // Set modal title as user's name if available
    try {
        const titleEl = document.getElementById('userEventsModalTitle');
        let fullName = '';
        if (el && el.getAttribute) {
            fullName = (el.getAttribute('data-user-name') || '').trim();
        }
        if (!fullName && el && el.closest) {
            const tr = el.closest('tr');
            const strong = tr ? tr.querySelector('td:nth-child(2) strong') : null;
            if (strong) fullName = strong.textContent.trim();
        }
        if (titleEl) titleEl.textContent = fullName || '';
    } catch (_) {}

    // Reset modal content
    const list = document.getElementById('userEventsList');
    const loading = document.getElementById('userEventsLoading');
    const empty = document.getElementById('userEventsEmpty');
    const error = document.getElementById('userEventsError');
    const pag = document.getElementById('userEventsPagination');
    if (list) list.innerHTML = '';
    if (pag) pag.innerHTML = '';
    if (loading) loading.classList.remove('d-none');
    if (empty) empty.classList.add('d-none');
    if (error) error.classList.add('d-none');

    // Open modal
    const modalEl = document.getElementById('userEventsModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();

    // Load first page
    loadUserEventsPage();
}

function loadUserEventsPage() {
    const uid = userEventsState.userId;
    const page = userEventsState.page;
    const list = document.getElementById('userEventsList');
    const loading = document.getElementById('userEventsLoading');
    const empty = document.getElementById('userEventsEmpty');
    const error = document.getElementById('userEventsError');
    const pag = document.getElementById('userEventsPagination');
    if (!uid) return;

    if (list) list.innerHTML = '';
    if (pag) pag.innerHTML = '';
    if (loading) loading.classList.remove('d-none');
    if (empty) empty.classList.add('d-none');
    if (error) error.classList.add('d-none');

    const headers = { 'Accept': 'application/json' };
    const tok = getApiToken();
    if (tok) headers['Authorization'] = `Bearer ${tok}`;

    fetch(`/iscrizioni?user=${encodeURIComponent(uid)}&page=${encodeURIComponent(page)}`, { headers })
        .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(data => {
            if (loading) loading.classList.add('d-none');
            const items = (data && data.items) || [];
            if (!items.length) {
                if (empty) empty.classList.remove('d-none');
                return;
            }

            // Render only event names
            const html = items.map(it => {
                const name = escapeHtml((it.evento && it.evento.nome) || 'Evento');
                return `<li class="list-group-item">${name}</li>`;
            }).join('');
            if (list) list.innerHTML = html;

            // Pagination
            const total = data.total || items.length;
            const curr = data.page || userEventsState.page;
            const per  = data.per_page || userEventsState.perPage;
            userEventsState.page = curr;
            renderUserEventsPagination(total, curr, per);
        })
        .catch(err => {
            console.error('loadUserEventsPage error:', err);
            if (loading) loading.classList.add('d-none');
            if (error) error.classList.remove('d-none');
        });
}

function renderUserEventsPagination(total, page, per) {
    const ul = document.getElementById('userEventsPagination');
    if (!ul) return;
    const pages = Math.max(1, Math.ceil(total / per));
    ul.innerHTML = '';
    const mk = (label, p, disabled=false, active=false) =>
        `<li class=\"page-item ${disabled?'disabled':''} ${active?'active ':''}\"><a class=\"page-link ${active?'bg-primary text-white':'text-dark'}\" href=\"#\" data-page=\"${p}\">${label}</a></li>`;
    ul.insertAdjacentHTML('beforeend', mk('«', Math.max(1, page-1), page<=1, false));
    for (let i = 1; i <= pages; i++) {
        ul.insertAdjacentHTML('beforeend', mk(String(i), i, false, i===page));
    }
    ul.insertAdjacentHTML('beforeend', mk('»', Math.min(pages, page+1), page>=pages, false));
    ul.querySelectorAll('a.page-link').forEach(a => a.addEventListener('click', (e) => {
        e.preventDefault();
        const p = parseInt(a.getAttribute('data-page')) || 1;
        if (p === userEventsState.page) return;
        userEventsState.page = p;
        loadUserEventsPage();
    }));
}

function toggleUserStatus(userId, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    const action = newStatus === 'active' ? 'attivare' : 'disattivare';

    if (confirm(`Sei sicuro di voler ${action} questo utente?`)) {
        // TODO: Implementare toggle status tramite API
        alert(`Utente ${newStatus === 'active' ? 'attivato' : 'disattivato'} con successo`);
        location.reload();
    }
}

function exportUsers() {
    // TODO: Implementare esportazione CSV
    alert('Esportazione CSV in sviluppo...');
}

function saveNewUser() {
    const form = document.getElementById('newUserForm');
    const formData = new FormData(form);

    // Validation
    if (!formData.get('nome') || !formData.get('cognome') ||
        !formData.get('email') || !formData.get('azienda')) {
        alert('Compila tutti i campi obbligatori');
        return;
    }

    // Convert to JSON format
    const userData = {
        nome: formData.get('nome'),
        cognome: formData.get('cognome'),
        email: formData.get('email'),
        telefono: formData.get('telefono'),
        azienda: formData.get('azienda'),
        ruolo: formData.get('ruolo'),
        status: formData.get('status')
    };

    // TODO: Implementare creazione utente tramite API
    console.log('New user data:', userData);
    alert('Utente creato con successo!');

    // Chiudi modal e ricarica pagina
    const modal = bootstrap.Modal.getInstance(document.getElementById('newUserModal'));
    modal.hide();
    location.reload();
}

// Filter functions (server-side)
let usersPage = 1;
const usersPerPage = 10;
document.getElementById('searchInput').addEventListener('input', () => { usersPage = 1; filterUsers(); });
document.getElementById('filterCompany').addEventListener('change', () => { usersPage = 1; filterUsers(); });
document.getElementById('filterStatus').addEventListener('change', () => { usersPage = 1; filterUsers(); });

document.addEventListener('DOMContentLoaded', function() {
    // Carica la prima pagina (10 elementi) al load
    initUsersSortControls();
    filterUsers();
});

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// Converte 'YYYY-MM-DD HH:mm[:ss]' in 'DD-MM-YYYY HH:mm:ss'
function formatDateTimeItFull(value) {
    if (value === null || value === undefined) return '';
    const s = String(value).trim();
    const m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?$/);
    if (!m) return escapeHtml(s);
    const yyyy = m[1], mm = m[2], dd = m[3];
    const HH = m[4] || '00', II = m[5] || '00', SS = m[6] || '00';
    return `${dd}-${mm}-${yyyy} ${HH}:${II}:${SS}`;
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

function buildUserRowHtml(u) {
    const id = u.ID ?? u.id ?? '';
    const fullName = escapeHtml(`${u.nome ?? ''} ${u.cognome ?? ''}`.trim());
    const email = escapeHtml(u.email ?? '');
    const azienda = escapeHtml(u.azienda ?? '');
    const telefono = escapeHtml(u.telefono ?? '');
    const ruolo = escapeHtml(u.ruolo ?? '');
    const regs = Number(u.registrations_count ?? 0) || 0;
    const status = escapeHtml((u.status ?? 'active'));
    const badgeClass = status.toLowerCase() === 'unactive' ? 'bg-secondary' : status.toLowerCase() === 'disabled' ? 'bg-danger' : 'bg-success';

    return `
    <tr>
        <td>${id}</td>
        <td><strong>${fullName}</strong></td>
        <td>${email}</td>
        <td>${azienda}</td>
        <td>${telefono}</td>
        <td>${ruolo}</td>
        <td><span class="badge bg-info events-clickable" role="button" tabindex="0" data-user-name="${fullName}" onclick="viewUserRegistrations(${id}, this)" onkeydown="if(event.key==='Enter'){viewUserRegistrations(${id}, this)}">${regs}</span></td>
        <td><span class="badge ${badgeClass}">${status}</span></td>
        <td>
            <button class="btn btn-sm btn-outline-primary" title='Visualizza' type="button"
                onclick="viewUser(${id}, this)"
                data-id="${id}"
                data-nome="${escapeHtml(u.nome ?? '')}"
                data-cognome="${escapeHtml(u.cognome ?? '')}"
                data-email="${email}"
                data-telefono="${telefono}"
                data-azienda="${azienda}"
                data-ruolo="${ruolo}"
                data-status="${status}"
                data-registrazioni="${regs}"
                data-created="${escapeHtml(u.createdAt ?? '')}"
                data-updated="${escapeHtml(u.updatedAt ?? '')}">
                <i class="bi bi-eye-fill"></i>
            </button>
            <button class="btn btn-sm btn-outline-dark" title='Modifica' type="button"
                onclick="editUser(${id}, this)"
                data-id="${id}"
                data-nome="${escapeHtml(u.nome ?? '')}"
                data-cognome="${escapeHtml(u.cognome ?? '')}"
                data-email="${email}"
                data-telefono="${telefono}"
                data-azienda="${azienda}"
                data-ruolo="${ruolo}"
                data-note="${escapeHtml(u.note ?? '')}">
                <i class="bi bi-pencil-square"></i>
            </button>
        </td>
    </tr>`;
}

function filterUsers() {
    const tbody = document.getElementById('usersTable');
    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">Caricamento...</td></tr>';

    const params = new URLSearchParams();
    const q = document.getElementById('searchInput').value.trim();
    const company = document.getElementById('filterCompany').value;
    const status = document.getElementById('filterStatus').value;
    if (q) params.set('search', q);
    if (company) params.set('company', company);
    if (status) params.set('status', status);
    if (usersSortField) {
        params.set('sort', usersSortField);
        params.set('direction', usersSortDir);
    }
    params.set('page', String(usersPage));

    const url = usersApiBasePath + (params.toString() ? ('?' + params.toString()) : '');
    const headers = { 'Accept': 'application/json' };
    const tok = getApiToken();
    if (tok) headers['Authorization'] = `Bearer ${tok}`;

    fetch(url, { headers })
      .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(data => {
          const list = Array.isArray(data) ? data : (data.items || []);
          window._usersCache = list;
          renderUsersRows(list);
          if (!Array.isArray(list) || list.length === 0) {
              return;
          }

          const total = data && typeof data === 'object' ? (data.total ?? list.length) : list.length;
          const page = data && typeof data === 'object' ? (data.page ?? usersPage) : usersPage;
          const per  = data && typeof data === 'object' ? (data.per_page ?? usersPerPage) : usersPerPage;
          renderUsersPagination(total, page, per);
      })
      .catch(err => {
          console.error('filterUsers error:', err);
          tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger">Errore durante il caricamento</td></tr>';
      });
}

function resetFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('filterCompany').value = '';
    document.getElementById('filterStatus').value = '';
    filterUsers();
}

function renderUsersPagination(total, page, per) {
    const ul = document.getElementById('usersPagination');
    if (!ul) return;
    const pages = Math.max(1, Math.ceil(total / per));
    ul.innerHTML = '';
    const mk = (label, p, disabled=false, active=false) =>
        `<li class=\"page-item ${disabled?'disabled':''} ${active?'active ':''}\"><a class=\"page-link ${active?'bg-primary text-white':'text-dark'} \" href=\"#\" data-page=\"${p}\">${label}</a></li>`;
    ul.insertAdjacentHTML('beforeend', mk('«', Math.max(1, page-1), page<=1, false));
    for (let i = 1; i <= pages; i++) {
        ul.insertAdjacentHTML('beforeend', mk(String(i), i, false, i===page));
    }
    ul.insertAdjacentHTML('beforeend', mk('»', Math.min(pages, page+1), page>=pages, false));
    ul.querySelectorAll('a.page-link').forEach(a => a.addEventListener('click', (e) => {
        e.preventDefault();
        const p = parseInt(a.getAttribute('data-page')) || 1;
        if (p === usersPage) return;
        usersPage = p;
        filterUsers();
    }));
}
</script>
