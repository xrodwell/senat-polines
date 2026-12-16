<?php

namespace Tests\Feature;

use App\Livewire\Admin\Traits\HasVotingManagement;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminVotingManagementTest extends TestCase
{
    private function manager(): object
    {
        return new class
        {
            use HasVotingManagement;

            public string $flashMessage = '';
            public int $loads = 0;

            public function getBackendUrl(): string
            {
                return 'https://backend.test/api';
            }

            public function loadVotingData(): void
            {
                $this->loads++;
            }
        };
    }

    public function test_toggle_sends_token_and_updates_state_only_on_success(): void
    {
        session(['auth_token' => 'token', 'admin_active_voting_id' => 3]);
        Http::fake(['*' => Http::response([], 200)]);
        $manager = $this->manager();
        $manager->votingId = 16;
        $manager->votingHistory = [['id_voting' => 16, 'status' => 'ditutup']];

        $manager->toggleVotingStatus();
        $this->assertSame('dibuka', $manager->votingStatus);
        $this->assertSame('dibuka', $manager->votingHistory[0]['status']);
        $this->assertSame(16, session('admin_active_voting_id'));
        $manager->toggleVotingStatus();
        $this->assertSame('ditutup', $manager->votingStatus);
        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request->url() === 'https://backend.test/api/voting/16/buka' && $request->hasHeader('Authorization', 'Bearer token'));
        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request->url() === 'https://backend.test/api/voting/16/tutup' && $request->hasHeader('Authorization', 'Bearer token'));
        Http::assertSentCount(2);
    }

    public function test_toggle_failures_preserve_state_and_never_put(): void
    {
        session(['auth_token' => 'token', 'admin_active_voting_id' => 3]);
        $manager = $this->manager();
        $manager->votingId = 16;
        $manager->votingHistory = [['id_voting' => 16, 'status' => 'ditutup']];
        Http::fake(['*' => Http::response(['message' => 'Tidak diizinkan'], 403)]);
        $manager->toggleVotingStatus();
        $this->assertStringContainsString('Tidak diizinkan', $manager->flashMessage);
        $this->assertSame('ditutup', $manager->votingStatus);
        $this->assertSame('ditutup', $manager->votingHistory[0]['status']);
        $this->assertSame(3, session('admin_active_voting_id'));
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request) => $request->method() === 'PUT');

        Http::fake(['*' => Http::failedConnection()]);
        $manager->toggleVotingStatus();
        $this->assertStringContainsString('Gagal menghubungi', $manager->flashMessage);
        $this->assertSame('ditutup', $manager->votingStatus);
        $this->assertSame('ditutup', $manager->votingHistory[0]['status']);
    }

    public function test_delete_sends_token_and_only_clears_selection_on_success(): void
    {
        session(['auth_token' => 'token', 'admin_active_voting_id' => 16]);
        $manager = $this->manager();
        $manager->votingId = 16;
        $manager->votingHistory = [['id_voting' => 16, 'status' => 'dibuka']];
        Http::fakeSequence()->push(['message' => 'Ditolak'], 403)->pushStatus(204);
        $manager->hapusSesiVoting(16);
        $this->assertStringContainsString('Ditolak', $manager->flashMessage);
        $this->assertSame(16, $manager->votingId);
        $this->assertSame(16, session('admin_active_voting_id'));
        $this->assertCount(1, $manager->votingHistory);
        $this->assertSame(0, $manager->loads);
        Http::assertSent(fn ($request) => $request->method() === 'DELETE' && $request->url() === 'https://backend.test/api/voting/16' && $request->hasHeader('Authorization', 'Bearer token'));

        $manager->hapusSesiVoting(16);
        $this->assertStringContainsString('berhasil dihapus', $manager->flashMessage);
        $this->assertNull($manager->votingId);
        $this->assertNull(session('admin_active_voting_id'));
        $this->assertSame([], $manager->votingHistory);
        $this->assertSame(1, $manager->loads);
    }

    public function test_delete_connection_failure_preserves_state(): void
    {
        session(['auth_token' => 'token', 'admin_active_voting_id' => 16]);
        $manager = $this->manager();
        $manager->votingId = 16;
        $manager->votingHistory = [['id_voting' => 16]];
        Http::fake(['*' => Http::failedConnection()]);
        $manager->hapusSesiVoting(16);
        $this->assertStringContainsString('Gagal menghubungi', $manager->flashMessage);
        $this->assertSame(16, $manager->votingId);
        $this->assertSame(16, session('admin_active_voting_id'));
        $this->assertCount(1, $manager->votingHistory);
        $this->assertSame(0, $manager->loads);
    }

    public function test_missing_token_or_selection_never_sends_mutations(): void
    {
        Http::fake();
        session()->forget('auth_token');
        $manager = $this->manager();
        $manager->toggleVotingStatus();
        $this->assertStringContainsString('Tidak ada sesi', $manager->flashMessage);
        $manager->votingId = 16;
        $manager->toggleVotingStatus();
        $this->assertStringContainsString('sesi login', $manager->flashMessage);
        $manager->hapusSesiVoting(16);
        $this->assertStringContainsString('sesi login', $manager->flashMessage);
        $this->assertSame(16, $manager->votingId);
        Http::assertNothingSent();
    }
}
