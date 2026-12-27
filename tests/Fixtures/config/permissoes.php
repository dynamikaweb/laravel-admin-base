<?php

return [
    'basicos' => ['inicio', 'suporte'],
    'somente_admin' => ['relatorio.exportar'],
    'recursos_somente_admin' => ['backup'],
    'excecoes' => ['noticia.publicar' => 'editar'],
    'setores' => [
        'comunicacao' => [
            'nome' => 'Comunicação',
            'icone' => 'fas fa-newspaper',
            'descricao' => 'Conteúdo do site',
            'modulos' => ['noticia' => 'Notícias', 'removido' => 'Módulo que não existe'],
        ],
        'acessos' => [
            'nome' => 'Acessos',
            'modulos' => ['grupo' => 'Grupos de acesso'],
            'modulos_extras' => ['relatorio'],
        ],
    ],
];
