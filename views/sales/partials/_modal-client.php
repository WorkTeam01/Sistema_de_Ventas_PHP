<!-- ===== Modal: Búsqueda de cliente ===== -->
<div class="modal fade" id="modal-buscar_cliente" tabindex="-1" role="dialog" aria-modal="true"
    aria-labelledby="modal-buscar_cliente-title">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h2 class="modal-title h4" id="modal-buscar_cliente-title"><i class="fas fa-users mr-1"></i> Búsqueda del cliente</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table id="clientTable"
                        class="table table-bordered table-hover table-striped table-sm">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">Seleccionar</th>
                                <th class="text-center">Nombre del cliente</th>
                                <th class="text-center">Nit / CI</th>
                                <th class="text-center">Celular</th>
                                <th class="text-center">Correo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $nro_cli = 0;
                            foreach ($clients as $client) : ?>
                                <tr>
                                    <td class="text-center"><?= ++$nro_cli ?></td>
                                    <td class="text-center">
                                        <button type="button"
                                            class="btn btn-info btn-sm btn-seleccionar-cliente"
                                            data-id="<?= (int)$client['id_cliente'] ?>"
                                            data-nombre="<?= htmlspecialchars($client['nombre_cliente'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-nit="<?= htmlspecialchars($client['nit_ci_cliente'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-celular="<?= htmlspecialchars($client['celular_cliente'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-email="<?= htmlspecialchars($client['email_cliente'], ENT_QUOTES, 'UTF-8') ?>">
                                            Seleccionar
                                        </button>
                                    </td>
                                    <td><?= htmlspecialchars($client['nombre_cliente'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center">
                                        <?= htmlspecialchars($client['nit_ci_cliente'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="text-center">
                                        <?= htmlspecialchars($client['celular_cliente'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td><?= htmlspecialchars($client['email_cliente'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">
                    <i class="fas fa-times"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
<!-- /Modal cliente -->
