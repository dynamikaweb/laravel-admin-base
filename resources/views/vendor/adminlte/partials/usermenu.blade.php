@php($conta = app(\DynamikaSolucoesWeb\AdminBase\Support\Menu\ContaDoTopo::class))
@if ($usuario = $conta->usuario())
    <li class="nav-item dropdown user-menu">
        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="visually-hidden">Sua conta: </span>
            <span class="usuario-avatar" aria-hidden="true">{{ $conta->iniciais() }}</span>
            <span class="{{ $textoVisivel ?? 'd-none d-md-inline' }}">{{ $conta->primeiroNome() }}</span>
        </a>
        <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
            <li class="usuario-resumo">
                <span class="usuario-avatar usuario-avatar-grande" aria-hidden="true">{{ $conta->iniciais() }}</span>
                <span class="text-truncate">
                    <strong class="d-block text-truncate">{{ $conta->nome() }}</strong>
                    <small class="text-body-secondary">{{ $usuario->email }}</small>
                </span>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a href="{{ $conta->enderecoDosDados() }}" class="dropdown-item"><i class="bi bi-person me-2 text-body-secondary" aria-hidden="true"></i>Meus dados</a></li>
            <li>
                <form method="POST" action="{{ $conta->enderecoDeSaida() }}" class="m-0">
                    @csrf
                    <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2 text-body-secondary" aria-hidden="true"></i>Sair</button>
                </form>
            </li>
        </ul>
    </li>
@endif
