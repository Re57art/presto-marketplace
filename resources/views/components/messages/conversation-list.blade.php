@props(['conversations', 'user', 'active' => null])

<ul class="list-unstyled mb-0">
    @foreach($conversations as $conversation)
        @php
            $other = $conversation->otherParticipant($user);
            $last = $conversation->latestMessage;
            $unread = $conversation->unread_count;
            $isActive = $active && $active === $conversation->id;
        @endphp
        <li @class(['position-relative conversation-item', 'border-top' => ! $loop->first, 'is-active' => $isActive])>
            <div class="d-flex align-items-center gap-3 p-3">
                <div class="message-thumb rounded-3 overflow-hidden flex-shrink-0">
                    <x-article.card-image :article="$conversation->article"/>
                </div>
                <div class="min-w-0 flex-grow-1">
                    <div class="d-flex justify-content-between align-items-baseline gap-2">
                        <p @class(['mb-0 text-truncate', 'fw-bold' => $unread, 'fw-semibold' => ! $unread])>
                            <a href="{{ route('messages.show', $conversation) }}" class="stretched-link text-body text-decoration-none"
                               @if($isActive) aria-current="page" @endif>{{ $other->name }}</a>
                        </p>
                        @if($last)
                            <time class="small text-body-secondary text-nowrap" datetime="{{ $last->created_at->toIso8601String() }}">{{ $last->created_at->isToday() ? $last->created_at->format('H:i') : $last->created_at->translatedFormat('j M') }}</time>
                        @endif
                    </div>
                    <p class="small text-body-secondary mb-0 text-truncate">{{ $conversation->article->title }}</p>
                    <div class="d-flex justify-content-between align-items-baseline gap-2">
                        <p @class(['small mb-0 text-truncate', 'fw-semibold text-body' => $unread, 'text-body-secondary' => ! $unread])>
                            @if(! $last)
                                {{ __('ui.noMessagesYet') }}
                            @elseif($last->isOffer())
                                {{ $last->sender_id === $user->id ? __('ui.you').': ' : '' }}{{ __('ui.offerPreview', ['amount' => number_format((float) $last->offer_amount, 2, ',', '.')]) }}
                            @else
                                {{ $last->sender_id === $user->id ? __('ui.you').': ' : '' }}{{ $last->body }}
                            @endif
                        </p>
                        @if($unread)
                            <span class="badge bg-danger flex-shrink-0">{{ $unread }}<span class="visually-hidden"> {{ trans_choice('ui.unreadMessages', $unread) }}</span></span>
                        @endif
                    </div>
                </div>
            </div>
        </li>
    @endforeach
</ul>
