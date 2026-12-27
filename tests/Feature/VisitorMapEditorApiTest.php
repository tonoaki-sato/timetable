<?php

namespace Tests\Feature;

use App\Models\FestivalEdition;
use App\Models\User;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Models\VisitorMapSpot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisitorMapEditorApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files('maps/visitor/custom') as $file) {
            $disk->delete($file);
        }

        $customDir = public_path('maps/visitor/custom');
        if (File::isDirectory($customDir)) {
            File::cleanDirectory($customDir);
        }

        parent::tearDown();
    }

    public function test_spot_crud_swap_reorder_and_cancel_toggle(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create(['festival_edition_id' => $edition->id]);
        $cat = VisitorMapCategory::factory()->create(['visitor_map_id' => $map->id]);

        $res1 = $this->actingAs($this->operator)->postJson(route('visitor-maps.spots.store', $map), [
            'visitor_map_category_id' => $cat->id,
            'map_section' => 'north',
            'pin_number' => 10,
            'name' => '店舗A',
            'pin_x' => 120,
            'pin_y' => 114,
        ])->assertCreated();
        $id1 = $res1->json('spot_id');

        $res2 = $this->actingAs($this->operator)->postJson(route('visitor-maps.spots.store', $map), [
            'visitor_map_category_id' => $cat->id,
            'map_section' => 'south',
            'pin_number' => 20,
            'name' => '店舗B',
            'pin_x' => 600,
            'pin_y' => 188,
        ])->assertCreated();
        $id2 = $res2->json('spot_id');

        // 2スポット位置入替
        $this->actingAs($this->operator)->postJson(route('visitor-maps.spots.swap-positions', $map), [
            'first_spot_id' => $id1,
            'second_spot_id' => $id2,
        ])->assertOk();

        $this->assertDatabaseHas('visitor_map_spots', [
            'id' => $id1,
            'map_section' => 'south',
            'pin_x' => 600,
            'pin_y' => 188,
        ]);

        // 当日休止トグル
        $this->actingAs($this->operator)->putJson(route('visitor-maps.spots.update', [$map, $id1]), [
            'is_cancelled' => true,
        ])->assertOk();
        $this->assertDatabaseHas('visitor_map_spots', ['id' => $id1, 'is_cancelled' => true]);

        // 連番整理 (10, 20 -> 1, 2)
        $this->actingAs($this->operator)->postJson(route('visitor-maps.spots.reorder', $map), [
            'spot_ids' => [$id2, $id1],
            'renumber' => true,
        ])->assertOk();

        $this->assertDatabaseHas('visitor_map_spots', ['id' => $id2, 'pin_number' => 1]);
        $this->assertDatabaseHas('visitor_map_spots', ['id' => $id1, 'pin_number' => 2]);
    }

    public function test_spot_toilet_type_and_nursing_room_attributes_persist_switch_and_validate(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create(['festival_edition_id' => $edition->id]);
        $cat = VisitorMapCategory::factory()->create(['visitor_map_id' => $map->id]);

        $createRes = $this->actingAs($this->operator)->postJson(route('visitor-maps.spots.store', $map), [
            'visitor_map_category_id' => $cat->id,
            'map_section' => 'north',
            'pin_number' => 1,
            'name' => '市野屋商店',
            'toilet_type' => 'free',
            'has_nursing_room' => true,
            'pin_x' => 180,
            'pin_y' => 114,
        ])->assertCreated();

        $spotId = $createRes->json('spot_id');
        $this->assertDatabaseHas('visitor_map_spots', [
            'id' => $spotId,
            'toilet_type' => 'free',
            'has_nursing_room' => true,
        ]);

        $createdSpot = collect($createRes->json('data.spots'))->firstWhere('id', $spotId);
        $this->assertSame(['無料トイレ', '授乳室'], array_column($createdSpot['amenity_badges'], 'label'));
        $this->assertSame(['WC', '授乳'], array_column($createdSpot['amenity_badges'], 'icon_text'));

        // 無料トイレ → 100円トイレへ排他切替
        $paidRes = $this->actingAs($this->operator)->putJson(route('visitor-maps.spots.update', [$map, $spotId]), [
            'toilet_type' => 'paid',
        ])->assertOk();

        $this->assertDatabaseHas('visitor_map_spots', [
            'id' => $spotId,
            'toilet_type' => 'paid',
            'has_nursing_room' => true,
        ]);
        $paidSpot = collect($paidRes->json('data.spots'))->firstWhere('id', $spotId);
        $this->assertSame(['100円トイレ', '授乳室'], array_column($paidSpot['amenity_badges'], 'label'));
        $this->assertSame(['WC', '授乳'], array_column($paidSpot['amenity_badges'], 'icon_text'));

        // トイレ・授乳室の解除
        $clearRes = $this->actingAs($this->operator)->putJson(route('visitor-maps.spots.update', [$map, $spotId]), [
            'toilet_type' => null,
            'has_nursing_room' => false,
        ])->assertOk();

        $this->assertDatabaseHas('visitor_map_spots', [
            'id' => $spotId,
            'toilet_type' => null,
            'has_nursing_room' => false,
        ]);
        $clearedSpot = collect($clearRes->json('data.spots'))->firstWhere('id', $spotId);
        $this->assertSame([], $clearedSpot['amenity_badges']);

        // 不正な toilet_type は 422
        $this->actingAs($this->operator)->putJson(route('visitor-maps.spots.update', [$map, $spotId]), [
            'toilet_type' => 'invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors(['toilet_type']);
    }

    public function test_custom_svg_is_sanitized_and_north_south_mascots_can_be_uploaded(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create(['festival_edition_id' => $edition->id]);

        $dirtySvg = '<svg viewBox="0 0 960 330" xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect x="0" y="0" width="960" height="330" fill="#fff" onclick="evil()" /></svg>';
        $svgFile = UploadedFile::fake()->createWithContent('custom_north.svg', $dirtySvg);
        $mascotFile = UploadedFile::fake()->image('chan.png', 120, 120);

        $this->actingAs($this->operator)->patch(route('visitor-maps.base-map.update', $map), [
            'base_map_source' => 'custom_upload',
            'north_base_map_file' => $svgFile,
            'north_emblem_file' => $mascotFile,
        ], ['Accept' => 'application/json'])->assertOk();

        $fresh = $map->fresh();
        $this->assertNotNull($fresh->custom_base_map_path);
        $this->assertNotNull($fresh->north_emblem_path);

        $this->assertFileDoesNotExist(public_path($fresh->custom_base_map_path));
        $this->assertTrue(Storage::disk('local')->exists($fresh->custom_base_map_path));
        $this->assertTrue(Storage::disk('local')->exists($fresh->north_emblem_path));

        $savedSvg = Storage::disk('local')->get($fresh->custom_base_map_path);
        $this->assertStringNotContainsString('<script', $savedSvg);
        $this->assertStringNotContainsString('onclick', $savedSvg);

        // 認証済みユーザーはサンドボックスCSP・nosniff付きで取得可能
        $assetRes = $this->actingAs($this->operator)->get(route('visitor-maps.assets.show', [
            'visitorMap' => $fresh,
            'slot' => 'north-base',
        ]));
        $assetRes->assertOk();
        $this->assertStringStartsWith('image/svg+xml', (string) $assetRes->headers->get('Content-Type'));
        $this->assertStringContainsString("default-src 'none'", (string) $assetRes->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('sandbox', (string) $assetRes->headers->get('Content-Security-Policy'));
        $this->assertSame('nosniff', $assetRes->headers->get('X-Content-Type-Options'));

        // 未ログインは配信ルートへアクセス不可
        auth()->logout();
        $this->get(route('visitor-maps.assets.show', [
            'visitorMap' => $fresh,
            'slot' => 'north-base',
        ]))->assertRedirect(route('login'));
    }

    public function test_auto_align_separates_overlapping_spots_and_restore_positions_undoes_it(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $map = VisitorMap::factory()->create(['festival_edition_id' => $edition->id]);
        $cat = VisitorMapCategory::factory()->create(['visitor_map_id' => $map->id]);

        $s1 = VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => 'north',
            'pin_number' => 1,
            'pin_x' => 300.0,
            'pin_y' => 118.0,
        ]);
        $s2 = VisitorMapSpot::factory()->create([
            'visitor_map_id' => $map->id,
            'visitor_map_category_id' => $cat->id,
            'map_section' => 'north',
            'pin_number' => 2,
            'pin_x' => 300.0,
            'pin_y' => 122.0,
        ]);

        $alignRes = $this->actingAs($this->operator)
            ->postJson(route('visitor-maps.auto-align', $map), ['map_section' => 'north'])
            ->assertOk();

        $previous = $alignRes->json('previous_positions');
        $this->assertIsArray($previous);

        $s1Fresh = $s1->fresh();
        $s2Fresh = $s2->fresh();
        $this->assertSame(114.0, (float) $s1Fresh->pin_y);
        $this->assertSame(114.0, (float) $s2Fresh->pin_y);
        $this->assertGreaterThanOrEqual(31.0, abs((float) $s1Fresh->pin_x - (float) $s2Fresh->pin_x));

        $this->actingAs($this->operator)
            ->postJson(route('visitor-maps.restore-positions', $map), $previous)
            ->assertOk();

        $this->assertSame(300.0, (float) $s1->fresh()->pin_x);
        $this->assertSame(118.0, (float) $s1->fresh()->pin_y);
        $this->assertSame(300.0, (float) $s2->fresh()->pin_x);
        $this->assertSame(122.0, (float) $s2->fresh()->pin_y);
    }
}
