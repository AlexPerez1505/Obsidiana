{{--
    Ficha de Recursos Humanos de un usuario ya registrado.

    No crea cuentas: eso pasa por el registro y su aprobación. Aquí se
    completan los datos laborales, los roles y los documentos.

    Se abre desde cualquier botón [data-abrir-rh]; si el botón trae
    data-usuario, el select llega ya seleccionado.

    Recibe: $users, $roles.
--}}

<dialog id="modalRh" class="rh-modal">
    <form method="POST" action="{{ route('admin.users.hrProfile.update') }}" enctype="multipart/form-data">
        @csrf

        <div class="rh-head">
            <div>
                <x-ui.section-title style="margin:0 0 4px;">Datos del usuario</x-ui.section-title>
                <p class="campo-nota" style="margin:0;">
                    Elige a alguien ya registrado y completa su ficha. Aquí no se crean cuentas nuevas.
                </p>
            </div>
            <button type="button" class="btn-icono" data-cerrar-rh aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="rh-body">
            <x-ui.form-group label="Usuario *" for="hr_user_id">
                <select id="hr_user_id" name="user_id" required onchange="rellenarDatosRhUsuario(this)">
                    <option value="">— Selecciona un usuario —</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}"
                            data-name="{{ $u->name }}"
                            data-email="{{ $u->email }}"
                            data-editable="{{ app(\App\Services\Administracion\CuentasDeUsuario::class)->rechazoAlEditarCuenta($u, auth()->user()) ? '0' : '1' }}"
                            data-position="{{ $u->position }}"
                            data-cargo="{{ $u->cargo }}"
                            data-phone="{{ $u->phone }}"
                            data-payroll="{{ $u->payroll_number }}"
                            data-checador="{{ $u->checador_id }}"
                            data-curp="{{ $u->curp }}"
                            data-ine="{{ $u->ine }}"
                            data-acta="{{ $u->acta_nacimiento }}"
                            data-licencia="{{ $u->licencia }}"
                            data-domicilio="{{ $u->domicilio }}"
                            data-fecha-ingreso="{{ optional($u->fecha_ingreso)->format('Y-m-d') }}"
                            data-vacaciones="{{ $u->vacaciones_disponibles }}"
                            data-nce="{{ $u->nombre_contacto_emergencia }}"
                            data-numce="{{ $u->numero_contacto_emergencia }}"
                            data-domce="{{ $u->domicilio_contacto_emergencia }}"
                            data-nces="{{ $u->nombre_contacto_emergencia_secundario }}"
                            data-numces="{{ $u->numero_contacto_emergencia_secundario }}"
                            data-domces="{{ $u->domicilio_contacto_emergencia_secundario }}"
                            data-avatar="{{ $u->avatarUrl() }}"
                            data-avatar-foco="{{ $u->avatar_foco }}"
                            data-roles="{{ $u->roles->pluck('id')->implode(',') }}"
                            data-docs='@json($u->employeeDocuments->mapWithKeys(fn ($doc) => [$doc->name => route("admin.users.documento", ["user" => $u, "documento" => $doc->id])]))'>
                            {{ $u->name }} — {{ $u->email }}
                        </option>
                    @endforeach
                </select>
            </x-ui.form-group>

            {{-- ---------------- Cuenta ---------------- --}}
            <div class="rh-cuenta" data-rh-cuenta>
                <div class="rh-grid">
                    <x-ui.form-group label="Nombre *" name="name" required />
                    <x-ui.form-group label="Correo *" name="email" type="email" required />
                    <x-ui.form-group label="Contraseña nueva" for="rh_password">
                        <input id="rh_password" type="password" name="password" minlength="8" autocomplete="new-password" data-no-mayus placeholder="Déjala en blanco para no cambiarla">
                        @error('password')<p class="err">{{ $message }}</p>@enderror
                    </x-ui.form-group>
                    <x-ui.form-group label="Repite la contraseña" for="rh_password2">
                        <input id="rh_password2" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" data-no-mayus>
                    </x-ui.form-group>
                </div>
                <p class="campo-nota" style="margin:2px 0 0;">Al cambiar la contraseña se cierran sus sesiones abiertas; avísale la nueva en persona.</p>
                <p class="campo-nota rh-cuenta-bloqueada" data-rh-cuenta-bloqueada hidden>Nombre, correo y contraseña de un administrador solo los cambia otro administrador.</p>
                @error('cuenta')<p class="err">{{ $message }}</p>@enderror
            </div>

            {{-- ---------------- Foto ---------------- --}}
            <div style="display:flex; align-items:center; gap:14px; margin-bottom:4px;">
                <input type="hidden" name="avatar_foco" data-rh-foco value="">
                <div data-rh-foco-wrap style="position:relative;width:64px;height:64px;border-radius:50%;overflow:hidden;border:1px solid var(--border);display:none;cursor:crosshair;flex:0 0 64px;">
                    <img data-rh-avatar src="" alt="Foto del usuario"
                         style="width:100%;height:100%;object-fit:cover;">
                    <span data-rh-foco-punto style="position:absolute;width:12px;height:12px;border:2px solid #fff;border-radius:50%;background:rgba(0,0,0,.35);transform:translate(-50%,-50%);pointer-events:none;display:none;"></span>
                </div>
                <x-ui.form-group label="Foto del usuario" for="avatar" style="flex:1; margin:0;">
                    <input type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.webp">
                    <small class="campo-nota">JPG, PNG o WebP, máx. 5 MB. Toca la foto donde está la cara para ajustar el recorte.</small>
                </x-ui.form-group>
            </div>

            {{-- ---------------- Roles ---------------- --}}
            <div class="rh-seccion">
                <x-ui.section-title style="margin:0 0 4px;">Roles</x-ui.section-title>
                <p class="campo-nota" style="margin:0 0 10px;">
                    Definen qué puede hacer. Se configuran en
                    <a href="{{ route('configuracion.roles.index') }}" class="link">Roles y permisos</a>.
                    Con varios roles, se queda con la suma.
                </p>
                <div class="rh-chips">
                    @foreach ($roles as $role)
                        <label class="rh-chip">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}">
                            <span>{{ $role->label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- ---------------- Datos laborales ---------------- --}}
            <div class="rh-seccion">
                <x-ui.section-title style="margin:0 0 10px;">Datos laborales</x-ui.section-title>
                <div class="rh-grid">
                    <x-ui.form-group label="Puesto" name="position" placeholder="Ej. Ingeniero de sistemas" />
                    <x-ui.form-group label="Cargo" name="cargo" placeholder="Ej. Ingeniero, Licenciado" />
                    <x-ui.form-group label="Teléfono" name="phone" />
                    <x-ui.form-group label="Número de nómina" name="payroll_number" />
                    <x-ui.form-group label="ID de checador" name="checador_id" />
                    <x-ui.form-group label="Fecha de ingreso" name="fecha_ingreso" type="date" />
                    <x-ui.form-group label="Vacaciones disponibles (días)" name="vacaciones_disponibles" for="vacaciones_disponibles">
                        <input id="vacaciones_disponibles" type="number" name="vacaciones_disponibles" min="0" step="1">
                    </x-ui.form-group>
                </div>
            </div>

            {{-- ---------------- Identificación ---------------- --}}
            <div class="rh-seccion">
                <x-ui.section-title style="margin:0 0 4px;">Identificación</x-ui.section-title>
                <p class="campo-nota" style="margin:0 0 10px;">
                    Captura el número o folio y, si quieres, sube el documento (PDF, imagen o archivo de Office, máx. 20 MB por documento).
                </p>
                <div class="rh-grid">
                    <div>
                        <x-ui.form-group label="CURP" name="curp" maxlength="18" />
                        <x-ui.file-chip name="curp_file" doc="CURP" />
                    </div>
                    <div>
                        <x-ui.form-group label="INE" name="ine" />
                        <x-ui.file-chip name="ine_file" doc="INE" />
                    </div>
                    <div>
                        <x-ui.form-group label="Acta de nacimiento" name="acta_nacimiento" />
                        <x-ui.file-chip name="acta_nacimiento_file" doc="Acta de nacimiento" />
                    </div>
                    <div>
                        <x-ui.form-group label="Licencia de manejo" name="licencia" />
                        <x-ui.file-chip name="licencia_file" doc="Licencia de manejo" />
                    </div>
                </div>
                <x-ui.form-group label="Domicilio" name="domicilio" />
            </div>

            {{-- ---------------- Contactos de emergencia ---------------- --}}
            <div class="rh-seccion">
                <x-ui.section-title style="margin:0 0 10px;">Contacto de emergencia</x-ui.section-title>
                <div class="rh-grid">
                    <x-ui.form-group label="Nombre" name="nombre_contacto_emergencia" />
                    <x-ui.form-group label="Teléfono" name="numero_contacto_emergencia" />
                </div>
                <x-ui.form-group label="Domicilio del contacto" name="domicilio_contacto_emergencia" />
            </div>

            <div class="rh-seccion rh-seccion--ultima">
                <x-ui.section-title style="margin:0 0 10px;">Contacto de emergencia secundario</x-ui.section-title>
                <div class="rh-grid">
                    <x-ui.form-group label="Nombre" name="nombre_contacto_emergencia_secundario" />
                    <x-ui.form-group label="Teléfono" name="numero_contacto_emergencia_secundario" />
                </div>
                <x-ui.form-group label="Domicilio del contacto" name="domicilio_contacto_emergencia_secundario" />
            </div>
        </div>

        <div class="rh-pie">
            <button type="button" class="btn btn--ghost" data-cerrar-rh>Cancelar</button>
            <button type="submit" class="btn">Guardar</button>
        </div>
    </form>
