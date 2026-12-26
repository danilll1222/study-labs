<?php
/**
 * Plugin Name: Проём — сотрудники
 * Description: Команда агентства и подразделения.
 */
defined('ABSPATH') || exit;
new Proem_Type('team', 'Сотрудники', 'Подразделения', [
    'job'=>'Должность', 'years'=>'Опыт', 'hours'=>'Часы приёма',
]);
