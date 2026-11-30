<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    public function icon(): string
    {
        return match ($this->name) {
            'Elettronica' => 'fa-laptop',
            'Abbigliamento' => 'fa-shirt',
            'Salute e Bellezza' => 'fa-spa',
            'Casa e Giardino' => 'fa-couch',
            'Giocattoli' => 'fa-puzzle-piece',
            'Sport' => 'fa-futbol',
            'Animali Domestici' => 'fa-paw',
            'Libri e Riviste' => 'fa-book-open',
            'Accessori' => 'fa-glasses',
            'Motori' => 'fa-car',
            default => 'fa-tag',
        };
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
