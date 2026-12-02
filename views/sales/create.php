<!-- Content Wrapper. Contains page content -->
<section class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="m-0">Nueva Venta</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><i class="fas fa-home"></i> Inicio</a></li>
                            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/sales"><i class="fas fa-shopping-cart"></i> Ventas</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Nueva venta</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->

    <div class="content">
        <div class="container-fluid">

            <form id="formVenta" action="<?= BASE_URL ?>/sales" method="post" autocomplete="off"
                data-currency="<?= htmlspecialchars(APP_CURRENCY_SYMBOL, ENT_QUOTES, 'UTF-8') ?>"
                data-total="<?= number_format($precio_total, 2, '.', '') ?>"
                data-metodos="<?= htmlspecialchars(json_encode($metodos_activos), ENT_QUOTES, 'UTF-8') ?>">

                <!-- Campos ocultos del formulario principal -->
                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="nro_venta" value="<?= (int)$nro_venta ?>">
                <input type="hidden" name="id_cliente" id="id_cliente_hidden">

                <div class="row">

                    <!-- ===== Columna principal: Wizard de 3 pasos ===== -->
                    <div class="col-md-9 mb-3">
                        <div class="card card-primary card-outline card-outline-tabs">

                            <!-- Tabs numerados -->
                            <div class="card-header p-0 border-bottom-0">
                                <ul class="nav nav-tabs" id="saleTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <a class="nav-link active" id="tab-cliente-link"
                                            data-toggle="tab" href="#pane-cliente" role="tab"
                                            aria-controls="pane-cliente" aria-selected="true">
                                            <i class="fas fa-user mr-1"></i> 1. Cliente
                                        </a>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <a class="nav-link" id="tab-carrito-link"
                                            data-toggle="tab" href="#pane-carrito" role="tab"
                                            aria-controls="pane-carrito" aria-selected="false">
                                            <i class="fas fa-shopping-cart mr-1"></i> 2. Carrito
                                            <span class="badge ml-1 <?= count($cart_items) > 0 ? 'badge-primary' : 'badge-secondary' ?>"
                                                id="badge-cart-count"><?= count($cart_items) ?></span>
                                        </a>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <a class="nav-link" id="tab-pago-link"
                                            data-toggle="tab" href="#pane-pago" role="tab"
                                            aria-controls="pane-pago" aria-selected="false">
                                            <i class="fas fa-cash-register mr-1"></i> 3. Cobro
                                        </a>
                                    </li>
                                </ul>
                            </div>

                            <!-- Barra de progreso -->
                            <div class="card-header bg-light pt-2 pb-2 mb-0 border-top-0">
                                <div class="progress pos-progress" aria-live="polite">
                                    <div id="tab-progress"
                                        class="progress-bar progress-bar-striped progress-bar-animated"
                                        role="progressbar" aria-label="Progreso de la venta"
                                        style="width: 33%"
                                        aria-valuenow="33" aria-valuemin="0" aria-valuemax="100">
                                        Paso 1 de 3
                                    </div>
                                </div>
                            </div>

                            <!-- Contenido de los tabs -->
                            <div class="card-body">
                                <div class="tab-content" id="saleTabsContent">

                                    <?php include __DIR__ . '/partials/_step-client.php'; ?>

                                    <?php include __DIR__ . '/partials/_step-cart.php'; ?>

                                    <?php include __DIR__ . '/partials/_step-payment.php'; ?>

                                </div>
                                <!-- /tab-content -->
                            </div>
                            <!-- /card-body -->

                        </div>
                    </div>
                    <!-- /Columna principal -->

                    <?php include __DIR__ . '/partials/_summary.php'; ?>

                </div>
                <!-- /.row -->

            </form>
            <!-- /formVenta -->


        </div><!-- /.container-fluid -->
    </div>
</section>
<!-- /.content-wrapper -->

<?php include __DIR__ . '/partials/_modal-client.php'; ?>

<?php include __DIR__ . '/partials/_modal-product.php'; ?>

<?php include __DIR__ . '/partials/_modal-new-client.php'; ?>

<!-- Form oculto para agregar al carrito -->
<form id="formCarrito" action="<?= BASE_URL ?>/sales/cart/add" method="post" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="nro_venta" value="<?= (int)$nro_venta ?>">
    <input type="hidden" name="id_producto" id="cart_id_producto">
    <input type="hidden" name="cantidad" id="cart_cantidad">
</form>