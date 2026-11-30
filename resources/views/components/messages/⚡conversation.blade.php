<?php

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {

    public const MESSAGES_PER_MINUTE = 20;

    #[Locked]
    public int $conversationId;

    public string $body = '';

    public bool $showOfferForm = false;

    public string $offerAmount = '';

    public string $offerNote = '';

    #[Locked]
    public ?int $counteringId = null;

    public string $counterAmount = '';

    public bool $confirmingCounter = false;

    public function mount(Conversation $conversation): void
    {
        Gate::authorize('view', $conversation);

        $this->conversationId = $conversation->id;
        $this->conversation->markAsReadFor(Auth::user());
    }

    public function hydrate(): void
    {
        Gate::authorize('view', $this->conversation);

        $this->conversation->markAsReadFor(Auth::user());
    }

    #[Computed]
    public function conversation(): Conversation
    {
        return Conversation::with(['article.images', 'buyer', 'seller'])->findOrFail($this->conversationId);
    }

    #[Computed]
    public function thread(): Collection
    {
        return $this->conversation->messages()->oldest('id')->get();
    }

    #[Computed]
    public function acceptedOffer(): ?Message
    {
        return $this->thread->firstWhere('offer_status', Message::OFFER_ACCEPTED);
    }

    #[Computed]
    public function canMakeOffer(): bool
    {
        return Auth::id() === $this->conversation->buyer_id
            && ! $this->thread->contains(fn (Message $message) => in_array($message->offer_status, [Message::OFFER_PENDING, Message::OFFER_ACCEPTED], true));
    }

    public function send(): void
    {
        Gate::authorize('reply', $this->conversation);

        $this->body = trim($this->body);
        $this->validate(['body' => ['required', 'string', 'max:1000']]);
        $this->throttle('body');

        $this->conversation->messages()->create([
            'sender_id' => Auth::id(),
            'body' => $this->body,
        ]);

        $this->reset('body');
        $this->refreshThread();
    }

    public function toggleOfferForm(): void
    {
        $this->showOfferForm = ! $this->showOfferForm && $this->canMakeOffer;
        $this->reset('offerAmount', 'offerNote');
        $this->resetValidation(['offerAmount', 'offerNote']);
    }

    public function sendOffer(): void
    {
        Gate::authorize('reply', $this->conversation);

        if (Auth::id() !== $this->conversation->buyer_id) {
            abort(403);
        }

        $this->offerNote = trim($this->offerNote);
        $this->validate([
            'offerAmount' => $this->amountRules(),
            'offerNote' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->throttle('offerAmount');

        DB::transaction(function () {
            $conversation = Conversation::lockForUpdate()->findOrFail($this->conversationId);
            $this->ensureOffersAreOpen($conversation, 'offerAmount');

            $conversation->messages()->create([
                'sender_id' => Auth::id(),
                'body' => $this->offerNote !== '' ? $this->offerNote : null,
                'offer_amount' => $this->offerAmount,
                'offer_status' => Message::OFFER_PENDING,
            ]);
        });

        $this->reset('offerAmount', 'offerNote', 'showOfferForm');
        $this->refreshThread();
    }

    public function acceptOffer(int $messageId): void
    {
        $this->respondToOffer($messageId, Message::OFFER_ACCEPTED);
    }

    public function declineOffer(int $messageId): void
    {
        $this->respondToOffer($messageId, Message::OFFER_DECLINED);
    }

    public function startCounter(int $messageId): void
    {
        Gate::authorize('reply', $this->conversation);

        $this->counteringId = $this->findOfferForRecipient($messageId)->id;
        $this->reset('counterAmount');
        $this->resetValidation('counterAmount');
    }

    public function cancelCounter(): void
    {
        $this->reset('counteringId', 'counterAmount', 'confirmingCounter');
        $this->resetValidation('counterAmount');
    }

    public function updatedCounterAmount(): void
    {
        $this->confirmingCounter = false;
    }

    /**
     * Una controproposta peggiore dell'offerta ricevuta (più bassa per chi vende, più alta per chi compra)
     * è quasi sempre un errore di battitura: chiediamo conferma prima di inviarla.
     */
    #[Computed]
    public function counterWorsensDeal(): bool
    {
        if ($this->counteringId === null || ! is_numeric($this->counterAmount)) {
            return false;
        }

        $received = (float) $this->thread->firstWhere('id', $this->counteringId)?->offer_amount;
        $amount = (float) $this->counterAmount;
        $iAmSeller = Auth::id() === $this->conversation->seller_id;

        return $iAmSeller ? $amount < $received : $amount > $received;
    }

    public function counterOffer(bool $confirmed = false): void
    {
        Gate::authorize('reply', $this->conversation);

        if ($this->counteringId === null) {
            return;
        }

        $this->validate(['counterAmount' => $this->amountRules()]);

        if ($this->counterWorsensDeal && ! $confirmed) {
            $this->confirmingCounter = true;

            return;
        }

        $this->throttle('counterAmount');

        DB::transaction(function () {
            $conversation = Conversation::lockForUpdate()->findOrFail($this->conversationId);
            $offer = $this->findOfferForRecipient($this->counteringId, $conversation);

            $offer->update(['offer_status' => Message::OFFER_COUNTERED]);

            $conversation->messages()->create([
                'sender_id' => Auth::id(),
                'offer_amount' => $this->counterAmount,
                'offer_status' => Message::OFFER_PENDING,
            ]);
        });

        $this->cancelCounter();
        $this->refreshThread();
    }

    private function respondToOffer(int $messageId, string $status): void
    {
        Gate::authorize('reply', $this->conversation);

        DB::transaction(function () use ($messageId, $status) {
            $conversation = Conversation::lockForUpdate()->findOrFail($this->conversationId);

            $this->findOfferForRecipient($messageId, $conversation)->update(['offer_status' => $status]);
        });

        $this->cancelCounter();
        $this->refreshThread();
    }

    private function findOfferForRecipient(int $messageId, ?Conversation $conversation = null): Message
    {
        $offer = ($conversation ?? $this->conversation)->messages()
            ->whereKey($messageId)
            ->where('offer_status', Message::OFFER_PENDING)
            ->first();

        if (! $offer) {
            throw ValidationException::withMessages(['offer' => __('ui.offerNotAvailable')]);
        }

        abort_if($offer->sender_id === Auth::id(), 403);

        return $offer;
    }

    private function ensureOffersAreOpen(Conversation $conversation, string $field): void
    {
        $status = $conversation->messages()
            ->whereIn('offer_status', [Message::OFFER_PENDING, Message::OFFER_ACCEPTED])
            ->value('offer_status');

        if ($status !== null) {
            throw ValidationException::withMessages([
                $field => __($status === Message::OFFER_ACCEPTED ? 'ui.offerAlreadyAccepted' : 'ui.offerAlreadyPending'),
            ]);
        }
    }

    private function amountRules(): array
    {
        return ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:'.$this->conversation->article->price];
    }

    private function throttle(string $field): void
    {
        $key = 'send-message:'.Auth::id();

        if (RateLimiter::tooManyAttempts($key, self::MESSAGES_PER_MINUTE)) {
            throw ValidationException::withMessages([
                $field => __('ui.tooManyMessages', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        RateLimiter::hit($key, 60);
    }

    private function refreshThread(): void
    {
        unset($this->thread, $this->acceptedOffer, $this->canMakeOffer);
        $this->dispatch('conversation-updated');
    }

    protected function messages(): array
    {
        return [
            'offerAmount.max' => __('ui.offerMaxPrice', ['amount' => number_format($this->conversation->article->price, 2, ',', '.')]),
            'counterAmount.max' => __('ui.offerMaxPrice', ['amount' => number_format($this->conversation->article->price, 2, ',', '.')]),
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'body' => __('ui.message'),
            'offerAmount' => __('ui.offerAmount'),
            'offerNote' => __('ui.offerNote'),
            'counterAmount' => __('ui.counterOfferAmount'),
        ];
    }
};

?>

@php
    $me = auth()->user();
    $article = $this->conversation->article;
    $other = $this->conversation->otherParticipant($me);
    $iAmBuyer = $me->id === $this->conversation->buyer_id;
    $money = fn ($amount) => number_format((float) $amount, 2, ',', '.');
    $initial = fn ($name) => mb_strtoupper(mb_substr($name, 0, 1));
    $status = [
        'pending' => ['ui.offerPending', 'fa-hourglass-half', 'text-body-secondary'],
        'accepted' => ['ui.offerAccepted', 'fa-circle-check', 'text-secondary-emphasis'],
        'declined' => ['ui.offerDeclined', 'fa-circle-xmark', 'text-danger-emphasis'],
        'countered' => ['ui.offerCountered', 'fa-arrow-right-arrow-left', 'text-body-secondary'],
    ];
    $thread = $this->thread;
    $lastMineId = $thread->where('sender_id', $me->id)->last()?->id;
    $quickOffers = collect([5, 10, 20])->map(fn ($p) => ['percent' => $p, 'amount' => floor($article->price * (100 - $p)) / 100]);
    $quickReplies = $iAmBuyer
        ? ['ui.quickReplyAvailable', 'ui.quickReplySeeInPerson', 'ui.quickReplyShipping']
        : ['ui.quickReplyStillAvailable', 'ui.quickReplyPickup', 'ui.quickReplyThanks'];
@endphp

<div class="d-flex flex-column h-100" wire:poll.5s.visible>

    <header class="d-flex align-items-center gap-3 p-3 border-bottom">
        <a href="{{ route('messages.index') }}" class="btn btn-sm btn-link text-body-secondary px-1 d-lg-none" aria-label="{{ __('ui.backToMessages') }}">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        </a>
        <span class="avatar avatar-sm rounded-circle bg-secondary-subtle text-secondary-emphasis fw-bold d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">{{ $initial($other->name) }}</span>
        <div class="min-w-0 flex-grow-1">
            <h2 class="fs-6 fw-semibold mb-0 text-truncate">{{ $other->name }}</h2>
            <p class="small text-body-secondary mb-0">{{ $iAmBuyer ? __('ui.roleSeller') : __('ui.roleBuyer') }}</p>
        </div>
        <a href="{{ route('article.show', $article) }}" class="d-flex align-items-center gap-2 text-body text-decoration-none chat-listing">
            <span class="message-thumb-sm rounded-2 overflow-hidden flex-shrink-0"><x-article.card-image :article="$article"/></span>
            <span class="d-none d-sm-block min-w-0">
                <span class="d-block small text-truncate">{{ $article->title }}</span>
                <span class="d-block small fw-bold">{{ $money($article->price) }} €</span>
            </span>
        </a>
    </header>

    @if($this->acceptedOffer)
        <div class="d-flex gap-2 align-items-start px-3 py-2 border-bottom deal-banner" role="status">
            <i class="fa-solid fa-handshake text-secondary mt-1" aria-hidden="true"></i>
            <div class="small">
                <p class="fw-semibold text-secondary-emphasis mb-0">{{ __('ui.dealReached', ['amount' => $money($this->acceptedOffer->offer_amount)]) }}</p>
                <p class="text-body-secondary mb-0">{{ $iAmBuyer ? __('ui.dealNextStepBuyer') : __('ui.dealNextStepSeller') }}</p>
            </div>
        </div>
    @endif

    <div class="chat-thread overflow-auto flex-grow-1 d-flex flex-column-reverse px-3 py-2"
         role="log" aria-live="polite" aria-label="{{ __('ui.conversationWith', ['name' => $other->name]) }}">
        <div class="d-flex flex-column">
            @forelse($thread as $message)
                @php
                    $mine = $message->sender_id === $me->id;
                    $prev = $thread[$loop->index - 1] ?? null;
                    $next = $thread[$loop->index + 1] ?? null;
                    $newDay = ! $prev || ! $prev->created_at->isSameDay($message->created_at);
                    $groupEnd = ! $next || $next->sender_id !== $message->sender_id || $next->created_at->diffInMinutes($message->created_at, true) > 5 || $next->isOffer() || $message->isOffer();
                @endphp

                @if($newDay)
                    <p class="chat-day small text-body-secondary text-center my-3">
                        {{ $message->created_at->isToday() ? __('ui.today') : ($message->created_at->isYesterday() ? __('ui.yesterday') : $message->created_at->translatedFormat('j F Y')) }}
                    </p>
                @endif

                <div wire:key="message-{{ $message->id }}" @class(['d-flex flex-column', 'align-items-end' => $mine, 'align-items-start' => ! $mine, 'mb-3' => $groupEnd, 'mb-1' => ! $groupEnd])>
                    @if($message->isOffer())
                        @php [$label, $icon, $color] = $status[$message->offer_status] ?? $status['pending']; @endphp
                        <div @class(['offer-card border rounded-3 p-3', 'is-pending' => $message->isPendingOffer(), 'is-accepted' => $message->offer_status === 'accepted'])>
                            <p class="small text-body-secondary mb-1">{{ $mine ? __('ui.yourOffer') : __('ui.offerFrom', ['name' => $other->name]) }}</p>
                            <p class="mb-1">
                                <span class="fs-4 fw-bold">{{ $money($message->offer_amount) }} €</span>
                                @if($message->offer_amount < $article->price)
                                    <span class="small text-body-secondary ms-1"><s>{{ $money($article->price) }} €</s> −{{ round((1 - $message->offer_amount / $article->price) * 100) }}%</span>
                                @endif
                            </p>
                            <p class="small fw-semibold mb-0 {{ $color }}"><i class="fa-solid {{ $icon }} me-1" aria-hidden="true"></i>{{ __($label) }}</p>
                            @if($message->body)
                                <p class="message-body small mt-2 mb-0">{{ $message->body }}</p>
                            @endif

                            @if($message->isPendingOffer() && ! $mine)
                                @if($counteringId === $message->id)
                                    <form wire:submit="counterOffer" class="mt-3">
                                        <label for="counter-amount" class="form-label small">{{ __('ui.counterOfferAmount') }}</label>
                                        <div class="input-group input-group-sm">
                                            <input type="number" id="counter-amount" min="0.01" max="{{ $article->price }}" step="0.01" inputmode="decimal"
                                                   class="form-control @error('counterAmount') is-invalid @enderror"
                                                   wire:model.live.debounce.300ms="counterAmount" required autofocus>
                                            <span class="input-group-text">€</span>
                                        </div>
                                        <x-ui.input-error field="counterAmount"/>
                                        @if($confirmingCounter)
                                            <div class="mt-2" role="alert">
                                                <p class="small text-warning-emphasis mb-2">
                                                    <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>{{ __($iAmBuyer ? 'ui.counterHigherConfirm' : 'ui.counterLowerConfirm', ['amount' => $money($counterAmount), 'received' => $money($message->offer_amount)]) }}
                                                </p>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <button type="button" class="btn btn-sm btn-secondary" wire:click="counterOffer(true)">{{ __('ui.sendAnyway') }}</button>
                                                    <button type="button" class="btn btn-sm btn-link text-body-secondary" wire:click="$set('confirmingCounter', false)">{{ __('ui.edit') }}</button>
                                                </div>
                                            </div>
                                        @else
                                            <div class="d-flex flex-wrap gap-2 mt-2">
                                                <button type="submit" class="btn btn-sm btn-secondary">{{ __('ui.sendCounterOffer') }}</button>
                                                <button type="button" class="btn btn-sm btn-link text-body-secondary" wire:click="cancelCounter">{{ __('ui.cancel') }}</button>
                                            </div>
                                        @endif
                                    </form>
                                @else
                                    <div class="d-flex flex-wrap gap-2 mt-3">
                                        <button type="button" class="btn btn-sm btn-secondary" wire:click="acceptOffer({{ $message->id }})" wire:loading.attr="disabled">
                                            <i class="fa-solid fa-check me-1" aria-hidden="true"></i>{{ __('ui.acceptOffer') }}
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="startCounter({{ $message->id }})">{{ __('ui.counterOffer') }}</button>
                                        <button type="button" class="btn btn-sm btn-link text-danger-emphasis" wire:click="declineOffer({{ $message->id }})" wire:loading.attr="disabled">{{ __('ui.declineOffer') }}</button>
                                    </div>
                                @endif
                            @elseif($message->isPendingOffer() && $mine)
                                <p class="small text-body-secondary mt-2 mb-0">{{ __('ui.waitingForReply', ['name' => $other->name]) }}</p>
                            @endif
                        </div>
                    @else
                        <div @class(['chat-bubble message-body px-3 py-2', 'is-mine' => $mine, 'is-theirs' => ! $mine, 'is-grouped' => ! $groupEnd])>{{ $message->body }}</div>
                    @endif

                    @if($groupEnd)
                        <p class="small text-body-secondary mt-1 mb-0">
                            <time datetime="{{ $message->created_at->toIso8601String() }}" title="{{ $message->created_at->isoFormat('LLL') }}">{{ $message->created_at->format('H:i') }}</time>
                            @if($mine && $message->id === $lastMineId && $message->read_at)
                                <span aria-hidden="true">·</span> {{ __('ui.seen') }}
                            @endif
                        </p>
                    @endif
                </div>
            @empty
                <div class="text-center my-auto py-5">
                    <p class="text-body-secondary mb-3">{{ __('ui.startConversation', ['name' => $other->name]) }}</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        @foreach($quickReplies as $reply)
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="$set('body', @js(__($reply)))">{{ __($reply) }}</button>
                        @endforeach
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <div class="border-top p-3">
        @error('offer')
            <p class="small text-danger-emphasis mb-2" role="alert">{{ $message }}</p>
        @enderror

        @if($showOfferForm && $this->canMakeOffer)
            <form id="offer-form" wire:submit="sendOffer">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="d-flex flex-wrap gap-2" role="group" aria-label="{{ __('ui.suggestedOffers') }}">
                        @foreach($quickOffers as $quick)
                            <button type="button" @class(['btn btn-sm', 'btn-secondary' => (float) $offerAmount === (float) $quick['amount'], 'btn-outline-secondary' => (float) $offerAmount !== (float) $quick['amount']])
                                    wire:click="$set('offerAmount', '{{ $quick['amount'] }}')">{{ $money($quick['amount']) }} €</button>
                        @endforeach
                    </div>
                    <button type="button" class="btn-close ms-auto flex-shrink-0" wire:click="toggleOfferForm" aria-label="{{ __('ui.cancel') }}"></button>
                </div>
                <div class="d-flex align-items-start gap-2">
                    <div class="flex-grow-1">
                        <div class="input-group">
                            <label for="offer-amount" class="visually-hidden">{{ __('ui.offerAmount') }}</label>
                            <input type="number" id="offer-amount" min="0.01" max="{{ $article->price }}" step="0.01" inputmode="decimal"
                                   class="form-control @error('offerAmount') is-invalid @enderror"
                                   placeholder="{{ __('ui.offerAmount') }}"
                                   wire:model.live.debounce.300ms="offerAmount" required autofocus>
                            <span class="input-group-text">€</span>
                        </div>
                        <x-ui.input-error field="offerAmount"/>
                    </div>
                    <button type="submit" class="btn btn-secondary flex-shrink-0 text-nowrap" wire:loading.attr="disabled" wire:target="sendOffer">
                        <i class="fa-solid fa-tag" aria-hidden="true"></i><span class="d-none d-sm-inline ms-2">{{ __('ui.sendOffer') }}</span><span class="d-sm-none visually-hidden">{{ __('ui.sendOffer') }}</span>
                    </button>
                </div>
            </form>
        @else

        <form wire:submit="send" x-data class="d-flex align-items-end gap-2">
            @if($this->canMakeOffer)
                <button type="button" class="btn btn-outline-secondary flex-shrink-0" wire:click="toggleOfferForm" aria-controls="offer-form" aria-expanded="false">
                    <i class="fa-solid fa-tag me-1" aria-hidden="true"></i><span class="d-none d-sm-inline">{{ __('ui.makeOffer') }}</span><span class="d-sm-none visually-hidden">{{ __('ui.makeOffer') }}</span>
                </button>
            @endif
            <div class="flex-grow-1">
                <label for="message-body" class="visually-hidden">{{ __('ui.message') }}</label>
                <textarea id="message-body" rows="1" maxlength="1000"
                          class="form-control chat-input @error('body') is-invalid @enderror"
                          placeholder="{{ __('ui.messagePlaceholder') }}"
                          wire:model="body"
                          x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 160) + 'px'"
                          x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.body.trim() && $wire.send().then(() => $el.style.height = 'auto') }"></textarea>
                <x-ui.input-error field="body"/>
            </div>
            <button type="submit" class="btn btn-primary flex-shrink-0" x-bind:disabled="! $wire.body.trim()" wire:loading.attr="disabled" wire:target="send" aria-label="{{ __('ui.send') }}">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i><span class="d-none d-md-inline ms-2">{{ __('ui.send') }}</span>
            </button>
        </form>
        @endif
    </div>
</div>
