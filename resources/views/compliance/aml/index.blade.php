@extends('layouts.authenticated')

@section('content')
    <div class="mx-auto max-w-7xl space-y-8">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Simulación educativa · datos ficticios</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Monitoreo AML</h1>
            <p class="mt-3 text-slate-600 dark:text-slate-400">Casos generados por reglas configurables sobre la actividad acumulada (fraccionamiento, ingresos declarados y clientes de riesgo alto). Esto es una simulación: reportar un caso no lo envía a ninguna unidad de inteligencia financiera real ni representa cumplimiento regulatorio.</p>
        </header>

        @if (session('exito'))
            <p role="status" class="rounded-lg bg-green-100 p-3 text-green-900">{{ session('exito') }}</p>
        @endif
        @error('case')
            <p role="alert" class="rounded-lg bg-red-100 p-3 text-red-900">{{ $message }}</p>
        @enderror
        @if ($errors->hasAny(['resolution', 'note']))
            <p role="alert" class="rounded-lg bg-red-100 p-3 text-red-900">Elegí una resolución válida y escribí una nota.</p>
        @endif

        <section class="space-y-4" aria-label="Casos AML">
            @forelse ($casos as $caso)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-semibold">Caso #{{ $caso->id }} · {{ $caso->customer?->name }}</h2>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Regla <code>{{ $caso->rule_code }}</code> · {{ $caso->amount }} {{ $caso->currency }} · Período {{ $caso->period_start?->format('Y-m-d') }} a {{ $caso->period_end?->format('Y-m-d') }}</p>
                            <p class="mt-1 text-sm">{{ $caso->description }}</p>
                            <p class="mt-1 text-sm">Estado: {{ ['open' => 'Abierto', 'reported' => 'Reportado (simulado)', 'dismissed' => 'Descartado'][$caso->status] ?? $caso->status }}</p>
                            @if ($caso->status !== 'open')
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Revisado por {{ $caso->reviewer?->name ?? 'usuario eliminado' }} el {{ $caso->reviewed_at?->format('Y-m-d H:i') }} · {{ $caso->review_note }}</p>
                            @endif
                        </div>
                        @if ($caso->status === 'open')
                            <form method="POST" action="{{ route('compliance.aml.resolve', $caso->id) }}" class="flex flex-wrap gap-2">
                                @csrf
                                <label class="sr-only" for="resolution-{{ $caso->id }}">Resolución</label>
                                <select id="resolution-{{ $caso->id }}" name="resolution" required class="rounded-lg border px-3 py-2">
                                    <option value="reported">Reportar (simulado)</option>
                                    <option value="dismissed">Descartar</option>
                                </select>
                                <input name="note" required maxlength="2000" placeholder="Nota de revisión" aria-label="Nota de revisión" class="rounded-lg border px-3 py-2">
                                <button class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">Resolver</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 p-6 text-slate-600 dark:border-slate-800 dark:text-slate-400">No hay casos AML.</p>
            @endforelse
        </section>
    </div>
@endsection
