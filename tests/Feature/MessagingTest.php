<?php

use App\Models\Article;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seller = User::factory()->create();
    $this->buyer = User::factory()->create();
    $this->article = Article::factory()->accepted()->for($this->seller)->create(['price' => 100]);
});

function conversationFor(Article $article, User $buyer): Conversation
{
    return Conversation::create([
        'article_id' => $article->id,
        'buyer_id' => $buyer->id,
        'seller_id' => $article->user_id,
    ]);
}

function pendingOffer(Conversation $conversation, User $sender, float $amount = 80): Message
{
    return $conversation->messages()->create([
        'sender_id' => $sender->id,
        'offer_amount' => $amount,
        'offer_status' => Message::OFFER_PENDING,
    ]);
}

it('starts a conversation and redirects to it', function () {
    $response = $this->actingAs($this->buyer)->post(route('messages.start', $this->article));

    $conversation = Conversation::sole();
    $response->assertRedirect(route('messages.show', $conversation));
    expect($conversation->buyer_id)->toBe($this->buyer->id)
        ->and($conversation->seller_id)->toBe($this->seller->id);
});

it('reuses the existing conversation when started twice', function () {
    $this->actingAs($this->buyer)->post(route('messages.start', $this->article));
    $this->actingAs($this->buyer)->post(route('messages.start', $this->article))
        ->assertRedirect(route('messages.show', Conversation::sole()));

    expect(Conversation::count())->toBe(1);
});

it('shows only the contact button on the listing, the offer lives in the chat', function () {
    $this->actingAs($this->buyer)->get(route('article.show', $this->article))
        ->assertOk()
        ->assertSee(route('messages.start', $this->article))
        ->assertDontSee('offer=1', false);
});

it('does not let the seller contact themself', function () {
    $this->actingAs($this->seller)->post(route('messages.start', $this->article))->assertForbidden();

    expect(Conversation::count())->toBe(0);
});

it('does not start conversations on listings that are not accepted', function () {
    $pending = Article::factory()->for($this->seller)->create();
    $rejected = Article::factory()->rejected()->for($this->seller)->create();

    $this->actingAs($this->buyer)->post(route('messages.start', $pending))->assertNotFound();
    $this->actingAs($this->buyer)->post(route('messages.start', $rejected))->assertNotFound();

    expect(Conversation::count())->toBe(0);
});

it('requires a verified email', function () {
    $unverified = User::factory()->unverified()->create();

    $this->actingAs($unverified)->post(route('messages.start', $this->article))
        ->assertRedirect(route('verification.notice'));
});

it('redirects guests to the login page', function () {
    $conversation = conversationFor($this->article, $this->buyer);

    $this->get(route('messages.index'))->assertRedirect(route('login'));
    $this->get(route('messages.show', $conversation))->assertRedirect(route('login'));
    $this->post(route('messages.start', $this->article))->assertRedirect(route('login'));
});

it('hides conversations from non participants', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->get(route('messages.show', $conversation))->assertNotFound();
    $this->actingAs($stranger)->get(route('messages.index'))->assertDontSee($this->article->title);
});

it('lists the conversations of both participants', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    pendingOffer($conversation, $this->buyer);

    $this->actingAs($this->seller)->get(route('messages.index'))
        ->assertOk()
        ->assertSee($this->article->title)
        ->assertSee($this->buyer->name)
        ->assertSee(__('ui.offerPreview', ['amount' => '80,00']));

    $this->actingAs($this->buyer)->get(route('messages.index'))
        ->assertSee($this->seller->name);
});

it('sends a message', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $this->actingAs($this->buyer);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->set('body', '  È ancora disponibile?  ')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertSee('È ancora disponibile?');

    $message = Message::sole();
    expect($message->body)->toBe('È ancora disponibile?')
        ->and($message->sender_id)->toBe($this->buyer->id)
        ->and($message->isOffer())->toBeFalse();
});

it('validates the message body', function (string $body, string $rule) {
    $conversation = conversationFor($this->article, $this->buyer);
    $this->actingAs($this->buyer);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->set('body', $body)
        ->call('send')
        ->assertHasErrors(['body' => $rule]);

    expect(Message::count())->toBe(0);
})->with([
    'empty' => ['   ', 'required'],
    'too long' => [str_repeat('a', 1001), 'max'],
]);

it('forbids non participants from using the component', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $this->actingAs(User::factory()->create());

    Livewire::test('messages.conversation', ['conversation' => $conversation])->assertNotFound();
});

