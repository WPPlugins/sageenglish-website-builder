Sage Page Builder Free 0.5.0.84-context-rc1 — candidato de homologação.

Corrige a assinatura do callback Gutenberg: recebe attributes, content e WP_Block
na ordem do WordPress. O postId explícito prevalece sobre o post global; chamadas
diretas antigas com dois argumentos continuam suportadas. Conteúdo privado,
rascunhos e páginas protegidas por senha mantêm os controles de acesso.

Não migra dados, não modifica layouts e não adiciona widgets. Os 35 widgets Free
e a integração com os 85 widgets Pro permanecem preservados. A versão estável
publicada indicada no readme histórico não foi alterada nem publicada.
O candidato anterior .83 e seu commit permanecem preservados.

English: Fixes the WordPress three-argument Gutenberg render callback, preserves
legacy direct calls and enforces visibility/password checks for explicit context.
No data migration, new widgets or production approval. External acceptance required.
