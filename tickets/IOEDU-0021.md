TITULO: Migração do Player Plyr para Video.js (YouTube e Captura de Tempo Assistido)
STATUS: CONCLUÍDO
SPEC: docs/specs/migracao-plyr-para-videojs.md

DESCRIÇÃO:
Substituir o player de vídeo atual baseado em Plyr (sem suporte ativo) pelo Video.js (`8.x` LTS) com plugin `videojs-youtube` (`3.0.1`), otimizando a exibição de vídeos do YouTube na sala de aula do aluno (ocultação máxima permitida de elementos/controles nativos do YouTube via `youtube-nocookie.com` e parâmetros de privacidade) e garantindo a captura confiável de tempo assistido (`UpdateLessonPlaybackProgressUseCase`) e troca multi-vídeo.

CRITÉRIOS DE ACEITE:
- [x] Assets do Plyr substituídos por `video.js` e `videojs-youtube` em `composer.json` e `public/assets/`.
- [x] Sala de aula do aluno (`classroom.php` / `classroom.js`) e editor de aulas (`lesson_editor.php` / `lesson_editor.js`) migrados para Video.js com tema `.vjs-edu-theme` usando tokens `--edu-*`.
- [x] Captura de tempo assistido, retomada (`seekSeconds`), throttle e auto-conclusão funcionando integralmente com `UpdateLessonPlaybackProgressUseCase`.
- [x] Testes automatizados e scripts de verificação passando sem regressões.
