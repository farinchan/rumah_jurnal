<?php

use App\Models\News;
use App\Models\NewsCategory;
use App\Models\SettingWebsite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    SettingWebsite::create([
        'name' => 'Rumah Jurnal Test',
    ]);
});

it('shows disabled notice and disables button on contact page and homepage when contact_message is disabled', function () {
    config(['features.contact_message' => false]);

    $this->get(route('contact.index'))
        ->assertOk()
        ->assertSee('Fitur kirim pesan saat ini sedang dinonaktifkan sementara.')
        ->assertSee('disabled', false)
        ->assertSee('id="contact-form"', false);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Fitur kirim pesan saat ini sedang dinonaktifkan sementara.')
        ->assertSee('disabled', false)
        ->assertSee('id="contact-form"', false);
});

it('blocks contact message submission when contact_message is disabled', function () {
    config(['features.contact_message' => false]);

    $this->post(route('contact.send'), [
        'name' => 'Spammer',
        'email' => 'spam@example.com',
        'phone' => '081234567890',
        'subject' => 'Spam',
        'message' => 'Spam message',
    ])->assertRedirect();

    $this->assertDatabaseCount('messages', 0);

    $this->postJson(route('contact.send'), [
        'name' => 'Spammer',
        'email' => 'spam@example.com',
        'phone' => '081234567890',
        'subject' => 'Spam',
        'message' => 'Spam message',
    ])->assertForbidden();
});

it('shows disabled notice, disables button, and blocks posting on news comment when news_comment is disabled', function () {
    config(['features.news_comment' => false]);

    $user = User::create([
        'name' => 'Author',
        'email' => 'author@example.com',
        'password' => bcrypt('password'),
    ]);
    $category = NewsCategory::create([
        'name' => 'Berita',
        'slug' => 'berita',
    ]);
    $news = News::create([
        'title' => 'Artikel Uji',
        'slug' => 'artikel-uji',
        'news_category_id' => $category->id,
        'content' => 'Isi berita.',
        'user_id' => $user->id,
        'status' => 'published',
    ]);

    $this->get(route('news.detail', $news->slug))
        ->assertOk()
        ->assertSee('Fitur komentar saat ini sedang dinonaktifkan sementara.')
        ->assertSee('disabled', false)
        ->assertSee(route('news.comment'), false);

    $this->post(route('news.comment'), [
        'news_id' => $news->id,
        'name' => 'Spammer',
        'email' => 'spam@example.com',
        'comment' => 'Spam comment',
        'agree' => '1',
    ])->assertRedirect();

    $this->assertDatabaseCount('news_comments', 0);

    $this->postJson(route('news.comment'), [
        'news_id' => $news->id,
        'name' => 'Spammer',
        'email' => 'spam@example.com',
        'comment' => 'Spam comment',
        'agree' => '1',
    ])->assertForbidden();
});
