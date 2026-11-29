document.addEventListener('DOMContentLoaded', function () {
    configurarAutocomplete('cidadeOrigem');
    configurarAutocomplete('destino');

    function configurarAutocomplete(idCampo) {
        const campo = document.getElementById(idCampo);
        if (!campo) return;

        const latitudeHidden = document.getElementById(idCampo + 'Lat');
        const longitudeHidden = document.getElementById(idCampo + 'Lon');

        const lista = document.createElement('div');
        lista.className = 'list-group position-absolute w-100 shadow-sm';
        lista.style.zIndex = '1000';
        lista.style.maxHeight = '220px';
        lista.style.overflowY = 'auto';
        campo.parentNode.appendChild(lista);

        let temporizador = null;

        campo.addEventListener('input', function () {
            if (latitudeHidden) latitudeHidden.value = '';
            if (longitudeHidden) longitudeHidden.value = '';

            clearTimeout(temporizador);
            const termo = campo.value.trim();
            lista.innerHTML = '';

            if (termo.length < 3) return;

            temporizador = setTimeout(function () {
                buscarLugares(termo, lista, function (lugar) {
                    campo.value = lugar.display_name;
                    if (latitudeHidden) latitudeHidden.value = lugar.lat;
                    if (longitudeHidden) longitudeHidden.value = lugar.lon;
                    lista.innerHTML = '';
                    calcularDistancia();
                });
            }, 500);
        });

        document.addEventListener('click', function (evento) {
            if (evento.target !== campo) lista.innerHTML = '';
        });
    }

    function buscarLugares(termo, lista, aoSelecionar) {
        const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=br&q=' + encodeURIComponent(termo);

        fetch(url)
            .then(function (resposta) { return resposta.json(); })
            .then(function (resultados) {
                lista.innerHTML = '';
                resultados.forEach(function (lugar) {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'list-group-item list-group-item-action';
                    item.textContent = lugar.display_name;
                    item.addEventListener('click', function () { aoSelecionar(lugar); });
                    lista.appendChild(item);
                });
            })
            .catch(function () {
                lista.innerHTML = '';
            });
    }

    function calcularDistancia() {
        const latitudeOrigem = document.getElementById('cidadeOrigemLat')?.value;
        const longitudeOrigem = document.getElementById('cidadeOrigemLon')?.value;
        const latitudeDestino = document.getElementById('destinoLat')?.value;
        const longitudeDestino = document.getElementById('destinoLon')?.value;
        const campoKm = document.getElementById('qtdKm');

        if (!latitudeOrigem || !longitudeOrigem || !latitudeDestino || !longitudeDestino || !campoKm) return;

        const url = 'https://router.project-osrm.org/route/v1/driving/'
            + longitudeOrigem + ',' + latitudeOrigem + ';' + longitudeDestino + ',' + latitudeDestino
            + '?overview=false';

        fetch(url)
            .then(function (resposta) { return resposta.json(); })
            .then(function (dados) {
                if (dados.routes && dados.routes.length) {
                    const distanciaMetros = dados.routes[0].distance;
                    const idaEVoltaKm = (distanciaMetros / 1000) * 2;
                    campoKm.value = idaEVoltaKm.toFixed(1);
                    campoKm.dispatchEvent(new Event('input', { bubbles: true }));
                }
            })
            .catch(function () {
            });
    }
});
