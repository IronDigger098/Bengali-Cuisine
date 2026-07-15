@extends('layouts.app')

@section('title', 'Sign up')

@section('content')
    <div class="mx-auto mt-8 max-w-md">
        <div class="card p-8">
            <h1 class="mb-6 text-center text-2xl font-bold">Create your account</h1>

            <form method="POST" action="{{ route('register.post') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="form-label">Full name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus class="form-input-base">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="username" class="form-label">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required class="form-input-base">
                    @error('username')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required class="form-input-base">
                    @error('email')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" required class="form-input-base" autocomplete="new-password">
                    @error('password')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="form-label">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required class="form-input-base">
                </div>

                <div>
                    <label for="photo" class="form-label">Profile photo <span class="text-gray-400">(optional)</span></label>
                    <input id="photo" type="file" name="photo" accept="image/*"
                        class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:text-gray-400">
                    @error('photo')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full">Sign up</button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
                Already registered?
                <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline dark:text-brand-400">Log in</a>
            </p>
        </div>
    </div>
@endsection
