<?php

use App\Models\Article;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public Article $article;

    public bool $isFavorite = false;

    public string $variant = 'aside';

    public function mount(Article $article, string $variant = 'aside'): void
    {
        $this->article = $article;
        $this->variant = $variant;

        $this->checkIfFavorite();
    }

    public function toggleFavorite(): void
{
    if (! Auth::check()) {
        $this->redirectRoute('login');

        return;
    }

    if ($this->isFavorite) {
        Auth::user()
            ->favorites()
            ->detach($this->article->id);

        $this->isFavorite = false;
    } else {
        Auth::user()
            ->favorites()
            ->attach($this->article->id);

        $this->isFavorite = true;
    }
}

    private function checkIfFavorite(): void
    {
        if (! Auth::check()) {
            return;
        }

        $this->isFavorite = Auth::user()
            ->favorites()
            ->where('article_id', $this->article->id)
            ->exists();
    }
    
};


?>

<div class="{{ $variant === 'aside' ? 'd-grid' : '' }}">
    @if ($variant === 'aside')
        <button
            type="button"
            wire:click="toggleFavorite"
            class="btn btn-lg favorite-button-aside {{ $isFavorite ? 'is-favorite' : '' }}"
            aria-pressed="{{ $isFavorite ? 'true' : 'false' }}">
            <i class="fa-solid fa-carrot favorite-icon me-2" aria-hidden="true"></i>{{ $isFavorite ? __('ui.removeFromFavorites') : __('ui.addToFavorites') }}
        </button>
    @else
        <button
            type="button"
            wire:click="toggleFavorite"
            class="btn favorite-button bg-white fs-6 rounded-circle position-absolute top-0 end-0 m-2 z-3 p-1 border-0 shadow-sm {{ $isFavorite ? 'is-favorite' : '' }}"
            aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"
            aria-label="{{ $isFavorite ? __('ui.removeFromFavorites') : __('ui.addToFavorites') }}">
            <i class="fa-solid fa-carrot favorite-icon" aria-hidden="true"></i>
        </button>
    @endif
</div>
