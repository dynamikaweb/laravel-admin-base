@props([
    'valor' => false,
    'corSim' => 'success',
    'corNao' => 'danger',
    'textoSim' => 'Sim',
    'textoNao' => 'Não',
])
<span {{ $attributes->class(['badge', 'text-bg-' . ($valor ? $corSim : $corNao)]) }}>{{ $valor ? $textoSim : $textoNao }}</span>
