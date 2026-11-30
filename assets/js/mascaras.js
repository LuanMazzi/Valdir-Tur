(function () {
    function aplicar(caracteres, grupos, separadores) {
        var resultado = '';
        var posicao = 0;
        for (var i = 0; i < grupos.length && posicao < caracteres.length; i++) {
            if (i > 0) resultado += separadores[i - 1];
            resultado += caracteres.substr(posicao, grupos[i]);
            posicao += grupos[i];
        }
        return resultado;
    }

    function coletar(texto, aceita) {
        var caracteres = '';
        texto.toUpperCase().split('').forEach(function (c) {
            if (aceita(c, caracteres.length)) caracteres += c;
        });
        return caracteres;
    }

    var campos = {
        telefone: {
            valido: /^[0-9]{10,11}$/,
            formatar: function (v) {
                var d = coletar(v, function (c, n) { return /\d/.test(c) && n < 11; });
                if (d.length === 0) return '';
                if (d.length <= 2) return '(' + d;
                var corte = d.length <= 10 ? 6 : 7;
                var resto = d.length > corte ? '-' + d.substr(corte) : '';
                return '(' + d.substr(0, 2) + ') ' + d.substr(2, corte - 2) + resto;
            }
        },
        CPF: {
            valido: /^[0-9]{11}$/,
            formatar: function (v) {
                return aplicar(coletar(v, function (c, n) { return /\d/.test(c) && n < 11; }), [3, 3, 3, 2], ['.', '.', '-']);
            }
        },
        CNPJ: {
            valido: /^[0-9A-Z]{12}[0-9]{2}$/,
            formatar: function (v) {
                return aplicar(coletar(v, function (c, n) {
                    if (n < 12) return /[0-9A-Z]/.test(c);
                    return n < 14 && /\d/.test(c);
                }), [2, 3, 3, 4, 2], ['.', '.', '/', '-']);
            }
        },
        RG: {
            valido: /^[0-9]{8}[0-9X]$/,
            formatar: function (v) {
                return aplicar(coletar(v, function (c, n) {
                    if (n < 8) return /\d/.test(c);
                    return n === 8 && /[0-9X]/.test(c);
                }), [2, 3, 3, 1], ['.', '.', '-']);
            }
        },
        CEP: {
            valido: /^[0-9]{8}$/,
            formatar: function (v) {
                return aplicar(coletar(v, function (c, n) { return /\d/.test(c) && n < 8; }), [5, 3], ['-']);
            }
        }
    };

    Object.keys(campos).forEach(function (nome) {
        document.querySelectorAll('input[name="' + nome + '"]').forEach(function (input) {
            var campo = campos[nome];
            var salvo = input.value.toUpperCase().replace(/[().\/\-\s]/g, '');
            if (campo.valido.test(salvo)) {
                input.value = campo.formatar(salvo);
            }
            input.addEventListener('input', function () {
                input.value = campo.formatar(input.value);
            });
        });
    });
})();
