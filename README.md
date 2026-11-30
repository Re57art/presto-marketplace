# Presto.it

A second-hand marketplace built with **Laravel 13, Livewire 4 and Bootstrap 5**. Every listing is checked by a reviewer
before it goes live, buyers and sellers talk and negotiate in a built-in chat, and the whole app is available in
Italian, English and Spanish.

It started as the final team project of the Hackademy full-stack bootcamp and was later reworked end to end:
dependencies, security, tests, UI and new features.

![Homepage](docs/screenshots/01-home.png)

## What you can do

### Find something

Search is typo tolerant ("smartfone" still finds the smartphone), can be narrowed by category and city, and every
listing page shows the photos with a watermark, the price, delivery options and the seller.

| Search with a typo                             | Listing                                     |
|------------------------------------------------|---------------------------------------------|
| ![Search](docs/screenshots/02-search-typo.png) | ![Listing](docs/screenshots/03-listing.png) |

### Talk and negotiate

Buyers contact the seller from the listing. Inside the chat the buyer can make an offer, the seller can accept, decline
or counter, and the buyer can do the same with the counter offer. When an offer is accepted, both sides see the agreed
price. New messages show up live, with an unread counter in the menu.

| Making an offer                                   | Seller inbox                            |
|---------------------------------------------------|-----------------------------------------|
| ![Offer](docs/screenshots/05-chat-make-offer.png) | ![Inbox](docs/screenshots/06-inbox.png) |

| Counter offer worse than the offer received                      | Deal agreed                           |
|------------------------------------------------------------------|---------------------------------------|
| ![Counter confirmation](docs/screenshots/07-counter-confirm.png) | ![Deal](docs/screenshots/08-deal.png) |

### Sell

Sellers publish with up to six photos. New listings wait for a reviewer; edits to a listing that is already online are
reviewed separately while the current version stays visible.

| New listing                                               | My listings                                         |
|-----------------------------------------------------------|-----------------------------------------------------|
| ![Create listing](docs/screenshots/09-create-listing.png) | ![My listings](docs/screenshots/10-my-listings.png) |

### Review

Reviewers see one item at a time, with the photo analysis (labels and safe-search from Google Cloud Vision, when
configured) next to the details. After a decision they can undo it, and admins see the full review history of every
listing.

| Review queue                                      | Undo the last decision                        |
|---------------------------------------------------|-----------------------------------------------|
| ![Review](docs/screenshots/12-revisor-review.png) | ![Undo](docs/screenshots/13-revisor-undo.png) |

![Review history](docs/screenshots/14-admin-history.png)

### Become a reviewer

Users apply with a short motivation and their CV. Admins receive an email with a one-time link to a confirmation page.

| Application                                      | Email to the admin                              | Confirmation                                              |
|--------------------------------------------------|-------------------------------------------------|-----------------------------------------------------------|
| ![Apply](docs/screenshots/15-become-revisor.png) | ![Email](docs/screenshots/16-revisor-email.png) | ![Confirm](docs/screenshots/17-admin-confirm-revisor.png) |

### On a phone

| Home                                                | Chat                                                |
|-----------------------------------------------------|-----------------------------------------------------|
| ![Mobile home](docs/screenshots/18-mobile-home.png) | ![Mobile chat](docs/screenshots/19-mobile-chat.png) |

## Rules the app enforces

- **Reviewers cannot approve their own listings.** Their own items never appear in their queue, and a forged request is
  refused on the server: another reviewer has to decide.

  ![Own listing refused](docs/screenshots/11-revisor-own-listing-refused.png)

- **Nothing goes live without a review**, and editing a live listing creates a pending revision instead of changing what
  buyers see.
- **A revision can only be approved as it was reviewed**: if the seller changes it while a reviewer has it open, the
  decision is rejected.
- **Undo is limited to the last decision**, and only while the listing has not changed since.
- **Offers follow a clear flow**: only the buyer opens one, only the recipient can answer, one offer at a time, and a
  counter offer that is worse for whoever sends it (a seller going lower, a buyer going higher) asks for confirmation
  first.
- **Demo accounts are locked**: their password, email and two-factor settings cannot be changed, so one visitor cannot
  lock out the others.

## Security

- **Authorization in one place.** Policies decide who can see, edit or delete a listing; reserved pages answer 404
  instead of revealing that they exist; Livewire actions re-check permissions on every request and lock the properties
  the browser must not change.
- **No state change over GET.** Promoting a reviewer goes through a confirmation page and a CSRF-protected POST. The
  link in the email is signed, expires after 7 days, uses a random token (only its SHA-256 hash is stored) and works
  once, only for users who actually applied.
- **Rate limits** on login, chat messages and offers, reviewer applications and the image-analysis jobs.
- **Uploads** are validated on every save, temporary files of other users are never touched, and faces are pixelated
  before the public versions of a photo are generated.
- **Accounts**: email verification, optional two-factor authentication, queued notification emails.
- **Tests stay isolated** from real files and from the real search index.

## Tech stack

- **Backend:** Laravel 13 (PHP 8.4+), Fortify, Livewire 4, Scout with TNTSearch, Google Cloud Vision, spatie/image
- **Frontend:** Blade components, Bootstrap 5.3 with SCSS, Font Awesome, Vite
- **Tests:** Pest 5 (around 150 feature and unit tests), Pint for code style

## Running it locally

Requirements: PHP 8.4+, Composer, Node.js, MySQL.

```bash
git clone https://github.com/Re57art/presto-marketplace.git presto && cd presto
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
```

In `.env`, set the database credentials. Then generate the demo account passwords (this also turns on the demo panel on
the login page) and fill the database:

```bash
php artisan demo:passwords
php artisan migrate --seed
php artisan storage:link
php artisan scout:import "App\Models\Article"
composer dev
```

`composer dev` starts the web server, the queue worker, the log viewer and Vite together. The demo data includes
reviewed listings, a few waiting for review and a pending edit.

With demo mode on, the login page lists the demo accounts (seller, two reviewers, admin) and fills in the credentials
with one click. Run `php artisan demo:passwords --fresh` any time to replace all four passwords.

![Demo accounts on the login page](docs/screenshots/04-login-demo.png)

Google Cloud Vision is optional: put a service-account file path in `GOOGLE_VISION_CREDENTIALS` to enable photo analysis
and face blurring. Without it, reviewers see that the automatic analysis is unavailable.

## Tests

```bash
php artisan test
```

## Credits

Originally built by Amoroso, Fioroni and Berardi as the final team project of the Hackademy bootcamp, then reworked by
Matteo Amoroso. The original Blade components guide (in Italian) is in [docs/components.md](docs/components.md).
