@extends('layouts.authenticated')

@section('content')
    <div class="mx-auto max-w-7xl">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Detalle de préstamo</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Préstamo #{{ $prestamo->id }}</h1>
        </header>
        @if (session('exito'))
            <p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('exito') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-rose-50 p-4 text-rose-800">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section aria-labelledby="loan-heading" class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h2 id="loan-heading" class="text-xl font-bold">Datos del préstamo</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-600 dark:text-slate-400">Cliente prestatario</dt><dd>{{ $prestamo->borrowerId }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Cuenta de destino</dt><dd>{{ $prestamo->destinationAccountId }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Solicitante</dt><dd>{{ $prestamo->applicantId }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Producto</dt><dd>{{ $prestamo->producto->name }} ({{ $prestamo->producto->id }})</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Principal</dt><dd>{{ $prestamo->producto->currency }} {{ $prestamo->principal }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Tasa anual</dt><dd>{{ $prestamo->producto->annualRate }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Plazo (meses)</dt><dd>{{ $prestamo->producto->termMonths }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Estado</dt><dd>{{ $prestamo->status }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Aprobado por</dt><dd>{{ $prestamo->approvedBy ?? 'Sin aprobar' }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Transacción</dt><dd>{{ $prestamo->transactionId ?? 'Sin transacción' }}</dd></div>
            </dl>
        </section>

        @if ($cuotas !== [])
            <section aria-labelledby="schedule-heading" class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 id="schedule-heading" class="text-xl font-bold">Cronograma de pagos</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Método francés, cuota fija.</p>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-slate-600 dark:text-slate-400">
                            <tr><th class="py-2 pr-4">N.º</th><th class="py-2 pr-4">Vencimiento</th><th class="py-2 pr-4">Cuota</th><th class="py-2 pr-4">Capital</th><th class="py-2 pr-4">Interés</th><th class="py-2 pr-4">Interés moratorio</th><th class="py-2 pr-4">Pendiente</th><th class="py-2">Estado</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($cuotas as $cuota)
                                <tr class="border-t border-slate-200 dark:border-slate-800">
                                    <td class="py-2 pr-4">{{ $cuota->number }}</td>
                                    <td class="py-2 pr-4">{{ $cuota->dueDate }}</td>
                                    <td class="py-2 pr-4">{{ bcadd($cuota->principal, $cuota->interest, 2) }}</td>
                                    <td class="py-2 pr-4">{{ $cuota->principal }}</td>
                                    <td class="py-2 pr-4">{{ $cuota->interest }}</td>
                                    <td class="py-2 pr-4">{{ $cuota->lateInterest }}</td>
                                    <td class="py-2 pr-4">{{ $cuota->pendiente() }}</td>
                                    <td class="py-2">{{ ['pending' => 'Pendiente', 'paid' => 'Pagada', 'overdue' => 'En mora'][$cuota->status] ?? $cuota->status }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if ($puedePagar)
            <section aria-labelledby="payment-heading" class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 id="payment-heading" class="text-xl font-bold">Registrar pago</h2>
                @error('loan')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                <form method="POST" action="{{ route('loans.pay', $prestamo->id) }}" class="mt-4 grid gap-4 sm:grid-cols-3">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <label class="text-sm">Cuenta de origen
                        <select name="source_account_id" required class="mt-1 block w-full rounded-lg border-slate-300 dark:bg-slate-800">
                            @foreach ($cuentasPago as $cuenta)
                                <option value="{{ $cuenta->id }}">#{{ $cuenta->id }} — {{ $cuenta->moneda }} {{ $cuenta->saldo }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm">Monto
                        <input type="text" name="amount" inputmode="decimal" pattern="\d+\.\d{2}" placeholder="0.00" required class="mt-1 block w-full rounded-lg border-slate-300 dark:bg-slate-800">
                    </label>
                    <div class="flex items-end"><button type="submit" onclick="return confirm('¿Confirmás el pago de este préstamo?')" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white">Pagar</button></div>
                </form>
            </section>
        @endif

        @if ($puedeGestionar)
            <section class="mt-6 flex flex-wrap gap-3">
                @if ($prestamo->status === 'pending')
                    <form method="POST" action="{{ route('loans.approve', $prestamo->id) }}">@csrf<button type="submit" onclick="return confirm('¿Confirmás la aprobación de este préstamo?')" class="rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white">Aprobar</button></form>
                    <form method="POST" action="{{ route('loans.reject', $prestamo->id) }}">@csrf<button type="submit" onclick="return confirm('¿Confirmás el rechazo de este préstamo?')" class="rounded-lg bg-rose-600 px-4 py-2 font-semibold text-white">Rechazar</button></form>
                @elseif ($prestamo->status === 'approved' && $prestamo->approvedBy === (int) $usuario->id)
                    <form method="POST" action="{{ route('loans.disburse', $prestamo->id) }}">@csrf<button type="submit" onclick="return confirm('¿Confirmás el desembolso de este préstamo?')" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white">Desembolsar</button></form>
                @endif
            </section>
        @endif

        <div class="mt-8">
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-300 dark:hover:text-indigo-200">
                &larr; Volver al panel
            </a>
        </div>
    </div>
@endsection
