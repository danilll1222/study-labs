<?php
/**
 * Plugin Name: Проём — объекты недвижимости
 * Description: Каталог помещений и домов с ценой, площадью и районом.
 */
defined('ABSPATH') || exit;
new Proem_Type('homes', 'Недвижимость', 'Типы объектов', [
    'price'=>'Цена', 'area'=>'Площадь', 'district'=>'Район',
]);
