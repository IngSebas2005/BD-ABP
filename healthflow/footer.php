    </main><!-- /page-content -->
</div><!-- /main-content -->

</div><!-- /app-wrapper -->

<!-- Modal de confirmación global -->
<div class="modal-overlay" id="modal-confirm">
    <div class="modal modal-sm">
        <div class="modal-header">
            <div class="modal-title">⚠️ Confirmar acción</div>
            <button class="modal-close" onclick="Modal.close('modal-confirm')">✕</button>
        </div>
        <div class="modal-body">
            <p id="confirm-msg" style="color:var(--text);font-size:.95rem;">¿Está seguro de esta acción?</p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="Modal.close('modal-confirm')">Cancelar</button>
            <button class="btn btn-danger" id="confirm-ok">Confirmar</button>
        </div>
    </div>
</div>

<!-- Scripts principales -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="assets/js/main.js"></script>

</body>
</html>
