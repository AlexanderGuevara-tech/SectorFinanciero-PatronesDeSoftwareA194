@extends('layouts.authenticated')

@section('content')
    <div class="mx-auto max-w-7xl space-y-8">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Simulación educativa · datos ficticios</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Solicitudes de cuenta</h1>
            <p class="mt-3 text-slate-600 dark:text-slate-400">Las solicitudes quedan pendientes hasta que una persona autorizada las apruebe. No se realizan verificaciones de identidad.</p>
        </header>

        @if (session('exito'))
            <p role="status" class="rounded-lg bg-green-100 p-3 text-green-900">{{ session('exito') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="rounded-lg bg-red-100 p-3 text-red-900">{{ session('error') }}</p>
        @endif
        @error('application')
            <p role="alert" class="rounded-lg bg-red-100 p-3 text-red-900">{{ $message }}</p>
        @enderror

        <section class="space-y-4" aria-label="Historial de solicitudes">
            @forelse ($applications as $application)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-semibold">{{ $application->applicant_data['name'] ?? $application->applicant_data['company_name'] ?? '' }}</h2>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $application->applicant_type === 'company' ? 'Empresa' : 'Persona natural' }}{{ isset($application->applicant_data['doc_number']) ? ' · '.($application->applicant_data['doc_type'] ?? '').' '.$application->applicant_data['doc_number'] : '' }} · {{ $application->account_type }} · {{ $application->family === 'empresarial' ? 'Empresarial' : 'Personal' }}</p>
                            <p class="mt-1 text-sm">{{ ucfirst($application->status) }} · Solicitud #{{ $application->id }}</p>
                            @if ($application->decided_at)
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Decidida por {{ $application->reviewer?->name ?? 'usuario eliminado' }} el {{ $application->decided_at->format('Y-m-d H:i') }}@if ($application->decision_reason) · Motivo: {{ $application->decision_reason }}@endif</p>
                            @endif
                            @if ($application->account_id)
                                <a class="mt-2 inline-block text-indigo-700 underline dark:text-indigo-300" href="{{ route('accounts.show', $application->account_id) }}">Ver cuenta #{{ $application->account_id }}</a>
                            @endif
                        </div>
                        @if ($application->status === 'pending')
                            <div class="flex flex-wrap gap-3">
                                <form method="POST" action="{{ route('account-applications.approve', $application->id) }}">@csrf<button class="rounded-lg bg-green-700 px-4 py-2 font-semibold text-white">Aprobar</button></form>
                                <form method="POST" action="{{ route('account-applications.reject', $application->id) }}" class="flex gap-2">@csrf<input name="reason" required maxlength="2000" placeholder="Motivo de rechazo" aria-label="Motivo de rechazo" class="rounded-lg border px-3 py-2"><button class="rounded-lg bg-red-700 px-4 py-2 font-semibold text-white">Rechazar</button></form>
                            </div>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 p-6 text-slate-600 dark:border-slate-800 dark:text-slate-400">Todavía no hay solicitudes de cuenta.</p>
            @endforelse
        </section>
    </div>
@endsection
