dynamikasolucoesweb/laravel-admin-base
======================================

Base do painel administrativo em AdminLTE para sistemas Laravel: listagens, lixeira, CRUD, campos de formulário, envio de arquivos, permissões e menu.

Requer PHP 8.3+, Laravel 12 ou 13, AdminLTE 4 e Vite. Não cria tabela.

```bash
composer require dynamikasolucoesweb/laravel-admin-base
```

## Estrutura

As pastas seguem as mesmas camadas dos sistemas:

```
src/
├── Console/Commands/   sincronização das permissões
├── Contracts/          o que o sistema implementa ou troca
├── Database/Seeders/   permissões e grupos padrão
├── Enums/              coleções de arquivos
├── Http/
│   ├── Controllers/    CRUD, arquivos e grupos de acesso
│   ├── Middleware/     permissão da rota e conta ativa
│   └── Requests/       validação dos arquivos e dos grupos
├── Livewire/           tabela base, lixeira e grupos
│   └── Concerns/       exclusão, exportação e avisos
├── Models/Concerns/    nomes das coleções
├── Services/           CRUD, arquivos e grupos
│   └── Concerns/       gravação de um arquivo de formulário
└── Support/            utilitários de arquivo, formulário, lixeira, menu e permissões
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
| `Http\Controllers\ControllerDeGrupos` | Telas de grupos de acesso |
| `Http\Middleware\ExigePermissao` | Só abre a rota para quem tem a permissão do módulo |
| `Http\Middleware\ExigeContaAtiva` | Desconecta a conta desativada |
| `Services\GrupoService` | Grava os grupos e diz por que um não pode ser alterado ou excluído |
| `Support\Permissoes\CatalogoPermissoes` | Monta as permissões a partir das rotas do admin |
| `Support\Menu\FiltroMenuBloqueado` | Mostra com cadeado o item do menu sem permissão |
| `Support\Menu\FiltroMenuAtivoExceto` | Tira o destaque do item nos endereços de `active_exceto` |
| `Support\Arquivos\PaginaDeArquivos` | Ordena, busca e separa a lista de arquivos em partes |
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

Estas classes se trocam estendendo e registrando a nova no `AppServiceProvider`, por exemplo `$this->app->bind(BuscaDoTopo::class, BuscaDoAdmin::class)`:

| Classe | O que dá para mudar |
|---|---|
| `Support\Menu\BuscaDoTopo` | Textos da busca do topo e o endereço que devolve registros |
| `Support\Menu\ContaDoTopo` | Quem está conectado e os endereços de início, dados e saída |
| `Support\Permissoes\CatalogoPermissoes` | Onde gravar permissões e grupos, em sistema com várias instituições (`scoped`) |
| `Http\Middleware\ExigePermissao` | Outro motivo para recusar um módulo, em `bloqueioDoSistema()` |
| `Support\Menu\FiltroMenuBloqueado` | Outro motivo para trancar um item do menu, em `bloqueioDoSistema()` |

## Permissões

Cada controller em `App\Http\Controllers\Admin` é um módulo, e cada método vira uma ação: ver, criar, editar ou excluir. O `NoticiaController@store` pede `noticia.criar`. Não há lista de permissões para manter: rode `php artisan permissoes:sincronizar` a cada deploy, e com `--grupos` para criar um grupo por setor.

O sistema precisa de:

1. O guard `admin`, com o `HasRoles` do Spatie e as colunas `is_admin` e `ativo` no model.
2. A coluna `descricao` (texto, opcional) na tabela de grupos.
3. O controller de grupos, para as permissões o encontrarem, e as rotas `admin.grupos.*`:

```php
class GrupoController extends ControllerDeGrupos
{
}
```

4. Os middlewares `ExigeContaAtiva` e `ExigePermissao` nas rotas do admin e no `Livewire::addPersistentMiddleware`.
5. A consulta ao catálogo:

```php
Gate::before(fn (Usuario $usuario, string $habilidade) => match (true) {
    ! $usuario->ativo => false,
    $usuario->is_admin => true,
    default => app(CatalogoPermissoes::class)->autorizar($usuario, $habilidade),
});
```

O `config/permissoes.php` é do sistema:

| Chave | O que é |
|---|---|
| `setores` | Módulos de cada setor, com `nome`, `icone`, `descricao`, `modulos` e `modulos_extras`; o que ficar de fora aparece em "Outros" |
| `basicos` | Módulos abertos a todos |
| `liberado_para_todos` | Como a tela de grupos descreve esses módulos |
| `somente_admin`, `recursos_somente_admin` | Habilidades e módulos só de administrador |
| `excecoes` | Ação de um método cujo nome não diz o que ele faz |

Quem não é administrador só concede o que tem e não altera nem exclui um grupo de que faz parte ou com permissões acima das suas.

## Topo e menu

As telas `adminlte::master`, topo, menu lateral, conta e busca (Ctrl K) já vêm do pacote. Os itens são do `config/adminlte.php`, com os filtros nesta ordem: `FiltroMenuBloqueado`, `HrefFilter`, `FiltroMenuAtivoExceto`, `ActiveFilter`. O item de chave `configuracoes` do topo abre como painel lateral.

- `topnav_texto_desde` diz a partir de que largura o topo mostra os textos (`md` se não houver).
- `admin/layouts/faixa.blade.php`, se existir no sistema, aparece acima do conteúdo.
- Uma tela acrescenta itens à busca com um `<script type="application/json" id="busca-telas">`; com `id="busca-registros"`, eles só aparecem quando a pessoa digita. Cada item tem `text`, `href`, `icon` e, se quiser, `group` e `termos`.
- O estilo ainda é de cada sistema.

O AdminLTE grava as entradas numa tabela `activity_log` com colunas próprias. Se o Spatie Activitylog usar esse mesmo nome, entrar no admin dá erro: dê outro nome em `config/activitylog.php`.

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

Os componentes são `<x-admin.card>`, `<x-admin.crud-header>`, `<x-admin.modal>`, `<x-admin.text-editor>`, `<x-admin.multiple-input>`, `<x-admin.multi-checkbox>`, `<x-admin.badge-sim-nao>`, `<x-admin.arquivo>` e os campos `<x-admin.form.*>`: `input`, `select`, `date`, `textarea`, `switch`, `file`, `color` e `button`. Os trechos de tela ficam em `admin.commons`.

A lista de arquivos (`admin.commons._form-arquivos` e `_grid-arquivos`) mostra 24 por vez. Com mais de um arquivo, aparecem a seleção e a ordem; com mais de 24, a busca. A exclusão de vários chama a rota `admin.media.delete` uma vez para cada arquivo, com a mesma permissão da exclusão de um.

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
