<?php
/**
 * Plugin Name: Проём — заявки
 * Description: Локальные заявки Contact Form 7, просмотр и редактирование в панели управления.
 */
defined('ABSPATH') || exit;

function proem_table() {
    global $wpdb;
    return $wpdb->prefix . 'proem_requests';
}
register_activation_hook(__FILE__, function () {
    global $wpdb;
    $table = proem_table();
    $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta("CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        name varchar(100) NOT NULL,
        email varchar(190) NOT NULL,
        message text NOT NULL,
        state varchar(20) NOT NULL DEFAULT 'new',
        created_at datetime NOT NULL,
        PRIMARY KEY  (id)
    ) $charset;");
});

function proem_request($data) {
    return [
        'name' => sanitize_text_field($data['your-name'] ?? ''),
        'email' => sanitize_email($data['your-email'] ?? ''),
        'message' => sanitize_textarea_field($data['your-message'] ?? ''),
    ];
}

function proem_store($row) {
    global $wpdb;
    if (!$row['name'] || !is_email($row['email']) || !$row['message']) return false;
    $row['created_at'] = current_time('mysql');
    return $wpdb->insert(proem_table(), $row);
}

function proem_own_form($form) {
    return $form && (int)$form->id() === (int)get_option('proem_form');
}
add_action('wpcf7_before_send_mail', function ($form, &$abort, $submission) {
    if ($abort || !proem_own_form($form)) return;
    if (!proem_store(proem_request($submission->get_posted_data()))) $abort = true;
}, 10, 3);

add_filter('wpcf7_skip_mail', function ($skip, $form) {
    return $skip || proem_own_form($form);
}, 10, 2);

add_action('admin_menu', function () {
    add_menu_page('Заявки', 'Заявки', 'manage_options', 'proem-inbox', 'proem_inbox', 'dashicons-email-alt');
});

add_action('admin_post_proem_request', function () {
    if (!current_user_can('manage_options')) wp_die('Доступ закрыт.');
    check_admin_referer('proem_request');
    global $wpdb;
    $id = absint($_POST['record'] ?? 0);
    $data = wp_unslash($_POST);
    if ($id && isset($data['delete'])) {
        $ok = $wpdb->delete(proem_table(), ['id'=>$id]);
    } else {
        $row = proem_request($data);
        $row['state'] = ($data['state'] ?? '') === 'done' ? 'done' : 'new';
        if (!$row['name'] || !is_email($row['email']) || !$row['message']) wp_die('Проверьте поля формы.');
        $ok = $id ? $wpdb->update(proem_table(), $row, ['id'=>$id]) : proem_store($row);
    }
    if ($ok === false) wp_die('Не удалось сохранить заявку.');
    wp_safe_redirect(admin_url('admin.php?page=proem-inbox'));
    exit;
});

function proem_inbox() {
    if (!current_user_can('manage_options')) return;
    global $wpdb;
    $table = proem_table();
    $id = absint($_GET['edit'] ?? 0);
    $row = $id ? $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id)) : null;
    $url = admin_url('admin.php?page=proem-inbox');
    ?>
    <div class="wrap"><h1>Заявки</h1>
    <h2><?php echo $row ? 'Редактировать № ' . (int)$row->id : 'Новая заявка'; ?></h2>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php wp_nonce_field('proem_request'); ?>
        <input type="hidden" name="action" value="proem_request">
        <input type="hidden" name="record" value="<?php echo (int)($row->id ?? 0); ?>">
        <p><label>Имя <input name="your-name" value="<?php echo esc_attr($row->name ?? ''); ?>" maxlength="100" required></label>
        <label>Почта <input type="email" name="your-email" value="<?php echo esc_attr($row->email ?? ''); ?>" maxlength="190" required></label>
        <label>Статус <select name="state"><option value="new">Новая</option><option value="done" <?php selected($row->state ?? '', 'done'); ?>>Обработана</option></select></label></p>
        <p><label>Текст<br><textarea name="your-message" rows="4" cols="55" required><?php echo esc_textarea($row->message ?? ''); ?></textarea></label></p>
        <button class="button button-primary">Сохранить</button>
        <?php if ($row) { ?>
            <a class="button" href="<?php echo esc_url($url); ?>">Отмена</a>
            <button class="button" name="delete" formnovalidate onclick="return confirm('Удалить эту заявку?')">Удалить</button>
        <?php } ?>
    </form>
    <h2>Все обращения</h2>
    <table class="widefat striped"><thead><tr><th>Дата</th><th>Имя</th><th>Почта</th><th>Текст</th><th>Статус</th></tr></thead><tbody>
    <?php foreach ($wpdb->get_results("SELECT * FROM $table ORDER BY id DESC") as $item) { ?>
        <tr><td><a href="<?php echo esc_url(add_query_arg('edit', $item->id, $url)); ?>"><?php echo esc_html($item->created_at); ?> · № <?php echo (int)$item->id; ?></a></td>
        <td><?php echo esc_html($item->name); ?></td><td><?php echo esc_html($item->email); ?></td>
        <td style="max-width:35em;overflow-wrap:anywhere"><?php echo nl2br(esc_html($item->message)); ?></td>
        <td><?php echo $item->state === 'new' ? 'Новая' : 'Обработана'; ?></td></tr>
    <?php } ?>
    </tbody></table></div>
    <?php
}
