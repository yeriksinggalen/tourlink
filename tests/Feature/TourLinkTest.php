<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Partnership;
use App\Models\Program;
use App\Models\Stakeholder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_default_user_can_login_with_username_and_default_password(): void
    {
        $response = $this->post('/login', [
            'login' => 'user',
            'password' => '1234567890',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertSame('user', auth()->user()->username);
    }

    public function test_all_seven_roles_can_login_and_view_dashboard(): void
    {
        foreach (['admin', 'pemda', 'dmo', 'pokdarwis', 'umkm', 'operator', 'homestay'] as $username) {
            $user = User::where('username', $username)->firstOrFail();
            $this->actingAs($user)->get('/dashboard')->assertOk();
        }
    }

    public function test_rbac_blocks_non_admin_from_admin_panel_and_non_pemda_from_creating_policy(): void
    {
        $pokdarwis = User::where('username', 'pokdarwis')->firstOrFail();
        $this->actingAs($pokdarwis)->get('/admin')->assertForbidden();

        $owner = Stakeholder::where('type', 'pemda')->firstOrFail();
        $this->actingAs($pokdarwis)->post('/policies', [
            'owner_id' => $owner->id,
            'title' => 'Unauthorized Policy',
            'reference' => 'TEST-001',
            'category' => 'regulation',
            'summary' => 'Should fail',
            'effective_at' => '2026-12-01',
            'implementation_status' => 'planned',
            'governance_score' => 80,
            'accountability_score' => 80,
            'adaptive_score' => 80,
            'resilience_score' => 80,
        ])->assertForbidden();
    }

    public function test_partnership_workflow_from_submission_to_verification_and_multiparty_approval(): void
    {
        $pokdarwisUser = User::where('username', 'pokdarwis')->firstOrFail();
        $dmoUser = User::where('username', 'dmo')->firstOrFail();
        $umkmUser = User::where('username', 'umkm')->firstOrFail();

        $response = $this->actingAs($pokdarwisUser)->post('/partnerships', [
            'proposer_id' => $pokdarwisUser->stakeholder_id,
            'title' => 'Kemitraan Uji Terpadu Arunika',
            'objective' => 'Menguji alur proposal hingga aktif.',
            'partnership_type' => 'co_marketing',
            'rights_obligations' => 'Hak dan kewajiban seimbang.',
            'starts_at' => '2026-12-10',
            'ends_at' => '2027-12-10',
            'partner_ids' => [$umkmUser->stakeholder_id],
            'relationship_type' => 'co_marketing',
            'relationship_strength' => 4,
            'submit_action' => 'submit',
        ]);

        $partnership = Partnership::where('title', 'Kemitraan Uji Terpadu Arunika')->firstOrFail();
        $response->assertRedirect(route('partnerships.show', $partnership));
        $this->assertSame(Partnership::STATUS_SUBMITTED, $partnership->status);

        // DMO verifies
        $this->actingAs($dmoUser)->post(route('partnerships.verify', $partnership), [
            'decision' => 'approve_verification',
            'review_notes' => 'Lengkap dan layak.',
        ])->assertRedirect();

        $partnership->refresh();
        $this->assertSame(Partnership::STATUS_PENDING_APPROVALS, $partnership->status);

        // Partner UMKM approves -> all parties approved -> active
        $umkmParty = $partnership->parties()->where('stakeholder_id', $umkmUser->stakeholder_id)->firstOrFail();
        $this->actingAs($umkmUser)->post(route('partnerships.approve_party', $partnership), [
            'party_id' => $umkmParty->id,
            'approval_status' => 'approved',
        ])->assertRedirect();

        $partnership->refresh();
        $this->assertSame(Partnership::STATUS_ACTIVE, $partnership->status);
    }

    public function test_program_allocation_cannot_exceed_budget_limit(): void
    {
        $dmoUser = User::where('username', 'dmo')->firstOrFail();
        $program = Program::firstOrFail();
        $stakeholder = Stakeholder::where('type', 'umkm')->firstOrFail();

        $response = $this->actingAs($dmoUser)->post(route('programs.allocations.store', $program), [
            'stakeholder_id' => $stakeholder->id,
            'resource_type' => 'budget',
            'contribution_description' => 'Overbudget test',
            'requested_amount' => 9999999999,
            'allocated_amount' => 9999999999,
        ]);

        $response->assertSessionHasErrors('allocated_amount');
    }

    public function test_core_modules_network_dss_and_exports_load_successfully(): void
    {
        $admin = User::where('username', 'user')->firstOrFail();

        $this->actingAs($admin)->get('/stakeholders')->assertOk();
        $this->actingAs($admin)->get('/network')->assertOk();
        $this->actingAs($admin)->get('/network/data')->assertOk()->assertJsonStructure(['network_density', 'elements' => ['nodes', 'edges']]);
        $this->actingAs($admin)->get('/partnerships')->assertOk();
        $this->actingAs($admin)->get('/programs')->assertOk();
        $this->actingAs($admin)->get('/resources')->assertOk();
        $this->actingAs($admin)->get('/communications')->assertOk();
        $this->actingAs($admin)->get('/risks')->assertOk();
        $this->actingAs($admin)->get('/assessments?tab=chse')->assertOk();
        $this->actingAs($admin)->get('/policies')->assertOk();
        $this->actingAs($admin)->get('/dss')->assertOk();
        $this->actingAs($admin)->get('/reports')->assertOk();
        $this->actingAs($admin)->get('/admin')->assertOk();

        // DSS WSM calculation
        $this->actingAs($admin)->post('/dss/wsm', [
            'title' => 'Skenario Uji WSM',
            'urgency_score' => 80,
            'impact_score' => 90,
            'feasibility_score' => 85,
            'inclusivity_score' => 80,
            'sustainability_score' => 85,
            'resource_availability_score' => 75,
        ])->assertRedirect();

        // Exports
        $this->actingAs($admin)->get('/reports/excel/stakeholders')->assertOk();
        $this->actingAs($admin)->get('/reports/pdf/executive-summary')->assertOk();
    }

    public function test_real_documents_are_seeded_previewable_downloadable_and_uploadable(): void
    {
        $admin = User::where('username', 'user')->firstOrFail();

        $this->assertGreaterThanOrEqual(10, Document::count());
        $this->assertTrue(Document::where('category', 'mou')->exists());
        $this->assertTrue(Document::where('category', 'pks')->exists());
        $this->assertTrue(Document::where('category', 'poster')->exists());
        $this->assertTrue(Document::where('category', 'notulensi')->exists());

        $this->actingAs($admin)->get('/documents')->assertOk();

        $mouDoc = Document::where('category', 'mou')->firstOrFail();
        $this->actingAs($admin)->get(route('documents.preview', $mouDoc))->assertOk();
        $this->actingAs($admin)->get(route('documents.download', $mouDoc))->assertOk();

        Storage::fake('public');
        $uploadResponse = $this->actingAs($admin)->post('/documents', [
            'category' => 'poster',
            'document_number' => 'PST-TEST-01',
            'title' => 'Poster Uji Kegiatan Arunika',
            'file' => UploadedFile::fake()->image('poster-test.png', 400, 600),
        ]);
        $uploadResponse->assertRedirect();
        $this->assertDatabaseHas('documents', ['title' => 'Poster Uji Kegiatan Arunika', 'category' => 'poster']);
    }

    public function test_user_profile_password_update_and_indonesian_validation(): void
    {
        // Guest failed login shows Indonesian validation error
        $badLogin = $this->post('/login', [
            'login' => 'pokdarwis',
            'password' => 'wrong-password',
        ]);
        $badLogin->assertSessionHasErrors(['login' => 'Username/email atau kata sandi tidak sesuai.']);

        $pokdarwis = User::where('username', 'pokdarwis')->firstOrFail();

        // Authenticated user visiting /login redirects to /dashboard
        $this->actingAs($pokdarwis)->get('/login')->assertRedirect('/dashboard');
        $this->actingAs($pokdarwis)->get('/profile')->assertOk();

        // Update password via /profile/password
        $this->actingAs($pokdarwis)->put('/profile/password', [
            'current_password' => '1234567890',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])->assertRedirect();

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'login' => 'pokdarwis',
            'password' => 'newpass1234',
        ])->assertRedirect('/dashboard');
    }
}