it('does not let the client swap the conversation id', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $this->actingAs($this->buyer);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->set('conversationId', 999);
})->throws(CannotUpdateLockedPropertyException::class);

it('counts unread messages and marks them read when the recipient opens the conversation', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $conversation->messages()->create(['sender_id' => $this->buyer->id, 'body' => 'Ciao']);
    $conversation->messages()->create(['sender_id' => $this->buyer->id, 'body' => 'Ci sei?']);

    expect($this->seller->unreadMessagesCount())->toBe(2)
        ->and($this->buyer->unreadMessagesCount())->toBe(0)
        ->and($conversation->unreadCountFor($this->seller))->toBe(2);

    $this->actingAs($this->buyer)->get(route('messages.show', $conversation))->assertOk();
    expect($this->seller->unreadMessagesCount())->toBe(2);

    $this->actingAs($this->seller)->get(route('messages.show', $conversation))->assertOk();
    expect($this->seller->unreadMessagesCount())->toBe(0)
        ->and(Message::whereNull('read_at')->count())->toBe(0);
});

it('shows the unread count in the navbar', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $conversation->messages()->create(['sender_id' => $this->buyer->id, 'body' => 'Ciao']);
    $conversation->messages()->create(['sender_id' => $this->buyer->id, 'body' => 'Ci sei?']);
    $conversation->messages()->create(['sender_id' => $this->buyer->id, 'body' => 'Rispondi']);

    $this->actingAs($this->seller)->get(route('homepage'))
        ->assertOk()
        ->assertSee(route('messages.index'))
        ->assertSee('<span class="small badge bg-danger ms-1">3', false);

    $this->actingAs($this->buyer)->get(route('homepage'))
        ->assertDontSee('<span class="small badge bg-danger ms-1">', false);
});

it('validates the offer amount', function (string $amount, string $rule) {
    $conversation = conversationFor($this->article, $this->buyer);
    $this->actingAs($this->buyer);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->set('offerAmount', $amount)
        ->call('sendOffer')
        ->assertHasErrors(['offerAmount' => $rule]);

    expect(Message::count())->toBe(0);
})->with([
    'zero' => ['0', 'gt'],
    'negative' => ['-5', 'gt'],
    'above the price' => ['100.01', 'max'],
    'three decimals' => ['50.555', 'decimal'],
    'not a number' => ['abc', 'numeric'],
]);

it('sends an offer with an optional note', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $this->actingAs($this->buyer);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->call('toggleOfferForm')
        ->assertSet('showOfferForm', true)
        ->set('offerAmount', '100')
        ->set('offerNote', 'Ritiro io')
        ->call('sendOffer')
        ->assertHasNoErrors()
        ->assertSet('showOfferForm', false)
        ->assertSee('100,00 €');

    $offer = Message::sole();
    expect($offer->offer_amount)->toBe('100.00')
        ->and($offer->offer_status)->toBe(Message::OFFER_PENDING)
        ->and($offer->body)->toBe('Ritiro io');
});

it('allows only one pending offer at a time', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    pendingOffer($conversation, $this->buyer, 70);
    $this->actingAs($this->buyer);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->assertSet('showOfferForm', false)
        ->set('offerAmount', '75')
        ->call('sendOffer')
        ->assertHasErrors(['offerAmount']);

    expect(Message::count())->toBe(1);
});

it('lets only the buyer open an offer', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $this->actingAs($this->seller);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->set('offerAmount', '75')
        ->call('sendOffer')
        ->assertForbidden();

    expect(Message::count())->toBe(0);
});

it('does not let the sender act on their own offer', function (string $action) {
    $conversation = conversationFor($this->article, $this->buyer);
    $offer = pendingOffer($conversation, $this->buyer);
    $this->actingAs($this->buyer);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->call($action, $offer->id)
        ->assertForbidden();

    expect($offer->fresh()->offer_status)->toBe(Message::OFFER_PENDING);
})->with(['acceptOffer', 'declineOffer', 'startCounter']);

it('lets the recipient accept an offer', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $offer = pendingOffer($conversation, $this->buyer);
    $this->actingAs($this->seller);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->call('acceptOffer', $offer->id)
        ->assertHasNoErrors()
        ->assertSee('80,00 €');

    expect($offer->fresh()->offer_status)->toBe(Message::OFFER_ACCEPTED)
        ->and($conversation->acceptedOffer()->id)->toBe($offer->id);
});

