@extends('layouts.app')

@section('title', 'Edit ' . $dish->name)

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="mb-6 text-2xl font-bold">Edit Recipe</h1>

        <form method="POST" action="{{ route('dishes.update', $dish) }}" enctype="multipart/form-data" class="card p-6 sm:p-8">
            @csrf
            @method('PUT')

            @include('dishes._form', ['dish' => $dish])

            <div class="mt-6 flex items-center justify-end gap-3">
                <a href="{{ route('dishes.show', $dish) }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
@endsection
