            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        // Toggle sidebar
        $('#sidebarToggle').on('click', function() {
            $('.admin-container').toggleClass('sidebar-collapsed');
        });

        // Initialize DataTables
        $(document).ready(function() {
            $('.datatable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[0, 'asc']]
            });
        });

        // Confirm before deleting
        function confirmDelete(item) {
            return confirm(`Are you sure you want to delete this ${item}? This action cannot be undone.`);
        }
    </script>
</body>
</html>
