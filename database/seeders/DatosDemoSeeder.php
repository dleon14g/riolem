<?php

namespace Database\Seeders;

use App\Models\Alerta;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Insumo;
use App\Models\MovimientoStock;
use App\Models\Notificacion;
use App\Models\Pedido;
use App\Models\PedidoHistorial;
use App\Models\TipoPrenda;
use App\Models\User;
use App\Services\ConsumoInsumos;
use App\Services\DetectorAlertas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Datos de demostración para probar todo el sistema.
 *
 * Carga usuarios, clientes, insumos con movimientos, recetas, pedidos en
 * todos los estados (con historial y consumo de insumos) y alertas. Las fechas se calculan a partir del día
 * en que se ejecuta, así siempre hay pedidos para hoy, demorados y
 * entregas repartidas en los últimos seis meses.
 *
 * Uso:  php artisan db:seed --class=DatosDemoSeeder
 *
 * No forma parte de DatabaseSeeder a propósito: una instalación real
 * para el cliente no debe llevar datos inventados.
 */
class DatosDemoSeeder extends Seeder
{
    private User $admin;

    /** Administradores y responsables activos (registran pedidos y entregas). */
    private Collection $gestion;

    /** Operarios activos (mueven la producción). */
    private Collection $operarios;

    private Collection $tiposPrenda;

    /** Telas disponibles: nombre => id. */
    private Collection $telas;

    /** Telas con las que se suele hacer cada prenda (se elige una al azar). */
    private const TELAS_POR_PRENDA = [
        'Remera' => ['Tela jersey negra', 'Tela algodón blanca'],
        'Pantalón' => ['Tela gabardina azul marino'],
        'Buzo' => ['Tela polar gris'],
        'Campera' => ['Tela gabardina azul marino', 'Tela polar gris'],
        'Camisa' => ['Tela algodón blanca'],
        'Vestido' => ['Tela algodón blanca', 'Tela jersey negra'],
        'Pollera' => ['Tela gabardina azul marino'],
        'Short' => ['Tela gabardina azul marino'],
        'Delantal' => ['Tela gabardina azul marino', 'Tela algodón blanca'],
        'Uniforme' => ['Tela gabardina azul marino'],
    ];

    private const COLORES = ['Blanco', 'Negro', 'Azul marino', 'Gris melange', 'Bordó', 'Verde inglés', 'Celeste', 'Rojo'];

    private const OBSERVACIONES_PEDIDO = [
        'Bordar el logo en el pecho izquierdo.',
        'El cliente trae la tela.',
        'Entregar en dos tandas si se puede.',
        'Estampa con número en la espalda.',
        'Llamar antes de entregar.',
        'Mismo modelo que el pedido anterior.',
    ];

    private const OBSERVACIONES_PRODUCCION = [
        'Se cortaron todas las piezas.',
        'Falta confirmar con el cliente el color de los vivos.',
        'Se terminó la primera tanda.',
        'Se cambió la aguja de la recta y se retomó.',
        'Se usó tela de reserva por una diferencia de tono.',
    ];

    /** Marca en el historial donde va el detalle del consumo de insumos. */
    private const MARCA_CONSUMO = '__consumo__';

    private const MOTIVOS_PAUSA = [
        'Falta tela, el proveedor entrega esta semana.',
        'Se rompió la overlock, esperando el service.',
        'El cliente pidió cambiar el color de los botones.',
        'Esperando que el cliente confirme los talles.',
    ];

    public function run(): void
    {
        if (Cliente::where('nombre', 'Valeria')->where('apellido', 'Sosa')->exists()) {
            $this->command->warn('Los datos de demostración ya estaban cargados; no se agregó nada.');
            $this->command->warn('Para empezar de cero: php artisan migrate:fresh --seed y después volvé a correr este seeder.');

            return;
        }

        // Semilla fija: cada ejecución genera los mismos datos (relativos a hoy).
        mt_srand(2026);

        $this->call([TipoPrendaSeeder::class, InsumoSeeder::class]);

        $resumen = DB::transaction(function () {
            $this->crearUsuarios();
            $clientes = $this->crearClientes();
            // Insumos y recetas antes que los pedidos: los que están en producción consumen stock.
            $insumos = $this->crearInsumosConMovimientos();
            $this->call(RecetaSeeder::class);
            $this->telas = Insumo::telas()->pluck('id', 'nombre');
            $pedidos = $this->crearPedidos($clientes);
            $this->crearAlertasHistoricas($pedidos);
            $this->prepararAlertaEnVivo();

            return [$clientes->count(), $pedidos->count(), $insumos];
        });

        $alertasNuevas = $this->detectarAlertasSinNotificar();

        [$cantidadClientes, $cantidadPedidos, $cantidadInsumos] = $resumen;

        $this->command->info("Datos de demostración cargados: {$cantidadClientes} clientes, {$cantidadPedidos} pedidos, {$cantidadInsumos} insumos con movimientos y {$alertasNuevas} alertas activas nuevas.");
        $this->command->info('Usuarios nuevos (contraseña demo1234): laura@riolem.test (responsable), marcos@riolem.test y sofia@riolem.test (operarios), jorge@riolem.test (operario inactivo).');
    }

