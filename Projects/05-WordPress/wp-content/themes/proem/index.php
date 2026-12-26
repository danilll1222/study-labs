<?php get_header(); ?>
<?php if (is_404()) { ?>
    <h1>Страница не найдена</h1><a href="<?php echo esc_url(home_url('/')); ?>">На главную</a>
<?php } elseif (is_singular()) {
    the_post();
    $type = get_post_type();
    if (isset(Proem_Type::$types[$type])) {
        $model = Proem_Type::$types[$type];
        $back = ['homes'=>'catalog','team'=>'about','benefits'=>'benefits'][$model->slug];
        echo '<a class="back" href="' . esc_url(proem_url($back)) . '">← ' . esc_html($model->title) . '</a>';
        echo '<h1>' . esc_html(get_the_title()) . '</h1>';
        echo do_shortcode('[' . $type . '_one id="' . get_the_ID() . '"]');
        echo '<a class="button" href="' . esc_url(proem_url('contacts')) . '">Связаться с агентством ↗</a>';
    } elseif (is_page()) { ?>
        <h1><?php the_title(); ?></h1>
        <div class="page-body"><?php the_content(); ?></div>
        <?php dynamic_sidebar('page-end');
    } else { ?>
        <article class="story">
            <a class="back" href="<?php echo esc_url(proem_url('news')); ?>">← Новости</a>
            <h1><?php the_title(); ?></h1>
            <p class="over"><?php echo esc_html(get_post_meta(get_the_ID(), '_proem_byline', true) ?: get_the_author()); ?> · <?php echo esc_html(get_the_date('d.m.Y')); ?></p>
            <?php the_post_thumbnail('large', ['title'=>get_the_title(),'alt'=>get_the_title()]); ?>
            <?php the_content(); ?>
            <?php if (comments_open() || get_comments_number()) comments_template(); ?>
        </article>
    <?php }
} else { ?>
    <h1><?php echo is_home() ? 'Новости и советы' : esc_html(wp_strip_all_tags(get_the_archive_title())); ?></h1>
    <div class="cards">
    <?php while (have_posts()) {
        the_post();
        $type = get_post_type();
        if (isset(Proem_Type::$types[$type])) Proem_Type::$types[$type]->card(get_post());
        else proem_news_card(get_post());
    } ?>
    </div>
    <?php the_posts_pagination(['prev_text'=>'← Назад','next_text'=>'Далее →']); ?>
<?php } get_footer(); ?>
