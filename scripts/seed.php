<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/database.php';

$pdo = connectDatabase();
$categories = [
    'Entradas',
    'Tostas',
    'Yakimeshi',
    'Teppanyaki',
    'Ensaladas',
    'Guarniciones',
    'Pastas',
    'Platos fuertes',
    'Rollos salados',
    'Rollos dulces',
    'Snacks',
    'Conos',
    'Paquetes',
    'Bebidas',
];
$dishes = [
    ['Entradas', 'Kushiagues de plátano (4 pzas)', 'Rellenos de queso crema y empanizados.', 99],
    ['Entradas', 'Brochetas de queso Gouda (6 pzas)', 'Brochetas empanizadas.', 99],
    ['Tostas', 'Tosta de jamón serrano (3 pzas)', 'Pan, aderezo y aguacate.', 110],
    ['Tostas', 'Tosta de salmón', 'Pan, aderezo y aguacate.', 120],
    ['Yakimeshi', 'Yakimeshi de arrachera', 'Calabaza, cebolla y zanahoria.', 120],
    ['Yakimeshi', 'Yakimeshi de pollo', 'Calabaza, cebolla y zanahoria.', 120],
    ['Yakimeshi', 'Yakimeshi de camarón', 'Calabaza, cebolla y zanahoria.', 120],
    ['Yakimeshi', 'Yakimeshi mixto', 'Calabaza, cebolla y zanahoria.', 150],
    ['Teppanyaki', 'Teppanyaki de arrachera', 'Zanahoria, calabaza, champiñones, cebolla, brócoli y soya.', 120],
    ['Teppanyaki', 'Teppanyaki de pollo', 'Zanahoria, calabaza, champiñones, cebolla, brócoli y soya.', 120],
    ['Teppanyaki', 'Teppanyaki de camarón', 'Zanahoria, calabaza, champiñones, cebolla, brócoli y soya.', 120],
    ['Teppanyaki', 'Teppanyaki mixto', 'Zanahoria, calabaza, champiñones, cebolla, brócoli y soya.', 150],
    ['Ensaladas', 'Ensalada Fresa', 'Manzana verde, arándanos, queso de cabra, jamón serrano, lechugas y aceite de oliva.', 99],
    ['Ensaladas', 'Ensalada Mango', 'Almendra fileteada tostada, nuez tostada, lechugas, jícama y espinacas.', 99],
    ['Ensaladas', 'Ensalada Petricor', 'Lechugas, jitomate, aguacate, queso panela y atún.', 99],
    ['Guarniciones', 'Papa al horno gratinada (extra)', 'Guarnición extra.', 45],
    ['Guarniciones', 'Calabaza al horno gratinada (extra)', 'Guarnición extra.', 45],
    ['Guarniciones', 'Verduras salteadas a la mantequilla (extra)', 'Guarnición extra.', 45],
    ['Platos fuertes', 'Salmón a la plancha', '', 180],
    ['Platos fuertes', 'Arrachera a la plancha', '', 160],
    ['Platos fuertes', 'Camarones al mojo y mantequilla', '', 155],
    ['Snacks', 'Hamburguesa clásica', '', 70],
    ['Snacks', 'Hamburguesa de arrachera', '', 110],
    ['Snacks', 'Hamburguesa Petricor', 'Incluye papas.', 155],
    ['Snacks', 'Alitas', '', 70],
    ['Snacks', 'Papas a la francesa', 'Queso amarillo, catsup y salsa Valentina.', 70],
    ['Pastas', 'Udon', 'Aderezo, zanahoria y cebollín. Aderezo dulce o salado.', 120],
    ['Pastas', 'Spaguetti boloñegsa', '', 99],
    ['Pastas', 'Fusilli', 'Salami, pepperoni y salsa de tomate.', 99],
    ['Rollos salados', 'Philadelphia', 'Cangrejo, pepino, queso crema y aguacate.', 120],
    ['Rollos salados', 'California', 'Surimi, pepino, aguacate, queso crema y ajonjolí.', 115],
    ['Rollos salados', 'Empanizado', 'Arrachera, queso crema, pepino y aguacate.', 120],
    ['Rollos salados', 'Salmón', 'Aguacate, cebollín, queso crema y surimi.', 135],
    ['Rollos dulces', 'Piña', 'Queso crema y piña caramelizada.', 120],
    ['Rollos dulces', 'Fresa', 'Surimi, queso crema y mermelada de fresa.', 120],
    ['Rollos dulces', 'Mango', 'Surimi, queso crema y mango.', 120],
    ['Conos', 'Cono de cangrejo', 'Arroz, queso crema y pepino.', 60],
    ['Conos', 'Cono de camarón', 'Arroz, queso crema y pepino.', 60],
    ['Conos', 'Cono de surimi', 'Arroz, queso crema y pepino.', 60],
    ['Bebidas', 'Agua de Sabor (Jarra)', 'Jamaica, Horchata, Tamarindo o Piñada.', 53],
    ['Bebidas', 'Limonada / Naranja (Vaso)', 'Bebida cítrica refrescante en presentación individual.', 32],
    ['Bebidas', 'Cóctel de Frutos Rojos (Jarra)', 'Mezcla refrescante de frutos rojos en presentación de jarra.', 300],
    ['Bebidas', 'Capuchino', 'Café espresso caliente con leche espumada.', 40],
    ['Bebidas', 'Oreo Frappé', 'Café frío mezclado con galleta Oreo y crema.', 80],
    ['Bebidas', 'Tarro Michelada', 'Cerveza servida en tarro escarchado con limón y sal.', 50],
    ['Bebidas', 'Piña Colada', 'Mixología clásica preparada con ron, crema de coco y piña.', 55],
    ['Bebidas', 'Clericot (Jarra)', 'Vino tinto mezclado con fruta fresca picada en jarra.', 350],
    ['Bebidas', 'Carajillo Petricor', 'Café espresso agitado con licor, especialidad de la casa.', 80],
    ['Bebidas', 'Vino Tinto (Copa)', 'Copa de vino tinto de la casa.', 250],
];

