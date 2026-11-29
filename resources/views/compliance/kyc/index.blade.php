@extends('layouts.authenticated')

@section('content')
    <div class="mx-auto max-w-7xl space-y-8">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Simulación educativa · datos ficticios</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Verificación de identidad (KYC)</h1>
            <p class="mt-3 text-slate-600 dark:text-slate-400">Clientes pendientes de verificación. Las listas restrictivas (PEP y sanciones) son una simulación configurable y no representan cumplimiento regulatorio real. Un cliente no verificado no puede transferir ni recibir depósitos.</p>
        </header>

        @if (session('exito'))
            <p role="status" class="rounded-lg bg-green-100 p-3 text-green-900">{{ session('exito') }}</p>
        @endif
        @error('customer')
            <p role="alert" class="rounded-lg bg-red-100 p-3 text-red-900">{{ $message }}</p>
        @enderror
        @if ($errors->hasAny(['resolution', 'note']))
            <p role="alert" class="rounded-lg bg-red-100 p-3 text-red-900">Elegí una resolución válida y escribí una nota.</p>
        @endif

        <section class="space-y-4" aria-label="Clientes pendientes de verificación">
            @forelse ($clientes as $cliente)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-semibold">{{ $cliente->name }}</h2>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $cliente->doc_type }} {{ $cliente->doc_number }} · {{ $cliente->customer_type === 'company' ? 'Empresa' : 'Persona' }} · Alta {{ $cliente->created_at?->format('Y-m-d H:i') }}</p>
                            <p class="mt-1 text-sm">Riesgo: {{ ['low' => 'Bajo', 'medium' => 'Medio', 'high' => 'Alto'][$cliente->kyc_risk_level] ?? $cliente->kyc_risk_level }} · Registrado por {{ $cliente->creador?->name ?? 'sin registro' }}</p>
                            @if ($cliente->kyc_notes)
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Nota: {{ $cliente->kyc_notes }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('compliance.kyc.resolve', $cliente->id) }}" class="flex flex-wrap gap-2">
                            @csrf
                            <label class="sr-only" for="resolution-{{ $cliente->id }}">Resolución</label>
                            <select id="resolution-{{ $cliente->id }}" name="resolution" required class="rounded-lg border px-3 py-2">
                                <option value="verified">Verificar</option>
                                <option value="rejected">Rechazar</option>
                            </select>
                            <input name="note" required maxlength="2000" placeholder="Nota de revisión" aria-label="Nota de revisión" class="rounded-lg border px-3 py-2">
                            <button class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">Resolver</button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 p-6 text-slate-600 dark:border-slate-800 dark:text-slate-400">No hay clientes pendientes de verificación.</p>
            @endforelse
        </section>
    </div>
@endsection
