<section class="section">
    <div class="container">
        <p class="eyebrow">Atención al cliente</p>
        <h1 class="page-title">Solicitudes de reservación</h1>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Fecha</th><th>Cliente</th><th>Contacto</th><th>Personas</th><th>Notas</th><th>Estado</th><th>Actualizar</th></tr></thead>
                <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td><?= h($reservation['fecha_hora']) ?></td>
                        <td><?= h($reservation['nombre_cliente']) ?></td>
                        <td><a href="mailto:<?= h($reservation['email_cliente']) ?>"><?= h($reservation['email_cliente']) ?></a><br><?= h($reservation['telefono']) ?></td>
                        <td><?= (int) $reservation['personas'] ?></td>
                        <td><?= h($reservation['notas']) ?></td>
                        <td><span class="status"><?= h($reservation['estado']) ?></span></td>
                        <td>
                            <?php
                            $nextStates = [
                                'solicitada' => ['confirmada' => 'Confirmar', 'cancelada' => 'Cancelar'],
                                'confirmada' => ['completada' => 'Completar', 'cancelada' => 'Cancelar'],
                            ][$reservation['estado']] ?? [];
                            ?>
                            <?php if ($nextStates !== []): ?>
                                <form method="post" class="row-form">
                                    <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="reservation_status">
                                    <input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>">
                                    <select name="estado"><?php foreach ($nextStates as $value => $label): ?><option value="<?= h($value) ?>"><?= h($label) ?></option><?php endforeach; ?></select>
                                    <button class="button button-small" type="submit">Guardar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($reservations === []): ?><tr><td colspan="7">No hay solicitudes todavía.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

        <h2 class="subheading">Agenda por día</h2>
        <form method="get" class="row-form agenda-form">
            <input type="hidden" name="page" value="reservations">
            <label>Fecha<input type="date" name="fecha" value="<?= h($reservationDate) ?>" required></label>
            <button class="button button-small" type="submit">Consultar</button>
        </form>
        <?php if ($reservationDate !== ''): ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Hora</th><th>Cliente</th><th>Teléfono</th><th>Personas</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($dayReservations as $item): ?>
                        <tr>
                            <td><?= h(substr($item['fecha_hora'], 11, 5)) ?></td>
                            <td><?= h($item['nombre_cliente']) ?></td>
                            <td><?= h($item['telefono']) ?></td>
                            <td><?= (int) $item['personas'] ?></td>
                            <td><span class="status"><?= h($item['estado']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($dayReservations === []): ?><tr><td colspan="5">No hay reservaciones para ese día.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h2 class="subheading">Historial de cambios</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Fecha del cambio</th><th>Reservación</th><th>Cliente</th><th>Estado anterior</th><th>Estado nuevo</th></tr></thead>
                <tbody>
                <?php foreach ($reservationLog as $entry): ?>
                    <tr>
                        <td><?= h($entry['cambiado_en']) ?></td>
                        <td>#<?= (int) $entry['reservacion_id'] ?></td>
                        <td><?= h($entry['nombre_cliente']) ?></td>
                        <td><?= h($entry['estado_anterior']) ?></td>
                        <td><span class="status"><?= h($entry['estado_nuevo']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($reservationLog === []): ?><tr><td colspan="5">Sin cambios registrados.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
