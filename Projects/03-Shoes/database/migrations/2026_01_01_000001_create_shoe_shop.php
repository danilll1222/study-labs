<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        // Базовая таблица users уже создана стандартной миграцией Laravel 9.
        Schema::table('users', function (Blueprint $t) {
            $t->string('surname');
            $t->string('patronymic');
            $t->boolean('is_admin')->default(false);
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('category')->index();
            $t->string('title');
            $t->string('maker');
            $t->string('picture');
            $t->text('description');
            $t->text('composition');
            $t->unsignedInteger('price'); // Цена в целых рублях по таблице колледжа.
        });

        // Один и тот же размер может встречаться у разных моделей.
        Schema::create('sizes', function (Blueprint $t) {
            $t->id();
            $t->decimal('label', 4, 1)->unique();
        });
        Schema::create('variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('size_id')->constrained();
            $t->unsignedInteger('stock');
            $t->unique(['product_id', 'size_id']);
        });
        Schema::create('cart_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('quantity');
            $t->unique(['user_id', 'variant_id']);
        });

        // История заказа сохраняется и при изменении карточки товара.
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('customer', 400);
            $t->unsignedBigInteger('total');
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->decimal('size', 4, 1);
            $t->unsignedInteger('price');
            $t->unsignedInteger('quantity');
        });
    }

    public function down()
    {
        foreach (['order_items', 'orders', 'cart_items', 'variants', 'sizes', 'products'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['surname', 'patronymic', 'is_admin']));
    }
};
