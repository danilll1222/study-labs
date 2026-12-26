<?php
defined('ABSPATH') || exit;
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['comment-list','comment-form','search-form','gallery','caption','style','script']);
    remove_theme_support('widgets-block-editor');
    register_nav_menu('top', 'Главное меню');
});
add_action('widgets_init', function () {
    register_sidebar(['name'=>'После текста страницы', 'id'=>'page-end', 'before_widget'=>'<section>', 'after_widget'=>'</section>']);
});
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('proem', get_stylesheet_uri(), [], '1.0');
    wp_enqueue_script('proem', get_template_directory_uri() . '/ui.js', [], '1.0', true);
});
function proem_url($slug) {
    $page = get_page_by_path($slug);
    return $page ? get_permalink($page) : home_url('/');
}
function proem_news_card($entry) {
    $tag = is_front_page() ? 'h3' : 'h2';
    ?>
    <article class="card news"><a href="<?php echo esc_url(get_permalink($entry)); ?>">
        <?php echo get_the_post_thumbnail($entry, 'large', ['alt'=>get_the_title($entry), 'title'=>get_the_title($entry)]); ?>
        <div class="info"><time class="over"><?php echo esc_html(get_the_date('d.m.Y', $entry)); ?></time>
        <<?php echo $tag; ?>><?php echo esc_html(get_the_title($entry)); ?></<?php echo $tag; ?>>
        <p><?php echo esc_html(get_the_excerpt($entry)); ?></p></div></a></article>
    <?php
}
add_filter('comment_form_default_fields', function ($fields) {
    unset($fields['url']);
    return $fields;
});

add_action('pre_get_posts', function ($query) {
    if (!is_admin() && $query->is_main_query() && $query->is_home()) {
        $query->set('category_name', 'journal');
    }
});
