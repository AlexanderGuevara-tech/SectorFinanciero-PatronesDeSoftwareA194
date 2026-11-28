    <script>
        (() => {
            const form = document.getElementById(@json($formulario));
            const pasos = [...form.querySelectorAll('[data-paso]')];
            const total = pasos.length;
            const boton = (accion) => form.querySelector(`[data-accion="${accion}"]`);
            const empleo = form.elements['employment_status'];
            const departamento = form.elements['state'];
            const ciudad = form.elements['city'];
            const ciudadesPorDepartamento = @json($catalogo::DEPARTAMENTOS);
            const sincronizarCiudades = () => {
                if (!departamento || !ciudad) return;
                const elegida = ciudad.value;
                const ciudades = ciudadesPorDepartamento[departamento.value] ?? [];
                ciudad.replaceChildren(new Option(ciudades.length ? 'Seleccioná…' : 'Elegí primero el departamento', ''));
                ciudades.forEach((nombre) => ciudad.add(new Option(nombre, nombre, false, nombre === elegida)));
                ciudad.disabled = ciudades.length === 0;
            };
            const empleador = form.querySelector('[data-empleador]');
            let actual = Number(form.dataset.pasoInicial);

            const sincronizarEmpleador = () => {
                if (!empleo || !empleador) return;
                const requerido = empleo.value === 'dependiente';
                empleador.hidden = !requerido;
                form.elements['employer'].required = requerido;
            };

            const armarResumen = () => {
                const resumen = document.getElementById('resumen');
                resumen.innerHTML = '';
                pasos.slice(0, -1).forEach((paso) => {
                    paso.querySelectorAll('input, select').forEach((campo) => {
                        if (campo.closest('[hidden]') && campo.closest('[data-empleador]')) return;
                        const valor = campo.tagName === 'SELECT' ? campo.selectedOptions[0]?.text : campo.value;
                        const fila = document.createElement('div');
                        fila.className = 'flex justify-between gap-4 px-4 py-2';
                        const dt = document.createElement('dt');
                        dt.className = 'text-slate-500';
                        dt.textContent = form.querySelector(`label[for="${campo.id}"]`)?.textContent ?? campo.name;
                        const dd = document.createElement('dd');
                        dd.className = 'font-semibold text-right';
                        dd.textContent = valor || '—';
                        fila.append(dt, dd);
                        resumen.append(fila);
                    });
                });
            };

            const mostrar = (numero) => {
                actual = numero;
                pasos.forEach((paso) => { paso.hidden = Number(paso.dataset.paso) !== numero; });
                form.querySelectorAll('[data-indicador]').forEach((item) => {
                    const activo = Number(item.dataset.indicador) === numero;
                    item.classList.toggle('bg-indigo-600', activo);
                    item.classList.toggle('text-white', activo);
                    item.setAttribute('aria-current', activo ? 'step' : 'false');
                });
                boton('anterior').hidden = numero === 1;
                boton('siguiente').hidden = numero === total;
                boton('enviar').hidden = numero !== total;
                if (numero === total) armarResumen();
            };

            const pasoValido = () => [...pasos[actual - 1].querySelectorAll('input, select')]
                .filter((campo) => !campo.closest('[data-empleador][hidden]'))
                .every((campo) => campo.reportValidity());

            boton('siguiente').addEventListener('click', () => { if (pasoValido()) mostrar(actual + 1); });
            boton('anterior').addEventListener('click', () => mostrar(actual - 1));
            empleo?.addEventListener('change', sincronizarEmpleador);
            departamento?.addEventListener('change', sincronizarCiudades);

            sincronizarCiudades();

            sincronizarEmpleador();
            mostrar(actual);
        })();
    </script>
