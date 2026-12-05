TICKET: IOEDU-0021
TIPO: full
STATUS: IMPLEMENTADO
DEPENDÊNCIAS: Nenhuma

# Migração do Player de Vídeo: Plyr para Video.js (YouTube, HTML5/S3 e Captura de Progresso)

## 1. Resumo e Escopo

- **Objetivo:** Substituir integralmente o player **Plyr** (sem manutenção ativa) pelo **Video.js (`8.x` LTS)** com o plugin **`videojs-youtube` (`3.0.1`)** na Sala de Aula Virtual do Aluno (`student/classroom`) e no Editor de Aulas do Admin (`admin/courses/lesson_editor`), aplicando tema visual alinhado ao Design System `.edu-*`, ocultando o máximo de elementos nativos do YouTube permitidos pela API oficial, garantindo captura confiável de tempo assistido integrada ao `UpdateLessonPlaybackProgressUseCase` e documentando as limitações técnicas reais do YouTube IFrame.
- **Referências:**
  - `application/controllers/student/Dashboard.php`
  - `application/views/student/classroom.php`
  - `public/assets/js/pages/student/classroom.js`
  - `public/assets/css/shared/components/player.css`
  - `application/views/admin/courses/lesson_editor.php`
  - `public/assets/js/pages/admin/courses/lesson_editor.js`
  - `public/assets/css/shared/components/course-admin.css`
  - `application/usecases/enrollment/UpdateLessonPlaybackProgressUseCase.php`
  - `application/usecases/enrollment/GetStudentClassroomDataUseCase.php`
  - `composer.json`
- **Nota sobre inspeção de dados:** O banco de dados MySQL (Docker) não estava acessível neste ambiente de geração da spec; portanto, a estrutura de blocos de vídeo e progresso foi verificada diretamente pelas migrations (`20261012000001_create_block_type_tables.php`, `20261130000006_create_enrollment_lesson_progress_and_notes.php`) e entidades de domínio (`VideoBlock`).

### Dentro do Escopo
- Remoção completa dos assets `public/assets/css/plyr.css` e `public/assets/js/plyr.js` e de qualquer referência a `Plyr` / `.plyr` / `.edu-plyr-container` no codebase.
- Distribuição local de **Video.js `8.x`** e **`videojs-youtube` `3.0.1`** em `public/assets/css/` e `public/assets/js/` via `composer.json` (seguindo o padrão já usado para `quilljs/quill` e `twbs/bootstrap`).
- Atualização da Sala de Aula Virtual (`Dashboard.php`, `classroom.php`, `classroom.js`, `player.css`) para inicializar o Video.js com suporte a `youtube` (`video/youtube`), vídeos hospedados/S3 (`custom` via HTML5 `<video>`) e fallback `iframe` para `vimeo`.
- Atualização do preview de vídeo no Editor de Aulas (`lesson_editor.php`, `lesson_editor.js`, `course-admin.css`) para usar Video.js em vez de Plyr.
- Captura confiável de tempo assistido (`currentTime`, `duration`, `ready`/`loadedmetadata`/`durationchange`, `play`, `pause`, `ended`, `seeked`, `timeupdate` com throttle) integrada ao endpoint `aluno/aula/{course_id}/licao/{lesson_id}/progresso`.
- Documentação explícita das limitações reais impostas pela YouTube IFrame Player API e comparação com alternativas já previstas no domínio (`custom`/S3, Bunny Stream, Vimeo).

### Fora do Escopo
- Alteração de schema de banco de dados ou criação de novos provedores de vídeo no backend.
- Migração para Video.js v10 com Web Components ESM (`@videojs/youtube-video`), pois o projeto não utiliza bundler JS (Webpack/Vite) e carrega assets UMD diretamente nos layouts CI3.
- Bypass, proxy de stream ou ocultação forçada de anúncios/marca do YouTube que violem os Termos de Serviço da API do YouTube.

---

## 2. Regras de Negócio e Casos de Borda

