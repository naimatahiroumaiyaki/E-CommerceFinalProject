
<?php
$pageTitle = $pageTitle ?? 'Binta Time Tell Perfume | The Art of Fragrance';

$pageDescription = $pageDescription
    ?? 'Discover beautiful fragrances at Binta Time Tell Perfume. Explore our perfume collection for retail and wholesale customers.';

$baseUrl = defined('APP_BASE_URL')
    ? rtrim(APP_BASE_URL, '/')
    : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?>">

    <meta name="theme-color" content="#1c100d">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    <!-- Main Website Stylesheet -->
    <link rel="stylesheet"
          href="<?= htmlspecialchars(
              $baseUrl . '/assets/css/style.css?v=' . filemtime(__DIR__ . '/../assets/css/style.css'),
              ENT_QUOTES,
              'UTF-8'
          ); ?>">

    <!-- Website Icon -->
    <link rel="icon"
          href="<?= htmlspecialchars($baseUrl . '/assets/images/favicon.svg', ENT_QUOTES, 'UTF-8'); ?>">
</head>

<body>

<?php require_once __DIR__ . '/navbar.php'; ?>
