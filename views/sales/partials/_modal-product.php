<!-- ===== Modal: Búsqueda de producto ===== -->
<div class="modal fade" id="modal-buscar_producto" tabindex="-1" role="dialog" aria-modal="true"
    aria-labelledby="modal-buscar_producto-title">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h2 class="modal-title h4" id="modal-buscar_producto-title"><i class="fas fa-box mr-1"></i> Búsqueda del producto</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table id="productTable"
                        class="table table-bordered table-hover table-striped table-sm">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">Seleccionar</th>
                                <th class="text-center">Código</th>
                                <th class="text-center">Categoría</th>
                                <th class="text-center">Nombre</th>
                                <th class="text-center">Imagen</th>
                                <th class="text-center">Descripción</th>
                                <th class="text-center">Stock</th>
                                <th class="text-center">Precio venta</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $nro_prod = 0;
                            foreach ($products as $product) : ?>
                                <tr>
                                    <td class="text-center"><?= ++$nro_prod ?></td>
                                    <td class="text-center">
                                        <button type="button"
                                            class="btn btn-info btn-sm btn-seleccionar"
                                            data-id="<?= (int)$product['id_producto'] ?>"
                                            data-nombre="<?= htmlspecialchars($product['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-descripcion="<?= htmlspecialchars($product['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-precio="<?= htmlspecialchars($product['precio_venta'], ENT_QUOTES, 'UTF-8') ?>">
                                            Seleccionar
                                        </button>
                                    </td>
                                    <td><?= htmlspecialchars($product['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($product['nombre_categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($product['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center">
                                        <img src="<?= BASE_URL . '/uploads/products/' . htmlspecialchars($product['imagen'], ENT_QUOTES, 'UTF-8') ?>"
                                            width="50" class="rounded" alt="" loading="lazy">
                                    </td>
                                    <td><?= htmlspecialchars($product['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center"><?= (int)$product['stock'] ?></td>
                                    <td class="text-center">
                                        <?= APP_CURRENCY_SYMBOL ?> <?= htmlspecialchars($product['precio_venta'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Detalle del producto seleccionado -->
                <div class="row mt-3">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="prod_nombre">Producto seleccionado</label>
                            <input type="text" id="prod_nombre" class="form-control" autocomplete="off" readonly>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="prod_descripcion">Descripción</label>
                            <textarea class="form-control" id="prod_descripcion" rows="2" readonly></textarea>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label for="prod_cantidad">Cantidad</label>
                            <input type="number" id="prod_cantidad" class="form-control"
                                autocomplete="off" min="1" value="1">
                            <small class="text-danger d-none" id="lbl_cantidad">* Ingrese la cantidad</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label for="prod_precio">Precio unitario</label>
                            <input type="text" id="prod_precio" class="form-control" autocomplete="off" readonly>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" id="btn_agregar_carrito" class="btn btn-primary">
                    <i class="fas fa-cart-plus mr-1"></i> Agregar al carrito
                </button>
            </div>
        </div>
    </div>
</div>
<!-- /Modal producto -->
