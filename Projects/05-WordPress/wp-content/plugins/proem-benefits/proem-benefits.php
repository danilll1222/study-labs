<?php
/**
 * Plugin Name: Проём — преимущества
 * Description: Возможности агентства по этапам сделки.
 */
defined('ABSPATH') || exit;
new Proem_Type('benefits', 'Преимущества', 'Этапы работы', [
    'period'=>'Срок', 'service'=>'Формат', 'result'=>'Результат',
]);
