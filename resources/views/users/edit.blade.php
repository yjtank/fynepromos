<x-app-layout>
    <x-slot name="title">Editar usuário</x-slot>
    <x-slot name="header"><div><div><span class="section-kicker">Administração</span><h1>Editar usuário</h1></div></div></x-slot>

    <section class="admin-form-shell">
        <header><h2>{{ $user->name }}</h2><p>Atualize os dados da conta e o nível de acesso.</p></header>
        @include('users.form', ['action' => route('users.update', $user), 'method' => 'PUT', 'creating' => false])
    </section>
</x-app-layout>