    // ------------------------------------------------------------------
    // Usuarios y clientes
    // ------------------------------------------------------------------

    private function crearUsuarios(): void
    {
        $this->admin = User::where('rol', User::ROL_ADMINISTRADOR)->where('activo', true)->orderBy('id')->firstOrFail();

        $nuevos = [
            ['name' => 'Laura', 'apellido' => 'Gómez', 'email' => 'laura@riolem.test', 'rol' => User::ROL_RESPONSABLE, 'activo' => true],
            ['name' => 'Marcos', 'apellido' => 'Díaz', 'email' => 'marcos@riolem.test', 'rol' => User::ROL_OPERARIO, 'activo' => true],
            ['name' => 'Sofía', 'apellido' => 'Ruiz', 'email' => 'sofia@riolem.test', 'rol' => User::ROL_OPERARIO, 'activo' => true],
            ['name' => 'Jorge', 'apellido' => 'Paz', 'email' => 'jorge@riolem.test', 'rol' => User::ROL_OPERARIO, 'activo' => false],
        ];

        foreach ($nuevos as $datos) {
            // El cast 'hashed' del modelo cifra la contraseña.
            User::firstOrCreate(['email' => $datos['email']], $datos + ['password' => 'demo1234']);
        }

        $this->gestion = User::whereIn('rol', [User::ROL_ADMINISTRADOR, User::ROL_RESPONSABLE])->where('activo', true)->get();
        $this->operarios = User::where('rol', User::ROL_OPERARIO)->where('activo', true)->get();

        if ($this->operarios->isEmpty()) {
            $this->operarios = $this->gestion;
        }

        $this->tiposPrenda = TipoPrenda::activos()->get();
    }

    private function crearClientes(): Collection
    {
        $datos = [
            ['Valeria', 'Sosa', '11 5823-4410', 'Av. Rivadavia 4520, Caballito', 'Encarga los uniformes del colegio donde trabaja.'],
            ['Martín', 'Fernández', '11 6234-1187', 'Thames 1350, Palermo', 'Tiene una marca de ropa urbana: remeras y buzos.'],
            ['Graciela', 'Romero', '11 4567-9032', 'Av. San Martín 2880, Villa del Parque', null],
            ['Diego', 'Acosta', '11 5512-7764', 'Lavalle 1720, San Nicolás', 'Restaurante: delantales y chaquetas para el personal.'],
            ['Carolina', 'Medina', '11 6789-3321', 'Juramento 2245, Belgrano', null],
            ['Federico', 'Álvarez', '11 3345-8890', 'Av. Mitre 950, Avellaneda', 'Club de fútbol infantil: equipos completos.'],
            ['Lucía', 'Herrera', '11 5098-1123', 'Gascón 640, Almagro', null],
            ['Pablo', 'Giménez', '11 4433-6650', 'Av. Corrientes 5100, Villa Crespo', 'Prefiere que lo contacten por WhatsApp.'],
            ['Mariana', 'Castro', '11 6120-4478', 'Moreno 3120, Balvanera', null],
            ['Ricardo', 'Morales', '11 3876-2209', 'Av. Eva Perón 3500, Flores', null],
            ['Natalia', 'Pereyra', '11 5541-8873', 'Cuenca 2900, Villa del Parque', 'Pide ajustes y arreglos seguido.'],
            ['Gustavo', 'Ortiz', '11 4290-7716', 'Av. Directorio 1800, Parque Chacabuco', null],
            ['Florencia', 'Silva', '11 6672-0945', 'Billinghurst 980, Palermo', null],
            ['Hernán', 'Benítez', '11 3198-5562', 'Av. Hipólito Yrigoyen 8400, Lomas de Zamora', 'Empresa de limpieza: uniformes de trabajo.'],
            ['Paula', 'Rojas', '11 5704-3398', 'Av. Cabildo 3300, Núñez', null],
            ['Sebastián', 'Molina', '11 4815-2276', 'Bolívar 1100, San Telmo', null],
            ['Daniela', 'Ruiz', null, null, 'Cliente nueva, todavía sin datos de contacto completos.'],
            ['Javier', 'Torres', '11 6390-7751', 'Av. La Plata 1650, Boedo', null],
        ];

        $hace = today()->subMonths(10);

        return collect($datos)->map(function (array $fila, int $indice) use ($hace) {
            $alta = $hace->copy()->addDays($indice * 4)->setTime(10, 0);

            return Cliente::forceCreate([
                'nombre' => $fila[0],
                'apellido' => $fila[1],
                'telefono' => $fila[2],
                'direccion' => $fila[3],
                'observaciones' => $fila[4],
                'created_at' => $alta,
                'updated_at' => $alta,
            ]);
        });
    }

