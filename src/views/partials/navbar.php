<?php
$isAdminNav = false;
if (isset($is_admin_nav)) {
    $isAdminNav = (bool) $is_admin_nav;
} else {
    $reqUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $isAdminNav = is_string($reqUri) && strpos($reqUri, '/admin/') === 0;
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <?php $brandHref = $isAdminNav ? '/admin' : '/'; ?>
        <a class="navbar-brand" href="<?php echo htmlspecialchars($brandHref, ENT_QUOTES); ?>">
            <i class="bi bi-calendar-event"></i>
            ADNKronos Eventi
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <!--li class="nav-item">
                    <a class="nav-link <?php echo ($current_page ?? '') === 'dashboard' ? 'active' : ''; ?>" href="/dashboard">
                        <i class="bi bi-speedometer2"></i>
                        Dashboard
                    </a>
                </li-->
                <?php if ($isAdminNav): ?>
                <!--li class="nav-item">
                    <a class="nav-link <?php echo ($current_page ?? '') === 'eventi' ? 'active' : ''; ?>" href="/eventi">
                        <i class="bi bi-calendar-event"></i>
                        Eventi
                    </a>
                </li-->
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page ?? '') === 'admin-archivio-eventi' ? 'active' : ''; ?>" href="/admin/archivio-eventi">
                        <i class="bi bi-archive"></i>
                        Eventi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page ?? '') === 'iscrizioni' ? 'active' : ''; ?>" href="/admin/iscrizioni">
                        <i class="bi bi-person-plus"></i>
                        Iscrizioni
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page ?? '') === 'admin-utenti' ? 'active' : ''; ?>" href="/admin/utenti">
                        <i class="bi bi-people"></i>
                        Utenti
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Global Loading Spinner Overlay (ADNKronos style) -->
<style>
  :root { --adnk-red: #be1e2d; --adnk-black: #000; }
  #globalLoadingOverlay { position: fixed; inset: 0; z-index: 2050; display: none; align-items: center; justify-content: center; }
  #globalLoadingOverlay.active { display: flex; }
  #globalLoadingOverlay .backdrop { position: absolute; inset: 0; backdrop-filter: blur(1px); }
  #globalLoadingOverlay .box { position: relative; z-index: 1; background: var(--adnk-black); border: 1px solid rgba(255,255,255,0.08); border-top: 3px solid var(--adnk-red); border-radius: 10px; padding: 1rem 1.25rem; box-shadow: 0 .5rem 1.25rem rgba(0,0,0,.4); display: flex; flex-direction: column; align-items: center; }
  #globalLoadingOverlay .label { margin-top: .6rem; font-weight: 700; color: #ffffff; text-transform: uppercase; letter-spacing: .06em; }
  #globalLoadingOverlay .spinner-border { width: 3rem; height: 3rem; color: var(--adnk-red); border-width: .3rem; }
  /* Avoid flicker for very fast requests */
</style>
<div id="globalLoadingOverlay" aria-hidden="true">
  <div class="backdrop"></div>
  <div class="box" role="status" aria-live="polite" aria-atomic="true">
    <div class="spinner-border" aria-hidden="true"></div>
    <div class="label">Caricamento...</div>
  </div>
  <span class="visually-hidden">Caricamento in corso</span>

</div>

<script>
// Global spinner controller + fetch hook
(function() {
  const overlay = document.getElementById('globalLoadingOverlay');
  if (!overlay) return;
  let active = 0;
  let showTimer = null;

  function applyVisible(vis) {
    if (!overlay) return;
    if (vis) overlay.classList.add('active');
    else overlay.classList.remove('active');
  }

  function scheduleShow() {
    // small delay to avoid flashing for ultra-fast requests
    if (showTimer) return;
    showTimer = setTimeout(() => { applyVisible(true); showTimer = null; }, 120);
  }

  function cancelShow() {
    if (showTimer) { clearTimeout(showTimer); showTimer = null; }
  }

  function show() {
    active++;
    if (active === 1) scheduleShow();
  }

  function hide() {
    if (active > 0) active--;
    if (active === 0) { cancelShow(); applyVisible(false); }
  }

  // Expose helpers if manual control needed
  window.showGlobalSpinner = show;
  window.hideGlobalSpinner = hide;

  // Hook window.fetch globally
  if (typeof window.fetch === 'function') {
    const originalFetch = window.fetch.bind(window);
    window.fetch = function(...args) {
      try { show(); } catch(e) {}
      const p = originalFetch(...args);
      // Ensure we hide regardless of success/failure
      return p.finally ? p.finally(() => { try { hide(); } catch(e) {} })
                      : p.then(
                          (res) => { try { hide(); } catch(e) {} ; return res; },
                          (err) => { try { hide(); } catch(e) {} ; return Promise.reject(err); }
                        );
    };
  }
})();
</script>
