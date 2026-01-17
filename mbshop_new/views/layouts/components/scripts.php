<script src="<?= $basePath ?>/public/assets/js/vendors.min.js"></script>
<script src="<?= $basePath ?>/public/assets/js/app.js"></script>
<script src="<?= $basePath ?>/public/assets/js/pages/dashboard.js"></script>
<?php if (isset($extra_scripts)) echo $extra_scripts; ?>

<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        // Initialize Select2 on any element with class 'select2'
        $('.select2').select2({
            width: '100%'
        });
    });
</script>

<script>
    lucide.createIcons();
</script>
    <!-- Datatables js -->
    <script src="<?= $basePath ?>/public/assets/plugins/datatables/dataTables.min.js"></script>
    <script src="<?= $basePath ?>/public/assets/plugins/datatables/dataTables.bootstrap5.min.js"></script>
    <script src="<?= $basePath ?>/public/assets/plugins/datatables/dataTables.responsive.min.js"></script>
    <script src="<?= $basePath ?>/public/assets/plugins/datatables/responsive.bootstrap5.min.js"></script>

    <script>
        new DataTable('[data-tables="basic"]', {
            language: {
                paginate: {
                    first: '<i class="ti ti-chevrons-left"></i>',   // Tabler First
                    previous: '<i class="ti ti-chevron-left"></i>', // Tabler Prev
                    next: '<i class="ti ti-chevron-right"></i>',    // Tabler Next
                    last: '<i class="ti ti-chevrons-right"></i>'    // Tabler Last
                }
            }
        });

 

    </script>
</body>
</html>
