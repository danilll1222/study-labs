<?php
// wp eval-file check.php — проверяет уже установленный сайт без добавления записей.
if (!defined('WP_CLI') || !WP_CLI) exit;
function proem_assert($condition, $message) {
    if (!$condition) WP_CLI::error($message);
}
global $wpdb, $wp_widget_factory;
proem_assert(get_stylesheet() === 'proem' && get_option('proem_installed'), 'Тема или демоданные отсутствуют.');
proem_assert(has_nav_menu('top'), 'Нет главного меню.');
proem_assert(class_exists('Proem_Type') && count(Proem_Type::$types) >= 3, 'Не все типы записей зарегистрированы.');
$registered = array_map(fn($widget) => $widget->id_base, $wp_widget_factory->widgets);
foreach (Proem_Type::$types as $type => $model) {
    $posts = get_posts(['post_type'=>$type, 'posts_per_page'=>15]);
    proem_assert(count($posts) === 15, 'Ожидалось 15 записей ' . $type);
    proem_assert(wp_count_terms(['taxonomy'=>$model->taxonomy, 'hide_empty'=>true]) >= 3, 'Проверьте разделы ' . $type);
    foreach ($posts as $post) {
        proem_assert(has_post_thumbnail($post), 'Нет картинки ' . $post->ID);
        foreach (array_keys($model->fields) as $key) {
            proem_assert((bool)get_post_meta($post->ID, '_proem_' . $key, true), 'Пустое поле ' . $key);
        }
    }
    foreach (['sections','list','one'] as $mode) {
        $name = $type . '_' . $mode;
        proem_assert(shortcode_exists($name) && in_array($name, $registered, true), 'Нет виджета или шорткода ' . $name);
        $html = do_shortcode('[' . $name . ' id="' . $posts[0]->ID . '"]');
        proem_assert(str_contains($html, $mode === 'sections' ? 'class="sections"' : 'class="card '), 'Проверьте вывод ' . $name);
    }
    WP_CLI::log($type . ' · карточки, поля, изображения и виджеты в порядке');
}
proem_assert(function_exists('proem_table') && $wpdb->get_var("SHOW TABLES LIKE '" . esc_sql($wpdb->esc_like(proem_table())) . "'") === proem_table(), 'Нет таблицы заявок.');
proem_assert(class_exists('WPCF7_ContactForm') && WPCF7_ContactForm::get_instance(get_option('proem_form')), 'Нет контактной формы.');
proem_assert(count(get_posts(['category_name'=>'journal','posts_per_page'=>6])) === 6, 'Не хватает новостей.');
WP_CLI::success('Проверка завершена.');
