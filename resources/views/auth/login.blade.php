@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="mx-auto mt-8 max-w-md">
        <div class="card p-8">
            <h1 class="mb-6 text-center text-2xl font-bold">Welcome back</h1>

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="login" class="form-label">Username or email</label>
                    <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus
                        class="form-input-base" autocomplete="username">
                    @error('login')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" required
                        class="form-input-base" autocomplete="current-password">
                    @error('password')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <input type="checkbox" name="remember" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                    Remember me
                </label>

                <button type="submit" class="btn-primary w-full">Log in</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
                No account yet?
                <a href="{{ route('register') }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">Sign up</a>
            </p>
        </div>
    </div>
@endsection