    // ------------------------------------------------------------------
    // Pedidos
    // ------------------------------------------------------------------

    private function crearPedidos(Collection $clientes): Collection
    {
        $hoy = today();
        $especificaciones = [];

        // Entregados repartidos en los últimos seis meses (para estadísticas).
        foreach ([5 => 4, 4 => 4, 3 => 4, 2 => 4, 1 => 3, 0 => 2] as $mesesAtras => $cantidad) {
            $inicioMes = $hoy->copy()->subMonthsNoOverflow($mesesAtras)->startOfMonth();
            $finMes = $mesesAtras === 0 ? $hoy->copy() : $inicioMes->copy()->endOfMonth()->startOfDay();
            $diasDelMes = (int) $inicioMes->diffInDays($finMes);

            for ($i = 0; $i < $cantidad; $i++) {
                $entrega = $inicioMes->copy()->addDays(mt_rand(0, max(0, $diasDelMes)));
                // Desvío en días: negativo = se entregó antes, positivo = tarde.
                $desvio = $this->elegir([-3, -2, -1, 0, 0, 0, 1, 2, 4, 7]);
                $estimada = $entrega->copy()->subDays($desvio);

                $especificaciones[] = [
                    'estado' => Pedido::ESTADO_ENTREGADO,
                    'estimada' => $estimada,
                    'registrado' => $estimada->copy()->subDays(mt_rand(8, 20)),
                    'entrega' => $entrega,
                ];
            }
        }

        // Entregado hoy, un día tarde (aparece en "Entregados hoy").
        $especificaciones[] = [
            'estado' => Pedido::ESTADO_ENTREGADO,
            'estimada' => $hoy->copy()->subDay(),
            'registrado' => $hoy->copy()->subDays(12),
            'entrega' => $hoy->copy(),
        ];

        // Pedidos en curso: [estado, días hasta la fecha estimada (negativo = vencida), motivo de pausa].
        $enCurso = [
            [Pedido::ESTADO_FINALIZADO, 0, null],
            [Pedido::ESTADO_FINALIZADO, 1, null],
            [Pedido::ESTADO_FINALIZADO, -2, null],
            [Pedido::ESTADO_FINALIZADO, 3, null],
            [Pedido::ESTADO_EN_PRODUCCION, 0, null],
            [Pedido::ESTADO_EN_PRODUCCION, -4, null],
            [Pedido::ESTADO_EN_PRODUCCION, 2, null],
            [Pedido::ESTADO_EN_PRODUCCION, 5, null],
            [Pedido::ESTADO_EN_PRODUCCION, 8, null],
            [Pedido::ESTADO_EN_PRODUCCION, 12, null],
            [Pedido::ESTADO_PAUSADO, -2, 'Se rompió la overlock, esperando el service.'],
            [Pedido::ESTADO_PAUSADO, 6, 'Falta tela, el proveedor entrega esta semana.'],
            [Pedido::ESTADO_PAUSADO, 10, 'Esperando que el cliente confirme los talles.'],
            [Pedido::ESTADO_PENDIENTE, 0, null],
            [Pedido::ESTADO_PENDIENTE, -6, null],
            [Pedido::ESTADO_PENDIENTE, -1, null],
            [Pedido::ESTADO_PENDIENTE, 5, null],
            [Pedido::ESTADO_PENDIENTE, 9, null],
            [Pedido::ESTADO_PENDIENTE, 14, null],
            [Pedido::ESTADO_PENDIENTE, 20, null],
        ];

        foreach ($enCurso as [$estado, $dias, $motivo]) {
            $estimada = $hoy->copy()->addDays($dias);
            $registrado = $estimada->copy()->subDays(mt_rand(7, 14));
            $tope = $hoy->copy()->subDays(mt_rand(1, 4));

            $especificaciones[] = [
                'estado' => $estado,
                'estimada' => $estimada,
                'registrado' => $registrado->lessThan($tope) ? $registrado : $tope,
                'motivoPausa' => $motivo,
            ];
        }

        // Cancelados.
        foreach ([95, 60, 25] as $diasAtras) {
            $registrado = $hoy->copy()->subDays($diasAtras);
            $especificaciones[] = [
                'estado' => Pedido::ESTADO_CANCELADO,
                'estimada' => $registrado->copy()->addDays(12),
                'registrado' => $registrado,
            ];
        }

        // Orden cronológico para que los números de pedido sigan las fechas.
        usort($especificaciones, fn ($a, $b) => $a['registrado'] <=> $b['registrado']);

        // Algunos clientes compran mucho más que otros (top clientes).
        $pesos = [6, 5, 4, 4, 3, 2, 2, 2, 2, 1, 1, 1, 1, 1, 1, 1, 0, 1];
        $bolsa = [];
        foreach ($clientes->values() as $indice => $cliente) {
            for ($i = 0; $i < ($pesos[$indice] ?? 1); $i++) {
                $bolsa[] = $cliente;
            }
        }

        return collect($especificaciones)->map(
            fn (array $especificacion) => $this->crearPedido($this->elegir($bolsa), $especificacion)
        );
    }