- **RN-01 (Padronização de Player):** Todas as instâncias de player de vídeo na plataforma (Sala de Aula do Aluno e Preview do Editor de Aulas no Admin) devem utilizar **Video.js `8.x`** + **`videojs-youtube` `3.0.1`**, removendo 100% das dependências do Plyr.
- **RN-02 (Configuração YouTube com Controle Nativo do Video.js):** Para vídeos com `provider === 'youtube'`, o Video.js deve ser inicializado com:
  - `techOrder: ['youtube', 'html5']` (ou `['html5', 'youtube']` quando a fonte primária for MP4/WebM, garantindo suporte dinâmico).
  - `controls: true`, `fluid: false` (controlado pelo container 16:9 `.edu-video-player-frame` / `.vjs-16-9`), `responsive: true`, `playbackRates: [0.75, 1, 1.25, 1.5, 2]`.
  - Opções `youtube`:
    - `ytControls: 0` (oculta a barra de controles nativa do YouTube para exibir apenas os controles estilizados do Video.js).
    - `enablePrivacyEnhancedMode: true` (força o domínio `https://www.youtube-nocookie.com`).
    - `rel: 0` (restringe sugestões finais apenas ao mesmo canal).
    - `iv_load_policy: 3` (suprime anotações legadas).
    - `disablekb: 1` (evita conflito de atalhos de teclado do iframe com os controles do Video.js/sala de aula).
- **RN-03 (Captura Confiável de Tempo Assistido e Auto-Conclusão):**
  - **Retomada (`seekSeconds`):** Quando `initialWatchedSeconds > 0`, aguardar o player estar pronto (`ready` e `duration > 0` — tratando `durationchange` para o tech do YouTube, que pode reportar `0` no `ready` inicial). Se `seekSeconds < duration - 5`, executar `player.currentTime(seekSeconds)` uma única vez por inicialização.
  - **Throttle em `timeupdate`:** Atualizar o `#classroom-timecode` em tempo real e chamar `syncPlaybackProgress(false)` somente quando `Math.abs(currentTime - lastSyncedSecond) >= 10` e `(Date.now() - lastSyncTimestamp) >= 15000`.
  - **Eventos determinísticos (`pause`, `ended`, `seeked`):**
    - `pause`: chamar `syncPlaybackProgress(true)` imediatamente.
    - `seeked`: chamar `syncPlaybackProgress(true)` apenas se o salto for relevante (`Math.abs(currentTime - lastSyncedSecond) >= 2`).
    - `ended`: garantir que `watched_seconds` enviado seja `Math.floor(duration)` (quando `duration > 0`) e chamar `syncPlaybackProgress(true)` para disparar a avaliação de auto-conclusão no `UpdateLessonPlaybackProgressUseCase` (`$course->get_video_min_completion_percentage()`).
  - **Saída da página (`visibilitychange` / `pagehide`):** Caso a aba seja ocultada ou fechada com diferença não sincronizada (`Math.abs(currentTime - lastSyncedSecond) >= 3`), disparar persistência via `fetch(progressUrl, { method: 'POST', keepalive: true, ... })` ou `navigator.sendBeacon` (respeitando o formato esperado pelo controller).
- **RN-04 (Limitações Reais do YouTube IFrame API vs Alternativas):**
  - **`showinfo=0`:** Depreciado e removido pelo YouTube desde setembro de 2018. O título do vídeo, avatar e nome do canal sempre aparecem no carregamento inicial, ao pausar e ao término.
  - **`modestbranding=1`:** Depreciado e sem efeito desde agosto de 2023. O YouTube controla dinamicamente a exibição do logo/marca d'água conforme dimensões e contexto do player.
  - **`rel=0`:** Desde setembro de 2018 não desativa mais recomendações ao final do vídeo; apenas limita os vídeos sugeridos ao mesmo canal do vídeo reproduzido.
  - **`enablePrivacyEnhancedMode: true` (`youtube-nocookie.com`):** Impede cookies de rastreamento apenas *antes* do usuário clicar em Play; após o início da reprodução, o YouTube continua realizando requisições e telemetria normalmente.
  - **Anúncios (Ads):** Vídeos monetizados pelo canal de origem ou com reivindicação de Content ID podem exibir anúncios (pre-roll, mid-roll ou banner). Nenhum wrapper JS (nem Plyr, nem Video.js) consegue bloquear ou remover anúncios servidos pelo iframe do YouTube.
  - **Overlays CSS sobre o iframe:** Ocultar o topo do YouTube com pseudo-elementos (como o antigo `.edu-plyr-container.is-youtube::before/::after`) não impede anúncios, pode quebrar interações de acessibilidade/tela cheia e não remove recomendações ao pausar/finalizar.
  - **Alternativas no ecossistema `io.edu`:** Para experiência 100% *white-label*, sem anúncios e sem recomendações externas, utilizar o fluxo já existente de **Upload Direto (AWS S3)** (`provider = 'custom'`, `Storage_library`) ou evoluir o suporte já previsto em `VideoBlock` para **Bunny Stream** (`provider = 'bunny'`) ou **Vimeo Pro/Business** (`provider = 'vimeo'`).
