document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form');
    if (!form) return;

    const botaoSalvar = form.querySelector('[name="salvar"]');
    const ehEdicao = form.querySelector('input[type="hidden"][name="id"]') !== null;

    let formAlterado = false;
    let enviando = false;

    function estadoDoFormulario() {
        const partes = [];
        for (const [campo, valor] of new FormData(form)) {
            partes.push(campo + '=' + (valor instanceof File ? valor.name + ':' + valor.size : valor));
        }
        return partes.join('&');
    }

    const estadoInicial = estadoDoFormulario();

    function verificarMudancas() {
        formAlterado = estadoDoFormulario() !== estadoInicial;
        if (ehEdicao && botaoSalvar && !enviando) {
            botaoSalvar.disabled = !formAlterado;
        }
    }

    ['input', 'change', 'click', 'keyup'].forEach(function (evento) {
        form.addEventListener(evento, function () {
            setTimeout(verificarMudancas, 0);
        });
    });

    verificarMudancas();

    window.addEventListener('beforeunload', function (evento) {
        if (formAlterado && !enviando) {
            evento.preventDefault();
            evento.returnValue = '';
        }
    });

    form.addEventListener('submit', function (evento) {
        if (enviando) {
            evento.preventDefault();
            return;
        }

        enviando = true;
        setTimeout(function () {
            if (botaoSalvar) botaoSalvar.disabled = true;
        }, 0);
    });
});
