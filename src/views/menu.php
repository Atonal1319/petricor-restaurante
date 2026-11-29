<?php
$categoryDescriptions = [
    'Entradas' => 'Opciones para comenzar y compartir.',
    'Tostas' => 'Jamón serrano o salmón con pan, aderezo y aguacate.',
    'Yakimeshi' => 'Preparaciones con arrachera, pollo, camarón o mixtas.',
    'Teppanyaki' => 'Preparaciones con arrachera, pollo, camarón o mixtas.',
    'Ensaladas' => 'Ensaladas Fresa, Mango y Petricor.',
    'Guarniciones' => 'Opciones al horno o salteadas; $45 por guarnición extra.',
    'Pastas' => 'Udon, Spaguetti boloñegsa y fusilli.',
    'Platos fuertes' => 'Salmón a la plancha, arrachera y camarones.',
    'Rollos salados' => 'Philadelphia, California, Empanizado y Salmón.',
    'Rollos dulces' => 'Piña, Fresa y Mango.',
    'Snacks' => 'Hamburguesas, alitas y papas.',
    'Conos' => 'Conos de cangrejo, camarón o surimi.',
    'Desayunos' => 'Consulta las opciones y paquetes vigentes.',
    'Paquetes' => 'Pregunta por los paquetes disponibles.',
    'Bebidas' => 'Consulta las bebidas disponibles.',
];
$dishVisuals = [
    'Entradas' => ['/assets/images/photography/salad.jpg', 'Referencia visual'],
    'Tostas' => ['/assets/images/petricor-facebook-03.jpg', 'Publicación oficial'],
    'Yakimeshi' => ['/assets/images/petricor-facebook-01.jpg', 'Publicación oficial'],
    'Teppanyaki' => ['/assets/images/petricor-facebook-01.jpg', 'Publicación oficial'],
    'Ensaladas' => ['/assets/images/photography/salad.jpg', 'Referencia visual'],
    'Guarniciones' => ['/assets/images/photography/steak.jpg', 'Referencia visual'],
    'Pastas' => ['/assets/images/photography/pasta.jpg', 'Referencia visual'],
    'Platos fuertes' => ['/assets/images/petricor-facebook-01.jpg', 'Publicación oficial'],
    'Rollos salados' => ['/assets/images/petricor-facebook-08.jpg', 'Publicación oficial'],
    'Rollos dulces' => ['/assets/images/petricor-facebook-08.jpg', 'Publicación oficial'],
    'Snacks' => ['/assets/images/photography/burger.jpg', 'Referencia visual'],
    'Conos' => ['/assets/images/petricor-facebook-08.jpg', 'Publicación oficial'],
    'Desayunos' => ['/assets/images/photography/breakfast.jpg', 'Referencia visual'],
    'Paquetes' => ['/assets/images/petricor-facebook-05.jpg', 'Ambiente oficial'],
    'Bebidas' => ['/assets/images/petricor-publicacion-bebida.jpg', 'Publicación oficial'],
];
$categoryOrder = array_keys($categoryDescriptions);
$availableDishes = array_values(array_filter(
    $dishes,
    static fn (array $dish): bool => (int) $dish['disponible'] === 1
));
$menuCategories = array_values(array_filter(
    $categories,
    static fn (array $category): bool => count(array_filter(
        $availableDishes,
        static fn (array $dish): bool => $dish['categoria'] === $category['nombre']
    )) > 0
));
usort($menuCategories, static function (array $first, array $second) use ($categoryOrder): int {
    return array_search($first['nombre'], $categoryOrder, true)
        <=> array_search($second['nombre'], $categoryOrder, true);
});
?>
<section class="page-hero menu-page-hero">
    <img class="page-hero-art" src="/assets/images/petricor-plato.jpg" alt="" fetchpriority="high">
    <div class="container page-hero-content">
        <p class="eyebrow"><span class="eyebrow-line"></span> Petricor Restaurante · Ciudad Serdán</p>
        <h1>Encuentra tu<br><em>próximo antojo.</em></h1>
        <p>Desayunos, comidas, rollos y opciones para compartir.</p>
        <div class="menu-hero-bottom">
            <a class="button" href="#menu-catalog">Conoce la oferta <span aria-hidden="true">↓</span></a>
            <span class="page-hero-footnote">Consulta directamente la carta y los precios vigentes</span>
        </div>
    </div>
</section>

<section class="menu-intro">
    <div class="container menu-intro-inner">
        <p>Variedad para<br><em>distintos momentos.</em></p>
        <div>
            <p>Esta carta muestra los platillos y precios transcritos de la información compartida por el equipo. Desayunos, paquetes y bebidas se consultan directamente; confirma vigencia, ingredientes y disponibilidad con el restaurante.</p>
            <a href="tel:+522454522325" class="text-link">Llamar al 245 452 2325 <span aria-hidden="true">⟶</span></a>
        </div>
    </div>
</section>