    private function crearPedido(Cliente $cliente, array $especificacion): Pedido
    {
        $estado = $especificacion['estado'];
        $registrador = $this->elegir($this->gestion);
        $eventos = [];

        $momento = $this->conHora($especificacion['registrado']);
        $eventos[] = [$momento, $registrador, null, Pedido::ESTADO_PENDIENTE, 'Pedido registrado.'];

        if ($estado === Pedido::ESTADO_CANCELADO) {
            $eventos[] = [$this->conHora($momento->copy()->addDays(mt_rand(1, 5))), $registrador, Pedido::ESTADO_PENDIENTE, Pedido::ESTADO_CANCELADO, 'Pedido cancelado.'];
        }

        $pasaPorProduccion = in_array($estado, [Pedido::ESTADO_EN_PRODUCCION, Pedido::ESTADO_PAUSADO, Pedido::ESTADO_FINALIZADO, Pedido::ESTADO_ENTREGADO], true);

        if ($pasaPorProduccion) {
            $operario = $this->elegir($this->operarios);
            $cursor = $momento->copy()->addDays(mt_rand(1, 3))->setTime(mt_rand(8, 11), mt_rand(0, 59));
            $eventos[] = [$cursor, $operario, Pedido::ESTADO_PENDIENTE, Pedido::ESTADO_EN_PRODUCCION, 'Cambio de estado: Pendiente → En producción.'];

            // Los pedidos que siguen en curso tienen sus insumos descontados por receta.
            if (in_array($estado, [Pedido::ESTADO_EN_PRODUCCION, Pedido::ESTADO_PAUSADO], true)) {
                $eventos[] = [$cursor->copy()->addMinutes(2), $operario, null, null, self::MARCA_CONSUMO];
            }

            if (mt_rand(1, 3) === 1) {
                $cursor = $cursor->copy()->addHours(mt_rand(2, 6));
                $eventos[] = [$cursor, $operario, null, null, 'Observación de producción: '.$this->elegir(self::OBSERVACIONES_PRODUCCION)];
            }

            // Algunos pedidos tuvieron una pausa en el medio.
            if ($estado !== Pedido::ESTADO_PAUSADO && mt_rand(1, 4) === 1) {
                $cursor = $cursor->copy()->addDay()->setTime(mt_rand(9, 16), mt_rand(0, 59));
                $eventos[] = [$cursor, $operario, Pedido::ESTADO_EN_PRODUCCION, Pedido::ESTADO_PAUSADO, 'Cambio de estado: En producción → Pausado.'];
                $eventos[] = [$cursor->copy()->addMinutes(3), $operario, null, null, 'Observación de producción: '.$this->elegir(self::MOTIVOS_PAUSA)];
                $cursor = $cursor->copy()->addDays(mt_rand(1, 2))->setTime(mt_rand(8, 12), mt_rand(0, 59));
                $eventos[] = [$cursor, $operario, Pedido::ESTADO_PAUSADO, Pedido::ESTADO_EN_PRODUCCION, 'Cambio de estado: Pausado → En producción.'];
            }

            if ($estado === Pedido::ESTADO_PAUSADO) {
                $cursor = $cursor->copy()->addDays(mt_rand(1, 2))->setTime(mt_rand(9, 16), mt_rand(0, 59));
                $eventos[] = [$cursor, $operario, Pedido::ESTADO_EN_PRODUCCION, Pedido::ESTADO_PAUSADO, 'Cambio de estado: En producción → Pausado.'];
                $eventos[] = [$cursor->copy()->addMinutes(3), $operario, null, null, 'Observación de producción: '.($especificacion['motivoPausa'] ?? $this->elegir(self::MOTIVOS_PAUSA))];
            }

            if (in_array($estado, [Pedido::ESTADO_FINALIZADO, Pedido::ESTADO_ENTREGADO], true)) {
                $referencia = $estado === Pedido::ESTADO_ENTREGADO ? $especificacion['entrega'] : today();
                $fin = $this->conHora($referencia->copy()->subDays(mt_rand(0, 2)));
                if ($fin->lessThanOrEqualTo($cursor)) {
                    $fin = $cursor->copy()->addHours(3);
                }
                $eventos[] = [$fin, $operario, Pedido::ESTADO_EN_PRODUCCION, Pedido::ESTADO_FINALIZADO, 'Cambio de estado: En producción → Finalizado.'];
            }

            if ($estado === Pedido::ESTADO_ENTREGADO) {
                $eventos[] = [$this->conHora($especificacion['entrega']), $this->elegir($this->gestion), Pedido::ESTADO_FINALIZADO, Pedido::ESTADO_ENTREGADO, 'Pedido entregado al cliente.'];
            }
        }

        $eventos = $this->ordenarMomentos($eventos);

        $pedido = Pedido::forceCreate([
            'cliente_id' => $cliente->id,
            'user_id' => $registrador->id,
            'fecha_estimada_entrega' => $especificacion['estimada']->toDateString(),
            'fecha_entrega' => $estado === Pedido::ESTADO_ENTREGADO ? $especificacion['entrega']->toDateString() : null,
            'estado' => $estado,
            'observaciones' => mt_rand(1, 3) === 1 ? $this->elegir(self::OBSERVACIONES_PEDIDO) : null,
            'created_at' => $eventos[0][0],
            'updated_at' => $eventos[array_key_last($eventos)][0],
        ]);

        $pedido->items()->createMany($this->generarItems());

        foreach ($eventos as $indice => [$cuando, $usuario, , , $descripcion]) {
            if ($descripcion === self::MARCA_CONSUMO) {
                $detalle = $this->consumirInsumos($pedido, $usuario, $cuando);
                if ($detalle === null) {
                    unset($eventos[$indice]);
                } else {
                    $eventos[$indice][4] = $detalle;
                }
            }
        }

        foreach ($eventos as [$cuando, $usuario, $anterior, $nuevo, $descripcion]) {
            PedidoHistorial::forceCreate([
                'pedido_id' => $pedido->id,
                'user_id' => $usuario->id,
                'estado_anterior' => $anterior,
                'estado_nuevo' => $nuevo,
                'descripcion' => $descripcion,
                'created_at' => $cuando,
                'updated_at' => $cuando,
            ]);
        }

        return $pedido;
    }

