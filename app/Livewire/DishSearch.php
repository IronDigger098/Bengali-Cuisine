<?php

namespace App\Livewire;

use App\Models\Dish;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DishSearch extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: 'latest')]
    public string $sort = 'latest';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $dishes = Dish::query()
            ->with('user')
            ->withAvg('reviews', 'rating')
            ->withCount(['reviews', 'favoritedBy'])
            ->search($this->search)
            ->category($this->category)
            ->when(
                $this->sort === 'rating',
                fn ($q) => $q->orderByDesc('reviews_avg_rating'),
                fn ($q) => $q->latest()
            )
            ->paginate(9);

        return view('livewire.dish-search', [
            'dishes' => $dishes,
            'categories' => Dish::CATEGORIES,
        ]);
    }
}
