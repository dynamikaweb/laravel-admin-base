# Changelog

## 1.3.0

- Lista de arquivos mostra 24 por vez, com o total, "Mostrar mais", "Mostrar todos" e busca por nome ou legenda.
- Ordem dos arquivos por arrastar. O campo Posição continua e agora leva o arquivo ao lugar digitado, empurrando os outros.
- Seleção de vários arquivos para excluir de uma vez.
- Corrigido: arquivo enviado depois de uma exclusão podia entrar no meio da lista, e não no fim.
- As rotas são as mesmas. O JavaScript mudou: gere os arquivos de novo com `npm run build`.

## 1.2.0

- Lista de arquivos refeita: fotos em cartões, documentos com nome, tipo e tamanho, e tudo legível no celular e no tema escuro. O cartão é o componente `<x-admin.arquivo>`.

## 1.1.2

- Corrigido: a lista de grupos alargava a página no celular.

## 1.1.1

- A tela do admin só aparece quando a página chega inteira, sem piscar ao recarregar.
- Corrigido: `permissoes:sincronizar` falhava num banco restaurado com o cache de permissões antigo.

## 1.1.0

- Permissões geradas das rotas, com o comando `permissoes:sincronizar`, os middlewares e as telas de grupos de acesso.
- Topo, menu lateral, conta e busca do AdminLTE, com o cadeado nos itens sem permissão.
- Corrigido: as telas do pacote não eram achadas em sistema que troca as pastas de telas durante a requisição.

## 1.0.0

- Listagens com permissão, exclusão pela linha e em massa, duplicar e registro de exportação.
- Lixeira com prazo, restauração e exclusão definitiva.
- Controller e Service padrão de CRUD.
- Componentes de tela e de formulário para o AdminLTE 4.
- Envio de arquivos, com legenda, ordem e imagem do editor de texto.
- Editor, seleção, data, máscaras e avisos no navegador.