- **Caso de Borda 01 (Troca de Vídeo na Mesma Aula):** Ao clicar em `.js-video-switcher`, se `videojsPlayer` já existir, executar `videojsPlayer.dispose()` antes de recriar a tag `<video>` no `#classroom-video-stage` e reinicializar o player com `seekSeconds = 0`.
- **Caso de Borda 02 (Duração Assíncrona no Tech YouTube):** Se `player.duration()` retornar `0` ou `NaN` no evento `ready`, registrar um listener único em `durationchange` para aplicar a retomada (`seekSeconds`) assim que a duração real estiver disponível.
- **Caso de Borda 03 (Falha ao Carregar Vídeo / Adblock / Vídeo Privado):** Escutar o evento `error` do Video.js para exibir feedback visual amigável no `#classroom-video-stage` sem bloquear o botão "Marcar como Concluída", anotações ou navegação entre aulas.
- **Caso de Borda 04 (Compatibilidade com Vídeo `vimeo`):** Como o `videojs-youtube` atende apenas `youtube` e o Video.js nativo atende `custom` (MP4/WebM/HLS), blocos com `provider === 'vimeo'` devem manter renderização via `<iframe>` responsivo dentro de `.edu-video-player-frame` (sem depender do Plyr).

---

## 3. Banco de Dados

Não aplicável. As tabelas `lesson_block_videos` (`provider`, `url`, `duration_in_seconds`) e `enrollment_lesson_progress` (`watched_seconds`, `is_completed`, `completed_at`) já suportam integralmente o fluxo sem alterações de schema.

---

## 4. Camada de Domínio

Não aplicável. A entidade `app\domain\course\blocks\VideoBlock` (`youtube`, `vimeo`, `bunny`, `custom`) e `app\domain\enrollment\EnrollmentLessonProgress` já atendem aos requisitos sem modificações.

---

## 5. Camada de Aplicação

Não aplicável. Os Use Cases `app\usecases\enrollment\GetStudentClassroomDataUseCase` e `app\usecases\enrollment\UpdateLessonPlaybackProgressUseCase` permanecem inalterados e compatíveis com o payload (`watched_seconds`, `duration_seconds`) enviado pelo Video.js.

---

## 6. Camada de Infraestrutura

- **Gerenciamento de Assets via `composer.json`:**
  - Adicionar repositórios npm tarball em `composer.json` (mesmo padrão utilizado por `quilljs/quill`):
    - `videojs/video.js` (ramo `8.x` LTS, ex.: `8.21.1` — `https://registry.npmjs.org/video.js/-/video.js-8.21.1.tgz`), pois o ramo `8.x` mantém compatibilidade UMD com `videojs-youtube@3.0.1` e carregamento direto via `<script>` no CI3.
    - `videojs/videojs-youtube` (`3.0.1` — `https://registry.npmjs.org/videojs-youtube/-/videojs-youtube-3.0.1.tgz`).
  - Atualizar `scripts.post-install-cmd` e `scripts.post-update-cmd` em `composer.json` para copiar:
    - `vendor/videojs/video.js/dist/video-js.css` -> `public/assets/css/video-js.css`
    - `vendor/videojs/video.js/dist/video.min.js` -> `public/assets/js/video.min.js`
    - `vendor/videojs/videojs-youtube/dist/Youtube.min.js` -> `public/assets/js/videojs-youtube.min.js`
  - Executar `docker compose exec app composer update videojs/video.js videojs/videojs-youtube` (ou `composer install`) para materializar os arquivos em `public/assets/`.
- **Limpeza de Assets Legados:**
  - Remover `public/assets/css/plyr.css` e `public/assets/js/plyr.js`.

---

## 7. Camada de Apresentação

- **Rotas (`application/config/routes.php`):**
  - Mantidas sem alteração:
    - `aluno/aula/(:num)` -> `student/dashboard/classroom/$1`
    - `aluno/aula/(:num)/(:num)` -> `student/dashboard/classroom/$1/$2`
    - `aluno/aula/(:num)/licao/(:num)/progresso` -> `student/dashboard/update_lesson_progress/$1/$2`