    /**
     * Líneas de prenda al azar (talle acorde al tipo de prenda).
     *
     * @return array<int, array<string, mixed>>
     */
    private function generarItems(): array
    {
        $items = [];
        $cantidadLineas = $this->elegir([1, 1, 2, 2, 3]);

        for ($i = 0; $i < $cantidadLineas; $i++) {
            $tipo = $this->elegir($this->tiposPrenda);
            $esPorMayor = in_array($tipo->nombre, ['Uniforme', 'Delantal'], true);

            $talle = match (true) {
                in_array($tipo->nombre, ['Pantalón', 'Pollera', 'Short'], true) => $this->elegir(['38', '40', '42', '44', '46']),
                $tipo->nombre === 'Delantal' => $this->elegir(['Único', 'M', 'L']),
                default => $this->elegir(['S', 'M', 'M', 'L', 'L', 'XL', '8', '10', '12']),
            };

            // De vez en cuando el cliente trae la tela.
            $telasPosibles = collect(self::TELAS_POR_PRENDA[$tipo->nombre] ?? [])->map(fn ($nombre) => $this->telas[$nombre] ?? null)->filter();
            $traeCliente = $telasPosibles->isEmpty() || mt_rand(1, 10) === 1;

            $items[] = [
                'tipo_prenda_id' => $tipo->id,
                'tela_id' => $traeCliente ? null : $this->elegir($telasPosibles),
                'tela_cliente' => $traeCliente,
                'talle' => $talle,
                'color' => $this->elegir(self::COLORES),
                'cantidad' => $esPorMayor ? mt_rand(8, 40) : mt_rand(1, 12),
            ];
        }

        return $items;
    }

