@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 text-2xl font-bold">My Profile</h1>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card p-6 sm:p-8">
            @csrf
            @method('PUT')

            <div class="mb-6 flex items-center gap-4">
                <img src="{{ $user->photo_url }}" alt="{{ $user->name }}" class="h-20 w-20 rounded-full object-cover ring-4 ring-brand-500/30">
                <div>
                    <label for="photo" class="form-label">Change photo</label>
                    <input id="photo" type="file" name="photo" accept="image/*"
                        class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:text-gray-400">
                    @error('photo')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="form-label">Full name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="form-input-base">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="username" class="form-label">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username', $user->username) }}" required class="form-input-base">
                    @error('username')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="form-input-base">
                    @error('email')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="bio" class="form-label">Bio <span class="text-gray-400">(optional)</span></label>
                    <textarea id="bio" name="bio" rows="3" class="form-input-base"
                        placeholder="Tell people a little about yourself...">{{ old('bio', $user->bio) }}</textarea>
                    @error('bio')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="btn-primary">Save Profile</button>
            </div>
        </form>
    </div>
@endsection
