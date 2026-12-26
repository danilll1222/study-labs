<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CalculatorTest extends TestCase
{
    use RefreshDatabase;

    private array $sample=['amount'=>2000000,'first'=>500000,'years'=>20,'rate'=>9.6];

    public function test_calculation_and_mail(): void
    {
        $this->get('/')->assertRedirect('/finance');
        $this->get('/finance')->assertOk()->assertSee('Ипотека');
        $this->post('/finance/calculate/1',$this->sample)->assertRedirect('/finance?id=1');
        $this->get('/finance?id=1')->assertOk()->assertSee('14 080,07')->assertSee('35 200,16');
        $this->assertDatabaseCount('calculations',1);
        $this->post('/finance/letter',['id'=>1,'email'=>'invalid'])->assertSessionHasErrors('email');
        $this->post('/finance/letter',['id'=>2,'email'=>'demo@example.test'])->assertStatus(409);
        $this->post('/finance/letter',['id'=>1,'email'=>'demo@example.test'])->assertRedirect('/finance?id=1');
        $mail = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1,$mail);
        $this->assertSame('demo@example.test',$mail->first()->getOriginalMessage()->getTo()[0]->getAddress());
        $this->assertStringContainsString('14 080,07',$mail->first()->getOriginalMessage()->getTextBody());
        $this->flushSession();
        $this->post('/finance/letter',['id'=>1,'email'=>'demo@example.test'])->assertNotFound();
    }

    public function test_validation_and_admin_guard(): void
    {
        $this->post('/finance/calculate/2',$this->sample)->assertSessionHasErrors('years');
        $this->post('/finance/calculate/1',['first'=>2000000]+$this->sample)->assertSessionHasErrors('amount');
        $this->get('/finance/admin')->assertForbidden();
        $this->get('/finance/admin/csv')->assertForbidden();
        $this->delete('/finance/admin/items/1')->assertForbidden();
        $this->assertDatabaseCount('calculators',4);
        $this->assertDatabaseCount('calculations',0);
    }

    public function test_metadata_and_map(): void
    {
        $this->get('/finance?id=2&utm_source=training')->assertOk()
            ->assertSee('Автокредит — онлайн-калькулятор')
            ->assertSee('rel="canonical"',false)
            ->assertSee('noindex,nofollow')
            ->assertDontSee('utm_source');
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('/finance?id=4')->assertDontSee('admin');
        config(['finance.indexable'=>true]);
        $this->get('/finance?id=1')->assertDontSee('noindex,nofollow');
        $this->post('/finance/calculate/1',$this->sample);
        $this->get('/finance?id=1')->assertSee('noindex,nofollow');
    }

    public function test_management_history_and_export(): void
    {
        $this->artisan('admin:create',['email'=>'owner@example.test'])->expectsOutputToContain('Пароль')->assertSuccessful();
        $admin=User::firstOrFail();
        $admin->password=$password=Str::random(20);
        $admin->save();
        $this->post('/finance/login',['email'=>$admin->email,'password'=>$password])->assertRedirect('/finance/admin');
        $this->get('/finance/admin')->assertOk()->assertSee('Управление калькуляторами');
        $data=['kind'=>'home','title'=>'Новая ипотека','max_years'=>30]+$this->sample;
        $this->post('/finance/admin/items',$data)->assertSessionDoesntHaveErrors()->assertRedirect('/finance/admin');
        $this->assertDatabaseCount('calculators',5);
        $this->put('/finance/admin/items/5',['rate'=>8]+$data)->assertRedirect();
        $this->assertDatabaseHas('calculators',['id'=>5,'rate'=>8]);
        $this->post('/finance/calculate/5',$this->sample)->assertRedirect('/finance?id=5');
        $this->delete('/finance/admin/items/5')->assertRedirect('/finance/admin');
        $this->assertDatabaseCount('calculators',4);
        $this->assertDatabaseHas('calculations',['calculator_id'=>null,'title'=>'Новая ипотека']);
        $this->get('/finance/admin')->assertOk()->assertSee('Новая ипотека')->assertSee('Сохранено расчётов за всё время — 1.');
        $csv=$this->get('/finance/admin/csv')->assertDownload('calculations.csv')->streamedContent();
        $this->assertStringContainsString('14080.07',$csv);
        $this->post('/finance/logout')->assertRedirect('/finance');
        $this->get('/finance/admin')->assertForbidden();
    }
}
