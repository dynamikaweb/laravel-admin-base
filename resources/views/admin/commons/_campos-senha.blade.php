<div class="col-12 col-md-5">
    <x-admin.form.input name="password" id="senha-usuario" type="password" label="Senha" autocomplete="new-password"
        placeholder="{{ $placeholder ?? '' }}" maxlength="true">
        <x-slot name="appendSlot">
            <button type="button" class="btn btn-outline-secondary" id="senha-mostrar" title="Mostrar/ocultar senha"><i class="fas fa-eye"></i></button>
            <button type="button" class="btn btn-outline-secondary" id="senha-copiar" title="Copiar senha"><i class="fas fa-copy"></i></button>
            <button type="button" class="btn btn-info" id="senha-gerar" title="Gerar senha forte"><i class="fas fa-key me-1"></i> Gerar</button>
        </x-slot>
        <x-slot name="bottomSlot">
            <small class="text-muted d-none" id="senha-aviso"><i class="fas fa-info-circle me-1"></i> {{ $aviso ?? 'Senha gerada e preenchida na confirmação. Copie-a antes de salvar.' }}</small>
        </x-slot>
    </x-admin.form.input>
</div>
<div class="col-12 col-md-5">
    <x-admin.form.input name="password_confirmation" id="senha-usuario-confirmacao" type="password" label="Confirmar Senha" autocomplete="new-password" maxlength="true"/>
</div>

@once
    @push('js')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const senha = document.getElementById('senha-usuario');
                const confirmacao = document.getElementById('senha-usuario-confirmacao');

                function gerarSenha(tamanho = 14) {
                    const grupos = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '!@#$%&*?-_'];
                    const todos = grupos.join('');
                    const aleatorio = (max) => {
                        const n = new Uint32Array(1);
                        crypto.getRandomValues(n);
                        return n[0] % max;
                    };
                    const letras = grupos.map(g => g[aleatorio(g.length)]);
                    while (letras.length < tamanho) {
                        letras.push(todos[aleatorio(todos.length)]);
                    }
                    for (let i = letras.length - 1; i > 0; i--) {
                        const j = aleatorio(i + 1);
                        [letras[i], letras[j]] = [letras[j], letras[i]];
                    }
                    return letras.join('');
                }

                function mostrar(visivel) {
                    [senha, confirmacao].forEach(el => el.setAttribute('type', visivel ? 'text' : 'password'));
                    document.querySelectorAll('#senha-mostrar i').forEach(icone => {
                        icone.classList.toggle('fa-eye', !visivel);
                        icone.classList.toggle('fa-eye-slash', visivel);
                    });
                }

                document.getElementById('senha-gerar').addEventListener('click', () => {
                    const nova = gerarSenha();
                    senha.value = nova;
                    senha.dispatchEvent(new Event('input', { bubbles: true }));
                    confirmacao.value = nova;
                    confirmacao.dispatchEvent(new Event('input', { bubbles: true }));
                    mostrar(true);
                    document.getElementById('senha-aviso').classList.remove('d-none');
                });

                document.getElementById('senha-mostrar').addEventListener('click', () => {
                    mostrar(senha.getAttribute('type') === 'password');
                });

                document.getElementById('senha-copiar').addEventListener('click', async function () {
                    const valor = senha.value;
                    if (!valor) {
                        return;
                    }
                    const icone = this.querySelector('i');
                    try {
                        await navigator.clipboard.writeText(valor);
                    } catch (e) {
                        const tipo = senha.getAttribute('type');
                        senha.setAttribute('type', 'text');
                        senha.select();
                        document.execCommand('copy');
                        senha.setAttribute('type', tipo);
                    }
                    icone.classList.remove('fa-copy');
                    icone.classList.add('fa-check', 'text-success');
                    setTimeout(() => {
                        icone.classList.remove('fa-check', 'text-success');
                        icone.classList.add('fa-copy');
                    }, 1500);
                });
            });
        </script>
    @endpush
@endonce
