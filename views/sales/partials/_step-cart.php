                                    <!-- ===== Tab 2: Carrito ===== -->
                                    <div class="tab-pane fade" id="pane-carrito" role="tabpanel"
                                        aria-labelledby="tab-carrito-link">

                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <h2 class="h5 mb-0">Productos en el carrito</h2>
                                            <button type="button" class="btn btn-primary btn-sm"
                                                data-toggle="modal" data-target="#modal-buscar_producto">
                                                <i class="fas fa-search mr-1"></i> Buscar producto
                                            </button>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-bordered table-sm table-hover table-striped">
                                                <thead class="bg-secondary text-white">
                                                    <tr class="text-center">
                                                        <th class="d-none d-sm-table-cell">#</th>
                                                        <th>Producto</th>
                                                        <th class="d-none d-md-table-cell">Descripción</th>
                                                        <th>Cant.</th>
                                                        <th>P. Unit.</th>
                                                        <th>Subtotal</th>
                                                        <th>Acción</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php $i = 0;
                                                    foreach ($cart_items as $item) :
                                                        $i++;
                                                        ?>
                                                        <tr>
                                                            <td class="text-center d-none d-sm-table-cell"><?= $i ?></td>
                                                            <td><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                                            <td class="d-none d-md-table-cell">
                                                                <?= htmlspecialchars($item['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                            </td>
                                                            <td class="text-center"><?= (int)$item['cantidad'] ?></td>
                                                            <td class="text-center">
                                                                <?= APP_CURRENCY_SYMBOL ?> <?= number_format((float)$item['precio_venta'], 2) ?>
                                                            </td>
                                                            <td class="text-center"><?= APP_CURRENCY_SYMBOL ?> <?= number_format($item['subtotal'], 2) ?></td>
                                                            <td class="text-center">
                                                                <form action="<?= BASE_URL ?>/sales/cart/remove"
                                                                    method="post" style="display:inline;"
                                                                    class="form-cart-remove">
                                                                    <input type="hidden" name="csrf_token"
                                                                        value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                                                                    <input type="hidden" name="id_carrito"
                                                                        value="<?= (int)$item['id_carrito'] ?>">
                                                                    <button type="submit" class="btn btn-danger btn-sm"
                                                                        aria-label="Eliminar producto del carrito">
                                                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                                                        <span class="d-none d-md-inline ml-1">Eliminar</span>
                                                                    </button>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    <?php if (empty($cart_items)) : ?>
                                                        <tr>
                                                            <td colspan="7" class="text-center cart-empty-cell py-4">
                                                                <i class="fas fa-cart-arrow-down fa-2x mb-2 d-block" aria-hidden="true"></i>
                                                                Sin productos. Usa "Buscar producto" para agregar ítems.
                                                            </td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                                <?php if (!empty($cart_items)) : ?>
                                                    <tfoot>
                                                        <tr class="font-weight-bold bg-light">
                                                            <td class="d-none d-sm-table-cell"></td>
                                                            <td class="text-right">Total</td>
                                                            <td class="d-none d-md-table-cell"></td>
                                                            <td class="text-center"><?= $cantidad_total ?></td>
                                                            <td></td>
                                                            <td class="text-center bg-warning">
                                                                <?= APP_CURRENCY_SYMBOL ?> <?= number_format($precio_total, 2) ?>
                                                            </td>
                                                            <td></td>
                                                        </tr>
                                                    </tfoot>
                                                <?php endif; ?>
                                            </table>
                                        </div>

                                        <div class="d-flex justify-content-between mt-3">
                                            <button type="button" class="btn btn-secondary" id="btn-ant-carrito">
                                                <i class="fas fa-arrow-left mr-1"></i> Anterior
                                            </button>
                                            <button type="button" class="btn btn-primary" id="btn-sig-carrito">
                                                Siguiente <i class="fas fa-arrow-right ml-1"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <!-- /Tab Carrito -->
