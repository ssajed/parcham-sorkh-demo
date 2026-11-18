@extends('layouts.app')
@section('title', 'پروفایل همراه‌یار')
@php
    preg_match('/^([0-9]{2})-([0-9]{3})(.+)([0-9]{2})$/u', (string) $user->vehicle_plate, $plate);
@endphp
@section('content')
<main id="main-content" class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6 sm:py-10">
    <div class="mx-auto max-w-4xl">
        <a href="{{ route('companion-seeker.dashboard') }}" class="text-sm font-bold text-red-800 underline">بازگشت به داشبورد</a>
        <header class="mt-5 rounded-3xl bg-gradient-to-l from-red-900 to-red-700 p-6 text-white shadow-sm sm:p-9">
            <div class="flex items-center gap-4"><img src="{{ asset('images/parcham-sorkh-logo.jpg') }}" alt="لوگوی پرچم سرخ" class="h-16 w-20 rounded-xl bg-white object-contain p-1"><div><p class="text-sm text-red-100">حساب کاربری</p><h1 class="mt-1 text-2xl font-black">پروفایل همراه‌یار</h1><p class="mt-2 text-sm text-red-100">اطلاعات شخصی و مشخصات خودرو</p></div></div>
        </header>
        @if(session('status'))<div class="mt-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <section class="mt-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
            <h2 class="text-lg font-black">ویرایش اطلاعات و خودرو</h2>
            <p class="mt-2 text-xs leading-7 text-amber-800">تغییر مشخصات خودرو برای بررسی مجدد مدیریت ارسال می‌شود و تا تأیید دوباره، دسترسی همراه‌یار موقتاً متوقف خواهد شد.</p>
            <form method="POST" action="{{ route('companion-seeker.profile.helper.update') }}" class="mt-5 space-y-5">
                @csrf @method('PUT')
                <div><label for="name" class="mb-2 block text-sm font-bold">نام و نام خانوادگی</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="150" class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm"></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="vehicle_model" class="mb-2 block text-sm font-bold">مدل خودرو</label><input id="vehicle_model" name="vehicle_model" value="{{ old('vehicle_model', $user->vehicle_model) }}" required maxlength="100" class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm"></div>
                    <div><label for="vehicle_color" class="mb-2 block text-sm font-bold">رنگ خودرو</label><input id="vehicle_color" name="vehicle_color" value="{{ old('vehicle_color', $user->vehicle_color) }}" required maxlength="40" class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm"></div>
                    <div><label for="vehicle_capacity" class="mb-2 block text-sm font-bold">ظرفیت مجاز همراهی</label><select id="vehicle_capacity" name="vehicle_capacity" required class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm">@foreach([1,2,3,4] as $n)<option value="{{ $n }}" @selected((int)old('vehicle_capacity',$user->vehicle_capacity)===$n)>{{ $n }} نفر</option>@endforeach</select></div>
                </div>
                <fieldset><legend class="mb-2 text-sm font-bold">شماره پلاک</legend><div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div><label for="vehicle_plate_region" class="mb-1 block text-xs text-gray-500">کد ایران</label><input id="vehicle_plate_region" name="vehicle_plate_region" value="{{ old('vehicle_plate_region', $plate[1] ?? '') }}" inputmode="numeric" maxlength="2" required dir="ltr" class="w-full rounded-xl border border-gray-300 px-3 py-3 text-center"></div>
                    <div><label for="vehicle_plate_three" class="mb-1 block text-xs text-gray-500">سه رقم</label><input id="vehicle_plate_three" name="vehicle_plate_three" value="{{ old('vehicle_plate_three', $plate[2] ?? '') }}" inputmode="numeric" maxlength="3" required dir="ltr" class="w-full rounded-xl border border-gray-300 px-3 py-3 text-center"></div>
                    <div><label for="vehicle_plate_letter" class="mb-1 block text-xs text-gray-500">حرف</label><input id="vehicle_plate_letter" name="vehicle_plate_letter" value="{{ old('vehicle_plate_letter', $plate[3] ?? '') }}" maxlength="3" required class="w-full rounded-xl border border-gray-300 px-3 py-3 text-center"></div>
                    <div><label for="vehicle_plate_last" class="mb-1 block text-xs text-gray-500">دو رقم</label><input id="vehicle_plate_last" name="vehicle_plate_last" value="{{ old('vehicle_plate_last', $plate[4] ?? '') }}" inputmode="numeric" maxlength="2" required dir="ltr" class="w-full rounded-xl border border-gray-300 px-3 py-3 text-center"></div>
                </div></fieldset>
                <button type="submit" class="w-full rounded-xl bg-red-800 px-5 py-3 font-bold text-white hover:bg-red-900 sm:w-auto">ذخیره و ارسال برای بررسی</button>
            </form>
        </section>
        <section class="mt-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
            <h2 class="text-lg font-black">اطلاعات حساب</h2><dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2"><div><dt class="text-gray-500">شماره موبایل</dt><dd dir="ltr" class="mt-1 font-bold">{{ $user->mobile }}</dd></div><div><dt class="text-gray-500">کد ملی</dt><dd class="mt-1 font-bold">••••••{{ substr($user->national_code, -4) }}</dd></div></dl>
        </section>
    </div>
</main>
@endsection
