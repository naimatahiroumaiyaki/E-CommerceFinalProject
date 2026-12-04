
<?php

require_once __DIR__ . '/config/app.php';

// Homepage information
$pageTitle = 'Binta Time Tell Perfume | The Art of Fragrance';

$pageDescription = 'Discover beautiful fragrances at Binta Time Tell Perfume.';

// Load shared website header
require_once __DIR__ . '/includes/header.php';

// Load homepage content
require_once __DIR__ . '/views/home/home.php';

// Load shared website footer
require_once __DIR__ . '/includes/footer.php';

?>
