<?php
/**
 * Plugin Name: Проём — общие компоненты каталога
 * Description: Метаполя, виджеты и шорткоды для плагинов объектов, команды и преимуществ.
 */
defined('ABSPATH') || exit;

final class Proem_Type {
    public $slug, $type, $taxonomy, $title, $sections, $fields;
    public static $types = [];

    public function __construct($slug, $title, $sections, $fields) {
        $this->slug = $slug;
        $this->type = 'proem_' . $slug;
        $this->taxonomy = $this->type . '_group';
        $this->title = $title;
        $this->sections = $sections;
        $this->fields = $fields;
        self::$types[$this->type] = $this;
        add_action('init', [$this, 'register']);
        add_action('add_meta_boxes_' . $this->type, [$this, 'box']);
        add_action('save_post_' . $this->type, [$this, 'save']);
        add_action('widgets_init', [$this, 'widgets']);
    }

    public function register() {
        register_post_type($this->type, [
            'label' => $this->title,
            'labels' => ['add_new_item' => 'Добавить запись', 'edit_item' => 'Изменить запись'],
            'public' => true, 'show_in_rest' => true, 'has_archive' => true,
            'rewrite' => ['slug' => 'list-' . $this->slug],
            'menu_icon' => ['homes'=>'dashicons-admin-home','team'=>'dashicons-groups','benefits'=>'dashicons-awards'][$this->slug],
            'supports' => ['title','editor','thumbnail','excerpt','page-attributes'],
        ]);
        register_taxonomy($this->taxonomy, [$this->type], [
            'label' => $this->sections, 'hierarchical' => true, 'show_admin_column' => true,
            'public' => true, 'show_in_rest' => true, 'rewrite' => ['slug' => $this->slug . '-group'],
        ]);
        foreach ($this->fields as $key => $label) {
            register_post_meta($this->type, '_proem_' . $key, [
                'type' => 'string', 'single' => true, 'sanitize_callback' => 'sanitize_text_field',
                'show_in_rest' => false,
            ]);
        }
    }

    public function box() {
        add_meta_box($this->type . '_info', 'Карточка', function ($post) {
            wp_nonce_field('proem_data', '_proem_nonce');
            foreach ($this->fields as $key => $label) {
                printf('<p><label>%s<input class="widefat" name="proem[%s]" value="%s" maxlength="160"></label></p>',
                    esc_html($label), esc_attr($key), esc_attr(get_post_meta($post->ID, '_proem_' . $key, true)));
            }
        }, $this->type, 'normal', 'high');
    }

    public function save($id) {
        if (!isset($_POST['_proem_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_proem_nonce'])), 'proem_data')) return;
        if (wp_is_post_revision($id) || !current_user_can('edit_post', $id)) return;
        foreach ($this->fields as $key => $label) {
            if (isset($_POST['proem'][$key])) {
                update_post_meta($id, '_proem_' . $key, sanitize_text_field(wp_unslash($_POST['proem'][$key])));
            }
        }
    }

    public function widgets() {
        foreach (['sections'=>'Разделы','list'=>'Список','one'=>'Запись по ID'] as $mode => $title) {
            $widget = new Proem_Widget($this, $mode, $title);
            register_widget($widget);
            add_shortcode($this->type . '_' . $mode, function ($atts) use ($widget) {
                ob_start();
                $widget->widget([], shortcode_atts(['limit'=>15, 'id'=>0, 'group'=>''], $atts));
                return ob_get_clean();
            });
        }
    }

    public function card($post, $detail = false) {
        $id = $post->ID;
        $title = get_the_title($post);
        $url = get_permalink($post);
        $terms = get_the_terms($id, $this->taxonomy);
        $section = is_array($terms) ? $terms[0]->name : $this->title;
        $tag = $detail ? 'h2' : (is_front_page() ? 'h3' : 'h2');
        $wrapper = $detail ? 'div' : 'a';
        ?>
        <article class="card <?php echo esc_attr($this->slug . ($detail ? ' full' : '')); ?>">
            <<?php echo $wrapper; ?> <?php if (!$detail) echo 'href="' . esc_url($url) . '"'; ?>>
                <?php echo get_the_post_thumbnail($id, 'large', ['title' => $title, 'alt' => $title]); ?>
                <div class="info">
                    <span class="over"><?php echo esc_html($section); ?></span>
                    <<?php echo $tag; ?>><?php echo esc_html($detail && is_singular($this->type) && get_queried_object_id() === $id ? "Подробности" : $title); ?></<?php echo $tag; ?>>
                    <div class="spec">
                    <?php foreach ($this->fields as $key => $name) {
                        $value = get_post_meta($id, '_proem_' . $key, true);
                        if ($value !== '') echo '<span>' . ($detail ? esc_html($name) . ' · ' : '') . esc_html($value) . '</span>';
                    } ?>
                    </div>
                    <?php if ($detail) echo wp_kses_post(wpautop($post->post_content)); ?>
                </div>
            </<?php echo $wrapper; ?>>
        </article>
        <?php
    }
}

