<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\HandoverReportStatus;
use App\Enums\HandoverReportType;
use App\Models\HandoverReport;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HandoverInspectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_landlord_and_tenant_can_create_share_confirm_and_lock_photo_video_handover_report(): void
    {
        Storage::fake('public');

        $landlord = User::create([
            'name' => 'أحمد المالك',
            'phone' => '01011112233',
            'email' => 'landlord-ins@example.com',
            'password' => Hash::make('password123'),
        ]);

        $tenant = User::create([
            'name' => 'محمود المستأجر',
            'phone' => '01099887755',
            'email' => 'tenant-ins@example.com',
            'password' => Hash::make('password123'),
        ]);

        Sanctum::actingAs($landlord);

        // Creating without any photo or video fails validation with 422
        $noMediaResp = $this->post('/api/inspections', [
            'creator_role' => 'landlord',
            'report_type' => HandoverReportType::Checkin->value,
            'property_title' => 'شقة المعادي كورنيش النيل',
            'counterparty_name' => $tenant->name,
            'counterparty_phone' => $tenant->phone,
        ], ['Accept' => 'application/json']);

        $noMediaResp->assertStatus(422)
            ->assertJsonValidationErrors(['photos']);

        // Creating with photo + video + meters + room checklist succeeds
        $photo = UploadedFile::fake()->image('living-room.jpg', 800, 600);
        $video = UploadedFile::fake()->create('walkthrough.mp4', 1024, 'video/mp4');

        $createResp = $this->post('/api/inspections', [
            'creator_role' => 'landlord',
            'report_type' => HandoverReportType::Checkin->value,
            'property_title' => 'شقة المعادي كورنيش النيل',
            'property_address' => 'شارع 9 المعادي',
            'counterparty_name' => $tenant->name,
            'counterparty_phone' => $tenant->phone,
            'keys_count' => 3,
            'meter_readings' => json_encode([
                'electricity' => '15400',
                'water' => '230',
                'gas' => '810',
            ]),
            'room_checklist' => json_encode([
                ['room' => 'الريسبشن', 'status' => 'good', 'notes' => 'الدهان بحالة ممتازة'],
                ['room' => 'المطبخ', 'status' => 'minor_issue', 'notes' => 'خدش بسيط بالرخامة'],
            ]),
            'photos' => [$photo],
            'video' => $video,
        ], ['Accept' => 'application/json']);

        $createResp->assertCreated()
            ->assertJsonPath('data.status', HandoverReportStatus::PendingCounterparty->value)
            ->assertJsonCount(2, 'data.media');

        $report = HandoverReport::with('media')->firstOrFail();
        $this->assertSame($tenant->id, $report->counterparty_id);
        $this->assertNotEmpty($report->report_number);
        $this->assertNotEmpty($report->share_token);

        foreach ($report->media as $media) {
            Storage::disk('public')->assertExists($media->file_path);
        }

        // Registered counterparty receives a notification with decoded data.target_url
        $this->assertSame(
            1,
            UserNotification::where('user_id', $tenant->id)->count()
        );

        Sanctum::actingAs($tenant);
        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.data.target_url', "/inspections/share/{$report->share_token}");

        // Creator cannot self-confirm via share link (403)
        Sanctum::actingAs($landlord);
        $selfConfirmResp = $this->postJson("/api/inspections/share/{$report->share_token}/confirm", [
            'decision' => 'approve',
            'counterparty_phone' => $tenant->phone,
        ]);
        $selfConfirmResp->assertStatus(403);

        // Public share view returns full report + media without leaking counterparty_phone or user phones
        auth()->forgetGuards();
        $this->getJson("/api/inspections/share/{$report->share_token}")
            ->assertOk()
            ->assertJsonPath('data.report_number', $report->report_number)
            ->assertJsonMissingPath('data.counterparty_phone')
            ->assertJsonMissingPath('data.creator.phone')
            ->assertJsonMissingPath('data.counterparty.phone')
            ->assertJsonCount(2, 'data.media');

        // Wrong guest phone is rejected (403)
        auth()->forgetGuards();
        $this->postJson("/api/inspections/share/{$report->share_token}/confirm", [
            'decision' => 'approve',
            'counterparty_phone' => '01000000000',
        ])->assertStatus(403);

        // Authorized tenant confirms -> report locks with SHA-256 hash
        Sanctum::actingAs($tenant);
        $confirmResp = $this->postJson("/api/inspections/share/{$report->share_token}/confirm", [
            'decision' => 'approve',
            'notes' => 'تمت المعاينة والموافقة على كافة البنود.',
        ]);

        $confirmResp->assertOk()
            ->assertJsonPath('data.status', HandoverReportStatus::Locked->value);

        $locked = $report->fresh();
        $this->assertSame(HandoverReportStatus::Locked, $locked->status);
        $this->assertNotNull($locked->counterparty_confirmed_at);
        $this->assertSame(64, strlen((string) $locked->verification_hash));

        // Re-confirming a locked report is blocked (422)
        $this->postJson("/api/inspections/share/{$report->share_token}/confirm", [
            'decision' => 'dispute',
            'notes' => 'محاولة تعديل بعد التجميد',
        ])->assertStatus(422);

        // Both creator and counterparty see the report in /api/inspections (with counterparty_phone visible to parties)
        $this->getJson('/api/inspections')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.counterparty_phone', $tenant->phone);

        // Non-numeric inspection ID returns 404 instead of TypeError
        $this->getJson('/api/inspections/non-numeric')
            ->assertNotFound();
    }

    public function test_counterparty_can_record_dispute_note_before_lock(): void
    {
        Storage::fake('public');

        $landlord = User::create([
            'name' => 'خالد المالك',
            'phone' => '01022223344',
            'email' => 'landlord-disp@example.com',
            'password' => Hash::make('password123'),
        ]);

        $tenant = User::create([
            'name' => 'عمر المستأجر',
            'phone' => '01055556677',
            'email' => 'tenant-disp@example.com',
            'password' => Hash::make('password123'),
        ]);

        Sanctum::actingAs($landlord);
        $createResp = $this->post('/api/inspections', [
            'creator_role' => 'landlord',
            'report_type' => HandoverReportType::Checkout->value,
            'property_title' => 'شقة الزمالك للخلاف',
            'counterparty_name' => $tenant->name,
            'counterparty_phone' => $tenant->phone,
            'photos' => [UploadedFile::fake()->image('kitchen.jpg')],
        ], ['Accept' => 'application/json'])->assertCreated();

        $shareToken = (string) $createResp->json('data.share_token');

        Sanctum::actingAs($tenant);
        $disputeResp = $this->postJson("/api/inspections/share/{$shareToken}/confirm", [
            'decision' => 'dispute',
            'notes' => 'الرخامة كان بها شرخ مسبق يوم الاستلام.',
        ]);

        $disputeResp->assertOk()
            ->assertJsonPath('data.status', HandoverReportStatus::Disputed->value)
            ->assertJsonPath('data.counterparty_notes', 'الرخامة كان بها شرخ مسبق يوم الاستلام.')
            ->assertJsonMissingPath('data.counterparty_phone');
    }
}
