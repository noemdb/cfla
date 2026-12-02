<?php

namespace Tests\Feature\Attendance;

use App\Livewire\Admin\Attendance\PersonnelComponent;
use App\Models\sys\Cargo;
use App\Models\sys\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * PLAN-ASISTENCIA-001: interfaz de gestión de personal del módulo.
 */
class AttendancePersonnelTest extends TestCase
{
    use DatabaseTransactions;

    public function test_plain_user_cannot_open_personnel_page(): void
    {
        $user = User::factory()->create(['is_attendance' => false]);

        $this->actingAs($user)->get(route('admon.attendance.personnel'))->assertForbidden();
    }

    public function test_user_with_flag_can_open_personnel_page(): void
    {
        $user = User::factory()->create(['is_attendance' => true]);

        $this->actingAs($user)
            ->get(route('admon.attendance.personnel'))
            ->assertOk()
            ->assertSee('Gestión del personal');
    }

    public function test_pagination_uses_the_shared_dark_wrapper(): void
    {
        $user = User::factory()->create(['is_attendance' => true, 'work_id' => 7003]);
        $this->actingAs($user);

        Livewire::test(PersonnelComponent::class)
            ->assertSee('resultados', false)
            ->assertDontSee('wire:model="perPage"', false);
    }

    public function test_changing_search_or_page_size_resets_named_paginators(): void
    {
        $user = User::factory()->create(['is_attendance' => true, 'work_id' => 7004]);
        $this->actingAs($user);

        $component = Livewire::test(PersonnelComponent::class);
        $component->call('gotoPage', 2, 'workersPage');
        $this->assertSame(2, $component->get('paginators')['workersPage']);

        $component->set('paginate', 25);
        $this->assertSame(1, $component->get('paginators')['workersPage']);

        $component->call('gotoPage', 2, 'rolesPage');
        $this->assertSame(2, $component->get('paginators')['rolesPage']);

        $component->set('search', 'no-existe');
        $this->assertSame(1, $component->get('paginators')['rolesPage']);
        $this->assertSame(1, $component->get('paginators')['workersPage']);
    }

    public function test_admins_are_excluded_from_workers_list(): void
    {
        $user = User::factory()->create(['is_attendance' => true, 'work_id' => 7001]);
        $admin = User::factory()->admin()->create(['work_id' => 7002, 'username' => 'ADMIN-EXCLUIDO']);
        $this->actingAs($user);

        Livewire::test(PersonnelComponent::class)
            ->set('search', 'ADMIN-EXCLUIDO')
            ->assertDontSee('ADMIN-EXCLUIDO')
            ->set('search', $user->username)
            ->assertSee($user->username);
    }

    public function test_admin_can_save_worker_attendance_data(): void
    {
        $admin = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($admin);

        $worker = User::factory()->create(['work_id' => 6001]);

        Livewire::test(PersonnelComponent::class)
            ->call('editWorker', $worker->id)
            ->set('work_id', '6002')
            ->set('card_id', 'CARD-6002')
            ->set('ident', 'BIO-6002')
            ->set('number_id', 'V-6002')
            ->set('worker_order', 7)
            ->call('saveWorker');

        $worker->refresh();
        $this->assertSame(6002, (int) $worker->work_id);
        $this->assertSame('CARD-6002', $worker->card_id);
        $this->assertSame('BIO-6002', $worker->ident);
        $this->assertSame('V-6002', $worker->number_id);
        $this->assertSame(7, (int) $worker->worker_order);
    }

    public function test_worker_can_be_created_without_asking_for_a_password(): void
    {
        $admin = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($admin);

        Livewire::test(PersonnelComponent::class)
            ->set('username', 'NUEVO-EMPLEADO')
            ->set('work_id', '6009')
            ->call('saveWorker');

        $worker = User::where('username', 'NUEVO-EMPLEADO')->firstOrFail();

        $this->assertSame(6009, (int) $worker->work_id);
        $this->assertNotEmpty($worker->password);
        $this->assertFalse((bool) $worker->is_admin);
    }

    public function test_admin_can_set_employee_flags_except_professor(): void
    {
        $admin = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($admin);

        $worker = User::factory()->create(['work_id' => 6010]);

        Livewire::test(PersonnelComponent::class)
            ->call('editWorker', $worker->id)
            ->set('is_coordinacion', true)
            ->set('is_attendance', true)
            ->call('saveWorker');

        $worker->refresh();
        $this->assertFalse((bool) $worker->is_profesor);
        $this->assertTrue((bool) $worker->is_coordinacion);
        $this->assertTrue($worker->isAttendance());
        $this->assertFalse((bool) $worker->is_admin);
    }

