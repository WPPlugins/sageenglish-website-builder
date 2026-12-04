Sage Page Builder Free 0.5.0.87 — HTML personalizado e Shortcode

Base: 0.5.0.86-alinhamento-botoes, sem migração dos dados existentes.
Catálogo: 37 widgets Free. Identificadores novos: free_custom_html e free_shortcode.
Os identificadores legados do Pro e seus registros permanecem intactos.

HTML personalizado
- Insira HTML no campo principal, incluindo blocos <style>, ou use CSS adicional.
- Suporta formulários, input/label, details/summary, :checked, :has() e media queries.
- A interação e o CSS ficam isolados em iframe, no editor e na página publicada.
- JavaScript, eventos JavaScript, objetos e acesso ao documento principal são bloqueados pelo sandbox/CSP.
- HTML/CSS integral só pode ser gravado por usuários com unfiltered_html, conforme o WordPress (inclusive restrições de multisite).
- Outros usuários recebem filtragem KSES, sem blocos <style> nem CSS adicional.
- A altura da área é configurável entre 120 e 2000 px; conteúdos maiores têm rolagem interna.
- Cada campo de HTML/CSS aceita até 100.000 bytes; permanece o limite total preexistente de layout.
- Formulários usam o destino action informado. O widget não cria um processador de formulários.
- O suporte a :has() depende do navegador do visitante.

Shortcode
- Use o campo específico para códigos registrados por plugins ativos, por exemplo [meu_shortcode].
- A saída pública é processada por do_shortcode(), preservando a integração nativa dos plugins.
- A prévia é solicitada pelo botão Pré-visualizar shortcode, com nonce e permissão de edição da página.
- A prévia fica em iframe sem scripts: plugins que exigem JavaScript, CSS externo ou fluxos completos podem exigir conferência na página publicada.
- HTML literal perigoso junto ao shortcode é filtrado; os callbacks dos plugins instalados são código confiável do WordPress.
- Há proteção de profundidade contra recursão de shortcodes que renderizam a própria página.

Não foram alterados o Sage Pro nem o License Server. Este pacote não foi publicado nem instalado no site oficial.
