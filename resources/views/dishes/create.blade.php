@extends('layouts.app')

@section('title', 'Add Recipe')

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="mb-6 text-2xl font-bold">Share a New Recipe</h1>

        <form method="POST" action="{{ route('dishes.store') }}" enctype="multipart/form-data" class="card p-6 sm:p-8">
            @csrf

            @include('dishes._form')

            <div class="mt-6 flex items-center justify-end gap-3">
                <a href="{{ route('dishes.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Publish Recipe</button>
            </div>
        </form>
    </div>
@endsection