$pdo->beginTransaction();
$categoryInsert = $pdo->prepare('INSERT IGNORE INTO categorias_menu (nombre) VALUES (?)');

foreach ($categories as $category) {
    $categoryInsert->execute([$category]);
}

$categoryLookup = $pdo->prepare('SELECT id FROM categorias_menu WHERE nombre = ?');
$dishLookup = $pdo->prepare(
    'SELECT id FROM platillos WHERE categoria_id = ? AND nombre = ? LIMIT 1'
);
$dishUpdate = $pdo->prepare(
    'UPDATE platillos SET nombre = ?, descripcion = ?, precio = ? WHERE id = ?'
);
$dishInsert = $pdo->prepare(
    'INSERT INTO platillos (categoria_id, nombre, descripcion, precio) VALUES (?, ?, ?, ?)'
);
$insertedDishes = 0;
$updatedBeverages = 0;

foreach ($dishes as [$category, $name, $description, $price]) {
    $categoryLookup->execute([$category]);
    $categoryId = $categoryLookup->fetchColumn();
    if ($categoryId === false) {
        throw new RuntimeException(sprintf('No se encontró la categoría "%s".', $category));
    }

    $dishLookup->execute([$categoryId, $name]);
    $dishId = $dishLookup->fetchColumn();
    if ($dishId === false && $category === 'Bebidas' && $name === 'Oreo Frappé') {
        $dishLookup->execute([$categoryId, 'Frappé Oreo']);
        $dishId = $dishLookup->fetchColumn();
    }

    if ($dishId !== false) {
        if ($category === 'Bebidas') {
            $dishUpdate->execute([$name, $description, $price, $dishId]);
            $updatedBeverages += $dishUpdate->rowCount();
        }
        continue;
    }

    $dishInsert->execute([$categoryId, $name, $description, $price]);
    $insertedDishes += $dishInsert->rowCount();
}

$pdo->commit();

fwrite(STDOUT, sprintf(
    "Categorías de Petricor listas. Platillos nuevos agregados: %d. Bebidas actualizadas: %d.\n",
    $insertedDishes,
    $updatedBeverages
));
