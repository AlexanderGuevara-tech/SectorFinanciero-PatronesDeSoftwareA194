@extends('layouts.authenticated')

@section('content')
    <div class="mx-auto max-w-7xl space-y-8">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Simulación educativa · datos ficticios</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Alertas de fraude</h1>
            <p class="mt-3 text-slate-600 dark:text-slate-400">Cada transferencia se evalúa en tiempo real. Las operaciones bloqueadas no movieron dinero; las alertadas se ejecutaron y quedan para revisión.</p>
        </header>

        @if (session('exito'))
            <p role="status" class="rounded-lg bg-green-100 p-3 text-green-900">{{ session('exito') }}</p>
        @endif
        @error('alert')
            <p role="alert" class="rounded-lg bg-red-100 p-3 text-red-900">{{ $message }}</p>
        @enderror
        @if ($errors->hasAny(['resolution', 'note']))
            <p role="alert" class="rounded-lg bg-red-100 p-3 text-red-900">Elegí una resolución válida y escribí una nota.</p>
        @endif

        <section class="space-y-4" aria-label="Alertas de fraude">
            @forelse ($alerts as $alert)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-semibold">Alerta #{{ $alert->id }} · {{ $alert->decision === 'block' ? 'Bloqueada' : 'Ejecutada con alerta' }}</h2>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Cuenta #{{ $alert->source_account_id }} → cuenta #{{ $alert->destination_account_id }} · {{ $alert->amount }} {{ $alert->currency }} · Puntaje {{ $alert->score }} · {{ $alert->created_at->format('Y-m-d H:i') }}</p>
                            <p class="mt-1 text-sm">Operada por {{ $alert->actor?->name ?? 'usuario eliminado' }} · Estado: {{ ['open' => 'Abierta', 'confirmed' => 'Fraude confirmado', 'dismissed' => 'Descartada'][$alert->status] ?? $alert->status }}</p>
                            <ul class="mt-2 list-disc pl-5 text-sm">
                                @foreach ($alert->findings as $finding)
                                    <li>{{ $finding['description'] }} (+{{ $finding['points'] }})</li>
                                @endforeach
                            </ul>
                            @if ($alert->reviewed_at)
                                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Revisada por {{ $alert->reviewer?->name ?? 'usuario eliminado' }} el {{ $alert->reviewed_at->format('Y-m-d H:i') }} · Nota: {{ $alert->review_note }}</p>
                            @endif
                        </div>
                        @if ($alert->status === 'open')
                            <form method="POST" action="{{ route('fraud-alerts.resolve', $alert->id) }}" class="flex flex-wrap gap-2">
                                @csrf
                                <label class="sr-only" for="resolution-{{ $alert->id }}">Resolución</label>
                                <select id="resolution-{{ $alert->id }}" name="resolution" required class="rounded-lg border px-3 py-2">
                                    <option value="confirmed">Confirmar fraude</option>
                                    <option value="dismissed">Descartar</option>
                                </select>
                                <input name="note" required maxlength="2000" placeholder="Nota de revisión" aria-label="Nota de revisión" class="rounded-lg border px-3 py-2">
                                <button class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">Resolver</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 p-6 text-slate-600 dark:border-slate-800 dark:text-slate-400">Todavía no hay alertas de fraude.</p>
            @endforelse
        </section>
    </div>
@endsection
