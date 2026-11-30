<?php

use App\Livewire\Concerns\HandlesArticleImages;
use App\Livewire\Forms\ArticleForm;
use App\Models\Article;
use App\Models\ReviewLog;
use Livewire\Component;
use Livewire\Attributes\Locked;
use Illuminate\Support\Facades\Auth;
use Livewire\WithFileUploads;

new class extends Component {

    use WithFileUploads;
    use HandlesArticleImages;


    public ArticleForm $form;

    #[Locked]
    public Article $article;

    protected function rules(): array
    {
        return [
            'images' => 'required|array|min:1|max:6',
        ];
    }

    public function store(): void
    {
        $this->validate();

        $this->article = Article::create([
            ...$this->form->articleData(),
            'user_id' => Auth::id(),
        ]);

        ReviewLog::record($this->article, ReviewLog::SUBMITTED, Auth::user());

        $this->storeImages();

        redirect()->route('homepage')->with('success', __('ui.formSuccess'));
        $this->dispatch('article-created');
    }
};

?>

<div class="container my-5 p-4 p-md-5 card-login rounded-5">


    <div>

        <h1 class="mb-4">{{ __('ui.createTitle') }}</h1>
        <form class="row g-5 @if(!session()->has('success')) mb-5 @endif" wire:submit="store">


            <!-- COLONNA SINISTRA -->
            <div class="col-12 col-md-6">

                <!-- titolo -->

                <label for="title" class="form-label">{{ __('ui.formTitle') }}</label>
                <input type="text" class="form-control @error('form.title') is-invalid @enderror" id="title" name="title" maxlength="100"
                       placeholder="{{ __('ui.formTitlePlaceholder') }}"
                       wire:model.blur="form.title">
                <x-ui.input-error field="form.title"/>


                <!-- categoria -->

                <label for="category" class="form-label mt-3">{{ __('ui.formCategory') }}</label>
                <select class="form-select @error('form.category') is-invalid @enderror" id="category" name="category"
                        wire:model.blur="form.category">
                    <option value="" selected disabled>{{ __('ui.formCategoryPlaceholder') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ __("ui.{$category->name}") }}</option>
                    @endforeach
                </select>
                <x-ui.input-error field="form.category"/>


                <!-- descrizione -->


                <label for="description" class="form-label mt-3">{{ __('ui.formDescription') }}</label>
                <textarea class="form-control @error('form.description') is-invalid @enderror" id="description"
                          name="description" rows="5" maxlength="2000"
                          placeholder="{{ __('ui.formDescriptionPlaceholder') }}"
                          wire:model.blur="form.description"></textarea>
                <x-ui.input-error field="form.description"/>


                <label for="price" class="form-label mt-3">{{ __('ui.formPrice') }}</label>
                <div class="input-group has-validation">
                    <input type="number" min="0" max="999999.99" step="any" class="form-control @error('form.price') is-invalid @enderror"
                           id="price" name="price"
                           placeholder="{{ __('ui.formPricePlaceholder') }}"
                           wire:model.blur="form.price">
                    <span class="input-group-text">€</span>
                </div>
                <x-ui.input-error field="form.price"/>

                <label for="city" class="form-label mt-3">{{ __('ui.formCity') }}</label>
                <input type="text" class="form-control @error('form.city') is-invalid @enderror" id="city" name="city" maxlength="100"
                       placeholder="{{ __('ui.formCityPlaceholder') }}"
                       wire:model.blur="form.city">
                <x-ui.input-error field="form.city"/>


                <div class="form-check form-switch mt-4">
                    <input type="checkbox" role="switch" class="form-check-input"
                           id="delivery_shipping" name="delivery_shipping"
                           wire:model.blur="form.delivery_shipping">
                    <label for="delivery_shipping" class="form-check-label">{{ __('ui.formShipping') }}</label>
                </div>

                {{--  bisogna fare una migrazione prima di implementare questa funzionalità  --}}
                {{--<label for="condition" class="form-label mt-3 ">Condizioni</label>
                    <select class="form-select" id="condition" name="condition">
                        <option selected disabled>In quale condizione è il prodotto?</option>
                        <option>Nuovo con cartellino</option>
                        <option>Nuovo</option>
                        <option>Ottime</option>
                        <option>Buone</option>
                        <option>Accettabili</option>
                    </select>--}}
            </div>

            <div class="col-12 col-md-6 d-flex flex-column">
                <label class="form-label mb-1">{{ __('ui.formImagesLabel') }}</label>
                <p class="small text-body-secondary mb-2">{{ __('ui.uploadHint') }}</p>

                <div class="image-uploader w-100">
                    <div class="image-drop-box position-relative rounded-3 p-3 @error('images') is-invalid @enderror">
                        <label class="image-drop-area position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center text-center">
                            <input type="file" wire:model="temporary_images" multiple accept="image/*"
                                   class="image-drop-input position-absolute top-0 start-0 w-100 h-100 opacity-0"
                                   aria-label="{{ __('ui.formImagesLabel') }}">
                            @if (!count($images))
                                <i class="fa-regular fa-images upload-icon"></i>
                                <span class="d-block mt-3">{{ __('ui.uploadDrag') }}</span>
                            @endif
                        </label>

                        @if (count($images))
                            <div class="d-flex flex-wrap gap-2 position-relative pe-none">
                                @foreach ($images as $key => $image)
                                    <div class="image-preview position-relative" wire:key="img-{{ $key }}">
                                        <img src="{{ $image->temporaryUrl() }}" alt=""
                                             class="w-100 h-100 object-fit-cover rounded-3">
                                        <button type="button"
                                                class="image-preview-remove btn btn-danger rounded-circle p-0 d-flex align-items-center justify-content-center position-absolute top-0 end-0 m-1 shadow-sm pe-auto"
                                                wire:click="removeImage({{ $key }})"
                                                aria-label="{{ __('ui.removeImage') }}">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div wire:loading wire:target="temporary_images" class="small mt-2">{{ __('ui.formUploading') }}</div>

                <x-ui.input-error field="temporary_images.*"/>
                <x-ui.input-error field="images"/>
            </div>

            <div class="col-12">
                <div class="border-top pt-4 d-flex justify-content-end">
                    <button type="submit" class="btn btn-lg btn-primary px-5" wire:loading.attr="disabled" wire:target="store,update">
                        <span class="spinner-border spinner-border-sm me-2" wire:loading wire:target="store,update" aria-hidden="true"></span>{{ __('ui.formPublish') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
