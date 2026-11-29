<?php

use App\Http\Controllers\ControladorAlertasFraude;
use App\Http\Controllers\ControladorAutenticacion;
use App\Http\Controllers\ControladorClientes;
use App\Http\Controllers\ControladorCuentas;
use App\Http\Controllers\ControladorCumplimientoAml;
use App\Http\Controllers\ControladorCumplimientoKyc;
use App\Http\Controllers\ControladorDemoAdapters;
use App\Http\Controllers\ControladorInversiones;
use App\Http\Controllers\ControladorPanel;
use App\Http\Controllers\ControladorPrestamos;
use App\Http\Controllers\ControladorRoles;
use App\Http\Controllers\ControladorSolicitudesCuenta;
use App\Http\Controllers\ControladorTokensApi;
use App\Http\Controllers\ControladorUsuarios;
use Illuminate\Support\Facades\Route;

Route::get('/', ControladorPanel::class)->middleware('auth');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [ControladorAutenticacion::class, 'create'])->name('login');
    Route::post('/login', [ControladorAutenticacion::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', ControladorPanel::class)->name('dashboard');
    Route::get('/admin/tokens-api', ControladorTokensApi::class)->middleware('can:manage-accounts')->name('admin.api-tokens');
    Route::get('/loans', [ControladorPrestamos::class, 'index'])->name('loans.index');
    Route::get('/loans/{loan}', [ControladorPrestamos::class, 'show'])->name('loans.show');
    Route::post('/loans', [ControladorPrestamos::class, 'store'])->middleware('can:request-loans')->name('loans.store');
    Route::post('/loans/{loan}/approve', [ControladorPrestamos::class, 'approve'])->middleware('can:manage-loans')->name('loans.approve');
    Route::post('/loans/{loan}/reject', [ControladorPrestamos::class, 'reject'])->middleware('can:manage-loans')->name('loans.reject');
    Route::post('/loans/{loan}/disburse', [ControladorPrestamos::class, 'disburse'])->middleware('can:manage-loans')->name('loans.disburse');
    Route::post('/loans/{loan}/payments', [ControladorPrestamos::class, 'pay'])->middleware('can:request-loans')->name('loans.pay');
    Route::middleware('can:manage-investments')->group(function (): void {
        Route::get('/investments', [ControladorInversiones::class, 'index'])->name('investments.index');
        Route::get('/investments/{investment}', [ControladorInversiones::class, 'show'])->whereNumber('investment')->name('investments.show');
        Route::post('/investments', [ControladorInversiones::class, 'store'])->name('investments.store');
        Route::post('/investments/{investment}/cancel', [ControladorInversiones::class, 'cancel'])->whereNumber('investment')->name('investments.cancel');
    });

    Route::middleware('can:view-accounts')->group(function (): void {
        Route::get('/accounts', [ControladorCuentas::class, 'index'])->name('accounts.index');
        Route::get('/accounts/{account}', [ControladorCuentas::class, 'show'])->name('accounts.show');
    });

    Route::post('/accounts/transfer', [ControladorCuentas::class, 'transfer'])->middleware('can:transfer-funds')->name('accounts.transfer');

    Route::middleware('can:manage-accounts')->group(function (): void {
        Route::get('/account-applications', [ControladorSolicitudesCuenta::class, 'index'])->name('account-applications.index');
        Route::get('/admin/adapters/demo', ControladorDemoAdapters::class)->name('admin.adapters.demo');
        Route::post('/accounts', [ControladorSolicitudesCuenta::class, 'store'])->name('accounts.store');
        Route::post('/account-applications/{application}/approve', [ControladorSolicitudesCuenta::class, 'approve'])->name('account-applications.approve');
        Route::post('/account-applications/{application}/reject', [ControladorSolicitudesCuenta::class, 'reject'])->name('account-applications.reject');
        Route::post('/accounts/{account}/block', [ControladorCuentas::class, 'block'])->name('accounts.block');
        Route::post('/accounts/{account}/unblock', [ControladorCuentas::class, 'unblock'])->name('accounts.unblock');
        Route::post('/accounts/{account}/deposits/cash', [ControladorCuentas::class, 'depositCash'])->name('accounts.deposit');
        Route::post('/accounts/transactions/{transaction}/reverse', [ControladorCuentas::class, 'reverse'])->name('accounts.reverse');
    });

    Route::middleware('can:manage-fraud')->group(function (): void {
        Route::get('/fraud-alerts', [ControladorAlertasFraude::class, 'index'])->name('fraud-alerts.index');
        Route::post('/fraud-alerts/{alert}/resolve', [ControladorAlertasFraude::class, 'resolve'])->whereNumber('alert')->name('fraud-alerts.resolve');
    });

    Route::middleware('can:manage-compliance')->group(function (): void {
        Route::get('/compliance/kyc', [ControladorCumplimientoKyc::class, 'index'])->name('compliance.kyc.index');
        Route::post('/compliance/kyc/{customer}/resolve', [ControladorCumplimientoKyc::class, 'resolve'])->whereNumber('customer')->name('compliance.kyc.resolve');
        Route::get('/compliance/aml', [ControladorCumplimientoAml::class, 'index'])->name('compliance.aml.index');
        Route::post('/compliance/aml/{case}/resolve', [ControladorCumplimientoAml::class, 'resolve'])->whereNumber('case')->name('compliance.aml.resolve');
    });

    Route::middleware('can:manage-users')->group(function (): void {
        Route::get('/admin/usuarios', [ControladorUsuarios::class, 'index'])->name('admin.users.index');
        Route::get('/admin/usuarios/crear', [ControladorUsuarios::class, 'create'])->name('admin.users.create');
        Route::post('/admin/usuarios', [ControladorUsuarios::class, 'store'])->name('admin.users.store');
        Route::get('/admin/usuarios/{user}/editar', [ControladorUsuarios::class, 'edit'])->name('admin.users.edit');
        Route::put('/admin/usuarios/{user}', [ControladorUsuarios::class, 'update'])->name('admin.users.update');
        Route::delete('/admin/usuarios/{user}', [ControladorUsuarios::class, 'destroy'])->name('admin.users.destroy');

        Route::get('/admin/roles', [ControladorRoles::class, 'index'])->name('admin.roles.index');
        Route::get('/admin/roles/crear', [ControladorRoles::class, 'create'])->name('admin.roles.create');
        Route::post('/admin/roles', [ControladorRoles::class, 'store'])->name('admin.roles.store');
        Route::get('/admin/roles/{role}/editar', [ControladorRoles::class, 'edit'])->name('admin.roles.edit');
        Route::put('/admin/roles/{role}', [ControladorRoles::class, 'update'])->name('admin.roles.update');
        Route::delete('/admin/roles/{role}', [ControladorRoles::class, 'destroy'])->name('admin.roles.destroy');
    });

    Route::middleware('can:manage-customers')->group(function (): void {
        Route::get('/admin/clientes', [ControladorClientes::class, 'index'])->name('admin.clientes.index');
        Route::get('/admin/clientes/crear', [ControladorClientes::class, 'create'])->name('admin.clientes.create');
        Route::post('/admin/clientes', [ControladorClientes::class, 'store'])->name('admin.clientes.store');
        Route::get('/admin/clientes/crear-empresa', [ControladorClientes::class, 'createEmpresa'])->name('admin.clientes.empresa.create');
        Route::post('/admin/clientes/empresas', [ControladorClientes::class, 'storeEmpresa'])->name('admin.clientes.empresa.store');
    });

    Route::post('/logout', [ControladorAutenticacion::class, 'destroy'])->name('logout');
});