<section class="menu-browser" id="menu-catalog">
    <div class="container">
        <?php if ($availableDishes === []): ?>
            <div class="petricor-menu-pending">
                <p class="eyebrow"><span class="eyebrow-line"></span> Carta y precios</p>
                <h2>Consulta las opciones<br><em>directamente con Petricor.</em></h2>
                <p>Para conocer los platillos, ingredientes, precios y disponibilidad actuales, consulta directamente con el restaurante:</p>
                <div class="petricor-menu-category-list">
                    <?php foreach ($categoryDescriptions as $name => $description): ?>
                        <article>
                            <h3><?= h($name) ?></h3>
                            <p><?= h($description) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="petricor-menu-contact-actions">
                    <a class="button" href="tel:+522454522325">Llamar al restaurante <span aria-hidden="true">↗</span></a>
                    <a class="text-link" href="mailto:restaurantepetricor55@gmail.com">Consultar por correo <span aria-hidden="true">↗</span></a>
                </div>
            </div>
        <?php else: ?>
            <div class="menu-toolbar">
                <div class="menu-tabs" role="group" aria-label="Filtrar por categoría">
                    <button class="menu-filter active" type="button" data-menu-filter="all" aria-pressed="true">
                        Todo <span><?= count($availableDishes) ?></span>
                    </button>
                    <?php foreach ($menuCategories as $category): ?>
                        <?php $categoryCount = count(array_filter($availableDishes, static fn (array $dish): bool => $dish['categoria'] === $category['nombre'])); ?>
                        <button class="menu-filter" type="button" data-menu-filter="<?= h($category['nombre']) ?>" aria-pressed="false">
                            <?= h($category['nombre']) ?> <span><?= $categoryCount ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <label class="menu-search">
                    <span class="sr-only">Buscar platillo</span>
                    <input type="search" id="menu-search" placeholder="Buscar en la carta" autocomplete="off">
                    <span aria-hidden="true">⌕</span>
                </label>
            </div>
            <p class="menu-results" id="menu-results" role="status"><?= count($availableDishes) ?> platillos disponibles</p>
            <div class="menu-sections">
                <?php foreach ($menuCategories as $index => $category): ?>
                    <?php
                    $categoryDishes = array_values(array_filter(
                        $availableDishes,
                        static fn (array $dish): bool => $dish['categoria'] === $category['nombre']
                    ));
                    ?>
                    <section class="menu-category-section" id="menu-category-<?= h(strtolower(str_replace(' ', '-', $category['nombre']))) ?>" data-menu-section data-category="<?= h($category['nombre']) ?>">
                        <header class="menu-category-heading">
                            <span class="menu-category-index"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <div>
                                <h2><?= h($category['nombre']) ?></h2>
                                <p><?= h($categoryDescriptions[$category['nombre']] ?? 'Consulta disponibilidad con el restaurante.') ?></p>
                            </div>
                            <span class="menu-category-count"><?= count($categoryDishes) ?> <?= count($categoryDishes) === 1 ? 'platillo' : 'platillos' ?></span>
                        </header>
                        <div class="menu-catalog-grid">
                            <?php foreach ($categoryDishes as $dish): ?>
                                <?php
                                [$dishImage, $dishImageLabel] = $dishVisuals[$dish['categoria']] ?? ['/assets/images/petricor-plato.jpg', 'Petricor Restaurante'];
                                ?>
                                <article class="menu-item-card" data-menu-item data-category="<?= h($dish['categoria']) ?>" data-search="<?= h(strtolower($dish['nombre'] . ' ' . $dish['descripcion'] . ' ' . $dish['categoria'])) ?>">
                                    <figure class="menu-item-image">
                                        <img src="<?= h($dishImage) ?>" alt="Presentación visual de <?= h($dish['categoria']) ?> en Petricor Restaurante" loading="lazy">
                                        <span class="menu-item-number"><?= str_pad((string) (int) $dish['id'], 2, '0', STR_PAD_LEFT) ?></span>
                                        <span class="menu-image-caption"><?= h($dishImageLabel) ?></span>
                                    </figure>
                                    <div class="menu-item-copy">
                                        <div class="signature-meta">
                                            <span><?= h($dish['categoria']) ?></span>
                                            <span>Consulta disponibilidad</span>
                                        </div>
                                        <h3><?= h($dish['nombre']) ?></h3>
                                        <?php if ($dish['descripcion'] !== ''): ?><p><?= h($dish['descripcion']) ?></p><?php endif; ?>
                                        <div class="menu-item-bottom">
                                            <strong>$<?= number_format((float) $dish['precio'], 2) ?> <small>MXN</small></strong>
                                            <?php if ($user !== null && $user['role'] === 'cliente'): ?>
                                                <form method="post" action="/?page=orders" class="quick-order">
                                                    <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                                                    <input type="hidden" name="action" value="place_order">
                                                    <input type="hidden" name="tipo" value="recoger">
                                                    <label class="sr-only" for="menu-qty-<?= (int) $dish['id'] ?>">Cantidad de <?= h($dish['nombre']) ?></label>
                                                    <input id="menu-qty-<?= (int) $dish['id'] ?>" type="number" name="items[<?= (int) $dish['id'] ?>]" value="1" min="1" max="20">
                                                    <button class="text-link" type="submit">Pedir <span aria-hidden="true">↗</span></button>
                                                </form>
                                            <?php else: ?>
                                                <a class="text-link menu-order-link" href="/?page=register">Inicia sesión para pedir <span aria-hidden="true">↗</span></a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
            <p class="menu-empty" id="menu-empty" hidden>No encontramos platillos con ese filtro. Prueba otra búsqueda.</p>
        <?php endif; ?>
    </div>
</section>

<section class="allergen-note">
    <div class="container allergen-note-inner">
        <span class="allergen-symbol">!</span>
        <p>¿Tienes alergias o restricciones alimentarias? <strong>Consulta los ingredientes directamente con el restaurante antes de ordenar.</strong></p>
        <a href="tel:+522454522325" class="text-link">Llamar <span aria-hidden="true">⟶</span></a>
    </div>
</section>
