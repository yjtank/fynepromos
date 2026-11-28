<x-app-layout>
    <x-slot name="title">Novo usuário</x-slot>
    <x-slot name="header"><div><div><span class="section-kicker">Administração</span><h1>Novo usuário</h1></div></div></x-slot>

    <section class="admin-form-shell">
        <header><h2>Adicionar usuário</h2><p>Cadastre uma conta e escolha se ela terá acesso administrativo.</p></header>
        @include('users.form', ['user' => null, 'action' => route('users.store'), 'method' => 'POST', 'creating' => true])
    </section>
</x-app-layout>
