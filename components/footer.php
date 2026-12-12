    </div><!-- Akhir .main-wrapper -->
    <!-- Import JS Bootstrap 5 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalElement = document.getElementById('modalKonfirmasiHapus');
            const modal = new bootstrap.Modal(modalElement);
            const message = document.getElementById('pesanKonfirmasiHapus');
            const confirmButton = document.getElementById('tombolKonfirmasiHapus');

            document.addEventListener('click', function (event) {
                const trigger = event.target.closest('[data-confirm-delete]');
                if (!trigger) {
                    return;
                }

                event.preventDefault();
                message.textContent = 'Data "' + trigger.dataset.confirmDelete + '" akan dihapus permanen dan tidak dapat dikembalikan.';
                confirmButton.href = trigger.href;
                modal.show();
            });

            modalElement.addEventListener('hidden.bs.modal', function () {
                confirmButton.href = '#';
            });
        });
    </script>
</body>
</html>
