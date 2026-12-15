<?php

namespace Tests\Feature;

use App\Models\SolicitudReferencia;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolSoloLecturaTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($rol);

        return $user;
    }

    private function solicitud(): SolicitudReferencia
    {
        return SolicitudReferencia::create([
            'fecha' => '2026-11-03', 'hora' => '09:00', 'primer_nombre' => 'Ana', 'primer_apellido' => 'Prueba',
            'genero' => 'F', 'edad' => 35, 'tipo_documento' => 'CC', 'numero_documento' => '123456',
            'eps' => 'SANITAS EPS', 'municipio_capita' => 'Cali', 'especialidad_requerida' => 'Medicina Interna',
            'servicio_ubicacion_actual' => 'URGENCIAS', 'resumen_historia_clinica' => 'Resumen.',
            'institucion_remitente' => 'Clínica A', 'estado' => 'pendiente',
        ]);
    }

    public function test_solo_lectura_puede_consultar_las_pantallas(): void
    {
        $user = $this->usuario('solo-lectura');
        $solicitud = $this->solicitud();

        $this->actingAs($user)->getJson('/api/solicitudes-referencia')->assertOk();
        $this->actingAs($user)->getJson("/api/solicitudes-referencia/{$solicitud->id}")->assertOk();
        $this->actingAs($user)->getJson('/api/informes?desde=2026-11-01&hasta=2026-11-30')->assertOk();
        $this->actingAs($user)->getJson('/api/inbox')->assertOk();
    }

    public function test_solo_lectura_no_puede_modificar_ni_exportar(): void
    {
        $user = $this->usuario('solo-lectura');
        $solicitud = $this->solicitud();

        foreach (['aceptar', 'negar', 'eliminar', 'cambiar-estado', 'notas', 'servicio', 'completado', 'solicitar-evolucion', 'evoluciones/vistas'] as $accion) {
            $this->actingAs($user)->postJson("/api/solicitudes-referencia/{$solicitud->id}/{$accion}")->assertForbidden();
        }

        $this->actingAs($user)->postJson('/api/solicitudes-referencia/exportar')->assertForbidden();
        $this->actingAs($user)->getJson('/api/informes/exportar')->assertForbidden();
        $this->actingAs($user)->getJson('/api/informes/exportar-base')->assertForbidden();
        $this->actingAs($user)->postJson('/api/inbox/sincronizar')->assertForbidden();
        $this->actingAs($user)->postJson('/api/clinicas', [])->assertForbidden();

        $this->assertNotNull(SolicitudReferencia::find($solicitud->id));
    }

    public function test_el_personal_de_referencia_conserva_sus_permisos_de_escritura(): void
    {
        $user = $this->usuario('medico');
        $solicitud = $this->solicitud();

        $this->actingAs($user)->postJson("/api/solicitudes-referencia/{$solicitud->id}/eliminar")->assertOk();
    }
}