it('lets the recipient decline an offer and the buyer offer again', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $offer = pendingOffer($conversation, $this->buyer);

    $this->actingAs($this->seller);
    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->call('declineOffer', $offer->id)
        ->assertHasNoErrors();

    expect($offer->fresh()->offer_status)->toBe(Message::OFFER_DECLINED);

    $this->actingAs($this->buyer);
    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->set('offerAmount', '90')
        ->call('sendOffer')
        ->assertHasNoErrors();

    expect($conversation->pendingOffer()->offer_amount)->toBe('90.00');
});

it('runs a counteroffer round', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $offer = pendingOffer($conversation, $this->buyer, 60);

    $this->actingAs($this->seller);
    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->call('startCounter', $offer->id)
        ->assertSet('counteringId', $offer->id)
        ->set('counterAmount', '100.50')
        ->call('counterOffer')
        ->assertHasErrors(['counterAmount' => 'max'])
        ->set('counterAmount', '85')
        ->call('counterOffer')
        ->assertHasNoErrors()
        ->assertSet('counteringId', null);

    $counter = $conversation->pendingOffer();
    expect($offer->fresh()->offer_status)->toBe(Message::OFFER_COUNTERED)
        ->and($counter->sender_id)->toBe($this->seller->id)
        ->and($counter->offer_amount)->toBe('85.00');

    $this->actingAs($this->seller);
    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->call('acceptOffer', $counter->id)
        ->assertForbidden();

    $this->actingAs($this->buyer);
    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->call('acceptOffer', $counter->id)
        ->assertHasNoErrors();

    expect($counter->fresh()->offer_status)->toBe(Message::OFFER_ACCEPTED);
});

it('cannot act on an offer that is no longer pending or belongs to another conversation', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $declined = $conversation->messages()->create([
        'sender_id' => $this->buyer->id,
        'offer_amount' => 50,
        'offer_status' => Message::OFFER_DECLINED,
    ]);
    $otherConversation = conversationFor(Article::factory()->accepted()->for($this->seller)->create(), User::factory()->create());
    $foreign = pendingOffer($otherConversation, $otherConversation->buyer);
    $this->actingAs($this->seller);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->call('acceptOffer', $declined->id)
        ->assertHasErrors(['offer'])
        ->call('acceptOffer', $foreign->id)
        ->assertHasErrors(['offer']);

    expect($declined->fresh()->offer_status)->toBe(Message::OFFER_DECLINED)
        ->and($foreign->fresh()->offer_status)->toBe(Message::OFFER_PENDING);
});

it('blocks new offers after one is accepted but keeps the chat open', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    pendingOffer($conversation, $this->buyer)->update(['offer_status' => Message::OFFER_ACCEPTED]);
    $this->actingAs($this->buyer);

    Livewire::test('messages.conversation', ['conversation' => $conversation])
        ->call('toggleOfferForm')
        ->assertSet('showOfferForm', false)
        ->assertSee('80,00 €')
        ->set('offerAmount', '70')
        ->call('sendOffer')
        ->assertHasErrors(['offerAmount'])
        ->set('body', 'Quando ci vediamo?')
        ->call('send')
        ->assertHasNoErrors();

    expect(Message::whereNotNull('offer_amount')->count())->toBe(1)
        ->and(Message::whereNotNull('body')->count())->toBe(1);
});

it('rate limits sending', function () {
    $conversation = conversationFor($this->article, $this->buyer);
    $this->actingAs($this->buyer);
    RateLimiter::clear('send-message:'.$this->buyer->id);

    $component = Livewire::test('messages.conversation', ['conversation' => $conversation]);

    foreach (range(1, 20) as $i) {
        $component->set('body', "Messaggio {$i}")->call('send')->assertHasNoErrors();
    }

    $component->set('body', 'Uno di troppo')->call('send')->assertHasErrors(['body']);

    expect(Message::count())->toBe(20);
});

test('the seller does not see a conversation until the buyer writes', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $article = Article::factory()->accepted()->for($seller)->create();

    $this->actingAs($buyer)->post(route('messages.start', $article));
    $conversation = Conversation::firstOrFail();

    $this->actingAs($seller)->get(route('messages.index'))->assertDontSee(route('messages.show', $conversation), false);
    $this->actingAs($buyer)->get(route('messages.index'))->assertSee(route('messages.show', $conversation), false);

    $conversation->messages()->create(['sender_id' => $buyer->id, 'body' => 'Ciao!']);

    $this->actingAs($seller)->get(route('messages.index'))->assertSee(route('messages.show', $conversation), false);
});

