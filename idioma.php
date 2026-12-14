<?php
$requestedLanguage = $_GET['lang'] ?? null;
if (is_string($requestedLanguage) && in_array($requestedLanguage, ['pt', 'en'], true)) {
  $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
  if (basename($scriptDirectory) === 'forms') {
    $scriptDirectory = dirname($scriptDirectory);
  }
  $cookiePath = rtrim($scriptDirectory, '/');
  $cookiePath = $cookiePath === '' ? '/' : $cookiePath . '/';
  $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

  setcookie('restaurantly_language', $requestedLanguage, [
    'expires' => time() + 31536000,
    'path' => $cookiePath,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  header('Location: ' . (is_string($requestPath) && $requestPath !== '' ? $requestPath : '/'));
  exit;
}

$siteLanguage = $_COOKIE['restaurantly_language'] ?? 'pt';
if (!in_array($siteLanguage, ['pt', 'en'], true)) {
  $siteLanguage = 'pt';
}

function site_t(string $portuguese, string $english): string
{
  global $siteLanguage;
  return $siteLanguage === 'en' ? $english : $portuguese;
}

function site_category_name(string $name): string
{
  global $siteLanguage;
  if ($siteLanguage !== 'en') {
    return $name;
  }

  static $translations = [
    'Acompanhamentos' => 'Sides',
    'Bebidas' => 'Drinks',
    'Cafe' => 'Coffee',
    'Entradas' => 'Starters',
    'Pratos principais' => 'Main courses',
    'Sobremesas' => 'Desserts',
    'Sopas' => 'Soups',
  ];

  return $translations[$name] ?? $name;
}

function site_menu_text(string $text): string
{
  global $siteLanguage;
  if ($siteLanguage !== 'en') {
    return $text;
  }

  static $translations = [
    '7Up lata' => '7Up Can',
    'Refrigerante lima-limao, lata 330 ml' => 'Lemon-lime soft drink, 330 ml can',
    'Agua com gas' => 'Sparkling Water',
    'Garrafa de agua mineral com gas, 250 ml' => '250 ml bottle of sparkling mineral water',
    'Agua mineral' => 'Mineral Water',
    'Garrafa de agua' => 'Bottle of still water',
    'Agua mineral 1,5 L' => 'Mineral Water 1.5 L',
    'Garrafa de agua mineral sem gas, 1,5 L' => '1.5 L bottle of still mineral water',
    'Alheira grelhada' => 'Grilled Alheira Sausage',
    'Alheira grelhada com ovo e batata frita' => 'Grilled alheira sausage served with egg and fries',
    'Arroz de pato' => 'Duck Rice',
    'Arroz de pato no forno com enchidos' => 'Oven-baked duck rice with cured meats',
    'Arroz doce caseiro' => 'Homemade Rice Pudding',
    'Arroz doce tradicional com canela' => 'Traditional rice pudding with cinnamon',
    'Azeitonas temperadas' => 'Seasoned Olives',
    'Azeitonas temperadas com alho, azeite e ervas' => 'Olives seasoned with garlic, olive oil and herbs',
    'Bacalhau a Bras' => 'Bacalhau à Brás',
    'Bacalhau desfiado com batata palha, ovo e salsa' => 'Shredded cod with matchstick potatoes, egg and parsley',
    'Batata frita' => 'French Fries',
    'Dose de batata frita' => 'Portion of French fries',
    'Bife a Gobbi' => 'Gobbi Steak',
    'Bife com acompanhamento' => 'Steak served with a side',
    'Bitoque de vitela' => 'Veal Bitoque',
    'Bife de vitela com ovo, arroz e batata frita' => 'Veal steak with egg, rice and fries',
    'Bolo de bolacha' => 'Biscuit Cake',
    'Bolo de bolacha tradicional com creme de cafe' => 'Traditional biscuit cake with coffee cream',
    'Bolo de chocolate' => 'Chocolate Cake',
    'Fatia de bolo de chocolate caseiro' => 'Slice of homemade chocolate cake',
    'Bruschetta de tomate' => 'Tomato Bruschetta',
    'Pao torrado com tomate, alho e manjericao' => 'Toasted bread with tomato, garlic and basil',
    'Cafe descafeinado' => 'Decaffeinated Coffee',
    'Cafe sem cafeina' => 'Caffeine-free coffee',
    'Cafe expresso' => 'Espresso',
    'Cafe curto' => 'Short espresso',
    'Cha frio de pessego' => 'Peach Iced Tea',
    'Cha frio com sabor a pessego, lata 330 ml' => 'Peach iced tea, 330 ml can',
    'Cheesecake de frutos vermelhos' => 'Red Berry Cheesecake',
    'Cheesecake caseiro com cobertura de frutos vermelhos' => 'Homemade cheesecake topped with red berries',
    'Chourico assado' => 'Grilled Chorizo',
    'Chourico tradicional assado na mesa' => 'Traditional chorizo grilled at the table',
    'Coca-Cola lata' => 'Coca-Cola Can',
    'Refrigerante de cola, lata 330 ml' => 'Cola soft drink, 330 ml can',
    'Cogumelos salteados' => 'Sautéed Mushrooms',
    'Cogumelos salteados com alho e ervas aromaticas' => 'Mushrooms sautéed with garlic and aromatic herbs',
    'Compal de manga e laranja' => 'Compal Mango and Orange',
    'Nectar de manga e laranja, pacote 200 ml' => 'Mango and orange nectar, 200 ml carton',
    'Compal de pessego' => 'Compal Peach',
    'Nectar de pessego, pacote 200 ml' => 'Peach nectar, 200 ml carton',
    'Costeleta de porco grelhada' => 'Grilled Pork Chop',
    'Costeleta grelhada com arroz e batata' => 'Grilled pork chop with rice and potatoes',
    'Croquetes de vitela' => 'Veal Croquettes',
    'Dose de tres croquetes de vitela' => 'Portion of three veal croquettes',
    'Doce da casa' => 'House Dessert',
    'Sobremesa em camadas com creme e bolacha' => 'Layered dessert with cream and biscuits',
    'Dourada grelhada' => 'Grilled Sea Bream',
    'Dourada grelhada com batata cozida e legumes' => 'Grilled sea bream with boiled potatoes and vegetables',
    'Fanta laranja lata' => 'Fanta Orange Can',
    'Refrigerante de laranja, lata 330 ml' => 'Orange soft drink, 330 ml can',
    'Feijoada tradicional' => 'Traditional Feijoada',
    'Feijoada com carnes e enchidos tradicionais' => 'Bean stew with traditional meats and cured sausages',
    'Francesinha Gobbi' => 'Gobbi Francesinha',
    'Sanduiche especial com carnes, queijo e molho da casa' => 'Special sandwich with meats, cheese and house sauce',
    'Gambas salteadas' => 'Sautéed Prawns',
    'Gambas salteadas em azeite, alho e coentros' => 'Prawns sautéed in olive oil, garlic and coriander',
    'Ice Tea limao' => 'Lemon Iced Tea',
    'Cha frio com sabor a limao, lata 330 ml' => 'Lemon iced tea, 330 ml can',
    'Lasanha de carne' => 'Meat Lasagna',
    'Lasanha caseira de carne com molho bechamel' => 'Homemade meat lasagna with béchamel sauce',
    'Leite creme queimado' => 'Portuguese Crème Brûlée',
    'Leite creme caseiro com crosta de acucar queimado' => 'Homemade custard with a caramelized sugar crust',
    'Limonada caseira' => 'Homemade Lemonade',
    'Limonada preparada na casa' => 'Freshly made house lemonade',
    'Limonada de frutos vermelhos' => 'Red Berry Lemonade',
    'Limonada caseira com frutos vermelhos' => 'Homemade lemonade with red berries',
    'Lombinhos de porco com cogumelos' => 'Pork Tenderloin with Mushrooms',
    'Lombinhos de porco com molho de cogumelos' => 'Pork tenderloin with mushroom sauce',
    'Maca assada com canela' => 'Baked Apple with Cinnamon',
    'Maca assada no forno com canela' => 'Oven-baked apple with cinnamon',
    'Mousse de chocolate' => 'Chocolate Mousse',
    'Mousse de chocolate preparada na casa' => 'Homemade chocolate mousse',
    'Panna cotta caseira' => 'Homemade Panna Cotta',
    'Panna cotta com calda de frutos vermelhos' => 'Panna cotta with red berry coulis',
    'Pao de alho' => 'Garlic Bread',
    'Entrada de pao com alho' => 'Garlic bread starter',
    'Pataniscas de bacalhau' => 'Cod Fritters',
    'Dose de tres pataniscas de bacalhau' => 'Portion of three Portuguese cod fritters',
    'Picanha grelhada' => 'Grilled Picanha',
    'Picanha grelhada com arroz, feijao e batata' => 'Grilled picanha with rice, beans and potatoes',
    'Pimentos padron' => 'Padrón Peppers',
    'Pimentos padron salteados com flor de sal' => 'Padrón peppers sautéed with sea salt',
    'Polvo a Lagareiro' => 'Lagareiro-Style Octopus',
    'Polvo assado com batata a murro e azeite' => 'Roasted octopus with crushed potatoes and olive oil',
    'Pudim caseiro' => 'Homemade Flan',
    'Fatia de pudim' => 'Slice of flan',
    'Rabanadas' => 'Portuguese French Toast',
    'Rabanadas tradicionais com canela e acucar' => 'Traditional Portuguese French toast with cinnamon and sugar',
    'Refrigerante' => 'Soft Drink',
    'Lata de refrigerante' => 'Can of soft drink',
    'Rojoes a minhota' => 'Minho-Style Pork',
    'Carne de porco em vinha de alhos com batata e arroz' => 'Pork marinated in garlic wine with potatoes and rice',
    'Salada de polvo' => 'Octopus Salad',
    'Salada de polvo com cebola, salsa e azeite' => 'Octopus salad with onion, parsley and olive oil',
    'Sopa da casa' => 'Soup of the Day',
    'Sopa do dia' => 'Soup of the day',
    'Sumo de laranja natural' => 'Fresh Orange Juice',
    'Sumo natural de laranja, 250 ml' => 'Fresh orange juice, 250 ml',
    'Sumol laranja' => 'Sumol Orange',
    'Selecao de queijos e enchidos tradicionais' => 'Selection of traditional cheeses and cured meats',
    'Tabua de queijos e enchidos' => 'Cheese and Cured Meat Board',
    'Tarte de amendoa' => 'Almond Tart',
    'Fatia de tarte caseira de amendoa' => 'Slice of homemade almond tart',
    'Vitela assada no forno' => 'Oven-Roasted Veal',
    'Vitela assada lentamente com batata assada' => 'Slow-roasted veal with roast potatoes',
  ];

  return $translations[$text] ?? $text;
}

function site_language_switcher(): void
{
  global $siteLanguage;
  $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
  $path = is_string($requestPath) && $requestPath !== '' ? $requestPath : '/';
  $escapedPath = htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
  $targetLanguage = $siteLanguage === 'pt' ? 'en' : 'pt';
  $label = strtoupper($targetLanguage);

  echo '<a class="btn btn-sm btn-outline-light" href="' . $escapedPath . '?lang=' . $targetLanguage .
    '" aria-label="' . htmlspecialchars(site_t('Mudar para inglês', 'Switch to Portuguese'), ENT_QUOTES, 'UTF-8') .
    '">' . $label . '</a>';
}
