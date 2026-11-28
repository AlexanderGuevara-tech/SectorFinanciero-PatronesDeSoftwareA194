{{-- Select input for the customer onboarding wizard --}}
<div>
    <label for="{{ $nombre }}" class="block text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $etiqueta }}</label>
    <select id="{{ $nombre }}" name="{{ $nombre }}" required @error($nombre) aria-invalid="true" @enderror
        class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
        <option value="">Seleccioná…</option>
        @foreach ($opciones as $valor => $texto)
            <option value="{{ $valor }}" @selected(old($nombre) === (string) $valor)>{{ $texto }}</option>
        @endforeach
    </select>
    @error($nombre)
        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
