// Mapa livre: usa o OpenStreetMap (gratuito, não precisa de chave) pra achar as cidades
// e calcular a distância do fretamento. Funciona nas telas de cadastrar e editar fretamento.
document.addEventListener('DOMContentLoaded', function () {
    // Liga as sugestões de cidade nos campos de origem e destino
    configurarAutocomplete('cidadeOrigem');
    configurarAutocomplete('destino');

    // Mostra uma listinha de cidades enquanto a pessoa digita
    function configurarAutocomplete(idCampo) {
        const campo = document.getElementById(idCampo);
        if (!campo) return;

        // Campos escondidos onde fica guardada a posição (latitude e longitude) da cidade escolhida
        const latitudeHidden = document.getElementById(idCampo + 'Lat');
        const longitudeHidden = document.getElementById(idCampo + 'Lon');

        // Cria a caixa de sugestões logo abaixo do campo
        const lista = document.createElement('div');
        lista.className = 'list-group position-absolute w-100 shadow-sm';
        lista.style.zIndex = '1000';
        lista.style.maxHeight = '220px';
        lista.style.overflowY = 'auto';
        campo.parentNode.appendChild(lista);

        let temporizador = null;

        // A cada letra digitada...
        campo.addEventListener('input', function () {
            // Se mudou o texto, a posição antiga não vale mais
            if (latitudeHidden) latitudeHidden.value = '';
            if (longitudeHidden) longitudeHidden.value = '';

            clearTimeout(temporizador);
            const termo = campo.value.trim();
            lista.innerHTML = '';

            // Só busca depois de 3 letras
            if (termo.length < 3) return;

            // Espera meio segundo sem digitar antes de buscar.
            // O Nominatim só aceita mais ou menos 1 busca por segundo, então isso evita ser bloqueado.
            temporizador = setTimeout(function () {
                // Quando a pessoa clica numa cidade: preenche o campo, guarda a posição e já calcula os km
                buscarLugares(termo, lista, function (lugar) {
                    campo.value = lugar.display_name;
                    if (latitudeHidden) latitudeHidden.value = lugar.lat;
                    if (longitudeHidden) longitudeHidden.value = lugar.lon;
                    lista.innerHTML = '';
                    calcularDistancia();
                });
            }, 500);
        });

        // Clicou fora do campo: fecha a lista de sugestões
        document.addEventListener('click', function (evento) {
            if (evento.target !== campo) lista.innerHTML = '';
        });
    }

    // Pergunta pro Nominatim (busca de lugares do OpenStreetMap) quais cidades batem com o texto.
    // limit=5 traz no máximo 5 resultados e countrycodes=br deixa só cidades do Brasil.
    function buscarLugares(termo, lista, aoSelecionar) {
        const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=br&q=' + encodeURIComponent(termo);

        fetch(url)
            .then(function (resposta) { return resposta.json(); })
            .then(function (resultados) {
                lista.innerHTML = '';
                // Cada resultado vira um botão na lista
                resultados.forEach(function (lugar) {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'list-group-item list-group-item-action';
                    item.textContent = lugar.display_name;
                    item.addEventListener('click', function () { aoSelecionar(lugar); });
                    lista.appendChild(item);
                });
            })
            // Se a busca falhar, só limpa a lista
            .catch(function () {
                lista.innerHTML = '';
            });
    }

    // Calcula os km da viagem com o OSRM (serviço gratuito que traça rotas de carro)
    function calcularDistancia() {
        const latitudeOrigem = document.getElementById('cidadeOrigemLat')?.value;
        const longitudeOrigem = document.getElementById('cidadeOrigemLon')?.value;
        const latitudeDestino = document.getElementById('destinoLat')?.value;
        const longitudeDestino = document.getElementById('destinoLon')?.value;
        const campoKm = document.getElementById('qtdKm');

        // Só calcula se a origem e o destino foram escolhidos na lista (aí temos a posição dos dois)
        if (!latitudeOrigem || !longitudeOrigem || !latitudeDestino || !longitudeDestino || !campoKm) return;

        // O OSRM pede longitude primeiro e depois latitude
        const url = 'https://router.project-osrm.org/route/v1/driving/'
            + longitudeOrigem + ',' + latitudeOrigem + ';' + longitudeDestino + ',' + latitudeDestino
            + '?overview=false';

        fetch(url)
            .then(function (resposta) { return resposta.json(); })
            .then(function (dados) {
                if (dados.routes && dados.routes.length) {
                    // A distância vem em metros: passa pra km e multiplica por 2 (ida e volta)
                    const distanciaMetros = dados.routes[0].distance;
                    const idaEVoltaKm = (distanciaMetros / 1000) * 2;
                    campoKm.value = idaEVoltaKm.toFixed(1);
                    // Avisa a página que o km mudou, pra ela recalcular o orçamento
                    campoKm.dispatchEvent(new Event('input', { bubbles: true }));
                }
            })
            // Se o serviço estiver fora do ar, a pessoa digita os km na mão
            .catch(function () {
            });
    }
});
