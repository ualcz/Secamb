@extends('layouts.app')

@section('title', 'Meu Perfil - SECAMB Seabra')
@section('tag', 'Perfil')

@section('content')
@vite('resources/css/profile/cards.css')

<div class="profile-container">

    {{-- Hero Card do Usuário --}}
    @include('perfil.partials.hero')

    {{-- Grid com Informações Cadastrais --}}
    <div class="profile-grid">
        {{-- Card 1: Identificação do Usuário --}}
        @include('perfil.partials.card-identificacao')

        {{-- Card 2: Endereço (somente para não-admin) --}}
        @if(!$usuario->isAdmin())
            @include('perfil.partials.card-endereco')
        @endif

        {{-- Card 3: Conta &bull; Acesso e Segurança (Full Width) --}}
        @include('perfil.partials.card-seguranca')
    </div>

</div>
@endsection
