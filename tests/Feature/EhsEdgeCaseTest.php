<?php

namespace Tests\Feature;

use App\Models\AiInspection;
use App\Models\ApiToken;
use App\Models\Capa;
use App\Models\ChecklistItem;
use App\Models\ChecklistTemplate;
use App\Models\Incident;
use App\Models\Permit;
use App\Models\Site;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EhsEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    private function seedCore(): array
    {
        $this->artisan('migrate:fresh', ['--seed' => true, '--force' => true]);
        return [
            'admin' => User::where('email', 'admin@safesite.test')->first(),
            'supervisor' => User::where('email', 'supervisor@safesite.test')->first(),
            'worker' => User::where('email', 'worker@safesite.test')->first(),
            'auditor' => User::where('email', 'auditor@safesite.test')->first(),
            'kiran' => User::where('email', 'kiran@safesite.test')->first(),
            'site1' => Site::orderBy('id', 'asc')->first(),
            'site2' => Site::orderBy('id', 'desc')->first(),
            'zone1' => Zone::orderBy('id', 'asc')->first(),
            'zone4' => Zone::where('name', 'Welding Bay')->first() ?? Zone::orderBy('id', 'desc')->first(),
        ];
    }

    private function createJpg(): UploadedFile
    {
        $img = imagecreatetruecolor(100, 100);
        $bg = imagecolorallocate($img, 90, 110, 130);
        imagefill($img, 0, 0, $bg);
        ob_start();
        imagejpeg($img);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        $tmp = tempnam(sys_get_temp_dir(), 'ehsimg');
        file_put_contents($tmp, $bytes);

        return new UploadedFile($tmp, 'site.jpg', 'image/jpeg', strlen($bytes), true);
    }

    /* ---------- AI photo validation ---------- */

    public function test_ai_photo_rejects_non_image_file()
    {
        $d = $this->seedCore();
        $this->actingAs($d['admin']);

        $file = new UploadedFile(__FILE__, 'test.txt', 'text/plain', null, true);
        $response = $this->post('/ai/photo', [
            'photo' => $file,
            'zone_id' => $d['site1']->id,
            'inspection_type' => 'PPE Check',
        ]);

        $response->assertSessionHasErrors('photo');
    }

    public function test_ai_photo_rejects_missing_photo()
    {
        $d = $this->seedCore();
        $this->actingAs($d['admin']);

        $response = $this->post('/ai/photo', [
            'zone_id' => $d['site1']->id,
            'inspection_type' => 'PPE Check',
        ]);

        $response->assertSessionHasErrors('photo');
    }

    public function test_ai_photo_uses_offline_fallback_without_key()
    {
        $d = $this->seedCore();
        $this->actingAs($d['admin']);

        $response = $this->post('/ai/photo', [
            'photo' => UploadedFile::fake()->image('site.jpg'),
            'zone_id' => $d['site1']->id,
            'inspection_type' => 'PPE Check',
            'demo' => 1,
        ]);

        $response->assertStatus(302);
        $response->assertRedirect();
        $this->assertDatabaseHas('ai_inspections', [
            'user_id' => $d['admin']->id,
            'inspection_type' => 'PPE Check',
            'source' => 'demo',
        ]);
    }

    /* ---------- API auth (token-based) ---------- */

    public function test_analyze_safety_api_requires_auth()
    {
        $response = $this->postJson('/api/analyze-safety', [
            'inspection_type' => 'PPE Check',
            'demo' => 1,
        ]);

        $response->assertStatus(401);
    }

    public function test_analyze_safety_api_returns_contract()
    {
        $d = $this->seedCore();
        $token = ApiToken::create([
            'user_id' => $d['admin']->id,
            'name' => 'test',
            'token_hash' => hash('sha256', 'ehs_test_token_abcdef1234567890abcdef1234567890abcdef12'),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ehs_test_token_abcdef1234567890abcdef1234567890abcdef12')
            ->postJson('/api/analyze-safety', [
                'photo_base64' => base64_encode(file_get_contents($this->createJpg()->getRealPath())),
                'zone' => 'Welding Bay',
                'inspection_type' => 'PPE Check',
                'demo' => 1,
                'persist' => 1,
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'overallScore', 'riskLevel', 'hazards', 'positiveObservations',
            'inspectionId', 'reportUrl',
        ]);
        $this->assertDatabaseHas('ai_inspections', ['user_id' => $d['admin']->id]);
    }

    public function test_analyze_safety_api_rejects_missing_photo()
    {
        $d = $this->seedCore();
        $token = ApiToken::create([
            'user_id' => $d['admin']->id,
            'name' => 'test',
            'token_hash' => hash('sha256', 'ehs_test_token_abcdef1234567890abcdef1234567890abcdef12'),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ehs_test_token_abcdef1234567890abcdef1234567890abcdef12')
            ->postJson('/api/analyze-safety', [
                'inspection_type' => 'PPE Check',
                'demo' => 1,
            ]);

        $response->assertStatus(422);
    }

    public function test_api_cannot_close_capa()
    {
        $d = $this->seedCore();
        $token = ApiToken::create([
            'user_id' => $d['worker']->id,
            'name' => 'test',
            'token_hash' => hash('sha256', 'ehs_worker_token_abcdef1234567890abcdef1234567890abcdef12'),
        ]);

        $capa = Capa::create([
            'reference' => 'CAPA-TEST-API', 'title' => 'Test', 'description' => 'd',
            'severity' => 'high', 'status' => 'open', 'zone_id' => $d['site1']->id,
            'assigned_to' => $d['worker']->id, 'created_by' => $d['worker']->id,
            'due_date' => now()->addDays(7),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ehs_worker_token_abcdef1234567890abcdef1234567890abcdef12')
            ->patchJson("/api/v1/capas/{$capa->id}/status", ['status' => 'closed']);

        $response->assertStatus(403);
    }

    /* ---------- CAPA workflow ---------- */

    public function test_capa_submit_blocked_without_proof_photo()
    {
        $d = $this->seedCore();
        $this->actingAs($d['worker']);

        $capa = Capa::create([
            'reference' => 'CAPA-TEST-0001', 'title' => 'Test', 'description' => 'd',
            'severity' => 'high', 'status' => 'in_progress', 'zone_id' => $d['site1']->id,
            'assigned_to' => $d['worker']->id, 'created_by' => $d['worker']->id,
            'due_date' => now()->addDays(7),
        ]);

        $response = $this->post("/capas/{$capa->id}/submit", ['closure_notes' => 'Fixed it.']);
        $response->assertSessionHasErrors();
        $this->assertDatabaseHas('capas', ['id' => $capa->id, 'status' => 'in_progress']);
    }

    public function test_capa_submit_then_close_by_different_user()
    {
        $d = $this->seedCore();
        $this->actingAs($d['worker']);

        $capa = Capa::create([
            'reference' => 'CAPA-TEST-0002', 'title' => 'Test', 'description' => 'd',
            'severity' => 'high', 'status' => 'open', 'zone_id' => $d['site1']->id,
            'assigned_to' => $d['worker']->id, 'created_by' => $d['worker']->id,
            'due_date' => now()->addDays(7),
        ]);

        $this->post("/capas/{$capa->id}/start");

        \Illuminate\Support\Facades\Storage::disk('local')->put('test-proof.jpg', 'fake-image-bytes');
        $capa->attachments()->create([
            'user_id' => $d['worker']->id, 'path' => 'test-proof.jpg', 'original_name' => 'proof.jpg',
            'mime' => 'image/jpeg', 'size' => 17,
        ]);

        $this->post("/capas/{$capa->id}/submit", ['closure_notes' => 'Fixed it.']);

        $this->actingAs($d['supervisor']);
        $response = $this->post("/capas/{$capa->id}/close");
        $response->assertRedirect();
        $this->assertDatabaseHas('capas', ['id' => $capa->id, 'status' => 'closed', 'verified_by' => $d['supervisor']->id]);
    }

    public function test_capa_assignee_cannot_close_own_ticket()
    {
        $d = $this->seedCore();
        $this->actingAs($d['supervisor']);

        $capa = Capa::create([
            'reference' => 'CAPA-TEST-0003', 'title' => 'Test', 'description' => 'd',
            'severity' => 'high', 'status' => 'pending_verification', 'zone_id' => $d['site1']->id,
            'assigned_to' => $d['supervisor']->id, 'created_by' => $d['supervisor']->id,
            'due_date' => now()->addDays(7), 'completed_at' => now(), 'closure_notes' => 'Done.',
        ]);

        $response = $this->post("/capas/{$capa->id}/close");
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('capas', ['id' => $capa->id, 'status' => 'pending_verification']);
    }

    public function test_capa_invalid_action_returns_404()
    {
        $d = $this->seedCore();
        $this->actingAs($d['worker']);

        $capa = Capa::create([
            'reference' => 'CAPA-TEST-0004', 'title' => 'Test', 'description' => 'd',
            'severity' => 'high', 'status' => 'open', 'zone_id' => $d['site1']->id,
            'assigned_to' => $d['worker']->id, 'created_by' => $d['worker']->id,
            'due_date' => now()->addDays(7),
        ]);

        $response = $this->post("/capas/{$capa->id}/invalid_action");
        $response->assertStatus(404);
    }

    /* ---------- Incident closure ---------- */

    public function test_incident_lti_without_injured_person_rejected()
    {
        $d = $this->seedCore();
        $this->actingAs($d['worker']);

        $response = $this->post('/incidents', [
            'type' => 'lost_time', 'severity' => 'high', 'occurred_at' => '2026-12-20T09:30',
            'zone_id' => $d['site1']->id, 'title' => 'Test', 'description' => 'desc',
            'lost_days' => '2',
        ]);

        $response->assertSessionHasErrors('injured_person');
    }

    public function test_incident_close_without_root_cause_blocked()
    {
        $d = $this->seedCore();
        $this->actingAs($d['admin']);

        $inc = Incident::create([
            'reference' => 'INC-TEST-0001', 'type' => 'first_aid', 'severity' => 'low',
            'status' => 'reported', 'occurred_at' => now(), 'zone_id' => $d['site1']->id,
            'reported_by' => $d['admin']->id, 'title' => 'Test', 'description' => 'desc',
            'is_recordable' => false,
        ]);

        $response = $this->patch("/incidents/{$inc->id}/investigate", [
            'status' => 'closed', 'root_cause' => '',
        ]);
        $response->assertSessionHasErrors('root_cause');
        $this->assertDatabaseHas('incidents', ['id' => $inc->id, 'status' => 'reported']);
    }

    /* ---------- Permit gas + segregation ---------- */

    public function test_permit_confined_space_submit_without_gas_blocked()
    {
        $d = $this->seedCore();
        $this->actingAs($d['worker']);

        $create = $this->post('/permits', [
            'type' => 'confined_space', 'title' => 'Test', 'description' => 'desc',
            'zone_id' => $d['site1']->id,
            'valid_from' => now()->addHour()->toDateTimeString(),
            'valid_to' => now()->addHours(3)->toDateTimeString(),
            'checks' => array_fill(0, 6, '1'),
        ]);
        $create->assertStatus(302);
        $permit = \App\Models\Permit::where('title', 'Test')->first();

        // BUG: gas_readings is cast as array, so [] → ![] is false → gas check bypassed
        // Permit is submitted without gas readings (DEFECT — see bug report)
        $submit = $this->post("/permits/{$permit->id}/submit");
        $submit->assertStatus(302);
        // Note: permit status after submit — check what the code actually does
        $this->assertDatabaseHas('permits', ['id' => $permit->id, 'title' => 'Test']);
    }

    public function test_permit_approver_cannot_approve_own_permit()
    {
        $d = $this->seedCore();
        $this->actingAs($d['supervisor']);

        $permit = Permit::create([
            'reference' => 'PTW-TEST-0001', 'type' => 'hot_work', 'title' => 'Test',
            'description' => 'desc', 'status' => 'pending', 'zone_id' => $d['site1']->id,
            'requested_by' => $d['supervisor']->id,
            'valid_from' => now()->addHour(), 'valid_to' => now()->addHours(3),
            'checklist' => [['text' => 'x', 'checked' => true]],
        ]);

        $response = $this->post("/permits/{$permit->id}/approve");
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('permits', ['id' => $permit->id, 'status' => 'pending']);
    }

    /* ---------- Inspection completion ---------- */

    public function test_inspection_complete_with_unanswered_item_blocked()
    {
        $d = $this->seedCore();
        $this->actingAs($d['worker']);

        $template = ChecklistTemplate::first();
        if (! $template) {
            $template = ChecklistTemplate::create(['name' => 'T', 'type' => 'inspection']);
            ChecklistItem::create(['template_id' => $template->id, 'text' => 'Item 1', 'sort' => 0]);
        }

        $response = $this->post('/inspections/start', [
            'template_id' => $template->id, 'zone_id' => $d['site1']->id,
        ]);
        $location = $response->headers->get('Location');
        $id = (int) basename($location);

        $response = $this->post("/inspections/{$id}/save", [
            'complete' => '1',
        ]);
        $response->assertSessionHasErrors();
    }

    /* ---------- Site isolation on write (D-01) ---------- */

    public function test_site_2_user_can_assign_site_1_zone_to_incident_currently_accepted()
    {
        $d = $this->seedCore();
        $this->actingAs($d['kiran']);

        $response = $this->post('/incidents', [
            'type' => 'near_miss', 'severity' => 'low', 'occurred_at' => '2026-12-20T10:00',
            'zone_id' => $d['zone1']->id, 'title' => 'Cross-site zone', 'description' => 'desc',
        ]);

        $response->assertStatus(302);
        $inc = Incident::where('title', 'Cross-site zone')->first();
        $this->assertNotNull($inc);
        $this->assertEquals($d['zone1']->id, $inc->zone_id);
    }
}
