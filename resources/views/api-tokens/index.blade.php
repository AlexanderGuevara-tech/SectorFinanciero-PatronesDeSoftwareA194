@extends('layouts.authenticated')

@section('content')
    <section class="mx-auto max-w-3xl" aria-labelledby="api-token-heading">
        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-300">Integraciones</p>
        <h1 id="api-token-heading" class="mt-2 text-3xl font-bold tracking-tight">Emitir token de API</h1>
        <p class="mt-3 text-slate-600 dark:text-slate-400">Generá un token Bearer para autorizar transferencias desde una integración.</p>

        <div class="mt-6 rounded-xl border border-amber-300 bg-amber-50 p-5 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100">
            <h2 class="font-semibold">Copialo ahora</h2>
            <p class="mt-2 text-sm">El token completo se muestra una sola vez. Guardalo en un lugar seguro antes de salir de esta pantalla; no vas a poder volver a consultarlo.</p>
        </div>

        <form id="api-token-form" class="mt-8 grid gap-4" method="POST" action="{{ route('api.tokens.store') }}">
            @csrf
            <button id="issue-token" type="submit" class="w-fit rounded-lg bg-indigo-700 px-5 py-3 font-semibold text-white hover:bg-indigo-800 focus:outline-2 focus:outline-offset-2 focus:outline-indigo-600 dark:bg-indigo-500 dark:hover:bg-indigo-400">
                Emitir token
            </button>
        </form>

        <div id="api-token-result" class="mt-6" role="status" aria-live="polite" aria-atomic="true" tabindex="-1"></div>
    </section>

    <script>
        document.getElementById('api-token-form').addEventListener('submit', async (event) => {
            event.preventDefault();

            const form = event.currentTarget;
            const button = document.getElementById('issue-token');
            const result = document.getElementById('api-token-result');
            const csrfToken = form.querySelector('input[name="_token"]').value;

            button.disabled = true;
            result.replaceChildren();
            result.textContent = 'Emitiendo token…';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error('No se pudo emitir el token. Revisá tus permisos e intentá de nuevo.');
                }

                const data = await response.json();
                const heading = document.createElement('h2');
                heading.className = 'font-semibold text-emerald-800 dark:text-emerald-300';
                heading.textContent = 'Token emitido: copialo ahora';

                const token = document.createElement('code');
                token.className = 'mt-3 block overflow-x-auto rounded-lg bg-slate-900 p-4 font-mono text-sm text-white';
                token.textContent = data.token;
                token.setAttribute('aria-label', 'Token Bearer emitido');

                const notice = document.createElement('p');
                notice.className = 'mt-3 text-sm text-slate-600 dark:text-slate-400';
                notice.textContent = 'Por seguridad, el token no se volverá a mostrar. Copialo y guardalo ahora.';

                result.replaceChildren(heading, token, notice);
                result.focus();
            } catch (error) {
                result.textContent = error.message;
                button.disabled = false;
            }
        });
    </script>
@endsection