- **Permissões RBAC (`Middleware.php` / `PermissionSlug`):**
  - Mantidas sem alteração (rotas autenticadas da área `student` e `admin`).
- **Controllers (`application/controllers/`):**
  - `application/controllers/student/Dashboard.php` (método `classroom`):
    - Substituir `'vendor_css' => ['plyr.css']` por `'vendor_css' => ['video-js.css']`.
    - Substituir `'vendor_js' => ['plyr.js']` por `'vendor_js' => ['video.min.js', 'videojs-youtube.min.js']`.
- **Views & UI (`application/views/` e `public/assets/css/`):**
  - `application/views/student/classroom.php`:
    - No `#classroom-video-stage`, substituir `#classroom-plyr-target` e `data-plyr-*` por:
      - Para `youtube`: `<video id="classroom-video-player" class="video-js vjs-edu-theme vjs-big-play-centered" playsinline data-provider="youtube" data-source="<?= html_escape($extract_youtube_id($video_url)) ?>"></video>`
      - Para `custom` (ou demais vídeos diretos): `<video id="classroom-video-player" class="video-js vjs-edu-theme vjs-big-play-centered" playsinline controls data-provider="<?= html_escape($provider) ?>" data-source="<?= html_escape($video_url) ?>"><source src="<?= html_escape($video_url) ?>" type="video/mp4"></video>`
      - Para `vimeo`: manter `<iframe src="https://player.vimeo.com/video/..." ...>` responsivo dentro de `.edu-video-player-frame`.
    - Remover helpers/atributos exclusivos do Plyr.
  - `public/assets/css/shared/components/player.css`:
    - Substituir seletores `.edu-video-player-frame .plyr` e `.edu-video-player-frame .plyr__video-wrapper` por regras para `.edu-video-player-frame .video-js`, `.vjs-edu-theme` (usando tokens `--edu-primary`, `--edu-radius-md`, `--edu-shadow-lg`, `--edu-bg-surface`) e estilização da barra de progresso/botão de play central.
  - `application/views/admin/courses/lesson_editor.php`:
    - Substituir `<link rel="stylesheet" href=".../plyr.css">` e `<script src=".../plyr.js">` por `video-js.css`, `video.min.js` e `videojs-youtube.min.js`.
    - Substituir `.edu-plyr-container`, `.js-plyr-embed` e `.js-uploaded-plyr-video` por `.edu-video-preview-container` e `<video class="video-js vjs-edu-theme vjs-big-play-centered ...">`.
  - `public/assets/css/shared/components/course-admin.css`:
    - Remover `--plyr-color-main` e `.edu-plyr-container*` (incluindo os pseudo-elementos `::before`/`::after` usados como workaround de topo do YouTube), substituindo por `.edu-video-preview-container`.
- **JavaScript (`public/assets/js/`):**
  - `public/assets/js/pages/student/classroom.js`:
    - Substituir `plyrInstance` por `videojsPlayer`.
    - Implementar `initVideoPlayer(seekSeconds)`:
      - Destruir instância anterior com `videojsPlayer.dispose()` quando existir.
      - Configurar `techOrder: provider === 'youtube' ? ['youtube', 'html5'] : ['html5', 'youtube']`, `sources` (`type: 'video/youtube'` com `https://www.youtube.com/watch?v=${source}` para YouTube, ou URL direta para HTML5), e bloco `youtube: { ytControls: 0, enablePrivacyEnhancedMode: true, rel: 0, iv_load_policy: 3, disablekb: 1 }`.
      - Sincronizar `#btn-play-trigger` com eventos `play` / `pause` / `ended` usando `!videojsPlayer.paused()`.
      - Aplicar retomada (`videojsPlayer.currentTime(seekSeconds)`) com tratamento para `ready` e `durationchange`.
      - Integrar `syncPlaybackProgress(force)` nos eventos `timeupdate` (throttled), `pause` (forçado), `seeked` (forçado se salto >= 2s), `ended` (forçado com `duration`) e `visibilitychange` (`hidden`).
    - Atualizar `.js-video-switcher` para chamar `videojsPlayer.dispose()`, recriar `<video id="classroom-video-player" ...>` no `#classroom-video-stage` e invocar `initVideoPlayer(0)`.
  - `public/assets/js/pages/admin/courses/lesson_editor.js`:
    - Substituir `plyrInstances` e `new Plyr(...)` por `videoPlayers` (`Map`) e `videojs(...)` com `dispose()` antes de recriar preview ao editar/trocar link do YouTube ou realizar upload multipart para S3.
    - Manter extração automática de `duration_in_seconds` no preview do YouTube via evento `loadedmetadata`/`durationchange` (`Math.round(player.duration())`).

