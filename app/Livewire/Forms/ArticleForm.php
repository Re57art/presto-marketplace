<?php

namespace App\Livewire\Forms;

use Livewire\Attributes\Validate;
use Livewire\Form;

class ArticleForm extends Form
{
    #[Validate('required|string|min:5|max:100')]
    public string $title;

    #[Validate('required|string|min:10|max:2000')]
    public string $description;

    #[Validate('required|string|min:2|max:100')]
    public string $city;

    #[Validate('required|numeric|min:0|max:999999.99')]
    public $price;

    #[Validate('required|integer|exists:categories,id')]
    public string $category = '';

    public bool $delivery_shipping = false;

    public function articleData(): array
    {
        return [
            'title' => $this->title,
            'city' => $this->city,
            'description' => $this->description,
            'price' => $this->price,
            'delivery_shipping' => $this->delivery_shipping,
            'category_id' => $this->category,
        ];
    }
}
