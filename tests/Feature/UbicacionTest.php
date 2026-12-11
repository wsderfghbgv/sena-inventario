<?php

namespace Tests\Feature;

use App\Models\Entrada;
use App\Models\Location;
use App\Models\LocationStock;
use App\Models\Role;
use App\Models\User;
use App\Models\productos;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UbicacionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $aprendiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(PermisoSeeder::class);

        $adminRole = Role::where('nombre', Role::ADMIN)->first();
        $aprendizRole = Role::where('nombre', Role::APRENDIZ)->first();

        $this->admin = User::create([
            'name' => 'Admin SENA',
            'email' => 'admin.ubic@sena.edu.co',
            'password' => Hash::make('admin1234'),
            'rol_id' => $adminRole->id,
            'estado' => User::ESTADO_ACTIVO,
        ]);

        $this->aprendiz = User::create([
            'name' => 'Aprendiz SENA',
            'email' => 'aprendiz.ubic@sena.edu.co',
            'password' => Hash::make('aprendiz1234'),
            'rol_id' => $aprendizRole->id,
            'estado' => User::ESTADO_ACTIVO,
        ]);
    }

    /**
     * RF-013: Registrar jerarquía bodega -> zona -> estante -> nivel -> espacio con código único.
     */
    public function test_puede_registrar_jerarquia_completa_y_valida_codigo_unico(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('locations.store'), [
            'code' => 'B1',
            'name' => 'Bodega Central',
            'type' => 'bodega',
            'is_active' => 1,
        ])->assertRedirect(route('locations.index'));

        $bodega = Location::where('code', 'B1')->firstOrFail();

        $this->post(route('locations.store'), [
            'code' => 'B1-Z1',
            'name' => 'Zona Electrónica',
            'type' => 'zona',
            'parent_id' => $bodega->id,
            'grid_row' => 1,
            'grid_column' => 1,
        ])->assertRedirect(route('locations.index'));

        $zona = Location::where('code', 'B1-Z1')->firstOrFail();

        $this->post(route('locations.store'), [
            'code' => 'B1-Z1-E1',
            'name' => 'Estante A',
            'type' => 'estante',
            'parent_id' => $zona->id,
            'grid_row' => 1,
            'grid_column' => 2,
        ])->assertRedirect(route('locations.index'));

        $estante = Location::where('code', 'B1-Z1-E1')->firstOrFail();

        $this->post(route('locations.store'), [
            'code' => 'B1-Z1-E1-N1',
            'name' => 'Nivel 1',
            'type' => 'nivel',
            'parent_id' => $estante->id,
        ])->assertRedirect(route('locations.index'));

        $nivel = Location::where('code', 'B1-Z1-E1-N1')->firstOrFail();

        $this->post(route('locations.store'), [
            'code' => 'B1-Z1-E1-N1-SP1',
            'name' => 'Espacio 1',
            'type' => 'espacio',
            'parent_id' => $nivel->id,
        ])->assertRedirect(route('locations.index'));

        $espacio = Location::where('code', 'B1-Z1-E1-N1-SP1')->firstOrFail();
        $this->assertEquals(
            'Bodega Central › Zona Electrónica › Estante A › Nivel 1 › Espacio 1',
            $espacio->rutaJerarquica()
        );

        // Código duplicado debe rechazarse
        $this->post(route('locations.store'), [
            'code' => 'B1',
            'name' => 'Otra Bodega',
            'type' => 'bodega',
        ])->assertSessionHasErrors(['code']);
    }

    /**
     * RF-014 & RF-017: Confirmar entrada asigna stock a la ubicación y la consulta lo muestra.
     */
    public function test_entrada_confirmada_asocia_existencias_a_ubicacion_y_se_consulta(): void
    {
        $this->actingAs($this->admin);

        $estante = Location::create([
            'code' => 'EST-01',
            'name' => 'Estante Sensores',
            'type' => 'estante',
            'is_active' => true,
            'grid_row' => 1,
            'grid_column' => 1,
        ]);

        $producto = productos::create([
            'codigo' => 'SEN-01',
            'nombre' => 'Sensor_Ultrasonico',
            'categoria' => 'Electrónica y Robótica',
            'unidad' => 'Unidad',
            'stock' => 0,
            'estado' => 'activo',
        ]);

        $this->post(route('entradas.store'), [
            'numero' => 'E-UBIC-001',
            'fecha' => '2026-12-11',
            'hora' => '09:00',
            'ubicacion_id' => $estante->id,
            'detalles' => [
                ['producto_id' => $producto->id, 'cantidad' => 12],
            ],
        ])->assertRedirect(route('entradas.index'));

        $entrada = Entrada::where('numero', 'E-UBIC-001')->firstOrFail();

        $this->patch(route('entradas.confirmar', $entrada))
            ->assertRedirect(route('entradas.show', $entrada));

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'stock' => 12,
        ]);

        $this->assertDatabaseHas('location_stocks', [
            'ubicacion_id' => $estante->id,
            'producto_id' => $producto->id,
            'cantidad' => 12,
        ]);

        // RF-014: Consulta muestra producto y cantidad correcta en la ubicación
        $showResponse = $this->get(route('locations.show', $estante->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Sensor_Ultrasonico');
        $showResponse->assertSee('12');
    }

    /**
     * RF-015: Modificar ubicación conserva relación con movimientos históricos y evita ciclos.
     */
    public function test_modificar_ubicacion_conserva_entradas_y_bloquea_ciclos(): void
    {
        $this->actingAs($this->admin);

        $zona = Location::create([
            'code' => 'Z-01',
            'name' => 'Zona Inicial',
            'type' => 'zona',
            'is_active' => true,
        ]);

        $estante = Location::create([
            'code' => 'E-01',
            'name' => 'Estante Hijo',
            'type' => 'estante',
            'parent_id' => $zona->id,
            'is_active' => true,
        ]);

        $entrada = Entrada::create([
            'numero' => 'E-HIST-01',
            'fecha' => '2026-12-11',
            'hora' => '08:30',
            'usuario_id' => $this->admin->id,
            'ubicacion_id' => $estante->id,
            'estado' => 'confirmada',
        ]);

        // Editar estante
        $this->put(route('locations.update', $estante->id), [
            'code' => 'E-01-MOD',
            'name' => 'Estante Modificado',
            'type' => 'estante',
            'parent_id' => $zona->id,
            'grid_row' => 2,
            'grid_column' => 3,
            'is_active' => 1,
        ])->assertRedirect(route('locations.index'));

        $this->assertDatabaseHas('entradas', [
            'id' => $entrada->id,
            'ubicacion_id' => $estante->id,
        ]);

        // Intentar asignar al hijo como padre de la zona (ciclo) debe fallar
        $this->put(route('locations.update', $zona->id), [
            'code' => 'Z-01',
            'name' => 'Zona Inicial',
            'type' => 'zona',
            'parent_id' => $estante->id,
            'is_active' => 1,
        ])->assertSessionHasErrors(['parent_id']);
    }

    /**
     * RF-016: No permite inactivar ubicación con existencias; sí permite inactivar si está vacía.
     */
    public function test_no_permite_inactivar_ubicacion_con_existencias(): void
    {
        $this->actingAs($this->admin);

        $estanteConStock = Location::create([
            'code' => 'EST-STOCK',
            'name' => 'Estante Ocupado',
            'type' => 'estante',
            'is_active' => true,
        ]);

        $estanteVacio = Location::create([
            'code' => 'EST-VACIO',
            'name' => 'Estante Libre',
            'type' => 'estante',
            'is_active' => true,
        ]);

        $producto = productos::create([
            'codigo' => 'PROD-ST',
            'nombre' => 'Cable_UTP',
            'categoria' => 'Periféricos y Conectividad',
            'unidad' => 'Unidad',
            'stock' => 5,
            'estado' => 'activo',
        ]);

        LocationStock::create([
            'ubicacion_id' => $estanteConStock->id,
            'producto_id' => $producto->id,
            'cantidad' => 5,
        ]);

        // Intento vía cambiarEstado debe ser bloqueado
        $this->patch(route('locations.estado', $estanteConStock->id))
            ->assertSessionHas('error');
        $this->assertTrue($estanteConStock->fresh()->is_active);

        // Intento vía update debe fallar validación
        $this->put(route('locations.update', $estanteConStock->id), [
            'code' => 'EST-STOCK',
            'name' => 'Estante Ocupado',
            'type' => 'estante',
            'is_active' => 0,
        ])->assertSessionHasErrors(['is_active']);
        $this->assertTrue($estanteConStock->fresh()->is_active);

        // Estante vacío sí se puede inactivar
        $this->patch(route('locations.estado', $estanteVacio->id))
            ->assertSessionHas('success');
        $this->assertFalse($estanteVacio->fresh()->is_active);

        // No permite registrar entrada en ubicación inactiva
        $this->post(route('entradas.store'), [
            'numero' => 'E-INACT-01',
            'fecha' => '2026-12-11',
            'hora' => '10:00',
            'ubicacion_id' => $estanteVacio->id,
            'detalles' => [
                ['producto_id' => $producto->id, 'cantidad' => 1],
            ],
        ])->assertSessionHasErrors(['ubicacion_id']);
    }

    /**
     * RF-018 & RF-019: Plano 2D refleja ubicaciones/productos y traslados conservan stock global.
     */
    public function test_plano_2d_y_traslado_conservan_stock_global(): void
    {
        $this->actingAs($this->admin);

        $origen = Location::create([
            'code' => 'Z1-E1',
            'name' => 'Estante Origen',
            'type' => 'estante',
            'is_active' => true,
            'grid_row' => 1,
            'grid_column' => 1,
        ]);

        $destino = Location::create([
            'code' => 'Z1-E2',
            'name' => 'Estante Destino',
            'type' => 'estante',
            'is_active' => true,
            'grid_row' => 1,
            'grid_column' => 2,
        ]);

        $producto = productos::create([
            'codigo' => 'OSC-01',
            'nombre' => 'Osciloscopio_Digital',
            'categoria' => 'Equipos de Medición',
            'unidad' => 'Unidad',
            'stock' => 10,
            'estado' => 'activo',
        ]);

        LocationStock::create([
            'ubicacion_id' => $origen->id,
            'producto_id' => $producto->id,
            'cantidad' => 10,
        ]);

        // RF-018: Plano 2D carga y muestra nodos registrados
        $planoResponse = $this->get(route('locations.plano'));
        $planoResponse->assertStatus(200);
        $planoResponse->assertSee('Estante Origen');
        $planoResponse->assertSee('Estante Destino');
        $planoResponse->assertSee('Osciloscopio_Digital');

        // Trasladar más de lo disponible debe fallar
        $this->post(route('traslados.store'), [
            'origen_id' => $origen->id,
            'destino_id' => $destino->id,
            'producto_id' => $producto->id,
            'cantidad' => 15,
        ])->assertSessionHasErrors(['cantidad']);

        // Traslado válido de 4 unidades
        $this->post(route('traslados.store'), [
            'origen_id' => $origen->id,
            'destino_id' => $destino->id,
            'producto_id' => $producto->id,
            'cantidad' => 4,
            'observaciones' => 'Reorganización de laboratorio',
        ])->assertRedirect(route('traslados.index'));

        $this->assertDatabaseHas('location_stocks', [
            'ubicacion_id' => $origen->id,
            'producto_id' => $producto->id,
            'cantidad' => 6,
        ]);

        $this->assertDatabaseHas('location_stocks', [
            'ubicacion_id' => $destino->id,
            'producto_id' => $producto->id,
            'cantidad' => 4,
        ]);

        // Stock global NO cambia y la suma por ubicaciones iguala al global
        $productoFresco = $producto->fresh();
        $sumaUbicaciones = (int) LocationStock::where('producto_id', $producto->id)->sum('cantidad');
        $this->assertEquals(10, $productoFresco->stock);
        $this->assertEquals($productoFresco->stock, $sumaUbicaciones);

        // Queda registro en traslados y auditorías
        $this->assertDatabaseHas('traslados', [
            'origen_id' => $origen->id,
            'destino_id' => $destino->id,
            'producto_id' => $producto->id,
            'cantidad' => 4,
            'usuario_id' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('auditorias', [
            'accion' => 'TRASLADAR_EXISTENCIAS',
            'modulo' => 'Ubicaciones',
        ]);
    }

    /**
     * RF-022 + RF-019: Aprendiz puede consultar plano y traslados, pero no crear traslados.
     */
    public function test_aprendiz_puede_ver_plano_pero_no_realizar_traslados(): void
    {
        $this->actingAs($this->aprendiz);

        $this->get(route('locations.plano'))->assertStatus(200);
        $this->get(route('traslados.index'))->assertStatus(200);
        $this->get(route('traslados.create'))->assertStatus(403);
    }
}
