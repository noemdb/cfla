<?php

namespace Tests\Feature\Attendance;

use App\Livewire\Admin\Attendance\ImportComponent;
use App\Models\app\Entity\AssitAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001 · Fase 2. Superficie HTTP y Livewire de la importación.
 */
class AttendanceImportUiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_plain_user_cannot_open_import_page(): void
    {
        $user = User::factory()->create(['is_attendance' => false]);

        $this->actingAs($user)->get(route('admon.attendance.import'))->assertForbidden();
    }

    public function test_user_with_flag_can_open_import_page(): void
    {
        $user = User::factory()->create(['is_attendance' => true]);

        $this->actingAs($user)->get(route('admon.attendance.import'))->assertOk();
    }

    public function test_preview_button_does_not_use_livewires_internal_upload_method(): void
    {
        $user = User::factory()->create(['is_attendance' => true]);

        $this->actingAs($user)
            ->get(route('admon.attendance.import'))
            ->assertSee('wire:click="generatePreview"', false)
            ->assertDontSee('wire:click="upload"', false);
    }

    public function test_livewire_preview_does_not_write_and_confirm_does(): void
    {
        $user = User::factory()->create(['work_id' => 1024, 'is_attendance' => true]);
        $this->actingAs($user);

        $csv = "usuario,work_id,tarjeta,fecha,hora,entrada,codigo\n"
            . "'CCORTEZ,1024,T-77,2026-11-20,08:05:00,IN,30038\n";

        Livewire::test(ImportComponent::class)
            ->set('file', UploadedFile::fake()->createWithContent('marcajes.csv', $csv))
            ->call('generatePreview')
            ->assertSet('counts.accepted', 1);

        $this->assertSame(0, AssitAttendance::where('work_id', '1024')->count());

        Livewire::test(ImportComponent::class)
            ->set('file', UploadedFile::fake()->createWithContent('marcajes.csv', $csv))
            ->call('generatePreview')
            ->call('confirm')
            ->assertSet('message', 'Lote procesado: 1 marcaciones insertadas, 0 duplicadas y 0 rechazadas.');

        $this->assertSame(1, AssitAttendance::where('work_id', '1024')->count());
    }
}
