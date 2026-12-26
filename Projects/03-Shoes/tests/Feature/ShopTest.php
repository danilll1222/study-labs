<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;
    protected $seed = true;

    private function customer(): User
    {
        $password = Str::random(20);
        $this->post('/register', [
            'name'=>'Иван','surname'=>'Примеров','patronymic'=>'Тестович',
            'email'=>'buyer@example.test','password'=>$password,'password_confirmation'=>$password,
            'is_admin'=>true,
        ])->assertRedirect('/');
        $customer = User::firstOrFail();
        $this->assertFalse((bool) $customer->is_admin);
        return $customer;
    }

    public function test_catalog_api_and_guest_permissions(): void
    {
        $this->get('/?q=none')->assertOk()->assertSee('Звёздочка')->assertDontSee('Сначала дешевле');
        $this->get('/products/1')->assertOk()->assertSee('Войди для покупки');
        $this->getJson('/api/products')->assertOk()->assertJsonCount(31)->assertJsonPath('0.price',2190);
        $this->get('/cart')->assertRedirect('/login');
        $this->get('/admin/products')->assertRedirect('/login');
        foreach (DB::table('products')->pluck('picture') as $filename) {
            $this->assertFileExists(public_path('images/'.$filename));
        }
    }

    public function test_registration_login_and_filters(): void
    {
        $this->get('/register')->assertOk();
        $this->get('/login')->assertOk();
        $user = $this->customer();
        $this->get('/admin/products')->assertForbidden();
        $this->get('/?sort=asc&q='.urlencode('Звёздочка'))->assertOk()->assertSee('Звёздочка')->assertDontSee('Гонщик');
        $this->get('/?category='.urlencode('Мужская обувь'))->assertOk()->assertDontSee('Звёздочка');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/register',['email'=>$user->email])->assertSessionHasErrors('email');
        $this->post('/register',['email'=>'bad'])->assertSessionHasErrors('email');
        $user->password = $password = Str::random(16);
        $user->save();
        $this->post('/login',['email'=>$user->email,'password'=>$password])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_cart_checkout_and_stock(): void
    {
        $this->customer();
        $this->get('/products/1')->assertOk()->assertSee('В корзину');
        $line = ['product_id'=>1,'variant_id'=>1,'quantity'=>1];
        $this->post('/cart',$line)->assertRedirect('/cart');
        $this->get('/cart')->assertOk()->assertSee('2190');
        $this->patch('/cart/1',['quantity'=>2])->assertRedirect();
        $this->post('/cart',$line)->assertSessionHasErrors('quantity');
        $this->post('/cart',['product_id'=>1,'variant_id'=>2,'quantity'=>1])->assertRedirect();
        $this->get('/cart')->assertSee('6570');
        $this->post('/orders')->assertRedirect('/orders');
        $this->assertDatabaseCount('cart_items',0);
        $this->assertDatabaseCount('order_items',2);
        $this->assertDatabaseHas('orders',['total'=>6570]);
        $this->assertDatabaseHas('variants',['id'=>1,'stock'=>0]);
        $this->get('/orders')->assertOk()->assertSee('Примеров Иван Тестович')->assertSee('6570');
        $this->post('/cart',$line)->assertSessionHasErrors('quantity');
    }

    public function test_removal_and_cancellation(): void
    {
        $this->customer();
        $line = ['product_id'=>1,'variant_id'=>1,'quantity'=>1];
        $this->post('/cart',$line);
        $this->delete('/cart/1')->assertRedirect();
        $this->assertDatabaseCount('cart_items',0);
        $this->post('/cart',$line);
        $this->delete('/cart')->assertRedirect();
        $this->assertDatabaseCount('cart_items',0);
        $this->post('/orders')->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders',0);
    }

    public function test_admin_product_management(): void
    {
        $this->artisan('admin:create',['email'=>'owner@example.test'])->expectsOutputToContain('Пароль')->assertSuccessful();
        $this->actingAs(User::firstOrFail());
        $this->get('/admin/products')->assertOk();
        $this->get('/admin/products/create')->assertOk();
        $data = (array) DB::table('products')->first();
        unset($data['id']);
        $data['title']='Новая модель';
        $data['stock']=array_fill_keys(DB::table('sizes')->pluck('id')->all(), null);
        $data['stock'][9]=2;
        $this->post('/admin/products',$data)->assertSessionDoesntHaveErrors()->assertRedirect('/admin/products');
        $path='/admin/products/32';
        $this->assertDatabaseHas('products',['id'=>32, 'title'=>'Новая модель']);
        $data['revision']=$this->get($path.'/edit')->assertOk()->viewData('revision');
        $data['price']=3400;
        $this->put($path,$data)->assertRedirect('/admin/products');
        $this->assertDatabaseHas('products',['id'=>32, 'price'=>3400]);
        $this->put($path,$data)->assertStatus(409);
        $revision=$this->get($path.'/edit')->viewData('revision');
        $this->delete($path,['revision'=>$revision,'confirm'=>1])->assertRedirect('/admin/products');
        $this->assertDatabaseMissing('products',['id'=>32]);
    }
}
