@extends('layouts.authenticated')

@php
    $input = 'mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100';
    $label = 'block text-sm font-semibold text-slate-900 dark:text-slate-100';
    $pasos = [
        1 => ['titulo' => 'Identidad', 'campos' => ['first_names', 'last_names', 'doc_type', 'doc_number', 'birth_date', 'nationality', 'gender', 'marital_status', 'email', 'phone']],
        2 => ['titulo' => 'Domicilio', 'campos' => ['state', 'city', 'address', 'postal_code']],
        3 => ['titulo' => 'Perfil económico', 'campos' => ['occupation', 'employment_status', 'employer', 'monthly_income', 'income_currency', 'source_of_funds']],
        4 => ['titulo' => 'Confirmación', 'campos' => []],
    ];
    $pasoInicial = 1;
    foreach ($pasos as $numero => $paso) {
        if ($errors->hasAny($paso['campos'])) { $pasoInicial = $numero; break; }
    }
@endphp

@section('content')
    <div class="mx-auto max-w-3xl">
        <header>
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Registro bancario</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">Alta de cliente</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Persona natural. Todos los datos son obligatorios salvo que se indique lo contrario, conforme a la política de conocimiento del cliente.</p>
        </header>

        <ol class="mt-8 grid grid-cols-4 gap-2 text-xs font-semibold" aria-label="Pasos del alta">
            @foreach ($pasos as $numero => $paso)
                <li data-indicador="{{ $numero }}" class="rounded-lg border px-3 py-2 text-center">{{ $numero }}. {{ $paso['titulo'] }}</li>
            @endforeach
        </ol>

        @if ($errors->any())
            <div class="mt-6 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">Revisá los campos marcados antes de continuar.</div>
        @endif

        <form id="alta-cliente" method="POST" action="{{ route('admin.clientes.store') }}" class="mt-6 rounded-2xl border p-6" novalidate data-paso-inicial="{{ $pasoInicial }}">
            @csrf

            {{-- Paso 1: Identidad --}}
            <fieldset data-paso="1" class="space-y-5">
                <legend class="text-lg font-bold">Identidad</legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    @include('clientes.partials.campo', ['nombre' => 'first_names', 'etiqueta' => 'Nombres', 'atributos' => 'autocomplete=given-name'])
                    @include('clientes.partials.campo', ['nombre' => 'last_names', 'etiqueta' => 'Apellidos', 'atributos' => 'autocomplete=family-name'])
                    @include('clientes.partials.seleccion', ['nombre' => 'doc_type', 'etiqueta' => 'Tipo de documento', 'opciones' => $catalogo::TIPOS_DOCUMENTO])
                    @include('clientes.partials.campo', ['nombre' => 'doc_number', 'etiqueta' => 'Número de documento', 'ayuda' => 'Sin puntos ni guiones. Ej.: 1023456789'])
                    @include('clientes.partials.campo', ['nombre' => 'birth_date', 'etiqueta' => 'Fecha de nacimiento', 'tipo' => 'date', 'atributos' => 'max='.now()->subYears(18)->toDateString()])
                    @include('clientes.partials.campo', ['nombre' => 'nationality', 'etiqueta' => 'Nacionalidad', 'valor' => 'Colombiana'])
                    @include('clientes.partials.seleccion', ['nombre' => 'gender', 'etiqueta' => 'Sexo', 'opciones' => $catalogo::SEXOS])
                    @include('clientes.partials.seleccion', ['nombre' => 'marital_status', 'etiqueta' => 'Estado civil', 'opciones' => $catalogo::ESTADOS_CIVILES])
                    @include('clientes.partials.campo', ['nombre' => 'email', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'atributos' => 'autocomplete=email'])
                    @include('clientes.partials.campo', ['nombre' => 'phone', 'etiqueta' => 'Teléfono', 'tipo' => 'tel', 'ayuda' => 'Celular o fijo, ej.: 300 123 4567. Se acepta el prefijo +57', 'atributos' => 'autocomplete=tel'])
                </div>
            </fieldset>

            {{-- Paso 2: Domicilio --}}
            <fieldset data-paso="2" class="space-y-5" hidden>
                <legend class="text-lg font-bold">Domicilio</legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    @include('clientes.partials.seleccion', ['nombre' => 'state', 'etiqueta' => 'Departamento', 'opciones' => array_combine(array_keys($catalogo::DEPARTAMENTOS), array_keys($catalogo::DEPARTAMENTOS))])
                    @include('clientes.partials.seleccion', ['nombre' => 'city', 'etiqueta' => 'Ciudad o municipio', 'opciones' => array_combine(array_merge(...array_values($catalogo::DEPARTAMENTOS)), array_merge(...array_values($catalogo::DEPARTAMENTOS)))])
                    @include('clientes.partials.campo', ['nombre' => 'postal_code', 'etiqueta' => 'Código postal', 'ayuda' => 'Ej.: 050021', 'atributos' => 'inputmode=numeric pattern=\d{6} maxlength=6'])
                    <div class="sm:col-span-2">
                        @include('clientes.partials.campo', ['nombre' => 'address', 'etiqueta' => 'Dirección', 'ayuda' => 'Calle o carrera con número, apartamento y barrio. Ej.: Calle 10 # 43-25, Apto 402, El Poblado', 'atributos' => 'autocomplete=street-address'])
                    </div>
                </div>
            </fieldset>

            {{-- Paso 3: Perfil económico --}}
            <fieldset data-paso="3" class="space-y-5" hidden>
                <legend class="text-lg font-bold">Perfil económico</legend>
                <div class="grid gap-5 sm:grid-cols-2">
                    @include('clientes.partials.campo', ['nombre' => 'occupation', 'etiqueta' => 'Profesión u ocupación'])
                    @include('clientes.partials.seleccion', ['nombre' => 'employment_status', 'etiqueta' => 'Situación laboral', 'opciones' => $catalogo::SITUACIONES_LABORALES])
                    <div class="sm:col-span-2" data-empleador>
                        @include('clientes.partials.campo', ['nombre' => 'employer', 'etiqueta' => 'Empleador', 'ayuda' => 'Razón social de la empresa donde trabaja', 'opcional' => true])
                    </div>
                    @include('clientes.partials.campo', ['nombre' => 'monthly_income', 'etiqueta' => 'Ingreso mensual', 'tipo' => 'number', 'atributos' => 'min=0 step=0.01'])
                    @include('clientes.partials.seleccion', ['nombre' => 'income_currency', 'etiqueta' => 'Moneda del ingreso', 'opciones' => $catalogo::MONEDAS])
                    <div class="sm:col-span-2">
                        @include('clientes.partials.seleccion', ['nombre' => 'source_of_funds', 'etiqueta' => 'Origen de los fondos', 'opciones' => $catalogo::ORIGENES_FONDOS])
                    </div>
                </div>
            </fieldset>

            {{-- Paso 4: Confirmación --}}
            <fieldset data-paso="4" class="space-y-4" hidden>
                <legend class="text-lg font-bold">Confirmación</legend>
                <p class="text-sm text-slate-600 dark:text-slate-400">Verificá los datos con el documento original del cliente antes de registrar.</p>
                <dl id="resumen" class="divide-y rounded-lg border text-sm"></dl>
            </fieldset>

            <div class="mt-8 flex items-center justify-between">
                <a href="{{ route('admin.clientes.index') }}" class="text-sm font-semibold text-slate-600">Cancelar</a>
                <div class="flex gap-3">
                    <button type="button" data-accion="anterior" class="rounded-lg border px-4 py-2 font-semibold">Anterior</button>
                    <button type="button" data-accion="siguiente" class="rounded-lg bg-indigo-600 px-4 py-2 font-semibold text-white">Siguiente</button>
                    <button type="submit" data-accion="enviar" class="rounded-lg bg-green-600 px-4 py-2 font-semibold text-white">Registrar cliente</button>
                </div>
            </div>
        </form>
    </div>

    @include('clientes.partials.asistente-script', ['formulario' => 'alta-cliente'])
@endsection