    // ------------------------------------------------------------------
    // Stock
    // ------------------------------------------------------------------

    /**
     * Crea insumos nuevos con su historial de ingresos y egresos de los
     * últimos tres meses. La cantidad disponible final sale de sumar los
     * movimientos, así el historial siempre cierra con el stock.
     */
    private function crearInsumosConMovimientos(): int
    {
        // [nombre, categoría, unidad, stock inicial, mínimo, cantidad final forzada (null = libre)]
        $definiciones = [
            ['Tela gabardina azul marino', 'Tela', 'm', 120, 15, null],
            ['Tela polar gris', 'Tela', 'm', 60, 10, 6],
            ['Friselina', 'Entretela', 'm', 40, 5, null],
            ['Elástico 2cm', 'Avíos', 'm', 150, 20, 12.5],
            ['Hilo poliéster negro', 'Hilo', 'u', 24, 4, null],
            ['Etiquetas bordadas', 'Avíos', 'u', 500, 100, 0],
            ['Botones 20mm', 'Avíos', 'u', 400, 40, null],
            ['Cierre 50cm', 'Avíos', 'u', 30, 6, null],
            ['Vivo reflectivo', 'Avíos', 'm', 80, 0, null],
        ];

        foreach ($definiciones as [$nombre, $categoria, $unidad, $inicial, $minimo, $final]) {
            $enteros = $unidad === 'u';
            $insumo = Insumo::create([
                'nombre' => $nombre,
                'categoria' => $categoria,
                'unidad' => $unidad,
                'cantidad_disponible' => 0,
                'stock_minimo' => $minimo,
            ]);

            $cantidad = 0.0;
            $fecha = today()->subDays(95)->setTime(9, 30);
            $limite = now()->subDays(2);

            $this->registrarMovimiento($insumo, MovimientoStock::TIPO_INGRESO, $inicial, 'Stock inicial', $fecha);
            $cantidad += $inicial;

            $pasos = mt_rand(6, 10);

            for ($paso = 0; $paso < $pasos; $paso++) {
                $fecha = $fecha->copy()->addDays(mt_rand(6, 11))->setTime(mt_rand(8, 18), mt_rand(0, 59));
                if ($fecha->greaterThan($limite)) {
                    break;
                }

                if ($final === null && $minimo > 0 && $cantidad < $minimo * 2) {
                    $reposicion = $this->redondear($inicial * mt_rand(50, 80) / 100, $enteros);
                    $this->registrarMovimiento($insumo, MovimientoStock::TIPO_INGRESO, $reposicion, 'Compra a proveedor', $fecha);
                    $cantidad += $reposicion;

                    continue;
                }

                $egreso = min($cantidad, $this->redondear($inicial * mt_rand(8, 18) / 100, $enteros));
                if ($egreso > 0) {
                    $this->registrarMovimiento($insumo, MovimientoStock::TIPO_EGRESO, $egreso, 'Retiro para producción', $fecha);
                    $cantidad -= $egreso;
                }
            }

            // Cierre: forzar el stock bajo pedido o asegurar que quede sobre el mínimo.
            $cierre = now()->subDay()->setTime(mt_rand(9, 17), mt_rand(0, 59));
            if ($final !== null && abs($cantidad - $final) > 0.001) {
                $tipo = $cantidad > $final ? MovimientoStock::TIPO_EGRESO : MovimientoStock::TIPO_INGRESO;
                $this->registrarMovimiento($insumo, $tipo, abs($cantidad - $final), 'Ajuste por inventario', $cierre);
                $cantidad = $final;
            } elseif ($final === null && $minimo > 0 && $cantidad <= $minimo) {
                $reposicion = $this->redondear($inicial * 0.6, $enteros);
                $this->registrarMovimiento($insumo, MovimientoStock::TIPO_INGRESO, $reposicion, 'Compra a proveedor', $cierre);
                $cantidad += $reposicion;
            }

            $insumo->update(['cantidad_disponible' => round($cantidad, 2)]);
        }

        return count($definiciones);
    }

