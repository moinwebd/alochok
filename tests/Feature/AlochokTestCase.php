<?php

namespace Tests\Feature;

use App\Models\Speaker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AlochokTestCase extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'role' => 'speaker']);
    }

    protected function organiser(): User
    {
        return User::factory()->create(['role' => 'organiser']);
    }

    protected function speakerUser(): User
    {
        return User::factory()->create(['role' => 'speaker']);
    }

    protected function publishedSpeaker(array $overrides = []): Speaker
    {
        $owner = $this->speakerUser();
        return Speaker::create(array_merge([
            'user_id' => $owner->id,
            'name' => 'পরীক্ষা বক্তা',
            'name_en' => 'Test Speaker',
            'slug' => 'test-speaker-'.uniqid(),
            'designation' => 'খতিব',
            'topics' => ['tafsir'],
            'fee_type' => 'negotiable',
            'verified' => true,
            'verified_at' => now(),
            'verified_what' => ['identity', 'degree', 'institution', 'social'],
            'status' => 'published',
        ], $overrides));
    }
}
