<?php

namespace Tests\Feature;

use App\Enums\ContentType;
use App\Models\ContentLog;
use App\Models\Pillar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PillarAndRedirectTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_updating_pillar_updates_related_content_logs(): void
    {
        Pillar::create(['name' => 'Behind The Company']);
        $log = ContentLog::factory()->create(['pillar' => 'Behind The Company']);

        $response = $this->putJson(route('pillars.update'), [
            'old_name' => 'Behind The Company',
            'name' => 'Life At Dharma',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'old_name' => 'Behind The Company',
                'updated_contents' => 1,
            ]);

        $this->assertDatabaseHas('pillars', ['name' => 'Life At Dharma']);
        $this->assertDatabaseMissing('pillars', ['name' => 'Behind The Company']);
        $this->assertDatabaseHas('content_logs', [
            'id' => $log->id,
            'pillar' => 'Life At Dharma',
        ]);
    }

    public function test_deleting_pillar_keeps_existing_content_logs_unchanged(): void
    {
        Pillar::create(['name' => 'Old Pillar']);
        $log = ContentLog::factory()->create(['pillar' => 'Old Pillar']);

        $response = $this->deleteJson(route('pillars.destroy'), [
            'name' => 'Old Pillar',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'deleted_name' => 'Old Pillar',
            ]);

        $this->assertDatabaseMissing('pillars', ['name' => 'Old Pillar']);
        $this->assertDatabaseHas('content_logs', [
            'id' => $log->id,
            'pillar' => 'Old Pillar',
        ]);
    }

    public function test_update_metrics_and_destroy_preserve_content_logs_query_parameters(): void
    {
        $log = ContentLog::factory()->create([
            'pillar' => 'Behind The Company',
            'title' => 'Test Konten',
        ]);

        $targetUrl = route('content-logs.index', [
            'per_page' => 15,
            'pillar' => 'Behind The Company',
            'page' => 1,
        ]);

        $updateResponse = $this->put(route('content-logs.update', $log), [
            'post_date' => '2026-04-01',
            'content_type' => ContentType::Reels->value,
            'title' => 'Test Konten Updated',
            'pillar' => 'Behind The Company',
            'redirect_url' => $targetUrl,
        ]);
        $updateResponse->assertRedirect($targetUrl);

        $metricsResponse = $this->post(route('content-logs.metrics', $log), [
            'views_h30' => 1500,
            'likes' => 100,
            'comments' => 10,
            'shares_reposts' => 5,
            'saves' => 20,
            'redirect_url' => $targetUrl,
        ]);
        $metricsResponse->assertRedirect($targetUrl);

        $deleteResponse = $this->delete(route('content-logs.destroy', $log), [
            'redirect_url' => $targetUrl,
        ]);
        $deleteResponse->assertRedirect($targetUrl);
    }

    public function test_performa_tren_page_does_not_display_benchmark(): void
    {
        ContentLog::factory()->create([
            'post_date' => '2026-03-10',
            'views_h30' => 1000,
            'likes' => 50,
            'comments' => 5,
            'shares_reposts' => 2,
            'saves' => 3,
        ]);

        $response = $this->get(route('dashboard.overview', ['year' => 2026]));

        $response->assertStatus(200);
        $response->assertDontSee('Target Benchmark:');
        $response->assertDontSee('Benchmark Dharma Group');
        $response->assertDontSee('Di atas Benchmark');
        $response->assertDontSee('Benchmark 1.72%');
    }

    public function test_calendar_filters_by_pillar_and_content_type(): void
    {
        ContentLog::factory()->create([
            'post_date' => '2026-04-10',
            'title' => 'Konten Pillar A',
            'pillar' => 'Behind The Company',
            'content_type' => ContentType::Reels,
        ]);
        ContentLog::factory()->create([
            'post_date' => '2026-04-12',
            'title' => 'Konten Pillar B',
            'pillar' => 'Employer Branding',
            'content_type' => ContentType::Carousel,
        ]);

        $response = $this->get(route('calendar.index', [
            'year' => 2026,
            'month' => 4,
            'pillar' => 'Behind The Company',
            'content_type' => ContentType::Reels->value,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(200);
        $response->assertSee('Konten Pillar A');
        $response->assertDontSee('Konten Pillar B');
    }
}
