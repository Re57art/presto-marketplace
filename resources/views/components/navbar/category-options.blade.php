@props(['categories'])

@php
    $routeCategory = request()->route('category');
    $selected = request()->query('category') ?? ($routeCategory instanceof \App\Models\Category ? $routeCategory->id : null);
@endphp

<option value="" @selected(! $selected)>{{ __('ui.allCategories') }}</option>
@foreach ($categories as $category)
    <option value="{{ $category->id }}" @selected($selected == $category->id)>{{ __("ui.{$category->name}") }}</option>
@endforeach
