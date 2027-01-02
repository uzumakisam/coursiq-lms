<?php
namespace Tests\Feature;

use App\Models\{User,Course};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Artisan,DB,Http,Mail};
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HostedTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_administrator_can_be_provisioned_from_a_seeded_database(): void
    {
        $this->seed();
        $password = bin2hex(random_bytes(16));
        $this->artisan('coursiq:provision academy owner@example.org')
            ->expectsQuestion('New admin password (14–72 bytes)', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();
        $admin = User::where('email', 'owner@example.org')->firstOrFail();
        $this->assertTrue($admin->roles->contains('slug', 'admin'));
        $this->assertEquals($admin->id, $admin->tenant->owner_user_id);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($password, $admin->password));
    }

    private function learner(): array
    {
        Artisan::call('coursiq:demo', ['--json'=>true]);
        return json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_hosted_login_and_denied_legacy_routes(): void
    {
        $login = $this->learner();
        $this->app->instance('env','production');
        config(['academy.hosted'=>true,'app.url'=>'https://academy.test','app.debug'=>false,'mail.default'=>'smtp']);
        $this->getJson('https://academy.test/api/v1/install/status')->assertNotFound();
        $this->getJson('http://academy.test/api/v1/me')->assertStatus(503);
        $url = 'https://academy.test/api/v1/auth/login';
        $code = null;
        Mail::shouldReceive('raw')->once()->andReturnUsing(function ($body) use (&$code) {
            preg_match('/[0-9]{8}/',$body,$matches);
            $code = $matches[0];
        });
        $this->postJson($url,$login)->assertStatus(202)->assertJsonMissingPath('data.access_token');
        $this->assertNotEmpty($code);
        $this->postJson($url,$login+['code'=>'00000000'])->assertUnauthorized();
        $token = $this->postJson($url,$login+['code'=>$code])->assertOk()->json('data.access_token');
        $this->postJson($url,$login+['code'=>$code])->assertUnauthorized();
        $this->withToken($token)->getJson('https://academy.test/api/v1/me')->assertOk();
        $this->withToken($token)->getJson('https://academy.test/api/v1/courses')->assertOk();
    }

    public function test_timed_quiz_hides_questions_and_rejects_expired_submissions(): void
    {
        $login = $this->learner();
        $student = User::where('email',$login['email'])->firstOrFail();
        Sanctum::actingAs($student);
        $course = Course::firstOrFail();
        DB::table('course_finals')->where('course_id',$course->id)->update(['minutes'=>1]);
        $this->postJson('/api/v1/enrollments',['course_id'=>$course->id])->assertCreated();
        foreach ($course->lessons as $lesson) {
            $this->postJson("/api/v1/courses/lessons/$lesson->id/complete")->assertOk();
        }
        $url = "/api/v1/academy/$course->id/final";
        $this->getJson($url)->assertJsonCount(0,'data.questions');
        $this->postJson($url,['start'=>true])->assertJsonCount(1,'data.questions');
        $this->travel(2)->minutes();
        $this->postJson($url,['answers'=>[1]])->assertUnprocessable();
        $this->assertDatabaseCount('course_awards',0);
    }

    public function test_checkout_uses_server_price_checks_signature_and_grants_once(): void
    {
        $login = $this->learner();
        $user = User::where('email',$login['email'])->firstOrFail();
        Sanctum::actingAs($user);
        $course = Course::firstOrFail();
        $course->update(['price_minor'=>1200,'currency'=>'USD']);
        $key = bin2hex(random_bytes(24));
        config(['academy.webhook'=>$key,'academy.secret'=>'test-only']);
        Http::preventStrayRequests();
        Http::fake(['https://api.stripe.com/v1/checkout/sessions'=>Http::response(['id'=>'cs_fixture','url'=>'https://checkout.stripe.com/test'])]);
        $this->postJson("/api/v1/academy/$course->id/checkout",['amount'=>1])->assertOk();
        $order = DB::table('course_checkouts')->first();
        $this->assertEquals(1200,$order->amount);
        $url = '/api/v1/billing/stripe';
        $this->postJson($url,[])->assertStatus(400);
        $send = function ($amount, $status = "paid", $session = "cs_fixture", $currency = "usd", $age = 0) use ($key,$order,$url) {
            $payload = json_encode(['type'=>'checkout.session.completed','data'=>['object'=>[
                'client_reference_id'=>$order->id,'id'=>$session,'mode'=>'payment',
                'payment_status'=>$status,'amount_total'=>$amount,'currency'=>$currency,
            ]]]);
            $stamp = time() - $age;
            $signature = hash_hmac('sha256', $stamp.'.'.$payload, $key);
            return $this->call('POST',$url,[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_STRIPE_SIGNATURE'=>"t=$stamp,v1=$signature"],$payload);
        };
        $send(1200, age: 600)->assertStatus(400);
        $send(1200, status: 'unpaid')->assertStatus(409);
        $send(1200, session: 'cs_other')->assertStatus(409);
        $send(1200, currency: 'inr')->assertStatus(409);
        $send(1)->assertStatus(409);
        $this->assertDatabaseCount('enrollments',0);
        $send(1200)->assertNoContent();
        $send(1200)->assertNoContent();
        $this->assertDatabaseCount('enrollments',1);
    }
}
