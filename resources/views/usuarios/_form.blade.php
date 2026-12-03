{{-- Formulario compartido de alta/edición de usuarios (CU-03, CU-04). --}}
<div class="row g-3">
    <div class="col-12 col-md-6">
        <label for="name" class="form-label">Nombre <span class="text-danger">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $usuario->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="apellido" class="form-label">Apellido <span class="text-danger">*</span></label>
        <input type="text" id="apellido" name="apellido" value="{{ old('apellido', $usuario->apellido ?? '') }}"
               class="form-control @error('apellido') is-invalid @enderror" required>
        @error('apellido')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="email" class="form-label">Correo electrónico <span class="text-danger">*</span></label>
        <input type="email" id="email" name="email" value="{{ old('email', $usuario->email ?? '') }}"
               class="form-control @error('email') is-invalid @enderror" required>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="rol" class="form-label">Rol <span class="text-danger">*</span></label>
        <select id="rol" name="rol" class="form-select @error('rol') is-invalid @enderror" required>
            <option value="" disabled @selected(old('rol', $usuario->rol ?? '') === '')>Seleccionar rol…</option>
            @foreach($roles as $valor => $etiqueta)
                <option value="{{ $valor }}" @selected(old('rol', $usuario->rol ?? '') === $valor)>{{ $etiqueta }}</option>
            @endforeach
        </select>
        @error('rol')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if(isset($usuario) && $usuario->is(auth()->user()))
            <div class="form-text">No podés cambiar tu propio rol; pedíselo a otro administrador.</div>
        @endif
    </div>

    <div class="col-12 col-md-6">
        <label for="password" class="form-label">
            Contraseña
            @isset($usuario)
                <span class="text-secondary small">(dejar vacío para no cambiarla)</span>
            @else
                <span class="text-danger">*</span>
            @endisset
        </label>
        <input type="password" id="password" name="password"
               class="form-control @error('password') is-invalid @enderror"
               autocomplete="new-password" @empty($usuario) required @endempty>
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 col-md-6">
        <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
        <input type="password" id="password_confirmation" name="password_confirmation"
               class="form-control" autocomplete="new-password" @empty($usuario) required @endempty>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-riolem">
        <i class="bi bi-check-lg me-1"></i>Guardar
    </button>
    <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>
