@extends('layouts.app')
@section('title', $subscriber->exists ? $subscriber->name : 'Nuevo suscriptor')

@php
    $editing = $subscriber->exists;
    $val = fn (string $field) => old($field, $subscriber->{$field} ?? []);
    $input = 'field';
@endphp

@section('back', route('subscribers.index'))
@section('header', $editing ? 'Editar suscriptor' : 'Nuevo suscriptor')
@section('subheader', $editing ? $subscriber->name : 'Sus correos, regiones y palabras clave.')

@section('content')

    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <b>Revisa lo siguiente:</b>
            <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('subscribers.update', $subscriber) : route('subscribers.store') }}" class="space-y-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-5 font-semibold text-slate-900">Datos</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="field-label">Nombre</label>
                    <input id="name" name="name" value="{{ old('name', $subscriber->name) }}" maxlength="60" required class="{{ $input }}" placeholder="Ej.: Grupo Indescar">
                    <p class="field-hint">Así lo ves en la lista; no sale en el correo.</p>
                </div>
                <div>
                    <label for="note" class="field-label">Nota (opcional)</label>
                    <input id="note" name="note" value="{{ old('note', $subscriber->note) }}" maxlength="120" class="{{ $input }}" placeholder="Ej.: Cliente de cemento y fierro">
                </div>
            </div>
            <div class="mt-4">
                <label class="field-label">Correos que reciben el informe</label>
                <div data-chips data-name="emails" data-values="{{ json_encode($val('emails')) }}" data-placeholder="Escribe un correo y pulsa Enter" data-email></div>
            </div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3.5 transition hover:border-marca-200 has-[:checked]:border-marca-300 has-[:checked]:bg-marca-50/50">
                    <input type="checkbox" name="full_report" value="1" @checked(old('full_report', $subscriber->full_report ?? true)) class="mt-0.5 h-4 w-4 rounded accent-marca-700">
                    <span class="text-sm"><b>Informe completo cada día</b><br><span class="text-slate-500">Si lo quitas, lo ya informado sale resumido.</span></span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3.5 transition hover:border-marca-200 has-[:checked]:border-marca-300 has-[:checked]:bg-marca-50/50">
                    <input type="checkbox" name="include_uniq" value="1" @checked(old('include_uniq', $subscriber->include_uniq)) class="mt-0.5 h-4 w-4 rounded accent-marca-700">
                    <span class="text-sm"><b>Cotizaciones de la UNIQ</b><br><span class="text-slate-500">Las cotizaciones en línea de la Universidad de Quillabamba.</span></span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-amber-200 bg-amber-50/50 p-3.5 sm:col-span-2">
                    <input type="checkbox" name="unlimited" value="1" @checked(old('unlimited', $subscriber->unlimited)) class="mt-0.5 h-4 w-4 rounded accent-marca-700">
                    <span class="text-sm"><b>Sin límites</b><br><span class="text-slate-500">Normalmente cada suscriptor sigue hasta {{ config('panel.limits.keywords') }} palabras clave, {{ config('panel.limits.regions') }} regiones y {{ config('panel.limits.entities') }} entidades (y {{ config('panel.limits.job_keywords') }} palabras y {{ config('panel.limits.job_regions') }} regiones de empleo). Márcalo para quitarle esos topes; solo tú puedes hacerlo.</span></span>
                </label>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-1 font-semibold text-slate-900">Telegram</h2>
            @if ($editing)
                <p class="mb-3 text-sm text-slate-500">
                    @if ($subscriber->telegram_chat_id) <b class="text-emerald-700">Vinculado.</b> Recibe aquí el resumen diario.
                    @else Envíale este enlace; al abrirlo y pulsar «Iniciar» queda vinculado solo.
                    @endif
                </p>
                @if ($telegramLink)
                    <input readonly value="{{ $telegramLink }}" onclick="this.select()" class="{{ $input }} font-mono text-xs">
                @else
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">Falta configurar <code>TELEGRAM_BOT_USERNAME</code> en el .env. Código de vinculación: <b>{{ $subscriber->telegram_link_code }}</b></p>
                @endif
                <label for="telegram_chat_id" class="field-label mt-4">Chat de Telegram (se llena solo; vacía para desvincular)</label>
                <input id="telegram_chat_id" name="telegram_chat_id" value="{{ old('telegram_chat_id', $subscriber->telegram_chat_id) }}" inputmode="numeric" class="{{ $input }} max-w-xs font-mono">
            @else
                <p class="text-sm text-slate-500">Al guardar, aquí aparecerá el enlace para que el suscriptor vincule su Telegram.</p>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-1 font-semibold text-slate-900">Compras públicas (SEACE)</h2>
            <p class="mb-4 text-sm text-slate-500">Las palabras clave se buscan <b>solo en las regiones</b> elegidas; sin regiones, en todo el país.</p>

            <label class="field-label">Regiones</label>
            <div data-chips data-name="regions" data-values="{{ json_encode($val('regions')) }}" data-placeholder="Elige abajo una región" data-region-label data-readonly></div>
            <div data-region-picker data-target="regions" class="mt-2"></div>

            <label class="field-label mt-6">Palabras clave</label>
            <div data-chips data-name="keywords" data-values="{{ json_encode($val('keywords')) }}" data-placeholder="Escribe una palabra o frase y pulsa Enter" data-quote></div>
            <p class="field-hint">Varias palabras sin comillas: deben estar todas en el proceso. Con el botón de comillas: juntas y en ese orden.</p>

            <label class="field-label mt-6">Entidades que sigue</label>
            <div data-chips data-name="entities" data-values="{{ json_encode($val('entities')) }}" data-placeholder="Parte del nombre: municipalidad, UGEL, red de salud…"></div>
            <p class="field-hint">Recibe todo lo que tengan abierto, esté o no en sus regiones.</p>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-1 font-semibold text-slate-900">Ofertas de empleo</h2>
            <p class="mb-4 text-sm text-slate-500">De Empleos Perú y Talento Perú (SERVIR). Se activan al llenar cualquiera de estos campos.</p>

            <label class="field-label">Palabras del puesto</label>
            <div data-chips data-name="job_keywords" data-values="{{ json_encode($val('job_keywords')) }}" data-placeholder="Ej.: ingeniero, abogado, contador" data-quote></div>

            <label class="field-label mt-6">Regiones de empleo</label>
            <div data-chips data-name="job_regions" data-values="{{ json_encode($val('job_regions')) }}" data-placeholder="Vacío: usa las regiones de arriba" data-region-label data-readonly></div>
            <div data-region-picker data-target="job_regions" class="mt-2"></div>

            <div class="mt-5 max-w-xs">
                <label for="job_min_salary" class="field-label">Sueldo mínimo mensual (S/)</label>
                <input id="job_min_salary" name="job_min_salary" type="number" min="0" step="100" inputmode="numeric"
                       value="{{ old('job_min_salary', $subscriber->job_min_salary) }}" class="{{ $input }}" placeholder="Ej.: 3000">
                <p class="field-hint">Las ofertas sin sueldo publicado se siguen mostrando.</p>
            </div>
        </section>

        @if ($editing)
            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-xs">
                <input type="checkbox" name="paused" value="1" @checked(old('paused', $subscriber->paused)) class="h-4 w-4 rounded accent-marca-700">
                <span><b>En pausa</b> — no se le envía nada hasta que lo quites.</span>
            </label>
        @endif

        <div class="sticky bottom-0 -mx-4 flex justify-end gap-3 border-t border-slate-200 bg-slate-50/90 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-xl sm:border sm:bg-white/90 sm:shadow-sm">
            <a href="{{ route('subscribers.index') }}" class="btn btn-secondary">Cancelar</a>
            <button class="btn btn-primary px-5">Guardar cambios</button>
        </div>
    </form>

    <script>
        const REGIONES = @json($regions);
        const esc = t => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        // Etiquetas: cada una es un <input type="hidden" name="campo[]">; Enter o coma agrega, Retroceso quita la última.
        document.querySelectorAll('[data-chips]').forEach(box => {
            const name = box.dataset.name, values = JSON.parse(box.dataset.values || '[]'), quote = 'quote' in box.dataset;
            box.className = 'flex min-h-[42px] flex-wrap items-center gap-1.5 rounded-lg border border-slate-300 bg-white p-1.5 shadow-xs focus-within:border-marca-600 focus-within:ring-4 focus-within:ring-marca-100';
            const field = document.createElement('input');
            field.type = 'text'; field.placeholder = box.dataset.placeholder; field.autocomplete = 'off';
            field.className = 'min-w-[160px] flex-1 border-0 bg-transparent px-2 py-1.5 text-sm outline-none';
            if ('readonly' in box.dataset) field.readOnly = true;
            const shown = v => 'regionLabel' in box.dataset ? v.replace('/', ' › ') : v;
            const draw = () => {
                box.querySelectorAll('.chip').forEach(c => c.remove());
                values.forEach((v, i) => {
                    const exact = /^".*"$/.test(v), phrase = /\s/.test(v.replace(/"/g, ''));
                    const chip = document.createElement('span');
                    chip.className = 'chip inline-flex items-center gap-1 rounded-md border border-marca-200 bg-marca-50 py-0.5 pl-2 pr-0.5 text-[13px] font-medium text-marca-800';
                    chip.innerHTML = `<input type="hidden" name="${name}[]" value="${esc(v)}">${esc(shown(v))}`
                        + (quote && phrase ? `<button type="button" data-q="${i}" title="Frase exacta: las palabras van juntas" class="rounded px-1 text-xs font-bold ${exact ? 'bg-marca-700 text-white' : 'text-marca-700 hover:bg-marca-100'}">“”</button>` : '')
                        + `<button type="button" data-x="${i}" aria-label="Quitar" class="rounded px-1.5 text-base leading-none hover:bg-marca-200">×</button>`;
                    box.insertBefore(chip, field);
                });
            };
            // misma limpieza que el servidor (App\Support\Keywords): comillas tipográficas, sueltas o vacías fuera
            const cleanPhrase = raw => {
                let t = raw.replace(/[“”„‟«»″]|''/g, '"').replace(/,/g, ' ').replace(/\s+/g, ' ').trim();
                const exact = t.length > 1 && t.startsWith('"') && t.endsWith('"');
                t = t.replace(/"/g, ' ').replace(/\s+/g, ' ').trim();
                if (!/[\p{L}\p{N}]/u.test(t)) return '';
                return exact && t.includes(' ') ? `"${t}"` : t;
            };
            const key = t => t.replace(/"/g, '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
            const add = raw => {
                const v = quote ? cleanPhrase(raw) : raw.replace(/,/g, ' ').replace(/\s+/g, ' ').trim();
                if (!v) return false;
                if ('email' in box.dataset && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v)) { field.setCustomValidity('Ese correo no parece válido'); field.reportValidity(); field.setCustomValidity(''); return false; }
                if (!values.some(x => key(x) === key(v))) values.push(v);
                draw(); return true;
            };
            box.add = add;
            box.append(field); draw();
            field.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); if (add(field.value)) field.value = ''; }
                else if (e.key === 'Backspace' && !field.value && values.length) { values.pop(); draw(); }
            });
            field.addEventListener('blur', () => { if (add(field.value)) field.value = ''; });
            field.addEventListener('paste', e => {
                const t = e.clipboardData.getData('text');
                if (/[,;\n]/.test(t)) { e.preventDefault(); t.split(/[,;\n]+/).forEach(add); }
            });
            box.addEventListener('click', e => {
                const x = e.target.closest('[data-x]'), q = e.target.closest('[data-q]');
                if (x) { values.splice(+x.dataset.x, 1); draw(); }
                else if (q) { const i = +q.dataset.q, v = values[i]; values[i] = /^".*"$/.test(v) ? v.slice(1, -1) : `"${v}"`; draw(); }
                else field.focus();
            });
        });

        // Selector de región: departamento + provincia opcional -> agrega "CUSCO" o "CUSCO/LA CONVENCION".
        document.querySelectorAll('[data-region-picker]').forEach(host => {
            host.className = 'grid gap-2 sm:grid-cols-[1fr_1fr_auto]';
            const base = 'field';
            host.innerHTML = `<select class="${base}" aria-label="Región"><option value="">Región…</option>${REGIONES.map(r => `<option>${esc(r.name)}</option>`).join('')}</select>
                <select class="${base}" aria-label="Provincia" disabled><option value="">Toda la región</option></select>
                <button type="button" class="btn btn-secondary">+ Agregar</button>`;
            const [dep, prov, btn] = host.children;
            dep.addEventListener('change', () => {
                const r = REGIONES.find(x => x.name === dep.value);
                prov.innerHTML = '<option value="">Toda la región</option>' + (r ? r.provinces.map(p => `<option>${esc(p)}</option>`).join('') : '');
                prov.disabled = !r;
            });
            btn.addEventListener('click', () => {
                if (!dep.value) return dep.focus();
                document.querySelector(`[data-chips][data-name="${host.dataset.target}"]`).add(dep.value + (prov.value ? '/' + prov.value : ''));
                dep.value = ''; dep.dispatchEvent(new Event('change'));
            });
        });
    </script>
@endsection
