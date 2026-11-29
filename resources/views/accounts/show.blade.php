@extends('layouts.authenticated')

@section('content')
    <div class="mx-auto max-w-7xl">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Detalle de cuenta</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Cuenta #{{ $cuentaId }}</h1>
        </header>

        @if (session('exito'))
            <div class="mt-6 rounded-2xl border border-green-200 bg-green-50 p-4 text-green-800 dark:border-green-900 dark:bg-green-950/30 dark:text-green-200">
                {{ session('exito') }}
            </div>
        @endif

        @if ($errors->any())
            <section aria-labelledby="error-summary-heading" role="alert" tabindex="-1" class="mt-6 rounded-2xl border border-red-300 bg-red-50 p-4 text-red-800 dark:border-red-900 dark:bg-red-950/30 dark:text-red-200">
                <h2 id="error-summary-heading" class="font-bold">No se pudo completar la operación</h2>
                <ul class="mt-2 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section aria-labelledby="balance-heading" class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h2 id="balance-heading" class="text-xl font-bold">Saldo</h2>
            <p class="mt-4 text-4xl font-mono font-bold text-slate-900 dark:text-slate-100">{{ $moneda }} {{ $saldo }}</p>
            <p class="mt-3 text-slate-600 dark:text-slate-400">Cliente: {{ $clienteNombre }}</p>
            <p class="mt-2 text-slate-600 dark:text-slate-400">Familia: {{ $familia === 'empresarial' ? 'Empresarial' : 'Personal' }}</p>
        </section>

        @if ($puedeTransferir)
            <section aria-labelledby="transfer-heading" class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 id="transfer-heading" class="text-xl font-bold">Transferir fondos</h2>
                <form method="POST" action="{{ route('accounts.transfer') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                    @csrf
                    <input type="hidden" name="source_account_id" value="{{ $cuentaId }}">
                    <input type="hidden" name="currency" value="{{ $moneda }}">
                    <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <p class="text-sm text-slate-600 dark:text-slate-400 sm:col-span-2">Cuenta de origen: #{{ $cuentaId }} ({{ $moneda }})</p>
                    <label class="grid gap-2 text-sm font-medium" for="transfer-destination">Número de cuenta destino
                        <input id="transfer-destination" name="destination_account_id" inputmode="numeric" pattern="[0-9]+" required value="{{ old('destination_account_id') }}" class="rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                    </label>
                    <label class="grid gap-2 text-sm font-medium" for="transfer-amount">Monto ({{ $moneda }})
                        <input id="transfer-amount" name="amount" inputmode="decimal" pattern="[0-9]+\.[0-9]{2}" placeholder="0.00" required value="{{ old('amount') }}" class="rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                    </label>
                    <button type="submit" class="w-fit rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-2 focus:outline-offset-2 focus:outline-indigo-600">Transferir</button>
                </form>
            </section>
        @endif

        @if ($usuario->can('manage-accounts'))
            <section aria-labelledby="deposit-heading" class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 id="deposit-heading" class="text-xl font-bold">Registrar depósito en efectivo</h2>
                <form method="POST" action="{{ route('accounts.deposit', $cuentaId) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                    @csrf
                    <label class="grid gap-2 text-sm font-medium" for="deposit-amount">Monto
                        <input id="deposit-amount" name="amount" inputmode="decimal" pattern="[0-9]+\.[0-9]{2}" required class="rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                    </label>
                    <label class="grid gap-2 text-sm font-medium" for="deposit-currency">Moneda
                        <select id="deposit-currency" name="currency" required class="rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                            <option value="COP">COP</option>
                            <option value="USD">USD</option>
                        </select>
                    </label>
                    <label class="grid gap-2 text-sm font-medium" for="receipt-number">Número de recibo
                        <input id="receipt-number" name="receipt_number" maxlength="100" required class="rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                    </label>
                    <label class="grid gap-2 text-sm font-medium" for="request-key">Clave de solicitud
                        <input id="request-key" name="request_key" maxlength="191" required value="{{ (string) \Illuminate\Support\Str::uuid() }}" class="rounded-lg border border-slate-300 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                    </label>
                    <button type="submit" class="w-fit rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-2 focus:outline-offset-2 focus:outline-indigo-600">Registrar depósito</button>
                </form>
            </section>
            <section aria-labelledby="actions-heading" class="mt-6 flex gap-4">
                <h2 id="actions-heading" class="sr-only">Acciones</h2>
                <form method="POST" action="{{ route('accounts.block', $cuentaId) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 focus:outline-2 focus:outline-offset-2 focus:outline-red-600">
                        Bloquear
                    </button>
                </form>
                <form method="POST" action="{{ route('accounts.unblock', $cuentaId) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-500 focus:outline-2 focus:outline-offset-2 focus:outline-green-600">
                        Desbloquear
                    </button>
                </form>
            </section>
        @endif

        <div class="mt-8">
            <a href="{{ route('accounts.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-300 dark:hover:text-indigo-200">
                &larr; Volver a cuentas
            </a>
        </div>
    </div>
@endsection
