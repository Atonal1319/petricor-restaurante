<section class="section">
    <div class="container">
        <p class="eyebrow">Control de gestión</p>
        <h1 class="page-title">Resumen de operación</h1>
        <div class="stats-grid report-stats">
            <article><strong>$<?= number_format((float) $todaySales, 2) ?></strong><span>cobrado hoy (MXN)</span></article>
            <article><strong>$<?= number_format((float) $monthSales, 2) ?></strong><span>cobrado este mes (MXN)</span></article>
            <article><strong><?= (int) $lowStock ?></strong><span>insumos por reponer</span></article>
            <article><strong><?= (int) $pendingReservations ?></strong><span>reservaciones por confirmar</span></article>
        </div>
        <h2 class="subheading">Platillos con más unidades en los últimos 30 días</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Platillo</th><th>Unidades</th><th>Venta registrada</th></tr></thead>
                <tbody>
                <?php foreach ($topDishes as $dish): ?>
                    <tr><td><?= h($dish['nombre']) ?></td><td><?= (int) $dish['unidades'] ?></td><td>$<?= number_format((float) $dish['venta'], 2) ?> MXN</td></tr>
                <?php endforeach; ?>
                <?php if ($topDishes === []): ?><tr><td colspan="3">Aún no hay ventas.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <h2 class="subheading">Registrar pago de pedido</h2>
        <form method="post" class="form-card payment-form">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="action" value="record_payment">
            <label>ID del pedido<input type="number" name="pedido_id" min="1" required></label>
            <label>Método<select name="metodo"><option value="efectivo">Efectivo</option><option value="tarjeta">Tarjeta (registro manual)</option><option value="transferencia">Transferencia</option></select></label>
            <button class="button" type="submit">Registrar pago</button>
            <p class="form-hint">Este registro es interno y no procesa cobros electrónicos.</p>
        </form>
    </div>
</section>
