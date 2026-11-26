@extends('layouts.authenticated')

@section('content')
    <div class="mx-auto max-w-7xl">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Plazo fijo (CDT)</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Inversión #{{ $inversion->id }}</h1>
        </header>

        @if (session('exito'))
            <p role="status" class="mt-6 rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('exito') }}</p>
        @endif

        <section aria-labelledby="investment-heading" class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h2 id="investment-heading" class="text-xl font-bold">Datos de la inversión</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-600 dark:text-slate-400">Cuenta de origen</dt><dd>#{{ $inversion->sourceAccountId }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Capital</dt><dd>{{ $inversion->currency }} {{ $inversion->principal }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Tasa anual pactada</dt><dd>{{ bcmul($inversion->annualRate, '100', 2) }}%</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Plazo</dt><dd>{{ $inversion->termDays }} días</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Apertura</dt><dd>{{ $inversion->openedOn }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Vencimiento</dt><dd>{{ $inversion->maturityDate }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Interés al vencimiento</dt><dd>{{ $inversion->expectedInterest }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Interés pagado</dt><dd>{{ $inversion->paidInterest ?? 'Sin liquidar' }}</dd></div>
                <div><dt class="text-slate-600 dark:text-slate-400">Estado</dt><dd>{{ ['active' => 'Activa', 'matured' => 'Vencida y liquidada', 'cancelled' => 'Cancelada'][$inversion->status] ?? $inversion->status }}</dd></div>
            </dl>
        </section>

        @if ($inversion->status === 'active')
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-xl font-bold">Cancelar anticipadamente</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Recibirás el capital más el 50% del interés causado a la fecha.</p>
                @error('investment')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                <form method="POST" action="{{ route('investments.cancel', $inversion->id) }}" class="mt-4">
                    @csrf
                    <button type="submit" onclick="return confirm('¿Confirmás la cancelación anticipada de este plazo fijo?')" class="rounded-lg bg-rose-600 px-4 py-2 font-semibold text-white">Cancelar plazo fijo</button>
                </form>
            </section>
        @endif

        <div class="mt-8">
            <a href="{{ route('investments.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-500 dark:text-indigo-300 dark:hover:text-indigo-200">
                &larr; Volver a inversiones
            </a>
        </div>
    </div>
@endsection
