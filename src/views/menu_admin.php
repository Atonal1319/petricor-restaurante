<section class="section">
    <div class="container">
        <p class="eyebrow">Administración</p>
        <h1 class="page-title">Menú y disponibilidad</h1>
        <form method="post" class="form-card form-grid dish-editor">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="action" value="save_dish">
            <label>Platillo<input name="nombre" required maxlength="120"></label>
            <label>Categoría<select name="categoria_id" required><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"><?= h($category['nombre']) ?></option><?php endforeach; ?></select></label>
            <label>Precio de venta<input type="number" name="precio" min="0" step="0.01" required></label>
            <label>Costo estimado<input type="number" name="costo" min="0" step="0.01" required></label>
            <label class="full">Descripción<textarea name="descripcion" maxlength="300" rows="2" placeholder="Ingredientes o nota breve (opcional)"></textarea></label>
            <button class="button full" type="submit">Agregar platillo</button>
        </form>

        <div class="menu-grid admin-menu-grid">
            <?php foreach ($adminDishes as $dish): ?>
                <article class="menu-card">
                    <span class="menu-category"><?= h($dish['categoria']) ?> · <?= (int) $dish['disponible'] ? 'Disponible' : 'Pausado' ?></span>
                    <h3><?= h($dish['nombre']) ?></h3>
                    <?php if ($dish['descripcion'] !== ''): ?><p><?= h($dish['descripcion']) ?></p><?php endif; ?>
                    <form method="post" class="form-grid compact">
                        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                        <input type="hidden" name="action" value="save_dish">
                        <input type="hidden" name="id" value="<?= (int) $dish['id'] ?>">
                        <label class="full">Nombre<input type="text" name="nombre" value="<?= h($dish['nombre']) ?>" required maxlength="120"></label>
                        <label class="full">Descripción<textarea name="descripcion" maxlength="300" rows="2"><?= h($dish['descripcion']) ?></textarea></label>
                        <label>Precio<input type="number" name="precio" value="<?= h($dish['precio']) ?>" min="0" step="0.01" required></label>
                        <label>Costo<input type="number" name="costo" value="<?= h($dish['costo_estimado']) ?>" min="0" step="0.01" required></label>
                        <input type="hidden" name="categoria_id" value="<?php foreach ($categories as $category) { if ($category['nombre'] === $dish['categoria']) { echo (int) $category['id']; break; } } ?>">
                        <button class="button button-small full" type="submit">Guardar cambios</button>
                    </form>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                        <input type="hidden" name="action" value="toggle_dish">
                        <input type="hidden" name="id" value="<?= (int) $dish['id'] ?>">
                        <button class="button button-outline-dark button-small" type="submit"><?= (int) $dish['disponible'] ? 'Pausar venta' : 'Volver a publicar' ?></button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
