<form method="POST" action="{{ $action }}" class="admin-form">
    @csrf
    @method($method)

    <div class="form-field">
        <label for="name">Nome</label>
        <input id="name" name="name" value="{{ old('name', $user?->name) }}" required autofocus autocomplete="name">
        <x-input-error :messages="$errors->get('name')" />
    </div>

    <div class="form-field">
        <label for="email">E-mail</label>
        <input id="email" type="email" name="email" value="{{ old('email', $user?->email) }}" required autocomplete="email">
        <x-input-error :messages="$errors->get('email')" />
    </div>

    <div class="form-two-columns">
        <div class="form-field">
            <label for="password">{{ $creating ? 'Senha' : 'Nova senha' }}</label>
            <input id="password" type="password" name="password" @required($creating) autocomplete="new-password">
            @unless($creating)<p class="form-help">Deixe em branco para manter a senha atual.</p>@endunless
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <div class="form-field">
            <label for="password_confirmation">Confirmar senha</label>
            <input id="password_confirmation" type="password" name="password_confirmation" @required($creating) autocomplete="new-password">
        </div>
    </div>

    <label class="toggle-field">
        <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin', $user?->is_admin ?? false))>
        <span class="toggle-control" aria-hidden="true"></span>
        <span><strong>Acesso de administrador</strong><small>Administradores podem gerenciar ofertas, coleções, usuários e configurações.</small></span>
    </label>
    <x-input-error :messages="$errors->get('is_admin')" />

    <div class="admin-form-actions">
        <a href="{{ route('users.index') }}" class="button button--quiet">Cancelar</a>
        <button class="button" type="submit">{{ $creating ? 'Criar usuário' : 'Salvar alterações' }}</button>
    </div>
</form>
