document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form');
    if (!form) return;

    let formAlterado = false;

    form.querySelectorAll('input, textarea, select').forEach(function (campo) {
        campo.addEventListener('input', function () { formAlterado = true; });
        campo.addEventListener('change', function () { formAlterado = true; });
    });

    window.addEventListener('beforeunload', function (evento) {
        if (formAlterado) {
            evento.preventDefault();
            evento.returnValue = '';
        }
    });

    form.addEventListener('submit', function () {
        formAlterado = false;
    });
});
