<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class CompanionProfileController extends Controller
{
    public function seeker(Request $request): View
    {
        abort_unless($request->user()->can_be_companion_seeker, 403);

        return view('companion-seeker.profile.seeker', ['user' => $request->user()]);
    }

    public function helper(Request $request): View
    {
        abort_unless($request->user()->can_be_companion_helper, 403);

        return view('companion-seeker.profile.helper', ['user' => $request->user()]);
    }

    public function updateSeeker(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can_be_companion_seeker, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
        ], [
            'name.required' => 'نام و نام خانوادگی را وارد کنید.',
            'name.min' => 'نام باید حداقل ۳ نویسه باشد.',
            'name.max' => 'نام نمی‌تواند بیشتر از ۱۵۰ نویسه باشد.',
        ]);

        $request->user()->name = trim($validated['name']);
        $request->user()->save();

        return back()->with('status', 'اطلاعات پروفایل همراه‌جو با موفقیت به‌روزرسانی شد.');
    }

    public function updateHelper(Request $request): View|RedirectResponse
    {
        abort_unless($request->user()->can_be_companion_helper, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'vehicle_model' => ['required', 'string', 'max:100'],
            'vehicle_color' => ['required', 'string', 'max:40'],
            'vehicle_capacity' => ['required', 'integer', 'between:1,4'],
            'vehicle_plate_region' => ['required', 'regex:/^[0-9]{2}$/'],
            'vehicle_plate_three' => ['required', 'regex:/^[0-9]{3}$/'],
            'vehicle_plate_letter' => ['required', 'string', 'max:3'],
            'vehicle_plate_last' => ['required', 'regex:/^[0-9]{2}$/'],
        ], [
            'name.required' => 'نام و نام خانوادگی را وارد کنید.',
            'vehicle_model.required' => 'مدل خودرو را وارد کنید.',
            'vehicle_color.required' => 'رنگ خودرو را وارد کنید.',
            'vehicle_capacity.required' => 'ظرفیت خودرو را انتخاب کنید.',
            'vehicle_capacity.between' => 'ظرفیت خودرو باید بین ۱ تا ۴ نفر باشد.',
            'vehicle_plate_region.required' => 'کد ایران پلاک را وارد کنید.',
            'vehicle_plate_three.required' => 'سه رقم پلاک را وارد کنید.',
            'vehicle_plate_letter.required' => 'حرف پلاک را انتخاب کنید.',
            'vehicle_plate_last.required' => 'دو رقم انتهایی پلاک را وارد کنید.',
        ]);

        $user = $request->user();
        $user->name = trim($validated['name']);
        $user->vehicle_model = trim($validated['vehicle_model']);
        $user->vehicle_color = trim($validated['vehicle_color']);
        $user->vehicle_capacity = (int) $validated['vehicle_capacity'];
        $user->vehicle_plate = sprintf(
            '%s-%s%s%s',
            $validated['vehicle_plate_region'],
            $validated['vehicle_plate_three'],
            $validated['vehicle_plate_letter'],
            $validated['vehicle_plate_last']
        );

        // Any vehicle identity change requires a fresh manual review.
        $user->account_status = User::ACCOUNT_STATUS_PENDING;
        $user->account_approved_at = null;
        $user->save();

        return view('companion-seeker.profile.helper', ['user' => $user])->with('status', 'اطلاعات شما ثبت شد. به دلیل تغییر مشخصات خودرو، حساب برای بررسی مجدد مدیریت در وضعیت انتظار تأیید قرار گرفت.');
    }
}
