<?php

use App\Models\Tenant;
use App\Models\User;
use App\Modules\Equipos\Models\Equipo;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Tablas que a propósito no guardan un tenant obligatorio: las del framework, las que son de toda
 * la plataforma y los pivotes cuyos dos extremos ya pertenecen a un tenant.
 */
const TABLAS_SIN_TENANT_OBLIGATORIO = [
    'ajuste_plataformas', 'bahia_cliente', 'bahia_user', 'cache', 'cache_locks', 'failed_jobs', 'job_batches',
    'jobs', 'migrations', 'model_has_permissions', 'model_has_roles', 'passkeys', 'password_reset_tokens',
    'permissions', 'role_has_permissions', 'roles', 'sessions', 'tenants', 'users',
];

beforeEach(function () {
    Storage::fake('local');

    $this->tenant = Tenant::factory()->create();
    $this->otroTenant = Tenant::factory()->create();
    $this->admin = User::factory()->forTenant($this->tenant)->create();
});

test('toda tabla del negocio exige un tenant existente', function () {
    $sinTenant = collect(Schema::getTables())
        ->pluck('name')
        ->reject(fn (string $tabla) => str_starts_with($tabla, 'sqlite_') || in_array($tabla, TABLAS_SIN_TENANT_OBLIGATORIO, true))
        ->reject(function (string $tabla): bool {
            $columna = collect(Schema::getColumns($tabla))->firstWhere('name', 'tenant_id');
            $foranea = collect(Schema::getForeignKeys($tabla))
                ->contains(fn (array $llave) => $llave['columns'] === ['tenant_id'] && $llave['foreign_table'] === 'tenants');

            return $columna !== null && ! $columna['nullable'] && $foranea;
        })
        ->values()
        ->all();

    expect($sinTenant)->toBe([]);
});

test('dos tenants pueden registrar un equipo con el mismo codigo, pero no repetirlo dentro del suyo', function () {
    crearEquipo($this->otroTenant, 'EQ-0001');
    $datos = datosEquipoBase($this->tenant, ['codigo' => 'EQ-0001']);

    $this->actingAs($this->admin)->post(route('equipos.store'), $datos)->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post(route('equipos.store'), $datos)->assertSessionHasErrors('codigo');

    expect(Equipo::where('tenant_id', $this->tenant->id)->where('codigo', 'EQ-0001')->count())->toBe(1);
});

test('al editar un equipo solo choca con los codigos de su propio tenant', function () {
    crearEquipo($this->otroTenant, 'EQ-AJENO');
    crearEquipo($this->tenant, 'EQ-PROPIO');
    $equipo = crearEquipo($this->tenant, 'EQ-0001');
    $datos = datosEquipoBase($this->tenant);

    $this->actingAs($this->admin)
        ->put(route('equipos.update', $equipo), [...$datos, 'codigo' => 'EQ-PROPIO'])
        ->assertSessionHasErrors('codigo');
    $this->actingAs($this->admin)
        ->put(route('equipos.update', $equipo), [...$datos, 'codigo' => 'EQ-AJENO'])
        ->assertSessionHasNoErrors();

    expect($equipo->fresh()->codigo)->toBe('EQ-AJENO');
});

test('la importacion no choca con el codigo de un equipo de otro tenant', function () {
    crearEquipo($this->otroTenant, 'EQ-1');

    importarEquipos($this->admin, csvEquipos('SN-1,EQ-1,Digital,M1,Fluke,Manómetro,ACME,900111222,Planta,B1,Bueno,,,,,,,,'));

    expect(Equipo::where('tenant_id', $this->tenant->id)->where('codigo', 'EQ-1')->exists())->toBeTrue();
});

test('un usuario de un tenant inactivo no puede leer los indicadores ni los objetivos', function (string $ruta) {
    $usuario = User::factory()->forTenant(Tenant::factory()->inactivo()->create())->create();

    $this->actingAs($usuario)->getJson($ruta)->assertForbidden();
})->with([
    'tiempos de atencion' => '/dashboard/indicadores/tiempos-atencion',
    'desempeno de tecnicos' => '/dashboard/indicadores/desempeno-tecnicos',
    'cumplimiento' => '/dashboard/indicadores/cumplimiento',
    'objetivos' => '/dashboard/objetivos/CUMPLIMIENTO',
    'objetivos mensuales' => '/dashboard/objetivos-mensuales/DESEMPENO_TECNICOS',
]);