    /**
     * Descuenta los insumos de la receta del pedido con fecha $cuando, como
     * haría ConsumoInsumos al pasarlo a producción. Si no alcanza el stock
     * registra antes una compra por lo que falta más un margen, para que el
     * demo no quede trabado sin insumos. Devuelve el texto para el
     * historial, o null si ninguna prenda tiene receta.
     */
    private function consumirInsumos(Pedido $pedido, User $usuario, Carbon $cuando): ?string
    {
        $necesidades = app(ConsumoInsumos::class)->necesidades($pedido);
        if ($necesidades === []) {
            return null;
        }

        $detalle = [];

        foreach (Insumo::whereIn('id', array_keys($necesidades))->orderBy('nombre')->get() as $insumo) {
            $cantidad = $necesidades[$insumo->id];
            $disponible = (float) $insumo->cantidad_disponible;

            if ($cantidad > $disponible) {
                $compra = ceil($cantidad - $disponible + max((float) $insumo->stock_minimo * 3, 10));
                $this->registrarMovimiento($insumo, MovimientoStock::TIPO_INGRESO, $compra, 'Compra a proveedor', $cuando->copy()->subHours(2));
                $disponible += $compra;
            }

            $this->registrarMovimiento($insumo, MovimientoStock::TIPO_EGRESO, $cantidad, 'Consumo pedido #'.$pedido->id, $cuando, $pedido, $usuario);
            $insumo->update(['cantidad_disponible' => round($disponible - $cantidad, 2)]);

            $detalle[] = $insumo->nombre.' '.$insumo->cantidadConUnidad($cantidad);
        }

        return 'Insumos descontados del stock: '.implode(', ', $detalle).'.';
    }

    private function registrarMovimiento(Insumo $insumo, string $tipo, float $cantidad, string $observacion, Carbon $cuando, ?Pedido $pedido = null, ?User $usuario = null): void
    {
        MovimientoStock::forceCreate([
            'insumo_id' => $insumo->id,
            'user_id' => ($usuario ?? $this->elegir($this->gestion))->id,
            'pedido_id' => $pedido?->id,
            'tipo' => $tipo,
            'cantidad' => round($cantidad, 2),
            'observaciones' => $observacion,
            'created_at' => $cuando,
            'updated_at' => $cuando,
        ]);
    }

    // ------------------------------------------------------------------
    // Alertas y notificaciones
    // ------------------------------------------------------------------

    /**
     * Alertas ya resueltas de meses anteriores, con su notificación, para
     * que la solapa "Resueltas" y el historial de notificaciones tengan datos.
     */
    /**
     * Para la demostración: deja el hilo negro justo arriba del mínimo, a una
     * remera de distancia. El primer pedido con una remera (o cualquier
     * prenda que lleve hilo negro) que pase a producción lo lleva al mínimo y
     * dispara en el momento la alerta de stock bajo.
     */
    private function prepararAlertaEnVivo(): void
    {
        $hilo = Insumo::where('nombre', 'Hilo poliéster negro')->first();
        $porRemera = TipoPrenda::where('nombre', 'Remera')->first()?->insumos()->find($hilo?->id)?->pivot->cantidad;

        if ($hilo === null || $porRemera === null) {
            return;
        }

        $objetivo = round((float) $hilo->stock_minimo + (float) $porRemera, 2);
        $diferencia = round($objetivo - (float) $hilo->cantidad_disponible, 2);

        if (abs($diferencia) >= 0.01) {
            $this->registrarMovimiento(
                $hilo,
                $diferencia > 0 ? MovimientoStock::TIPO_INGRESO : MovimientoStock::TIPO_EGRESO,
                abs($diferencia),
                $diferencia > 0 ? 'Compra a proveedor' : 'Ajuste por inventario',
                now()->subHours(3)
            );
            $hilo->update(['cantidad_disponible' => $objetivo]);
        }
    }

