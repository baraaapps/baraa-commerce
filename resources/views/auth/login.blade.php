@extends('layouts.auth')

@section('title', 'تسجيل الدخول')

@section('content')
    <h1>تسجيل الدخول</h1>

    @if ($errors->any())
        <div class="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <div class="form-group">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">كلمة المرور</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
            <label style="font-weight: normal;">
                <input type="checkbox" name="remember" value="1"> تذكرني
            </label>
        </div>
        <button type="submit" class="btn">دخول</button>
    </form>

    <a class="link" href="{{ route('register') }}">ليس لديك حساب؟ أنشئ حسابًا جديدًا</a>
@endsection
