<?php if (post_password_required()) return; ?>
<section class="responses">
<h2>Комментарии</h2>
<p>Учебная страница. Не указывайте реальные контакты.</p>
<?php if (have_comments()) { ?>
    <ol><?php wp_list_comments(['avatar_size'=>0, 'style'=>'ol']); ?></ol>
    <?php the_comments_navigation(); ?>
<?php } ?>
<?php comment_form(['title_reply'=>'Оставить комментарий','label_submit'=>'Отправить','comment_notes_before'=>'']); ?>
</section>