final class Proem_Widget extends WP_Widget {
    private $model, $mode;

    public function __construct($model, $mode, $label) {
        $this->model = $model;
        $this->mode = $mode;
        parent::__construct($model->type . '_' . $mode, $model->title . ' · ' . $label);
    }

    public function form($data) {
        $fields = ['title' => 'Заголовок'];
        if ($this->mode === 'one') $fields['id'] = 'ID записи';
        if ($this->mode === 'list') $fields += ['limit'=>'Количество (1–50)', 'group'=>'Ярлык раздела'];
        foreach ($fields as $key => $label) {
            printf('<p><label>%s<input class="widefat" name="%s" value="%s"></label></p>',
                esc_html($label), esc_attr($this->get_field_name($key)), esc_attr($data[$key] ?? ''));
        }
    }

    public function update($values, $old) {
        return [
            'title'=>sanitize_text_field($values['title'] ?? ''), 'id'=>absint($values['id'] ?? 0),
            'group'=>sanitize_title($values['group'] ?? ''), 'limit'=>absint($values['limit'] ?? 15) ?: 15,
        ];
    }

    public function widget($args, $data) {
        $model = $this->model;
        $data = $this->update($data, []);
        echo $args['before_widget'] ?? '';
        if ($data['title']) echo '<h2>' . esc_html($data['title']) . '</h2>';
        if ($this->mode === 'sections') {
            $terms = get_terms(['taxonomy' => $model->taxonomy, 'hide_empty' => true]);
            echo '<div class="sections">';
            if (!is_wp_error($terms)) {
                foreach ($terms as $term) {
                    echo '<a href="' . esc_url(get_term_link($term)) . '">' . esc_html($term->name) . ' <small>' . (int)$term->count . '</small></a>';
                }
            }
            echo '</div>';
        } elseif ($this->mode === 'one') {
            $post = $data['id'] ? get_post($data['id']) : null;
            if ($post && $post->post_type === $model->type && $post->post_status === 'publish' && !post_password_required($post)) {
                $model->card($post, true);
            } else {
                echo '<p>Запись не найдена.</p>';
            }
        } else {
            $options = ['post_type'=>$model->type, 'post_status'=>'publish', 'posts_per_page'=>min(50, $data['limit']),
                'orderby'=>['menu_order'=>'ASC','ID'=>'ASC'], 'has_password'=>false];
            if ($data['group']) {
                $options['tax_query'] = [['taxonomy'=>$model->taxonomy, 'field'=>'slug','terms'=>$data['group']]];
            }
            $items = get_posts($options);
            echo '<div class="cards">';
            foreach ($items as $item) $model->card($item);
            if (!$items) echo '<p>Здесь пока нет записей.</p>';
            echo '</div>';
        }
        echo $args['after_widget'] ?? '';
    }
}
