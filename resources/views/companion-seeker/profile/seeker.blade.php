@extends('layouts.app')
@section('title', 'پروفایل همراه‌جو')
@section('content')
<main id="main-content" class="min-h-screen bg-slate-50 px-4 py-8 sm:px-6 sm:py-10">
    <div class="mx-auto max-w-4xl">
        <a href="{{ route('companion-seeker.dashboard') }}" class="text-sm font-bold text-red-800 underline">بازگشت به داشبورد</a>
        <header class="mt-5 rounded-3xl bg-gradient-to-l from-red-900 to-red-700 p-6 text-white shadow-sm sm:p-9">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/parcham-sorkh-logo.jpg') }}" alt="لوگوی پرچم سرخ" class="h-16 w-20 rounded-xl bg-white object-contain p-1">
                <div><p class="text-sm text-red-100">حساب کاربری</p><h1 class="mt-1 text-2xl font-black">پروفایل همراه‌جو</h1><p class="mt-2 text-sm text-red-100">مشاهده و ویرایش اطلاعات حساب</p></div>
            </div>
        </header>
        @if(session('status'))<div class="mt-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <section class="mt-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
            <h2 class="text-lg font-black text-gray-900">ویرایش اطلاعات هویتی</h2>
            <form method="POST" action="{{ route('companion-seeker.profile.seeker.update') }}" class="mt-5 space-y-5">
                @csrf @method('PUT')
                <div><label for="name" class="mb-2 block text-sm font-bold">نام و نام خانوادگی</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="150" class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-red-600 focus:outline-none focus:ring-4 focus:ring-red-100"></div>
                <div class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div><span class="block text-gray-500">شماره موبایل</span><strong dir="ltr" class="mt-1 block">{{ $user->mobile }}</strong><small class="text-gray-500">برای تغییر شماره، فرایند تأیید موبایل لازم است.</small></div>
                    <div><span class="block text-gray-500">کد ملی</span><strong class="mt-1 block">••••••{{ substr($user->national_code, -4) }}</strong></div>
                </div>
                <button class="w-full rounded-xl bg-red-800 px-5 py-3 font-bold text-white hover:bg-red-900 sm:w-auto" type="submit">ذخیره تغییرات</button>
            </form>
        </section>
        <section class="mt-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
            <h2 class="text-lg font-black">دسترسی همراه‌جو</h2><p class="mt-2 text-sm leading-8 text-gray-600">درخواست‌های همراهی خود را ثبت و پیگیری کنید.</p>
            <a href="{{ route('companion-seeker.requests.index') }}" class="mt-4 inline-flex rounded-xl bg-red-800 px-5 py-3 text-sm font-bold text-white">مشاهده درخواست‌های من</a>
        </section>
    </div>
</main>
@endsection
