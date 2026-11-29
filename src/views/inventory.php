<section class="section">
    <div class="container">
        <p class="eyebrow">Control de insumos</p>
        <h1 class="page-title">Inventario de cocina</h1>
        <p>Los ingresos y ajustes quedan asociados a un usuario y registrados en el historial.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ingrediente</th><th>Existencia</th><th>Mínimo</th><th>Costo / unidad</th><th>Estado</th><th>Registrar movimiento</th></tr></thead>
                <tbody>
                <?php foreach ($ingredients as $ingredient): ?>
                    <tr>
                        <td><?= h($ingredient['nombre']) ?></td>
                        <td><?= h($ingredient['stock']) ?> <?= h($ingredient['unidad']) ?></td>
                        <td><?= h($ingredient['stock_minimo']) ?> <?= h($ingredient['unidad']) ?></td>
                        <td>$<?= number_format((float) $ingredient['costo_unitario'], 2) ?></td>
                        <td><span class="status <?= (int) $ingredient['bajo_minimo'] ? 'status-warning' : '' ?>"><?= (int) $ingredient['bajo_minimo'] ? 'Reponer' : 'Disponible' ?></span></td>
                        <td>
                            <form method="post" class="row-form">
                                <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                                <input type="hidden" name="action" value="adjust_stock">
                                <input type="hidden" name="id" value="<?= (int) $ingredient['id'] ?>">
                                <select name="tipo"><option value="entrada">Entrada +</option><option value="ajuste">Fijar existencia</option></select>
                                <input type="number" name="cantidad" min="0.001" step="0.001" required aria-label="Cantidad">
                                <input type="text" name="nota" maxlength="255" placeholder="Nota">
                                <button class="button button-small" type="submit">Registrar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <h2 class="subheading">Movimientos recientes</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Fecha</th><th>Ingrediente</th><th>Tipo</th><th>Cantidad</th><th>Nota</th><th>Usuario</th></tr></thead>
                <tbody>
                <?php foreach ($inventoryMovements as $movement): ?>
                    <tr>
                        <td><?= h($movement['creado_en']) ?></td>
                        <td><?= h($movement['ingrediente']) ?></td>
                        <td><?= h($movement['tipo']) ?></td>
                        <td><?= h($movement['cantidad']) ?> <?= h($movement['unidad']) ?></td>
                        <td><?= h($movement['nota']) ?></td>
                        <td><?= h($movement['usuario'] ?? 'Sistema') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($inventoryMovements === []): ?><tr><td colspan="6">Sin movimientos registrados.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
