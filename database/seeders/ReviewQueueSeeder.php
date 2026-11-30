<?php

namespace Database\Seeders;

use App\Enums\Likelihood;
use App\Models\Article;
use App\Models\Category;
use App\Models\ReviewLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReviewQueueSeeder extends Seeder
{
    protected array $articles = [
        [
            'title' => 'Mountain bike 27.5"',
            'category' => 'Sport',
            'city' => 'Bologna',
            'price' => 320.00,
            'shipping' => false,
            'description' => 'Mountain bike 27.5" con cambio Shimano a 21 velocità e freni a disco. Usata per un paio di stagioni, appena revisionata.',
            'file' => 'mountain-bike-27-5.webp',
            'labels' => ['Bicycle', 'Wheel', 'Tire', 'Bicycle frame', 'Mountain bike', 'Sports equipment'],
        ],
        [
            'title' => 'Smart TV 50" 4K',
            'category' => 'Elettronica',
            'city' => 'Torino',
            'price' => 279.90,
            'shipping' => true,
            'description' => 'Smart TV 50 pollici 4K HDR, telecomando originale e base incluse. Nessun pixel bruciato.',
            'file' => 'smart-tv-50-4k.webp',
            'labels' => ['Television', 'Display device', 'Electronics', 'Flat panel display', 'Screen'],
        ],
        [
            'title' => 'Giacca in pelle vintage',
            'category' => 'Abbigliamento',
            'city' => 'Firenze',
            'price' => 95.00,
            'shipping' => true,
            'description' => 'Giacca in vera pelle anni \'90, taglia M. Qualche segno del tempo sulle maniche, fodera integra.',
            'file' => 'giacca-in-pelle-vintage.webp',
            'labels' => ['Jacket', 'Leather', 'Outerwear', 'Sleeve', 'Fashion'],
            'racy' => Likelihood::Possible,
        ],
    ];

    public function run(): void
    {
        $seller = User::firstOrCreate(
            ['email' => 'lucia@presto.it'],
            ['name' => 'Lucia Bianchi', 'password' => bcrypt('password')],
        );
        $seller->email_verified_at ??= now();
        $seller->save();

        foreach (Article::where('user_id', $seller->id)->pluck('id') as $id) {
            Storage::disk('public')->deleteDirectory("articles/{$id}");
        }
        Article::where('user_id', $seller->id)->delete();

        $categories = Category::pluck('id', 'name');

        foreach ($this->articles as $data) {
            $article = Article::create([
                'title' => $data['title'],
                'city' => $data['city'],
                'description' => $data['description'],
                'price' => $data['price'],
                'category_id' => $categories[$data['category']],
                'user_id' => $seller->id,
                'delivery_shipping' => $data['shipping'],
            ]);

            $this->attachImage($article, $data);

            $at = now()->subHours(mt_rand(1, 20))->subMinutes(mt_rand(0, 59));
            $article->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
            ReviewLog::record($article, ReviewLog::SUBMITTED, $seller, at: $at);
        }

        $this->seedRevision();

        $this->command?->info('Coda di revisione: '.count($this->articles).' annunci e 1 modifica in attesa.');
    }

    protected function attachImage(Article $article, array $data): void
    {
        $file = $data['file'];
        $path = "articles/{$article->id}/1-{$file}";

        Storage::disk('public')->put($path, file_get_contents(resource_path("images/demo-articles/{$file}")));
        Storage::disk('public')->put("articles/{$article->id}/crop_400x300_1-{$file}", file_get_contents(resource_path("images/demo-articles/crop_400x300/{$file}")));
        Storage::disk('public')->put("articles/{$article->id}/crop_1200x900_1-{$file}", file_get_contents(resource_path("images/demo-articles/crop_1200x900/{$file}")));

        $article->images()->create(['path' => $path])->forceFill([
            'labels' => $data['labels'],
            'adult' => Likelihood::VeryUnlikely,
            'spoof' => Likelihood::VeryUnlikely,
            'medical' => Likelihood::VeryUnlikely,
            'violence' => Likelihood::VeryUnlikely,
            'racy' => $data['racy'] ?? Likelihood::VeryUnlikely,
        ])->save();
    }

    protected function seedRevision(): void
    {
        $article = Article::where('is_accepted', true)
            ->whereHas('user', fn ($user) => $user->where('email', 'demo@presto.it'))
            ->doesntHave('revision')
            ->orderBy('id')
            ->first();

        if (! $article) {
            return;
        }

        ReviewLog::record($article, ReviewLog::REVISION_SUBMITTED, $article->user, at: now()->subHours(2));

        $article->revision()->create([
            'title' => $article->title.' - prezzo ribassato',
            'city' => $article->city,
            'description' => $article->description.' Prezzo trattabile per ritiro rapido.',
            'price' => round($article->price * 0.85, 2),
            'category_id' => $article->category_id,
            'delivery_shipping' => $article->delivery_shipping,
            'images_to_delete' => [],
            'token' => Str::random(40),
        ]);
    }
}
