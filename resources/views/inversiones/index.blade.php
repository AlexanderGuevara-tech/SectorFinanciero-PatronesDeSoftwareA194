@extends('layouts.authenticated')

@section('content')
    <div class="mx-auto max-w-7xl space-y-8">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Gestión financiera</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Inversiones</h1>
        </header>

        @if (session('exito'))
            <p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('exito') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-rose-50 p-4 text-rose-800">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-xl font-bold">Abrir plazo fijo (CDT)</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Monto mínimo {{ $montoMinimo }}. Interés simple sobre año de 360 días; la cancelación anticipada pierde el 50% del interés causado.</p>
            <form method="POST" action="{{ route('investments.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                <label class="grid gap-2 text-sm font-medium">Cuenta de origen
                    <select name="source_account_id" required class="rounded-lg border-slate-300">
                        @foreach ($cuentas as $cuenta)
                            <option value="{{ $cuenta->id }}" @selected(old('source_account_id') == $cuenta->id)>Cuenta #{{ $cuenta->id }} — {{ $cuenta->moneda }} {{ $cuenta->saldo }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-2 text-sm font-medium">Plazo
                    <select name="term_days" required class="rounded-lg border-slate-300">
                        @foreach ($tasas as $dias => $tasa)
                            <option value="{{ $dias }}" @selected(old('term_days') == $dias)>{{ $dias }} días — tasa anual {{ bcmul((string) $tasa, '100', 2) }}%</option>
                        @endforeach
                    </select>
                </label>
                <label class="grid gap-2 text-sm font-medium">Monto
                    <input name="amount" type="text" inputmode="decimal" pattern="\d+(\.\d{1,2})?" value="{{ old('amount') }}" required class="rounded-lg border-slate-300">
                </label>
                <div class="flex items-end"><button type="submit" onclick="return confirm('¿Confirmás la apertura de este plazo fijo?')" class="rounded-lg bg-indigo-600 px-5 py-2 font-semibold text-white">Abrir plazo fijo</button></div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <h2 class="p-6 text-xl font-bold">Mis inversiones</h2>
            @if ($inversiones === [])
                <p class="px-6 pb-6 text-slate-600 dark:text-slate-400">No hay inversiones para mostrar.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800"><tr><th class="p-4">Inversión</th><th class="p-4">Capital</th><th class="p-4">Plazo</th><th class="p-4">Vencimiento</th><th class="p-4">Estado</th><th class="p-4">Acción</th></tr></thead>
                        <tbody>
                            @foreach ($inversiones as $inversion)
                                <tr class="border-t border-slate-200 dark:border-slate-800">
                                    <td class="p-4">#{{ $inversion->id }}</td><td class="p-4">{{ $inversion->currency }} {{ $inversion->principal }}</td><td class="p-4">{{ $inversion->termDays }} días</td><td class="p-4">{{ $inversion->maturityDate }}</td>
                                    <td class="p-4">{{ ['active' => 'Activa', 'matured' => 'Vencida y liquidada', 'cancelled' => 'Cancelada'][$inversion->status] ?? $inversion->status }}</td>
                                    <td class="p-4"><a class="font-semibold text-indigo-600" href="{{ route('investments.show', $inversion->id) }}">Ver detalle</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
