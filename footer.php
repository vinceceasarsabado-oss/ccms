        </div><!-- /.content-area (or .container) -->

    <?php if (isLoggedIn()): ?>
        <footer class="app-footer">
            <p class="mb-0">&copy; 2026 Campus Check-in Monitoring System (CCMS) | BSIS-2A</p>
            <small>Bea Antonia S. Lacson | Nicole M. Tabanao | Quin Ann M. Salomeo</small>
        </footer>
    </div><!-- /.main-wrapper -->
    <?php endif; ?>

    <div class="offline-indicator" id="offlineIndicator">
        <i class="bi bi-wifi-off me-2"></i>Offline Mode - Data saved locally
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.addEventListener('offline', () => {
            document.getElementById('offlineIndicator').style.display = 'block';
        });
        window.addEventListener('online', () => {
            document.getElementById('offlineIndicator').style.display = 'none';
        });

        // Mobile sidebar toggle
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar  = document.getElementById('ccmsSidebar');
            const overlay  = document.getElementById('sidebarOverlay');
            const toggle   = document.getElementById('sidebarToggle');
            if (toggle && sidebar && overlay) {
                toggle.addEventListener('click', () => {
                    sidebar.classList.toggle('show');
                    overlay.classList.toggle('show');
                });
                overlay.addEventListener('click', () => {
                    sidebar.classList.remove('show');
                    overlay.classList.remove('show');
                });
            }
        });
    </script>
    <?php if (isset($extraJS)) echo $extraJS; ?>
</body>
</html>