---

## 8. Plano de Testes e Verificação

- **Testes Unitários (1:1 com Use Cases em `tests/unit/usecases/`):**
  - `tests/unit/usecases/enrollment/UpdateLessonPlaybackProgressUseCaseTest.php` — executar para garantir regressão zero no cálculo de progresso e auto-conclusão.
  - `tests/unit/usecases/enrollment/GetStudentClassroomDataUseCaseTest.php` — executar para garantir regressão zero no carregamento dos blocos de vídeo.
- **Testes de Feature (`tests/feature/`):**
  - Atualizar `tests/feature/student/dashboard/ClassroomFeatureTest.php`:
    - Garantir que a resposta HTML da sala de aula contém `video-js.css`, `video.min.js`, `videojs-youtube.min.js` e `classroom-video-player`.
    - Garantir que a resposta HTML não contém referências a `plyr.css`, `plyr.js` ou `classroom-plyr-target`.
  - Executar `tests/feature/student/dashboard/UpdateLessonProgressFeatureTest.php` para validar persistência HTTP de progresso.
- **Verificação Manual no Navegador (Docker):**
  1. Abrir `aluno/aula/{course_id}` com vídeo do YouTube: confirmar que os controles exibidos são do Video.js (`vjs-edu-theme`), que o domínio carregado no iframe é `youtube-nocookie.com` e que o timecode/progresso avança e persiste no backend.
  2. Pausar aos ~20s, recarregar a página e confirmar retomada automática no ponto salvo.
  3. Avançar até o final (`ended`) e confirmar marcação automática de aula concluída (quando configurado no curso).
  4. Abrir `admin/cursos/{id}/aulas/{lesson_id}/editar` e testar preview de YouTube e upload S3.
- **Comandos de Verificação Obrigatórios (Docker):**
  ```bash
  bash .agents/scripts/check-conventions.sh
  docker compose exec app php .agents/scripts/verify-usecase-tests.php
  docker compose exec app php .agents/scripts/verify-feature-tests.php
  docker compose exec app php .agents/scripts/verify-rbac-routes.php
  docker compose exec app php .agents/scripts/verify-block-types.php
  docker compose exec app vendor/bin/phpunit
  ```

---

## 9. Ordem de Implementação e Critérios de Aceite

### Ordem de Implementação
1. Atualizar `composer.json` com `video.js` (`8.x`) e `videojs-youtube` (`3.0.1`), executar instalação via Docker e remover `plyr.css` / `plyr.js`.
2. Atualizar `application/controllers/student/Dashboard.php`, `application/views/student/classroom.php`, `public/assets/css/shared/components/player.css` e `public/assets/js/pages/student/classroom.js`.
3. Atualizar `application/views/admin/courses/lesson_editor.php`, `public/assets/css/shared/components/course-admin.css` e `public/assets/js/pages/admin/courses/lesson_editor.js`.
4. Atualizar `tests/feature/student/dashboard/ClassroomFeatureTest.php` e rodar a suíte completa e scripts de auditoria.

### Critérios de Aceite
- [x] Nenhuma referência a `Plyr`, `plyr.css`, `plyr.js` ou `.edu-plyr-container` permanece em `application/` ou `public/`.
- [x] Video.js (`8.x`) e `videojs-youtube` (`3.0.1`) servidos localmente de `public/assets/` via `composer.json`.
- [x] Sala de aula reproduz vídeos do YouTube (via `youtube-nocookie.com` e controles do Video.js) e vídeos diretos (`custom`/S3), além de suportar troca multi-vídeo via `.js-video-switcher`.
- [x] Captura de tempo assistido, retomada automática e auto-conclusão funcionam com `UpdateLessonPlaybackProgressUseCase`.
- [x] Preview de vídeo no `lesson_editor` do Admin funciona com Video.js para YouTube e upload S3.
- [x] Scripts de verificação em `.agents/scripts/` e `vendor/bin/phpunit` passando sem violações.
