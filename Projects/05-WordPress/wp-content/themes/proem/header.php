<!doctype html>
<html lang="ru">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="wrap top">
    <a class="brand" href="<?php echo esc_url(home_url('/')); ?>"><i></i>проём</a>
    <button id="toggle" type="button" aria-controls="navigation" aria-expanded="false">Меню</button>
    <nav id="navigation" aria-label="Основное меню">
        <?php wp_nav_menu(['theme_location'=>'top','container'=>false,'depth'=>1,'fallback_cb'=>false]); ?>
    </nav>
</header>
<main class="wrap">
