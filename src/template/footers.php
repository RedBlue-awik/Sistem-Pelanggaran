    <!-- Font Awesome for icons -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/js/all.min.js" integrity="sha512-6BTOlkauINO65nLhXhthZMtepgJSghyimIalb+crKRPhvhmsCdnIuGcVbR5/aQY2A+260iC1OPy1oCdB6pSSwQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- DataTables -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- SweetAlert JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.min.js"></script>

    <script>
        // Sidebar toggle for responsive
        document.addEventListener('DOMContentLoaded', function() {
            var sidebar = document.getElementById('sidebar');
            var sidebarToggle = document.getElementById('sidebarToggle');
            var mainContent = document.getElementById('mainContent');

            sidebarToggle.addEventListener('click', function(e) {
                e.stopPropagation();
                sidebar.classList.toggle('show');
            });

            // Tutup sidebar jika klik di luar sidebar pada layar kecil
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 991.98 && sidebar.classList.contains('show')) {
                    if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                        sidebar.classList.remove('show');
                    }
                }
            });
        });
    </script>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add animation class when dropdown is shown
            const dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'))
            const dropdownList = dropdownElementList.map(function(dropdownToggleEl) {
                return new bootstrap.Dropdown(dropdownToggleEl)
            });

            // Add animation class when dropdown is shown
            document.getElementById('dropdownUser').addEventListener('shown.bs.dropdown', function() {
                const dropdownMenu = this.nextElementSibling;
                dropdownMenu.classList.add('dropdown-menu-animated');
            });

            // Remove animation class when dropdown is hidden to reset animation
            document.getElementById('dropdownUser').addEventListener('hidden.bs.dropdown', function() {
                const dropdownMenu = this.nextElementSibling;
                dropdownMenu.classList.remove('dropdown-menu-animated');
            });
        });
    </script>