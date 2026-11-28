{{-- Text-like input for the customer onboarding wizard --}}
<div>
    <label for="{{ $nombre }}" class="block text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $etiqueta }}</label>
    <input type="{{ $tipo ?? 'text' }}" id="{{ $nombre }}" name="{{ $nombre }}" value="{{ old($nombre, $valor ?? '') }}"
        {!! $atributos ?? '' !!} @unless ($opcional ?? false) required @endunless
        @error($nombre) aria-invalid="true" @enderror
        class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
    @isset($ayuda)
        <p class="mt-1 text-xs text-slate-500">{{ $ayuda }}</p>
    @endisset
    @error($nombre)
        <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
