                    <!-- ===== Columna derecha: Resumen de venta ===== -->
                    <div class="col-md-3 mb-3">
                        <div class="card card-outline card-primary sticky-top" style="top: 10px;">
                            <div class="card-header">
                                <h2 class="card-title">
                                    <i class="fas fa-receipt mr-1"></i> Resumen de venta
                                </h2>
                            </div>
                            <div class="card-body p-0">
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item">
                                        <small class="text-muted d-block">Nro. Venta</small>
                                        <strong class="text-primary"><?= (int)$nro_venta ?></strong>
                                    </li>
                                    <li class="list-group-item">
                                        <small class="text-muted d-block">Cliente</small>
                                        <span id="resumen-cliente" class="text-muted font-italic">
                                            Consumidor final
                                        </span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-muted d-block">Productos</small>
                                            <span id="resumen-cantidad"><?= count($cart_items) ?></span>
                                        </div>
                                        <span class="badge badge-warning badge-pill px-2 py-1"
                                            id="resumen-total" style="font-size: 0.85rem;">
                                            <?= APP_CURRENCY_SYMBOL ?> <?= number_format($precio_total, 2) ?>
                                        </span>
                                    </li>
                                    <li class="list-group-item">
                                        <small class="text-muted d-block">Estado</small>
                                        <span class="badge badge-warning">Pendiente</span>
                                    </li>
                                </ul>
                            </div>
                            <div class="card-footer">
                                <button type="button" id="btn-cancelar-venta" class="btn btn-default btn-block"
                                    data-nro-venta="<?= (int)$nro_venta ?>"
                                    data-csrf="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fas fa-times mr-1"></i> Cancelar
                                </button>
                            </div>
                        </div>
                    </div>
                    <!-- /Columna derecha -->
