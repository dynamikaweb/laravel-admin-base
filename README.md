dynamikasolucoesweb/laravel-admin-base
======================================

Base do painel administrativo em AdminLTE para sistemas Laravel: listagens, lixeira, CRUD, campos de formulário e envio de arquivos.

Requer PHP 8.3+, Laravel 12 ou 13, AdminLTE 4 e Vite. Não cria tabela.

```bash
composer require dynamikasolucoesweb/laravel-admin-base
```

## Estrutura

As pastas seguem as mesmas camadas dos sistemas:

```
src/
├── Contracts/          o que o sistema implementa ou troca
├── Enums/              coleções de arquivos
├── Http/
│   ├── Controllers/    CRUD e arquivos
│   └── Requests/       validação do envio e da alteração de arquivos
├── Livewire/           tabela base e lixeira
│   └── Concerns/       exclusão, exportação e avisos
├── Models/Concerns/    nomes das coleções
├── Services/           CRUD e arquivos
│   └── Concerns/       gravação de um arquivo de formulário
└── Support/            utilitários de arquivo, formulário e lixeira
```

| Classe | Função |
|---|---|
| `Livewire\TabelaBase` | Tabela com permissão, exclusão em massa, duplicar e botões de ação |
| `Livewire\LixeiraTable` | Tabela pronta da lixeira: restaurar e excluir de vez |
| `Livewire\Concerns\ComExclusao` | Trait: exclusão pela linha, com aviso quando há registros ligados |
| `Livewire\Concerns\RegistraExportacao` | Trait: registra quem exportou, com os filtros usados |
| `Http\Controllers\ControllerBase` | As telas do CRUD, do `index` ao `trashed` |
| `Http\Controllers\ControllerDeArquivos` | Envio, legenda, ordem e exclusão de arquivos, e a imagem do editor |
| `Services\CrudService` | Gravação e consulta padrão; `CrudService::para(Model::class)` dispensa um Service sem regra |
| `Services\ArquivoService` | Guarda, altera e encontra os arquivos de um registro |
| `Services\Concerns\SalvaMidia` | Trait: grava um arquivo de formulário na coleção do registro |
| `Models\Concerns\ColecoesDeMidia` | Trait: nomes das coleções do model |
| `Enums\Colecao` | Coleções e as extensões que cada uma aceita |
| `Support\Lixeira` | Prazo da lixeira e a data em que cada registro sai |
| `Support\Formulario\Campo` | Erro, classes e formato de data dos componentes de formulário |

## Instalação

**1. Diga quem pode mexer nos arquivos.** Sem isso, o envio de arquivos não funciona:

```php
$this->app->bind(AutorizaArquivos::class, AutorizacaoMidia::class);
```

**2. Crie o controller de arquivos no sistema**, para as permissões geradas das rotas o encontrarem:

```php
class UploadController extends ControllerDeArquivos
{
}
```

As telas chamam as rotas `admin.media.*` do sistema.

**3. Ligue o JavaScript** no `vite.config.js`:

```js
resolve: { alias: { '@admin-base': fileURLToPath(new URL('./vendor/dynamikasolucoesweb/laravel-admin-base/resources/js', import.meta.url)) } }
```

```js
import '@admin-base/adminlte.js';
import { iniciarAvisos } from '@admin-base/avisos.js';
import { initMasks } from '@admin-base/mascaras.js';

iniciarAvisos();
document.addEventListener('DOMContentLoaded', initMasks);
```

O sistema precisa ter no `package.json`: `admin-lte`, `bootstrap`, `filepond` (com os plugins `file-validate-size`, `image-exif-orientation` e `image-preview`), `flatpickr`, `jodit`, `overlayscrollbars`, `sortablejs`, `sweetalert2` e `tom-select`.

## O que o sistema pode trocar

| Contrato | Padrão | Para que serve |
|---|---|---|
| `Contracts\AutorizaArquivos` | não tem | Quem vê, envia e altera arquivos |
| `Contracts\PreparaArquivo` | não altera | Reduzir ou converter a imagem antes de guardar |
| `Contracts\AutorDaAcao` | usuário conectado | Nome que vai para o registro de exportação |

## Listagens

```php
class NoticiaTable extends TabelaBase
{
    use ComExclusao;

    protected $model = Noticia::class;

    public function columns(): array
    {
        return [Column::make('Título', 'titulo')->searchable(), $this->getAcoesColuna('noticias')];
    }
}
```

A permissão sai do nome do model (`noticia.destroy`); para usar outra, preencha `$recurso`. Excluir e duplicar só valem para registro que aparece na listagem: o que o `builder()` esconde não pode ser alcançado pelo número.

Para impedir uma exclusão, lance `DomainException`. A mensagem aparece como HTML: use `e()` no que veio de uma pessoa.

A lixeira entra na tela com `<livewire:lixeira-table :model-path="..." route-prefix="..." />` e só atende administrador. O prazo é o `LIXEIRA_DIAS` do `.env` (30 dias; `0` desliga). Apagar no fim do prazo é do sistema, com o `Prunable` do Laravel.

## CRUD

```php
class NoticiaController extends ControllerBase
{
    protected string $model = Noticia::class;
    protected string $viewPath = 'admin.noticia';
    protected string $routePrefix = 'admin.noticias';
    protected string $formRequest = NoticiaRequest::class;
}
```

Com regra própria, passe o Service no construtor. Só o que o FormRequest valida é gravado.

## Telas

Os componentes são `<x-admin.card>`, `<x-admin.crud-header>`, `<x-admin.modal>`, `<x-admin.text-editor>`, `<x-admin.multiple-input>`, `<x-admin.multi-checkbox>`, `<x-admin.badge-sim-nao>` e os campos `<x-admin.form.*>`: `input`, `select`, `date`, `textarea`, `switch`, `file`, `color` e `button`. Os trechos de tela ficam em `admin.commons`.

Para trocar uma tela, crie o arquivo no mesmo caminho em `resources/views` do sistema: ele tem prioridade sobre o do pacote.

O editor de texto aceita `:imagens="false"` e `alinhamento`, que põe os botões de alinhar e mantém o alinhamento do texto colado.

## Avisos

| Evento | O que aparece |
|---|---|
| `swal:success`, `swal:notify` | Aviso com `title` e `text` |
| `swal:error` | Erro com `text` ou, se houver marcação, `html` |
| `swal:confirm-delete` | Confirmação da exclusão em massa |
| `swal:confirm-delete-digitar` | Confirmação em que a pessoa digita uma palavra |
| `swal:confirm-single-delete` | Confirmação da exclusão definitiva |

O `text` nunca é lido como HTML.

## Testes

```bash
vendor/bin/phpunit
node --test "tests/js/*.test.mjs"
```

Os testes de JavaScript não instalam nada e pedem Node 22.15 ou mais novo.
