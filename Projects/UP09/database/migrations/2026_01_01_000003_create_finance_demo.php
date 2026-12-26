<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });

        // Администратор выбирает готовую формулу. Произвольный код из БД не исполняется.
        Schema::create('calculators', function (Blueprint $table) {
            $table->id();
            $table->string('title', 80);
            $table->string('kind', 20);
            $table->decimal('rate', 5, 2);
            $table->decimal('amount', 12, 2);
            $table->decimal('first', 12, 2);
            $table->unsignedSmallInteger('years');
            $table->unsignedSmallInteger('max_years');
        });
        DB::table('calculators')->insert([
            ['title'=>'Ипотека', 'kind'=>'home', 'rate'=>9.6, 'amount'=>2000000, 'first'=>500000, 'years'=>20, 'max_years'=>40],
            ['title'=>'Автокредит', 'kind'=>'car', 'rate'=>3.5, 'amount'=>800000, 'first'=>200000, 'years'=>3, 'max_years'=>10],
            ['title'=>'Потребительский кредит', 'kind'=>'loan', 'rate'=>14.5, 'amount'=>100000, 'first'=>0, 'years'=>1, 'max_years'=>7],
            ['title'=>'Накопления к пенсии', 'kind'=>'pension', 'rate'=>6, 'amount'=>50000, 'first'=>5000, 'years'=>10, 'max_years'=>60],
        ]);

        // Снимок значений сохранится после правки или удаления калькулятора.
        Schema::create('calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calculator_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->string('title', 80);
            $table->json('inputs');
            $table->json('results');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down()
    {
        Schema::dropIfExists('calculations');
        Schema::dropIfExists('calculators');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
    }
};
