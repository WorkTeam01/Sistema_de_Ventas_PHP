                                    <!-- ===== Tab 3: Cobro ===== -->
                                    <div class="tab-pane fade" id="pane-pago" role="tabpanel"
                                        aria-labelledby="tab-pago-link">

                                        <h2 class="h5 mb-3">Cobro</h2>

                                        <?php if (empty($metodos_activos)) : ?>
                                            <div class="alert alert-warning py-2" role="alert" id="alert-sin-metodos">
                                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                                No hay métodos de pago activos. Configure al menos un método de pago
                                                para poder cobrar la venta.
                                            </div>
                                        <?php else : ?>
                                            <div class="row justify-content-center">
                                                <div class="col-md-8">

                                                    <div class="form-group">
                                                        <label for="total_a_cancelar_display" class="text-muted small mb-1">Monto a cancelar</label>
                                                        <input type="text" id="total_a_cancelar_display"
                                                            class="form-control text-center bg-warning font-weight-bold"
                                                            style="font-size: 1.3rem;"
                                                            value="<?= htmlspecialchars(APP_CURRENCY_SYMBOL, ENT_QUOTES, 'UTF-8') ?> <?= number_format($precio_total, 2) ?>" readonly>
                                                    </div>

                                                    <!-- Selector de forma de pago -->
                                                    <fieldset class="form-group">
                                                        <legend class="col-form-label pt-0 small text-muted mb-1">
                                                            Forma de pago
                                                        </legend>
                                                        <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                                                            <label class="btn btn-outline-primary active" id="btn-pago-unico">
                                                                <input type="radio" name="forma_pago" id="forma_pago_unico"
                                                                    value="unico" autocomplete="off" checked>
                                                                Pago único
                                                            </label>
                                                            <label class="btn btn-outline-primary" id="btn-pago-mixto">
                                                                <input type="radio" name="forma_pago" id="forma_pago_mixto"
                                                                    value="mixto" autocomplete="off">
                                                                Pago mixto
                                                            </label>
                                                        </div>
                                                    </fieldset>

                                                    <!-- Pago único -->
                                                    <div id="seccion-pago-unico">
                                                        <div class="form-group">
                                                            <label for="metodo-pago-unico" class="small text-muted mb-1">Método de pago</label>
                                                            <select id="metodo-pago-unico" class="form-control">
                                                                <?php foreach ($metodos_activos as $metodo) : ?>
                                                                    <option value="<?= (int)$metodo['id_metodo_pago'] ?>"
                                                                        data-tipo="<?= htmlspecialchars($metodo['tipo'], ENT_QUOTES, 'UTF-8') ?>">
                                                                        <?= htmlspecialchars($metodo['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="form-group">
                                                            <label for="monto-unico" class="small text-muted mb-1">Monto</label>
                                                            <div class="input-group">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><?= APP_CURRENCY_SYMBOL ?></span>
                                                                </div>
                                                                <input type="number" id="monto-unico"
                                                                    class="form-control text-center"
                                                                    inputmode="decimal" step="0.01" min="0"
                                                                    autocomplete="off"
                                                                    value="<?= number_format($precio_total, 2, '.', '') ?>">
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Pago mixto -->
                                                    <div id="seccion-pago-mixto" class="d-none">
                                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                                            <small class="text-muted">
                                                                Agregue una fila por cada método usado.
                                                            </small>
                                                            <button type="button" class="btn btn-success btn-sm" id="btn-agregar-pago">
                                                                <i class="fas fa-plus mr-1"></i> Agregar método de pago
                                                            </button>
                                                        </div>
                                                        <div id="contenedor-pagos"></div>
                                                    </div>

                                                    <div class="alert alert-info py-2 mb-2 d-none" id="cobro-faltante" role="status"></div>
                                                    <div class="alert alert-success py-2 mb-2 d-none" id="cobro-vuelto" role="status"></div>
                                                    <div class="alert alert-warning py-2 mb-2 d-none" id="cobro-exceso-aviso" role="alert"></div>

                                                </div>
                                            </div>

                                            <!-- Template de fila de pago mixto (clonado con importNode) -->
                                            <template id="template-pago-mixto">
                                                <div class="card card-outline card-secondary mb-2 pago-item">
                                                    <div class="card-body py-2">
                                                        <div class="form-group mb-2">
                                                            <label class="small text-muted mb-1">Método de pago</label>
                                                            <select class="form-control form-control-sm select-metodo-pago"></select>
                                                        </div>
                                                        <div class="form-group mb-2">
                                                            <label class="small text-muted mb-1">Monto</label>
                                                            <div class="input-group input-group-sm">
                                                                <div class="input-group-prepend">
                                                                    <span class="input-group-text"><?= APP_CURRENCY_SYMBOL ?></span>
                                                                </div>
                                                                <input type="number" class="form-control text-center pago-monto-mixto"
                                                                    inputmode="decimal" step="0.01" min="0"
                                                                    autocomplete="off"
                                                                    aria-label="Monto del método de pago">
                                                            </div>
                                                        </div>
                                                        <div class="text-right">
                                                            <button type="button" class="btn btn-danger btn-sm btn-eliminar-pago">
                                                                <i class="fas fa-trash mr-1"></i> Eliminar
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        <?php endif; ?>

                                        <div class="d-flex justify-content-between mt-3">
                                            <button type="button" class="btn btn-secondary" id="btn-ant-pago">
                                                <i class="fas fa-arrow-left mr-1"></i> Anterior
                                            </button>
                                            <button type="submit" class="btn btn-primary" id="btn_guardar_venta"
                                                <?= empty($metodos_activos) ? 'disabled' : '' ?>>
                                                <i class="fas fa-check mr-1"></i> Guardar venta
                                            </button>
                                        </div>
                                    </div>
                                    <!-- /Tab Cobro -->
