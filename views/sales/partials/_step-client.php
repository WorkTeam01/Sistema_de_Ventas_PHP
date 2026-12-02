                                    <!-- ===== Tab 1: Cliente ===== -->
                                    <div class="tab-pane fade show active" id="pane-cliente" role="tabpanel"
                                        aria-labelledby="tab-cliente-link">

                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <h2 class="h5 mb-0">Selección de cliente</h2>
                                            <div>
                                                <?php if ($can['manage_clients']): ?>
                                                    <button type="button" class="btn btn-success btn-sm mr-1"
                                                        data-toggle="modal" data-target="#modal-nuevo_cliente">
                                                        <i class="fas fa-user-plus mr-1"></i> Nuevo cliente
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-primary btn-sm"
                                                    data-toggle="modal" data-target="#modal-buscar_cliente">
                                                    <i class="fas fa-search mr-1"></i> Buscar cliente
                                                </button>
                                            </div>
                                        </div>

                                        <div class="card card-outline card-primary mb-0">
                                            <div class="card-header">
                                                <h3 class="card-title font-weight-bold">Datos del cliente</h3>
                                                <div class="card-tools m-0">
                                                    <button type="button" class="btn btn-tool"
                                                        data-card-widget="collapse" aria-label="Colapsar tarjeta">
                                                        <i class="fas fa-minus" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="card-body" aria-live="polite">
                                                <div id="alert-sin-cliente" class="alert alert-warning py-2 mb-0">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                                    No se ha seleccionado ningún cliente. Puede continuar con la venta
                                                    (se registrará como <strong>Consumidor final</strong>) o buscar/crear
                                                    un cliente.
                                                </div>
                                                <div id="cliente-fields" class="d-none">
                                                    <div id="alert-cliente-ok"
                                                        class="alert alert-success alert-dismissible fade show"
                                                        role="alert">
                                                        <i class="fas fa-check-circle mr-1"></i>
                                                        Cliente seleccionado correctamente.
                                                        <button type="button" class="close" data-dismiss="alert"
                                                            aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <div class="form-group mb-2">
                                                                <label for="cliente_nombre" class="small text-muted mb-1">Nombre</label>
                                                                <input type="text" id="cliente_nombre"
                                                                    class="form-control form-control-sm"
                                                                    autocomplete="off" readonly>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group mb-2">
                                                                <label for="cliente_nit" class="small text-muted mb-1">Nit / CI</label>
                                                                <input type="text" id="cliente_nit"
                                                                    class="form-control form-control-sm"
                                                                    autocomplete="off" readonly>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group mb-2">
                                                                <label for="cliente_celular" class="small text-muted mb-1">Celular</label>
                                                                <input type="text" id="cliente_celular"
                                                                    class="form-control form-control-sm"
                                                                    autocomplete="off" readonly>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="form-group mb-0">
                                                                <label for="cliente_email" class="small text-muted mb-1">Correo</label>
                                                                <input type="text" id="cliente_email"
                                                                    class="form-control form-control-sm"
                                                                    autocomplete="off" readonly>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="text-right mt-3">
                                            <button type="button" class="btn btn-primary" id="btn-sig-cliente">
                                                Siguiente <i class="fas fa-arrow-right ml-1"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <!-- /Tab Cliente -->
