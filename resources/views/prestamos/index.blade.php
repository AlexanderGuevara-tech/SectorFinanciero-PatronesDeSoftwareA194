@extends('layouts.authenticated')

@section('content')
    <div class="mx-auto max-w-7xl space-y-8">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Gestión financiera</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Préstamos</h1>
        </header>

        @if (session('exito'))
            <p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('exito') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-rose-50 p-4 text-rose-800">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($puedeSolicitar)
            <section class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-xl font-bold">Solicitar préstamo</h2>
                <form method="POST" action="{{ route('loans.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                    @csrf
                    <label class="grid gap-2 text-sm font-medium">Cuenta de destino
                        <select name="destination_account_id" required class="rounded-lg border-slate-300">
                            @foreach ($cuentas as $cuenta)
                                <option value="{{ $cuenta->id }}" @selected(old('destination_account_id') == $cuenta->id)>Cuenta #{{ $cuenta->id }} — {{ $cuenta->moneda }} {{ $cuenta->saldo }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-2 text-sm font-medium">Producto
                        <select name="product_id" required class="rounded-lg border-slate-300">
                            @foreach ($productos as $id => $producto)
                                <option value="{{ $id }}">{{ $producto['name'] }} ({{ $producto['currency'] }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-2 text-sm font-medium">Monto solicitado
                        <input name="principal" type="number" min="0.01" step="0.01" value="{{ old('principal') }}" required class="rounded-lg border-slate-300">
                    </label>
                    <div class="flex items-end"><button class="rounded-lg bg-indigo-600 px-5 py-2 font-semibold text-white">Enviar solicitud</button></div>
                </form>
            </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <h2 class="p-6 text-xl font-bold">{{ $puedeGestionar ? 'Cola de solicitudes' : 'Mis solicitudes' }}</h2>
            @if ($prestamos === [])
                <p class="px-6 pb-6 text-slate-600 dark:text-slate-400">No hay solicitudes para mostrar.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="p-4">Solicitud</th><th class="p-4">Producto</th><th class="p-4">Monto</th><th class="p-4">Estado</th><th class="p-4">Acción</th></tr></thead>
                        <tbody>
                            @foreach ($prestamos as $prestamo)
                                <tr class="border-t border-slate-200 dark:border-slate-800">
                                    <td class="p-4">#{{ $prestamo->id }}</td><td class="p-4">{{ $prestamo->producto->name }}</td><td class="p-4">{{ $prestamo->producto->currency }} {{ $prestamo->principal }}</td><td class="p-4">{{ $prestamo->status }}</td>
                                    <td class="p-4"><a class="font-semibold text-indigo-600" href="{{ route('loans.show', $prestamo->id) }}">Ver detalle</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
