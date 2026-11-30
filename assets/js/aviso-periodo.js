document.addEventListener('DOMContentLoaded', function () {
    const aviso = document.getElementById('avisoPeriodo');
    if (!aviso) return;

    const campos = ['dataSaida', 'horaSaida', 'dataRetorno', 'horaRetorno']
        .map(nome => document.querySelector(`[name="${nome}"]`))
        .filter(Boolean);
    const campoSaida = document.querySelector('[name="dataSaida"]');
    const campoRetorno = document.querySelector('[name="dataRetorno"]');
    let temporizador = null;
    let numeroConsulta = 0;

    function esconderAviso() {
        aviso.className = 'd-none';
        aviso.textContent = '';
    }

    function verificarPeriodo() {
        clearTimeout(temporizador);
        const consulta = ++numeroConsulta;

        if (!campoSaida.value || !campoRetorno.value || campoRetorno.value < campoSaida.value) {
            esconderAviso();
            return;
        }

        temporizador = setTimeout(function () {
            const parametros = new URLSearchParams({ procurar: aviso.dataset.procurar });
            campos.forEach(campo => parametros.append(campo.name, campo.value));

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

    campos.forEach(campo => {
        campo.addEventListener('input', verificarPeriodo);
        campo.addEventListener('change', verificarPeriodo);
    });

    verificarPeriodo();
});
