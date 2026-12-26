<?php get_header(); the_post(); ?>
<div class="hero">
    <div class="intro">
        <span class="over">Агентство недвижимости · Пермь</span>
        <h1><?php the_title(); ?></h1>
        <?php the_content(); ?>
        <a class="button" href="<?php echo esc_url(proem_url('catalog')); ?>">Смотреть объекты ↗</a>
    </div>
    <?php the_post_thumbnail('full',['alt'=>'Светлая гостиная с растениями у окна','title'=>'Гостиная в квартире']); ?>
</div>
<?php
$blocks = [
    ['Квартиры','catalog','[proem_homes_list limit="3" group="flats"]'],
    ['Как проходит подбор','benefits','[proem_benefits_list limit="3" group="search"]'],
    ['Специалисты по жилью','about','[proem_team_list limit="3" group="housing"]'],
    ['Новости и советы','news',''],
];
foreach ($blocks as [$heading,$slug,$shortcode]) { ?>
    <section class="band">
        <div class="line"><h2><?php echo esc_html($heading); ?></h2>
        <a href="<?php echo esc_url(proem_url($slug)); ?>">Весь раздел ↗</a></div>
        <?php if ($shortcode) echo do_shortcode($shortcode);
        else {
            echo '<div class="cards">';
            foreach (get_posts(['category_name'=>'journal','numberposts'=>3]) as $entry) proem_news_card($entry);
            echo '</div>';
        } ?>
    </section>
<?php } ?>
<section class="band faq">
    <h2>Частые вопросы</h2>
    <?php foreach ([
        'Можно ли сравнить несколько квартир?'=>'Да. Выпишите три важных параметра, например освещённость, дорогу до работы и ежемесячный платёж. Внесите их в одну таблицу сразу после просмотра.',
        'Что взять на просмотр?'=>'Возьмите рулетку и список размеров мебели. Перед съёмкой квартиры спросите разрешение у собственника.',
        'Можно ли отправить заявку?'=>'В разделе контактов работает учебная форма. Используйте вымышленные данные. Сообщение сохранится в панели сайта.',
    ] as $q=>$a) { ?>
        <details><summary><?php echo esc_html($q); ?></summary><p><?php echo esc_html($a); ?></p></details>
    <?php } ?>
</section>
<?php get_footer(); ?>
