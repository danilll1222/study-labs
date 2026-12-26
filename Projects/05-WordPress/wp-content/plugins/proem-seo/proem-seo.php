<?php
/**
 * Plugin Name: Проём — SEO
 * Description: Редактируемые заголовок, описание и ключевые слова.
 */
defined('ABSPATH') || exit;
function proem_seo_keys() {
    return ['title'=>'Заголовок вкладки', 'description'=>'Описание', 'keywords'=>'Ключевые слова'];
}
add_action('add_meta_boxes', function () {
    add_meta_box('proem_seo', 'SEO', function ($post) {
        wp_nonce_field('proem_seo', 'proem_seo_nonce');
        foreach (proem_seo_keys() as $key => $label) {
            printf('<p><label>%s<input class="widefat" name="seo_%s" value="%s"></label></p>',
                esc_html($label), esc_attr($key), esc_attr(get_post_meta($post->ID, '_seo_' . $key, true)));
        }
    }, ['page','post','proem_homes','proem_team','proem_benefits']);
});
add_action('save_post', function ($id) {
    if (wp_is_post_revision($id) || !current_user_can('edit_post', $id)) return;
    if (empty($_POST['proem_seo_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['proem_seo_nonce'])), 'proem_seo')) return;
    foreach (proem_seo_keys() as $key => $label) {
        if (isset($_POST['seo_' . $key])) {
            update_post_meta($id, '_seo_' . $key, sanitize_text_field(wp_unslash($_POST['seo_' . $key])));
        }
    }
});
function proem_seo_value($key) {
    $id = is_home() ? get_option('page_for_posts') : get_queried_object_id();
    return (is_singular() || is_home()) ? get_post_meta($id, '_seo_' . $key, true) : '';
}
add_filter('pre_get_document_title', function ($title) {
    return proem_seo_value('title') ?: $title;
});
add_action('wp_head', function () {
    $description = proem_seo_value('description') ?: wp_get_document_title() . '. ' . get_bloginfo('description');
    $keywords = proem_seo_value('keywords') ?: 'Пермь, агентство, жильё, недвижимость';
    printf('<meta name="description" content="%s">' . "\n", esc_attr($description));
    printf('<meta name="keywords" content="%s">' . "\n", esc_attr($keywords));
}, 3);
