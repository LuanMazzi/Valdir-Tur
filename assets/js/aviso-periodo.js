document.addEventListener('DOMContentLoaded', function () {
    const aviso = document.getElementById('avisoPeriodo');
    if (!aviso) return;

    const campoSaida = document.querySelector('[name="dataHoraSaida"]');
    const campoRetorno = document.querySelector('[name="dataHoraRetorno"]');
    let temporizador = null;
    let numeroConsulta = 0;

    function esconderAviso() {
        aviso.className = 'd-none';
        aviso.textContent = '';
    }

    function verificarPeriodo() {
        clearTimeout(temporizador);
        const consulta = ++numeroConsulta;

        if (!campoSaida.value || !campoRetorno.value || new Date(campoRetorno.value) <= new Date(campoSaida.value)) {
            esconderAviso();
            return;
        }

        temporizador = setTimeout(function () {
            const parametros = new URLSearchParams({
                procurar: aviso.dataset.procurar,
                saida: campoSaida.value,
                retorno: campoRetorno.value
            });

            fetch('/ValdirTur/admin/verificar-periodo.php?' + parametros)
                .then(resposta => resposta.json())
                .then(dados => {
                    if (consulta !== numeroConsulta) return;

                    if (dados.mensagem) {
                        aviso.className = 'alert alert-warning py-2 mt-2 mb-0';
                        aviso.textContent = dados.mensagem;
                    } else {
                        esconderAviso();
                    }
                })
                .catch(esconderAviso);
        }, 300);
    }

    [campoSaida, campoRetorno].forEach(campo => {
        campo.addEventListener('input', verificarPeriodo);
        campo.addEventListener('change', verificarPeriodo);
    });

    verificarPeriodo();
});