</dialog>

<style>
    .rh-modal { width:min(680px, calc(100vw - 24px)); max-height:88vh; padding:0; overflow:hidden;
                border:1px solid var(--border); border-radius:16px;
                background:var(--surface); color:var(--text); }
    .rh-modal::backdrop { background:rgba(15,23,42,.45); }
    .rh-modal form { display:flex; flex-direction:column; max-height:88vh; }

    .rh-head { display:flex; align-items:flex-start; gap:12px; padding:20px 24px 16px;
               border-bottom:1px solid var(--border); }
    .rh-head > div:first-child { flex:1; min-width:0; }

    .rh-body { flex:1; overflow-y:auto; padding:18px 24px; }

    .rh-cuenta { margin-bottom:16px; padding-bottom:16px; border-bottom:1px solid var(--border); }
    .rh-cuenta-bloqueada { margin-top:6px !important; color:var(--danger) !important; }
    .rh-seccion { padding-top:16px; margin-top:16px; border-top:1px solid var(--border); }
    .rh-seccion--ultima { padding-bottom:4px; }

    .rh-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:0 16px; }

    .rh-chips { display:flex; gap:8px; flex-wrap:wrap; }
    .rh-chip input { position:absolute; opacity:0; width:0; height:0; }
    .rh-chip span { display:inline-flex; align-items:center; padding:7px 14px; border-radius:999px;
                    border:1px solid var(--border); font-size:13px; cursor:pointer; user-select:none;
                    transition:background .15s, border-color .15s, color .15s; }
    .rh-chip span:hover { border-color:var(--primary); color:var(--primary); }
    .rh-chip input:checked + span { background:var(--primary); border-color:var(--primary); color:#fff; }
    .rh-chip input:focus-visible + span { outline:2px solid var(--primary); outline-offset:2px; }

    .rh-pie { display:flex; justify-content:flex-end; gap:10px; padding:16px 24px;
              border-top:1px solid var(--border); background:var(--surface-2); }

    @media (max-width: 640px) {
        .rh-modal { width:100vw; max-width:100vw; max-height:100vh; border-radius:0; }
        .rh-modal form { max-height:100vh; }
        .rh-pie { flex-direction:column-reverse; }
        .rh-pie .btn { width:100%; justify-content:center; }
    }
</style>

@push('scripts')
<script>
(function () {
    var modal = document.getElementById('modalRh');
    if (!modal) return;

    /*
    | En fase de captura a propósito: el menú de tres puntos llama a
    | stopPropagation() en los clics de su interior, así que un listener
    | normal en document nunca vería el botón "Editar datos y roles".
    */
    document.addEventListener('click', function (e) {
        var abrir = e.target.closest('[data-abrir-rh]');

        if (abrir) {
            var select = document.getElementById('hr_user_id');
            var id = abrir.dataset.usuario || '';

            select.value = id;
            rellenarDatosRhUsuario(select);   // vacío también limpia el formulario
            modal.showModal();
            return;
        }

        if (e.target === modal || e.target.closest('[data-cerrar-rh]')) modal.close();
    }, true);

    // Si el guardado falló, se vuelve a abrir con lo que se había escrito.
    @if ($errors->any() && old('user_id'))
        var selectRh = document.getElementById('hr_user_id');
        selectRh.value = @json((string) old('user_id'));
        rellenarDatosRhUsuario(selectRh);
        modal.querySelector('[name="name"]').value = @json(old('name'));
        modal.querySelector('[name="email"]').value = @json(old('email'));
        modal.showModal();
    @endif

    /* Punto de enfoque del avatar: clic sobre la vista previa marca dónde
       está la cara; el recorte circular la centra ahí. */
    var focoWrap = modal.querySelector('[data-rh-foco-wrap]');
    var focoImg = modal.querySelector('[data-rh-avatar]');
    var focoPunto = modal.querySelector('[data-rh-foco-punto]');
    var focoCampo = modal.querySelector('[data-rh-foco]');

    function rhPonerPunto() {
        var foco = (focoCampo?.value || '').split(',');
        if (focoPunto) {
            focoPunto.style.left = foco[0] + '%';
            focoPunto.style.top = foco[1] + '%';
            focoPunto.style.display = focoCampo?.value ? 'block' : 'none';
        }
    }

    window.rhMostrarFoto = function (src, foco) {
        if (focoImg.getAttribute('src')?.startsWith('blob:')) URL.revokeObjectURL(focoImg.src);
        focoImg.src = src || '';
        focoWrap.style.display = src ? 'block' : 'none';
        var xy = foco || '50,50';
        focoImg.style.objectPosition = xy.replace(',', '% ') + '%';
        if (focoCampo) focoCampo.value = foco || '';
        rhPonerPunto();
    };

    focoWrap?.addEventListener('click', function (e) {
        var r = focoWrap.getBoundingClientRect();
        var x = Math.max(0, Math.min(100, Math.round((e.clientX - r.left) / r.width * 100)));
        var y = Math.max(0, Math.min(100, Math.round((e.clientY - r.top) / r.height * 100)));
        if (focoCampo) focoCampo.value = x + ',' + y;
        focoImg.style.objectPosition = x + '% ' + y + '%';
        rhPonerPunto();
    });

    var avatar = modal.querySelector('[name="avatar"]');
    avatar?.addEventListener('change', function () {
        var archivo = avatar.files[0];
        var opt = document.getElementById('hr_user_id').selectedOptions[0];
        rhMostrarFoto(archivo ? URL.createObjectURL(archivo) : (opt?.dataset.avatar || ''),
            archivo ? null : (opt?.dataset.avatarFoco || null));
    });

    document.querySelectorAll('.hr-file-input').forEach(function (input) {
        input.addEventListener('change', function () {
            var etiqueta = input.closest('.hr-file-chip').querySelector('.hr-file-name');
            etiqueta.textContent = input.files.length ? input.files[0].name : 'Subir documento';
        });
    });
})();

function rellenarDatosRhUsuario(select) {
    var opt = select.options[select.selectedIndex];
    var modal = document.getElementById('modalRh');
    var d = opt ? opt.dataset : {};

    modal.querySelectorAll('input[type="file"]').forEach(function (input) {
        input.value = '';
        var etiqueta = input.closest('.hr-file-chip')?.querySelector('.hr-file-name');
        if (etiqueta) etiqueta.textContent = 'Subir documento';
    });
    var anterior = modal.querySelector('[data-rh-avatar]');
    if (anterior?.getAttribute('src')?.startsWith('blob:')) URL.revokeObjectURL(anterior.src);

    var set = function (name, valor) {
        var el = modal.querySelector('[name="' + name + '"]');
        if (el) el.value = valor || '';
    };

    set('name', d.name);
    set('email', d.email);
    set('password', '');
    set('password_confirmation', '');
    // A un administrador solo lo edita otro: los campos quedan de solo lectura.
    var bloqueada = d.editable === '0';
    ['name', 'email', 'password', 'password_confirmation'].forEach(function (n) {
        var el = modal.querySelector('[name="' + n + '"]');
        if (el) el.readOnly = bloqueada;
    });
    var aviso = modal.querySelector('[data-rh-cuenta-bloqueada]');
    if (aviso) aviso.hidden = !bloqueada;

    set('position', d.position);
    set('cargo', d.cargo);
    set('phone', d.phone);
    set('payroll_number', d.payroll);
    set('checador_id', d.checador);
    set('curp', d.curp);
    set('ine', d.ine);
    set('acta_nacimiento', d.acta);
    set('licencia', d.licencia);
    set('domicilio', d.domicilio);
    set('fecha_ingreso', d.fechaIngreso);
    set('vacaciones_disponibles', d.vacaciones);
    set('nombre_contacto_emergencia', d.nce);
    set('numero_contacto_emergencia', d.numce);
    set('domicilio_contacto_emergencia', d.domce);
    set('nombre_contacto_emergencia_secundario', d.nces);
    set('numero_contacto_emergencia_secundario', d.numces);
    set('domicilio_contacto_emergencia_secundario', d.domces);

    var foto = modal.querySelector('[data-rh-avatar]');
    if (foto && window.rhMostrarFoto) {
        rhMostrarFoto(d.avatar || '', d.avatarFoco || null);
    } else if (foto) {
        foto.src = d.avatar || '';
        foto.style.display = d.avatar ? 'block' : 'none';
    }

    var suyos = (d.roles || '').split(',').filter(Boolean);
    modal.querySelectorAll('input[name="roles[]"]').forEach(function (cb) {
        cb.checked = suyos.indexOf(cb.value) !== -1;
    });

    var docs = {};
    try { docs = JSON.parse(d.docs || '{}'); } catch (e) { docs = {}; }

    modal.querySelectorAll('.hr-file-link').forEach(function (link) {
        var url = docs[link.dataset.doc];
        link.href = url || '#';
        link.style.display = url ? 'inline-flex' : 'none';
    });
}
</script>
@endpush
