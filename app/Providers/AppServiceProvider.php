<?php

namespace App\Providers;

use App\Application\Account\AlcanceClientes;
use App\Application\Account\AlcanceCuentasTransferencia;
use App\Application\Account\PoliticaAutorizacion;
use App\Application\Account\PoliticaTransferencia;
use App\Application\Account\PoliticaValidacionExterna;
use App\Application\Account\ProcesadorConMetricas;
use App\Application\Account\ProcesadorConTrazabilidad;
use App\Application\Account\ProcesadorEstandar;
use App\Application\Account\ProcesadorTransferencia;
use App\Application\Account\PuertoKycCuenta;
use App\Application\Account\PuertoKycTransferencia;
use App\Application\Account\PuertoLimiteTransferencia;
use App\Application\Account\PuertoRiesgoTransferencia;
use App\Application\Account\RepositorioIdempotencia;
use App\Application\Account\RepositorioLedger;
use App\Application\Account\RepositorioOperaciones;
use App\Application\Account\TransferirFondos;
use App\Application\Account\UnidadDeTrabajo;
use App\Application\Compliance\Aml\ActividadAml;
use App\Application\Compliance\Aml\MonitorAml;
use App\Application\Compliance\Aml\Reglas\Fraccionamiento;
use App\Application\Compliance\Aml\Reglas\IngresoInconsistente;
use App\Application\Compliance\Aml\Reglas\MovimientoGrandeRiesgoAlto;
use App\Application\Compliance\Aml\RepositorioCasosAml;
use App\Application\Fraud\HistorialFraude;
use App\Application\Fraud\MotorFraude;
use App\Application\Fraud\Reglas\BeneficiarioNuevo;
use App\Application\Fraud\Reglas\CuentaReciente;
use App\Application\Fraud\Reglas\MontoAlto;
use App\Application\Fraud\Reglas\MontoInusual;
use App\Application\Fraud\Reglas\VelocidadTransferencias;
use App\Application\Fraud\RepositorioAlertasFraude;
use App\Application\Loan\ConsultaPrestamo;
use App\Application\Loan\PoliticaAutorizacionPrestamos;
use App\Application\Loan\ProxyConsultaPrestamo;
use App\Application\Loan\ServicioConsultaPrestamo;
use App\Domain\Account\CatalogoTiposCuenta;
use App\Domain\Account\CatalogoTiposCuentaEstatico;
use App\Domain\Account\FabricaDeCuentas;
use App\Domain\Account\FabricaDeCuentasPorCatalogo;
use App\Domain\Account\FabricaPaqueteEmpresarial;
use App\Domain\Account\FabricaPaquetePersonal;
use App\Domain\Account\FabricaPaquetesCuentas;
use App\Domain\Account\FabricaPaquetesCuentasPorFamilia;
use App\Domain\Account\RepositorioCuentas;
use App\Domain\Customer\PuertoListasRestrictivas;
use App\Domain\Customer\RepositorioClientes;
use App\Domain\Investment\RepositorioInversiones;
use App\Domain\Loan\CatalogoProductosPrestamo;
use App\Domain\Loan\RepositorioCuotas;
use App\Domain\Loan\RepositorioPrestamos;
use App\Infrastructure\Account\LimiteSimulado;
use App\Infrastructure\Account\RiesgoPorReglas;
use App\Infrastructure\Compliance\KycPorEstadoCliente;
use App\Infrastructure\Compliance\ListasRestrictivasSimuladas;
use App\Infrastructure\Persistence\ActividadAmlEloquent;
use App\Infrastructure\Persistence\AlcanceClientesOperador;
use App\Infrastructure\Persistence\AlcanceTransferenciaPorActor;
use App\Infrastructure\Persistence\HistorialFraudeEloquent;
use App\Infrastructure\Persistence\PoliticaAutorizacionUsuario;
use App\Infrastructure\Persistence\RepositorioAlertasFraudeEloquent;
use App\Infrastructure\Persistence\RepositorioCasosAmlEloquent;
use App\Infrastructure\Persistence\RepositorioClientesEloquent;
use App\Infrastructure\Persistence\RepositorioCuentasEloquent;
use App\Infrastructure\Persistence\RepositorioCuotasEloquent;
use App\Infrastructure\Persistence\RepositorioIdempotenciaEloquent;
use App\Infrastructure\Persistence\RepositorioInversionesEloquent;
use App\Infrastructure\Persistence\RepositorioLedgerEloquent;
use App\Infrastructure\Persistence\RepositorioOperacionesEloquent;
use App\Infrastructure\Persistence\RepositorioPrestamosEloquent;
use App\Infrastructure\Persistence\UnidadDeTrabajoEloquent;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CatalogoTiposCuenta::class, CatalogoTiposCuentaEstatico::class);
        $this->app->bind(FabricaDeCuentas::class, FabricaDeCuentasPorCatalogo::class);
        $this->app->bind(FabricaPaquetesCuentas::class, function ($app): FabricaPaquetesCuentas {
            $fabrica = $app->make(FabricaDeCuentas::class);

            return new FabricaPaquetesCuentasPorFamilia([
                new FabricaPaquetePersonal($fabrica),
                new FabricaPaqueteEmpresarial($fabrica),
            ]);
        });
        $this->app->bind(RepositorioCuentas::class, RepositorioCuentasEloquent::class);
        $this->app->bind(RepositorioClientes::class, RepositorioClientesEloquent::class);
        $this->app->singleton(CatalogoProductosPrestamo::class, fn (): CatalogoProductosPrestamo => new CatalogoProductosPrestamo(config('loans.products', [])));
        $this->app->bind(RepositorioPrestamos::class, RepositorioPrestamosEloquent::class);
        $this->app->bind(RepositorioCuotas::class, RepositorioCuotasEloquent::class);
        $this->app->bind(RepositorioInversiones::class, RepositorioInversionesEloquent::class);
        $this->app->bind(ConsultaPrestamo::class, fn ($app): ConsultaPrestamo => new ProxyConsultaPrestamo(
            $app->make(ServicioConsultaPrestamo::class),
            $app->make(RepositorioPrestamos::class),
            $app->make(AlcanceClientes::class),
        ));
        $this->app->bind(PoliticaAutorizacion::class, PoliticaAutorizacionUsuario::class);
        $this->app->bind(PoliticaAutorizacionPrestamos::class, PoliticaAutorizacionUsuario::class);
        $this->app->bind(AlcanceClientes::class, AlcanceClientesOperador::class);
        $this->app->bind(AlcanceCuentasTransferencia::class, AlcanceTransferenciaPorActor::class);
        $this->app->when(TransferirFondos::class)
            ->needs(PoliticaAutorizacion::class)
            ->give(fn (): PoliticaAutorizacion => new PoliticaAutorizacionUsuario('transfer-funds'));
        $this->app->bind(UnidadDeTrabajo::class, UnidadDeTrabajoEloquent::class);
        $this->app->bind(RepositorioOperaciones::class, RepositorioOperacionesEloquent::class);
        $this->app->bind(RepositorioLedger::class, RepositorioLedgerEloquent::class);
        $this->app->bind(RepositorioIdempotencia::class, RepositorioIdempotenciaEloquent::class);
        $this->app->bind(PuertoKycTransferencia::class, KycPorEstadoCliente::class);
        $this->app->bind(PuertoKycCuenta::class, KycPorEstadoCliente::class);
        $this->app->bind(PuertoListasRestrictivas::class, ListasRestrictivasSimuladas::class);
        $this->app->bind(ActividadAml::class, fn (): ActividadAml => new ActividadAmlEloquent(config('compliance.aml.monitored_kinds')));
        $this->app->bind(RepositorioCasosAml::class, RepositorioCasosAmlEloquent::class);
        $this->app->bind(MonitorAml::class, fn ($app): MonitorAml => new MonitorAml([
            new Fraccionamiento(config('compliance.aml.structuring.thresholds'), (string) config('compliance.aml.structuring.margin_percent'), (int) config('compliance.aml.structuring.min_count'), (int) config('compliance.aml.structuring.window_days')),
            new IngresoInconsistente((string) config('compliance.aml.income_mismatch.multiplier'), (int) config('compliance.aml.income_mismatch.window_days')),
            new MovimientoGrandeRiesgoAlto(config('compliance.aml.high_risk_large_movement.thresholds'), (int) config('compliance.aml.high_risk_large_movement.window_days')),
        ], $app->make(ActividadAml::class), $app->make(RepositorioCasosAml::class)));
        $this->app->bind(HistorialFraude::class, HistorialFraudeEloquent::class);
        $this->app->bind(RepositorioAlertasFraude::class, RepositorioAlertasFraudeEloquent::class);
        $this->app->bind(MotorFraude::class, fn (): MotorFraude => new MotorFraude([
            new MontoAlto(config('fraud.rules.high_amount.thresholds'), (int) config('fraud.rules.high_amount.points')),
            new VelocidadTransferencias((int) config('fraud.rules.velocity.max_previous'), (int) config('fraud.rules.velocity.window_minutes'), (int) config('fraud.rules.velocity.points')),
            new MontoInusual((string) config('fraud.rules.unusual_amount.multiplier'), (int) config('fraud.rules.unusual_amount.min_history'), (int) config('fraud.rules.unusual_amount.points')),
            new BeneficiarioNuevo(config('fraud.rules.new_beneficiary.thresholds'), (int) config('fraud.rules.new_beneficiary.points')),
            new CuentaReciente((int) config('fraud.rules.recent_account.min_days'), (int) config('fraud.rules.recent_account.points')),
        ], (int) config('fraud.thresholds.alert'), (int) config('fraud.thresholds.block')));
        $this->app->bind(PuertoRiesgoTransferencia::class, RiesgoPorReglas::class);
        $this->app->bind(PuertoLimiteTransferencia::class, LimiteSimulado::class);
        $this->app->bind(PoliticaTransferencia::class, PoliticaValidacionExterna::class);
        $this->app->bind(ProcesadorTransferencia::class, fn ($app): ProcesadorTransferencia => new ProcesadorConTrazabilidad(
            new ProcesadorConMetricas(
                $app->make(ProcesadorEstandar::class),
                $app->make(LoggerInterface::class),
            ),
            $app->make(LoggerInterface::class),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-users', fn (User $user): bool => $user->hasPermission('manage-users'));
        Gate::define('view-accounts', fn (User $user): bool => $user->hasPermission('view-accounts'));
        Gate::define('view-loans', fn (User $user): bool => $user->hasPermission('view-loans'));
        Gate::define('request-loans', fn (User $user): bool => $user->hasPermission('request-loans'));
        Gate::define('manage-loans', fn (User $user): bool => $user->hasPermission('manage-loans'));
        Gate::define('manage-investments', fn (User $user): bool => $user->hasPermission('manage-investments') && $user->customer_id !== null);
        Gate::define('manage-accounts', fn (User $user): bool => $user->hasPermission('manage-accounts'));
        Gate::define('transfer-funds', fn (User $user): bool => $user->hasPermission('manage-accounts')
            || ($user->customer_id !== null && $user->hasPermission('view-accounts')));
        Gate::define('manage-fraud', fn (User $user): bool => $user->hasPermission('manage-fraud'));
        Gate::define('manage-customers', fn (User $user): bool => $user->hasPermission('manage-customers'));
        Gate::define('manage-compliance', fn (User $user): bool => $user->hasPermission('manage-compliance'));
    }
}