test('opening a conversation clears its unread count everywhere on the page', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $conversation = Conversation::factory()->create([
        'article_id' => Article::factory()->accepted()->for($seller)->create()->id,
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
    ]);
    $conversation->messages()->create(['sender_id' => $seller->id, 'body' => 'Ciao!']);

    $this->actingAs($buyer)->get(route('messages.show', $conversation))
        ->assertOk()
        ->assertDontSee(trans_choice('ui.unreadMessages', 1));

    expect($buyer->unreadMessagesCount())->toBe(0);
});

function negotiation(): array
{
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $conversation = Conversation::factory()->create([
        'article_id' => Article::factory()->accepted()->for($seller)->create(['price' => 100])->id,
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
    ]);

    return [$seller, $buyer, $conversation];
}

test('a seller countering below the received offer must confirm', function () {
    [$seller, $buyer, $conversation] = negotiation();
    $offer = $conversation->messages()->create(['sender_id' => $buyer->id, 'offer_amount' => 80, 'offer_status' => Message::OFFER_PENDING]);

    $component = Livewire::actingAs($seller)->test('messages.conversation', ['conversation' => $conversation])
        ->call('startCounter', $offer->id)
        ->set('counterAmount', '70')
        ->call('counterOffer')
        ->assertSet('confirmingCounter', true)
        ->assertSee(__('ui.sendAnyway'));

    expect($offer->fresh()->offer_status)->toBe(Message::OFFER_PENDING);

    $component->call('counterOffer', true);

    expect($offer->fresh()->offer_status)->toBe(Message::OFFER_COUNTERED)
        ->and((float) $conversation->messages()->latest('id')->first()->offer_amount)->toBe(70.0);
});

test('a seller countering above the received offer is not asked to confirm', function () {
    [$seller, $buyer, $conversation] = negotiation();
    $offer = $conversation->messages()->create(['sender_id' => $buyer->id, 'offer_amount' => 80, 'offer_status' => Message::OFFER_PENDING]);

    Livewire::actingAs($seller)->test('messages.conversation', ['conversation' => $conversation])
        ->call('startCounter', $offer->id)
        ->set('counterAmount', '90')
        ->call('counterOffer')
        ->assertSet('confirmingCounter', false);

    expect($offer->fresh()->offer_status)->toBe(Message::OFFER_COUNTERED);
});

test('a buyer countering above the seller offer must confirm, and changing the amount resets it', function () {
    [$seller, $buyer, $conversation] = negotiation();
    $counter = $conversation->messages()->create(['sender_id' => $seller->id, 'offer_amount' => 90, 'offer_status' => Message::OFFER_PENDING]);

    Livewire::actingAs($buyer)->test('messages.conversation', ['conversation' => $conversation])
        ->call('startCounter', $counter->id)
        ->set('counterAmount', '95')
        ->call('counterOffer')
        ->assertSet('confirmingCounter', true)
        ->set('counterAmount', '85')
        ->assertSet('confirmingCounter', false)
        ->call('counterOffer')
        ->assertSet('confirmingCounter', false);

    expect($counter->fresh()->offer_status)->toBe(Message::OFFER_COUNTERED);
});

test('sending a message refreshes the inbox sidebar', function () {
    [$seller, $buyer, $conversation] = negotiation();

    Livewire::actingAs($buyer)->test('messages.conversation', ['conversation' => $conversation])
        ->set('body', 'Ultimo messaggio')
        ->call('send')
        ->assertDispatched('conversation-updated');

    Livewire::actingAs($buyer)->test('messages.inbox', ['activeId' => $conversation->id])
        ->assertSee('Ultimo messaggio')
        ->assertSee('aria-current="page"', false);
});

test('the messages index uses the same two pane layout with an empty chat pane', function () {
    [$seller, $buyer, $conversation] = negotiation();
    $conversation->messages()->create(['sender_id' => $buyer->id, 'body' => 'Ciao!']);

    $this->actingAs($seller)->get(route('messages.index'))
        ->assertOk()
        ->assertSee('chat-shell', false)
        ->assertSee(__('ui.selectConversation'))
        ->assertSee(route('messages.show', $conversation), false);
});
