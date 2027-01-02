<?php
namespace App\Http\Controllers;

use App\Models\{Course, Enrollment, User};
use App\Modules\Courses\Support\CourseAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Http, Cache};
use Illuminate\Support\Str;

class BillingController
{
    public function start(Request $request, Course $course): array
    {
        CourseAccess::assertTenant($request, $course);
        abort_unless(config('academy.secret') && config('academy.webhook'), 503);
        abort_unless($course->status === 'published' && $course->price_minor > 0 && in_array($course->currency,['USD','INR'],true), 422);
        $student = $request->user()->id;
        $pair = ['course_id'=>$course->id,'student_id'=>$student];
        return Cache::lock("checkout:$student:$course->id", 40)->block(3, function () use ($course, $pair) {
            abort_if(Enrollment::where($pair)->exists(), 409);
            $rows = DB::table('course_checkouts')->where($pair);
            $order = $rows->first();
            $api = Http::asForm()->withToken(config('academy.secret'))->timeout(12)->withoutRedirecting();
            $base = 'https://api.stripe.com/v1/checkout/sessions';
            if ($order && $order->session) {
                $previous = $api->get($base.'/'.$order->session)->throw()->json();
                if ($previous['status'] === 'open') {
                    abort_unless((int)$order->amount === (int)$course->price_minor && $order->currency === $course->currency, 409);
                    return ['success'=>true, 'data'=>['url'=>$previous['url']]];
                }
                abort_unless($previous['status'] === 'expired' && !$order->paid_at, 409);
                $rows->delete();
                $order = null;
            }
            if (!$order) {
                DB::table('course_checkouts')->insert($pair + [
                    'id'=>(string) Str::uuid(), 'tenant_id'=>$course->tenant_id, 'amount'=>$course->price_minor,
                    'currency'=>$course->currency, 'created_at'=>now(), 'updated_at'=>now(),
                ]);
                $order = $rows->first();
            }
            $url = rtrim(config('app.url'), '/');
            $session = $api->withHeaders(['Idempotency-Key'=>$order->id])->post($base, [
                'mode'=>'payment','payment_method_types'=>['card'],'client_reference_id'=>$order->id,
                'success_url'=>$url.'/?checkout=returned','cancel_url'=>$url.'/?checkout=cancelled',
                'line_items'=>[['quantity'=>1,'price_data'=>['currency'=>strtolower($order->currency),
                    'unit_amount'=>$order->amount,'product_data'=>['name'=>$course->title]]]],
            ])->throw()->json();
            abort_unless(isset($session['id'],$session['url']),502);
            $rows->update(['session'=>$session['id'],'updated_at'=>now()]);
            return ['success'=>true,'data'=>['url'=>$session['url']]];
        });
    }

    public function webhook(Request $request)
    {
        $key = config('academy.webhook');
        abort_unless($key && config('academy.secret'),503);
        $stamp = '';
        $signatures = [];
        foreach (explode(',', (string)$request->header('Stripe-Signature')) as $part) {
            if (str_starts_with($part,'t=')) $stamp = substr($part,2);
            if (str_starts_with($part,'v1=')) $signatures[] = substr($part,3);
        }
        abort_unless(ctype_digit($stamp) && abs(time()-(int)$stamp)<=300,400);
        $expected = hash_hmac('sha256', $stamp.'.'.$request->getContent(), $key);
        abort_unless(array_filter($signatures, fn ($sig)=>hash_equals($expected,$sig)),400);
        $event = json_decode($request->getContent(),true);
        if (($event['type'] ?? '') !== 'checkout.session.completed') return response()->noContent();
        $session = $event['data']['object'];
        DB::transaction(function () use ($session) {
            $row = DB::table('course_checkouts')->where('id',$session['client_reference_id'] ?? '')->lockForUpdate()->first();
            if (!$row) return;
            abort_unless($row->session && $row->session === $session['id'] && $session['mode']==='payment'
                && $session['payment_status']==='paid' && $session['amount_total']===(int)$row->amount
                && strtoupper($session['currency'])===$row->currency,409);
            if ($row->paid_at) return;
            abort_unless(User::whereKey($row->student_id)->where('tenant_id',$row->tenant_id)->exists()
                && Course::whereKey($row->course_id)->where('tenant_id',$row->tenant_id)->exists(),409);
            Enrollment::firstOrCreate(['student_id'=>$row->student_id,'course_id'=>$row->course_id],[
                'tenant_id'=>$row->tenant_id,'status'=>'active','enrolled_at'=>now(),
            ]);
            DB::table('course_checkouts')->where('id',$row->id)->update(['paid_at'=>now(),'updated_at'=>now()]);
        });
        return response()->noContent();
    }
}
