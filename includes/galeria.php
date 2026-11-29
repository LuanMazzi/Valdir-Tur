<?php
// Galeria das telas de pacote e de veículo:
// foto grande (carrossel do Bootstrap) com miniaturas embaixo
function galeriaMidia($lista, $alt, $id = 'galeria')
{
    $alt = htmlspecialchars($alt);

    // Sem fotos: mostra um quadrado com um ícone, do mesmo tamanho da galeria
    if (!$lista) {
        ?>
        <div class="galeria-palco d-flex align-items-center justify-content-center bg-light text-secondary rounded-3 border">
            <i class="bi bi-image" style="font-size: 4rem;"></i>
        </div>
        <?php
        return;
    }

    // Setas e miniaturas só aparecem se tiver mais de uma foto/vídeo
    $temVariasMidias = count($lista) > 1;
    ?>

    <!-- Foto ou vídeo em destaque -->
    <div id="<?= $id ?>" class="carousel slide galeria-palco rounded-3 overflow-hidden bg-dark">
        <div class="carousel-inner h-100">
            <?php foreach ($lista as $posicao => $arquivo): ?>
                <div class="carousel-item h-100 <?= $posicao === 0 ? 'active' : '' ?>">
                    <?php if (midiaEhVideo($arquivo)): ?>
                        <video class="d-block w-100 h-100" style="object-fit: contain;" controls preload="metadata">
                            <source src="/ValdirTur/assets/uploads/<?= htmlspecialchars($arquivo) ?>">
                        </video>
                    <?php else: ?>
                        <img src="/ValdirTur/assets/uploads/<?= htmlspecialchars($arquivo) ?>" class="d-block w-100 h-100"
                            style="object-fit: cover;" alt="<?= $alt ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Setas de anterior e próxima -->
        <?php if ($temVariasMidias): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#<?= $id ?>" data-bs-slide="prev" aria-label="Anterior">
                <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#<?= $id ?>" data-bs-slide="next" aria-label="Próxima">
                <span class="carousel-control-next-icon"></span>
            </button>
        <?php endif; ?>
    </div>

    <?php if ($temVariasMidias): ?>
        <!-- Miniaturas (clicar troca a foto em destaque) -->
        <div class="d-flex gap-2 mt-2 overflow-auto pb-1" id="<?= $id ?>-miniaturas">
            <?php foreach ($lista as $posicao => $arquivo): ?>
                <button type="button" class="galeria-miniatura p-0 <?= $posicao === 0 ? 'ativa' : '' ?>"
                    data-bs-target="#<?= $id ?>" data-bs-slide-to="<?= $posicao ?>" aria-label="Mostrar mídia <?= $posicao + 1 ?>">
                    <?php if (midiaEhVideo($arquivo)): ?>
                        <span class="d-flex w-100 h-100 align-items-center justify-content-center bg-dark text-white">
                            <i class="bi bi-play-circle-fill fs-3"></i>
                        </span>
                    <?php else: ?>
                        <img src="/ValdirTur/assets/uploads/<?= htmlspecialchars($arquivo) ?>" alt="" class="w-100 h-100"
                            style="object-fit: cover;">
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>

        <script>
            // Marca a miniatura da foto que está aparecendo
            (function () {
                const carrossel = document.getElementById('<?= $id ?>');
                const miniaturas = document.querySelectorAll('#<?= $id ?>-miniaturas .galeria-miniatura');

                carrossel.addEventListener('slide.bs.carousel', function (evento) {
                    miniaturas.forEach((miniatura, posicao) => miniatura.classList.toggle('ativa', posicao === evento.to));
                });
            })();
        </script>
    <?php endif;
}
