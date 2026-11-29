document.addEventListener('DOMContentLoaded', function () {
    // Tags do veículo (ex: Wi-Fi, Ar-condicionado) no cadastro e na edição
    const tagContainer = document.getElementById('tagContainer');
    const tagInput = document.getElementById('tagInput');
    const tagsHidden = document.getElementById('tagsHidden');

    if (tagContainer && tagInput && tagsHidden) {
        // Começa com as tags que já estavam salvas
        const tags = tagsHidden.value
            ? tagsHidden.value.split(',').map(tag => tag.trim()).filter(Boolean)
            : [];

        // Desenha as tags na tela, cada uma com um X pra remover
        function exibirTags() {
            tagContainer.querySelectorAll('.tag-chip').forEach(chip => chip.remove());

            tags.forEach((tag, posicao) => {
                const chip = document.createElement('span');
                chip.className = 'tag-chip badge bg-secondary me-1 mb-1 d-inline-flex align-items-center';
                chip.style.gap = '6px';
                chip.textContent = tag;

                const botaoRemover = document.createElement('i');
                botaoRemover.className = 'bi bi-x';
                botaoRemover.style.cursor = 'pointer';
                botaoRemover.addEventListener('click', () => {
                    tags.splice(posicao, 1);
                    exibirTags();
                });

                chip.appendChild(botaoRemover);
                tagContainer.insertBefore(chip, tagInput);
            });

            // Guarda tudo no campo escondido, separado por vírgula (é isso que vai pro banco)
            tagsHidden.value = tags.join(',');
        }

        if (tags.length) {
            exibirTags();
        }

        // Enter ou vírgula adiciona a tag, e Backspace com o campo vazio apaga a última
        tagInput.addEventListener('keydown', function (evento) {
            if (evento.key === 'Enter' || evento.key === ',') {
                evento.preventDefault();
                const valor = tagInput.value.trim();
                if (valor && !tags.includes(valor)) {
                    tags.push(valor);
                    exibirTags();
                }
                tagInput.value = '';
            } else if (evento.key === 'Backspace' && tagInput.value === '' && tags.length) {
                tags.pop();
                exibirTags();
            }
        });

        // Se a pessoa salvar sem dar Enter, a tag digitada não se perde
        const form = tagContainer.closest('form');
        if (form) {
            form.addEventListener('submit', function () {
                const pendente = tagInput.value.trim();
                if (pendente && !tags.includes(pendente)) {
                    tags.push(pendente);
                    exibirTags();
                }
            });
        }
    }

    // Mostra o nome do arquivo escolhido no campo de upload
    const fileUpload = document.getElementById('fileUpload');
    const fileUploadLabel = document.getElementById('fileUploadLabel');

    if (fileUpload && fileUploadLabel) {
        fileUpload.addEventListener('change', function () {
            fileUploadLabel.textContent = fileUpload.files.length
                ? fileUpload.files[0].name
                : 'Clique para selecionar';
        });
    }
});
