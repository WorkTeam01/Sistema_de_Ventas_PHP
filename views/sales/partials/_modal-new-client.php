<!-- ===== Modal: Nuevo cliente ===== -->
<div class="modal fade" id="modal-nuevo_cliente" tabindex="-1" role="dialog" aria-labelledby="modal-nuevo_cliente-title">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success">
                <h2 class="modal-title h5" id="modal-nuevo_cliente-title"><i class="fas fa-user-plus mr-1"></i> Registrar nuevo cliente</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formNuevoCliente" autocomplete="off">
                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nc_nombre">Nombre <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nc_nombre" name="nombre_cliente"
                                    maxlength="255" placeholder="Nombre completo del cliente">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nc_nit_ci">NIT/CI <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nc_nit_ci" name="nit_ci_cliente"
                                    maxlength="50" placeholder="Número de NIT o CI">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nc_celular">Celular <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nc_celular" name="celular_cliente"
                                    maxlength="50" placeholder="Número de celular">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nc_email">Correo electrónico <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="nc_email" name="email_cliente"
                                    maxlength="254" placeholder="correo@ejemplo.com">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-success" id="btnNuevoCliente">
                        <i class="fas fa-check"></i> Crear y seleccionar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- /Modal nuevo cliente -->