    public function test_non_admin_cannot_enable_attendance_flag(): void
    {
        $actor = User::factory()->create(['is_attendance' => true]);
        $worker = User::factory()->create(['is_attendance' => false]);
        $this->actingAs($actor);

        Livewire::test(PersonnelComponent::class)
            ->call('editWorker', $worker->id)
            ->set('is_attendance', true)
            ->call('saveWorker');

        $worker->refresh();
        $this->assertFalse($worker->isAttendance());
        $this->assertFalse((bool) $worker->is_profesor);
    }

    public function test_professor_worker_is_read_only_in_attendance_module(): void
    {
        $admin = User::factory()->admin()->create(['is_attendance' => true]);
        $professor = User::factory()->profesor()->create(['work_id' => 6011, 'username' => 'PROFESOR-RO']);
        $this->actingAs($admin);

        Livewire::test(PersonnelComponent::class)
            ->call('editWorker', $professor->id)
            ->set('work_id', '6999')
            ->call('saveWorker')
            ->assertHasErrors('username');

        $professor->refresh();
        $this->assertSame(6011, (int) $professor->work_id);
        $this->assertTrue((bool) $professor->is_profesor);
    }

    public function test_professor_flag_cannot_be_assigned_from_attendance_module(): void
    {
        $admin = User::factory()->admin()->create(['is_attendance' => true]);
        $worker = User::factory()->create(['work_id' => 6012]);
        $this->actingAs($admin);

        Livewire::test(PersonnelComponent::class)
            ->call('editWorker', $worker->id)
            ->call('saveWorker')
            ->assertDontSee('wire:model="is_profesor"', false);

        $this->assertFalse((bool) $worker->fresh()->is_profesor);
    }

    public function test_professor_role_cannot_be_changed_or_created_here(): void
    {
        $admin = User::factory()->admin()->create(['is_attendance' => true]);
        $professor = User::factory()->profesor()->create(['work_id' => 6013]);
        $schedule = \App\Models\app\Entity\AssitSchedule::firstOrFail();
        $role = Rol::create([
            'user_id' => $professor->id,
            'area' => 'PROFESORADO',
            'rol' => 'PROFESOR',
            'descripcion' => '',
            'finicial' => now()->toDateString(),
            'ffinal' => now()->addYear()->toDateString(),
            'group' => 'imployeds',
            'status_schedule' => true,
            'assit_schedule_id' => null,
        ]);
        $this->actingAs($admin);

        Livewire::test(PersonnelComponent::class)
            ->call('editRole', $role->id)
            ->set('roleScheduleId', $schedule->id)
            ->call('saveRole')
            ->assertHasErrors('roleUserId')
            ->call('toggleRoleSchedule', $role->id);

        $this->assertNull($role->fresh()->assit_schedule_id);
        $this->assertTrue((bool) $role->fresh()->status_schedule);
    }

    public function test_professor_rows_are_shown_as_read_only(): void
    {
        $user = User::factory()->create(['is_attendance' => true, 'work_id' => 6014]);
        User::factory()->profesor()->create(['work_id' => 6015, 'username' => 'PROFESOR-VISTA']);
        $this->actingAs($user);

        Livewire::test(PersonnelComponent::class)
            ->set('search', 'PROFESOR-VISTA')
            ->assertSee('Solo lectura')
            ->assertDontSee('wire:model="is_profesor"', false);
    }

    public function test_cargo_can_be_created_and_deactivated_without_deletion(): void
    {
        $admin = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($admin);

        Livewire::test(PersonnelComponent::class)
            ->set('tab', 'cargos')
            ->set('cargoName', 'Cargo de prueba')
            ->set('cargoDescripcion', 'Descripción')
            ->call('saveCargo');

        $cargo = Cargo::where('name', 'Cargo de prueba')->firstOrFail();

        Livewire::test(PersonnelComponent::class)
            ->set('tab', 'cargos')
            ->call('toggleCargoStatus', $cargo->id);

        $this->assertSame('false', $cargo->fresh()->status);
        $this->assertNotNull(Cargo::find($cargo->id));
    }

    public function test_role_can_be_edited_for_attendance(): void
    {
        $admin = User::factory()->admin()->create(['is_attendance' => true]);
        $this->actingAs($admin);

        $worker = User::factory()->create(['work_id' => 6003]);
        $schedule = \App\Models\app\Entity\AssitSchedule::firstOrFail();
        $role = Rol::create([
            'user_id' => $worker->id,
            'area' => 'ADMINISTRACION',
            'rol' => 'ASISTENTE',
            'descripcion' => '',
            'finicial' => now()->toDateString(),
            'ffinal' => now()->addYear()->toDateString(),
            'group' => 'imployeds',
            'status_schedule' => true,
        ]);

        Livewire::test(PersonnelComponent::class)
            ->set('tab', 'roles')
            ->call('editRole', $role->id)
            ->set('roleScheduleId', $schedule->id)
            ->call('saveRole');

        $this->assertSame($schedule->id, (int) $role->fresh()->assit_schedule_id);
    }
}
