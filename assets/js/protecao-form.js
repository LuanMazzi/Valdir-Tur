// Avisa quando a pessoa tenta sair da página com coisas não salvas no formulário
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form');
    if (!form) return;

    let formAlterado = false;

    // Mexeu em qualquer campo: marca como alterado
    form.querySelectorAll('input, textarea, select').forEach(function (campo) {
        campo.addEventListener('input', function () { formAlterado = true; });
        campo.addEventListener('change', function () { formAlterado = true; });
    });

    // Ao sair da página, o navegador mostra o aviso
    window.addEventListener('beforeunload', function (evento) {
        if (formAlterado) {
            evento.preventDefault();
            evento.returnValue = '';
        }
    });

    // Clicou em Salvar: aí não precisa avisar
    form.addEventListener('submit', function () {
        formAlterado = false;
    });
});