    private function crearAlertasHistoricas(Collection $pedidos): void
    {
        $destino = Configuracion::obtener(Configuracion::TELEGRAM_CHAT_ID) ?: '-1001234567890';

        $entregadosTarde = $pedidos
            ->filter(fn (Pedido $p) => $p->estado === Pedido::ESTADO_ENTREGADO
                && $p->fecha_entrega->greaterThan($p->fecha_estimada_entrega)
                && $p->fecha_entrega->lessThan(today()))
            ->take(3);

        foreach ($entregadosTarde as $pedido) {
            $detectada = $pedido->fecha_estimada_entrega->copy()->addDay()->setTime(8, 0);
            $resuelta = $pedido->fecha_entrega->copy()->setTime(17, 30);

            $alerta = Alerta::forceCreate([
                'tipo' => Alerta::TIPO_PEDIDO_DEMORADO,
                'pedido_id' => $pedido->id,
                'detalle' => sprintf(
                    'El pedido #%d de %s está demorado: la fecha estimada era el %s.',
                    $pedido->id,
                    $pedido->cliente->nombreCompleto(),
                    $pedido->fecha_estimada_entrega->format('d/m/Y')
                ),
                'estado' => Alerta::ESTADO_RESUELTA,
                'resuelta_por' => $this->admin->id,
                'resuelta_en' => $resuelta,
                'created_at' => $detectada,
                'updated_at' => $resuelta,
            ]);

            Notificacion::forceCreate([
                'alerta_id' => $alerta->id,
                'canal' => 'telegram',
                'destino' => $destino,
                'mensaje' => "⏰ Pedido demorado\n".$alerta->detalle,
                'estado' => Notificacion::ESTADO_ENVIADA,
                'created_at' => $detectada,
                'updated_at' => $detectada,
            ]);
        }

        // Una alerta de stock resuelta (se repuso la gabardina).
        $gabardina = Insumo::where('nombre', 'Tela gabardina azul marino')->first();
        if ($gabardina) {
            $detectada = today()->subDays(40)->setTime(8, 0);
            $alerta = Alerta::forceCreate([
                'tipo' => Alerta::TIPO_STOCK_BAJO,
                'insumo_id' => $gabardina->id,
                'detalle' => 'Stock bajo de "Tela gabardina azul marino": quedan 12 m (mínimo configurado: 15 m).',
                'estado' => Alerta::ESTADO_RESUELTA,
                'resuelta_por' => $this->admin->id,
                'resuelta_en' => $detectada->copy()->addDays(2)->setTime(11, 15),
                'created_at' => $detectada,
                'updated_at' => $detectada->copy()->addDays(2),
            ]);

            Notificacion::forceCreate([
                'alerta_id' => $alerta->id,
                'canal' => 'telegram',
                'destino' => $destino,
                'mensaje' => "📦 Stock bajo\n".$alerta->detalle,
                'estado' => Notificacion::ESTADO_ENVIADA,
                'created_at' => $detectada,
                'updated_at' => $detectada,
            ]);
        }

        // Un envío fallido de cuando el bot todavía estaba mal configurado.
        $fallo = today()->subDays(50)->setTime(10, 5);
        Notificacion::forceCreate([
            'alerta_id' => null,
            'canal' => 'telegram',
            'destino' => '123456',
            'mensaje' => "✅ Riolem\nMensaje de prueba.",
            'estado' => Notificacion::ESTADO_ERROR,
            'error' => 'Bad Request: chat not found',
            'created_at' => $fallo,
            'updated_at' => $fallo,
        ]);
    }

    /**
     * Genera las alertas activas que correspondan al estado actual (pedidos
     * demorados, insumos bajo el mínimo) SIN mandar nada a Telegram, para no
     * llenar el grupo con mensajes de datos de prueba.
     */
    private function detectarAlertasSinNotificar(): int
    {
        $estadoAnterior = Configuracion::obtener(Configuracion::TELEGRAM_ACTIVO);
        Configuracion::guardar(Configuracion::TELEGRAM_ACTIVO, '0');

        try {
            return app(DetectorAlertas::class)->detectarTodo();
        } finally {
            Configuracion::guardar(Configuracion::TELEGRAM_ACTIVO, $estadoAnterior);
        }
    }

    // ------------------------------------------------------------------
    // Utilidades
    // ------------------------------------------------------------------

    /**
     * Elige un elemento al azar usando mt_rand (respeta la semilla fija).
     */
    private function elegir(array|Collection $opciones): mixed
    {
        $lista = $opciones instanceof Collection ? $opciones->values()->all() : array_values($opciones);

        return $lista[mt_rand(0, count($lista) - 1)];
    }

    private function conHora(Carbon $fecha): Carbon
    {
        return $fecha->copy()->setTime(mt_rand(8, 18), mt_rand(0, 59));
    }

    private function redondear(float $valor, bool $enteros): float
    {
        return $enteros ? max(1, round($valor)) : max(0.5, round($valor, 1));
    }

    /**
     * Garantiza que los eventos del historial queden en orden y nunca en el futuro.
     *
     * @param  array<int, array>  $eventos
     * @return array<int, array>
     */
    private function ordenarMomentos(array $eventos): array
    {
        $limite = now()->subMinutes(5);
        $total = count($eventos);
        $previo = null;

        foreach ($eventos as $indice => $evento) {
            $momento = $evento[0]->copy();
            $maximo = $limite->copy()->subMinutes(($total - 1 - $indice) * 20);

            if ($momento->greaterThan($maximo)) {
                $momento = $maximo;
            }
            if ($previo !== null && $momento->lessThanOrEqualTo($previo)) {
                $momento = $previo->copy()->addMinutes(10);
            }

            $eventos[$indice][0] = $momento;
            $previo = $momento;
        }

        return $eventos;
    }
}
