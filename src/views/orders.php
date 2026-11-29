<section class="section">
    <div class="container">
        <p class="eyebrow"><?= in_array($user['role'], ['administrador', 'gerente', 'mesero', 'cocinero'], true) ? 'Operación' : 'Tu cuenta' ?></p>
        <h1 class="page-title">Pedidos</h1>
        <?php if ($orders === []): ?>
            <p>Aún no hay pedidos registrados.</p>
        <?php endif; ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Pedido</th><th>Cliente</th><th>Creado</th><th>Detalle</th><th>Total</th><th>Estado</th><th>Acción</th></tr></thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= (int) $order['id'] ?></td>
                        <td><?= h($order['cliente'] ?? 'Cliente') ?></td>
                        <td><?= h($order['creado_en']) ?></td>
                        <td><?php foreach ($order['items'] as $item): ?><div><?= (int) $item['cantidad'] ?> × <?= h($item['nombre']) ?></div><?php endforeach; ?></td>
                        <td>$<?= number_format((float) $order['total'], 2) ?></td>
                        <td><span class="status"><?= h($order['estado']) ?></span></td>
                        <td>
                        <?php
                        $nextStatuses = [
                            'nuevo' => ['preparacion' => 'Preparación', 'cancelado' => 'Cancelar'],
                            'preparacion' => ['listo' => 'Listo', 'cancelado' => 'Cancelar'],
                            'listo' => ['entregado' => 'Entregado', 'cancelado' => 'Cancelar'],
                        ][$order['estado']] ?? [];
                        ?>
                        <?php if (in_array($user['role'], ['administrador', 'gerente', 'mesero', 'cocinero'], true) && $nextStatuses !== []): ?>
                            <form method="post" class="row-form">
                                <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                                <input type="hidden" name="action" value="order_status">
                                <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                                <select name="estado" aria-label="Nuevo estado">
                                    <?php foreach ($nextStatuses as $value => $label): ?><option value="<?= h($value) ?>"><?= h($label) ?></option><?php endforeach; ?>
                                </select>
                                <button class="button button-small" type="submit">Actualizar</button>
                            </form>
                        <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
