<?php
return [
    'required'=>'Заполни поле «:attribute».', 'unique'=>'Этот адрес уже занят.',
    'email'=>'Укажи корректный email.', 'confirmed'=>'Пароли не совпадают.',
    'numeric'=>'В поле «:attribute» нужно число.', 'integer'=>'Требуется целое число.',
    'regex'=>'Проверь формат поля «:attribute». Допустимо до двух знаков после запятой.',
    'between'=>['numeric'=>'Параметр «:attribute» должен быть от :min до :max.'],
    'min'=>['numeric'=>'Минимум для поля «:attribute» равен :min.', 'string'=>'В поле «:attribute» должно быть не меньше :min символов.'],
    'max'=>['numeric'=>'Максимум для поля «:attribute» равен :max.', 'string'=>'Максимальная длина поля «:attribute» составляет :max символов.'],
    'attributes'=>[
        'title'=>'Название', 'amount'=>'Сумма', 'first'=>'Взнос', 'rate'=>'Ставка',
        'years'=>'Срок', 'max_years'=>'Предельный срок', 'quantity'=>'Количество', 'password'=>'Пароль', 'email'=>'Почта',
        'name'=>'Имя', 'surname'=>'Фамилия', 'patronymic'=>'Отчество', 'price'=>'Цена',
        'picture'=>'Изображение', 'maker'=>'Производитель', 'composition'=>'Состав',
        'description'=>'Описание', 'category'=>'Категория', 'variant_id'=>'Размер', 'kind'=>'Формула',
    ],
];
