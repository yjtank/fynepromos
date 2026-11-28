<x-app-layout>
    <x-slot name="title">Usuários</x-slot>
    <x-slot name="header"><div><div><span class="section-kicker">Administração</span><h1>Usuários</h1></div><a href="{{ route('users.create') }}" class="button"><span>+</span> Novo usuário</a></div></x-slot>

    @if(session('status'))<div class="admin-notice is-success">{{ session('status') }}</div>@endif

    <section class="catalog-manager">
        <header class="catalog-manager-header"><div><h2>Contas do sistema</h2><p>{{ $users->total() }} {{ $users->total() === 1 ? 'usuário cadastrado' : 'usuários cadastrados' }}</p></div></header>
        <div class="catalog-list">
            @forelse($users as $user)
                <article class="catalog-row">
                    <div class="catalog-row-icon">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</div>
                    <div class="catalog-row-copy"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span></div>
                    <span class="status-badge {{ $user->is_admin ? 'is-active' : 'is-inactive' }}">{{ $user->is_admin ? 'Administrador' : 'Usuário' }}</span>
                    <div class="catalog-row-actions"><a href="{{ route('users.edit', $user) }}">Editar</a></div>
                </article>
            @empty
                <div class="catalog-manager-empty"><h2>Nenhum usuário cadastrado</h2><p>Adicione usuários para que possam acessar o sistema.</p><a href="{{ route('users.create') }}" class="button">Criar usuário</a></div>
            @endforelse
        </div>
        @if($users->hasPages())<div class="manager-pagination">{{ $users->links() }}</div>@endif
    </section>
</x-app-layout>
