<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademyCourse;
use App\Models\AcademyMembership;
use App\Models\AcademyMembershipPlan;
use App\Models\AcademyOrder;
use App\Services\ZarinpalPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AcademyMembershipController extends Controller
{
    public function plans(): JsonResponse
    {
        return response()->json(['data'=>AcademyMembershipPlan::where('is_active',true)->orderBy('sort_order')->get()]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $membership = AcademyMembership::with('plan')->where('user_id',$user->id)->where('status','active')->where('starts_at','<=',now())->where('ends_at','>',now())->orderByDesc('ends_at')->first();
        return response()->json(['data'=>[
            'user'=>['id'=>$user->id,'name'=>$user->name,'email'=>$user->email],
            'membership'=>$membership,
            'is_premium'=>(bool)$membership,
            'purchased_courses'=>AcademyOrder::with('course:id,title,slug')->where('user_id',$user->id)->where('kind','course')->where('status','paid')->get(['id','course_id','paid_at']),
        ]]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'=>'required|string|max:160',
            'email'=>'required|email:rfc,dns|max:255|unique:users,email',
            'password'=>'required|string|min:8|max:100|confirmed',
        ]);
        $user = DB::transaction(function () use ($data) {
            return \App\Models\User::create(['name'=>$data['name'],'email'=>mb_strtolower($data['email']),'password'=>$data['password'],'role'=>'student','is_active'=>true]);
        });
        $token = $user->createToken('academy-web')->plainTextToken;
        return response()->json(['message'=>'حساب آکادمی ایجاد شد.','data'=>['user'=>['id'=>$user->id,'name'=>$user->name,'email'=>$user->email],'token'=>$token]],201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email'=>'required|email','password'=>'required|string']);
        $user = \App\Models\User::where('email',mb_strtolower($data['email']))->where('is_active',true)->first();
        if (!$user || !\Illuminate\Support\Facades\Hash::check($data['password'],$user->password)) {
            throw ValidationException::withMessages(['email'=>['ایمیل یا گذرواژه صحیح نیست.']]);
        }
        $token = $user->createToken('academy-web')->plainTextToken;
        return response()->json(['data'=>['user'=>['id'=>$user->id,'name'=>$user->name,'email'=>$user->email],'token'=>$token]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message'=>'از حساب کاربری خارج شدید.']);
    }

    public function startMembership(Request $request, ZarinpalPayment $gateway): JsonResponse
    {
        $data = $request->validate(['plan_id'=>'required|integer|exists:academy_membership_plans,id']);
        $plan = AcademyMembershipPlan::where('is_active',true)->findOrFail($data['plan_id']);
        if ($plan->price < 1000) throw ValidationException::withMessages(['plan_id'=>['قیمت این پلن هنوز در پنل مدیریت تنظیم نشده است.']]);

        $order = AcademyOrder::create(['public_id'=>(string)Str::uuid(),'user_id'=>$request->user()->id,'plan_id'=>$plan->id,'kind'=>'membership','amount'=>$plan->price,'status'=>'pending']);
        try {
            $result = $gateway->request($order->amount,route('academy.zarinpal.callback'),"خرید {$plan->name} آکادمی رادمان",['email'=>$request->user()->email,'order_id'=>(string)$order->public_id]);
            $order->update(['authority'=>$result['authority'],'gateway_response'=>$result['response']]);
            return response()->json(['data'=>['order_id'=>$order->public_id,'payment_url'=>$result['payment_url']]]);
        } catch (Throwable $e) {
            $order->update(['status'=>'failed','gateway_response'=>['error'=>$e->getMessage()]]);
            report($e);
            return response()->json(['message'=>'اتصال به درگاه پرداخت برقرار نشد. لطفاً دوباره تلاش کنید.'],502);
        }
    }

    public function startCoursePurchase(Request $request, string $slug, ZarinpalPayment $gateway): JsonResponse
    {
        $course = AcademyCourse::where('slug',$slug)->where('is_active',true)->where(function ($query): void { $query->where('course_status','published')->orWhere(fn($scheduled)=>$scheduled->where('course_status','scheduled')->whereNotNull('published_at')->where('published_at','<=',now())); })->firstOrFail();
        if (!in_array($course->access_type,['purchase','premium_or_purchase'],true)) {
            return response()->json(['message'=>'این دوره امکان خرید مستقیم ندارد.'],422);
        }
        if ($this->hasCourseAccess($request->user()->id,$course)) return response()->json(['message'=>'شما از قبل به این دوره دسترسی دارید.','data'=>['already_has_access'=>true]]);
        if ((int)$course->price < 1000) return response()->json(['message'=>'قیمت این دوره هنوز تنظیم نشده است.'],422);
        $order = AcademyOrder::create(['public_id'=>(string)Str::uuid(),'user_id'=>$request->user()->id,'course_id'=>$course->id,'kind'=>'course','amount'=>(int)$course->price,'status'=>'pending']);
        try {
            $result=$gateway->request($order->amount,route('academy.zarinpal.callback'),"خرید دوره {$course->title}",['email'=>$request->user()->email,'order_id'=>(string)$order->public_id]);
            $order->update(['authority'=>$result['authority'],'gateway_response'=>$result['response']]);
            return response()->json(['data'=>['order_id'=>$order->public_id,'payment_url'=>$result['payment_url']]]);
        } catch (Throwable $e) {
            $order->update(['status'=>'failed','gateway_response'=>['error'=>$e->getMessage()]]);
            report($e);
            return response()->json(['message'=>'اتصال به درگاه پرداخت برقرار نشد. لطفاً دوباره تلاش کنید.'],502);
        }
    }

    public function callback(Request $request, ZarinpalPayment $gateway)
    {
        $authority=(string)$request->query('Authority','');
        $status=(string)$request->query('Status','NOK');
        $order=AcademyOrder::where('authority',$authority)->first();
        $frontend=rtrim((string)config('services.frontend_url', config('app.url')),'/').'/academy/payment/result';
        if (!$order) return redirect()->away($frontend.'?status=not_found');
        if ($order->status==='paid') return redirect()->away($frontend.'?status=success&ref_id='.urlencode((string)$order->gateway_ref_id));
        if ($status!=='OK') {
            $order->update(['status'=>'cancelled']);
            return redirect()->away($frontend.'?status=cancelled&order='.urlencode($order->public_id));
        }
        try {
            $verified=$gateway->verify($authority,(int)$order->amount);
            DB::transaction(function () use ($order,$verified): void {
                $locked=AcademyOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ($locked->status==='paid') return;
                if ($locked->kind==='membership') \App\Models\User::whereKey($locked->user_id)->lockForUpdate()->firstOrFail();
                $locked->update(['status'=>'paid','gateway_ref_id'=>$verified['ref_id'],'gateway_response'=>$verified['response'],'paid_at'=>now()]);
                if ($locked->kind==='membership') {
                    $lastEnd=AcademyMembership::where('user_id',$locked->user_id)->where('status','active')->where('ends_at','>',now())->max('ends_at');
                    $start=$lastEnd ? \Illuminate\Support\Carbon::parse($lastEnd) : now();
                    $plan=AcademyMembershipPlan::findOrFail($locked->plan_id);
                    AcademyMembership::create(['user_id'=>$locked->user_id,'plan_id'=>$plan->id,'order_id'=>$locked->id,'starts_at'=>$start,'ends_at'=>$start->copy()->addMonthsNoOverflow($plan->duration_months),'status'=>'active']);
                }
            });
            return redirect()->away($frontend.'?status=success&ref_id='.urlencode($verified['ref_id']).'&order='.urlencode($order->public_id));
        } catch (Throwable $e) {
            report($e);
            $order->refresh();
            if ($order->status!=='paid') $order->update(['status'=>'failed']);
            return redirect()->away($frontend.'?status=verification_failed&order='.urlencode($order->public_id));
        }
    }

    public function content(Request $request, string $slug): JsonResponse
    {
        $course=AcademyCourse::with('chapters.lessons')->where('slug',$slug)->where('is_active',true)->where(function ($query): void { $query->where('course_status','published')->orWhere(fn($scheduled)=>$scheduled->where('course_status','scheduled')->whereNotNull('published_at')->where('published_at','<=',now())); })->firstOrFail();
        if (!$this->hasCourseAccess($request->user()->id,$course)) return response()->json(['message'=>'برای مشاهده محتوای کامل این دوره، اشتراک ویژه یا خرید دوره لازم است.'],403);
        $course->chapters->each(function ($chapter): void { $chapter->setRelation('lessons', $chapter->lessons->where('is_published', true)->values()); });
        return response()->json(['data'=>['chapters'=>$course->chapters,'meeting_url'=>$course->meeting_url]]);
    }

    public function adminPlans(): JsonResponse
    {
        return response()->json(['data'=>AcademyMembershipPlan::orderBy('sort_order')->get()]);
    }

    public function savePlan(Request $request, ?string $plan = null): JsonResponse
    {
        $model=$plan?AcademyMembershipPlan::findOrFail($plan):new AcademyMembershipPlan();
        $data=$request->validate([
            'name'=>'required|string|max:120','slug'=>['required','alpha_dash','max:140',Rule::unique('academy_membership_plans','slug')->ignore($model->id)],
            'description'=>'nullable|string|max:3000','duration_months'=>'required|integer|in:1,3,6,12',
            'price'=>'required|integer|min:1000|max:999999999','benefits'=>'nullable|array|max:20','benefits.*'=>'string|max:250',
            'is_active'=>'sometimes|boolean','is_featured'=>'sometimes|boolean','sort_order'=>'sometimes|integer|min:0|max:9999',
        ]);
        $model->fill($data)->save();
        return response()->json(['message'=>'پلن اشتراک ذخیره شد.','data'=>$model]);
    }

    public function deletePlan(string $plan): JsonResponse
    {
        $model=AcademyMembershipPlan::findOrFail($plan);
        if ($model->memberships()->exists() || AcademyOrder::where('plan_id',$model->id)->exists()) return response()->json(['message'=>'این پلن سابقه اشتراک یا پرداخت دارد و قابل حذف نیست؛ آن را غیرفعال کنید.'],422);
        $model->delete();
        return response()->json(['message'=>'پلن حذف شد.']);
    }

    private function hasCourseAccess(int $userId, AcademyCourse $course): bool
    {
        if ($course->access_type==='free') return true;
        if (in_array($course->access_type,['premium','premium_or_purchase'],true) && AcademyMembership::where('user_id',$userId)->where('status','active')->where('starts_at','<=',now())->where('ends_at','>',now())->exists()) return true;
        if (in_array($course->access_type,['purchase','premium_or_purchase'],true) && AcademyOrder::where('user_id',$userId)->where('course_id',$course->id)->where('kind','course')->where('status','paid')->exists()) return true;
        return false;
    }
}
