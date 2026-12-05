/**
 * Student Virtual Classroom Interactive Controller — io.edu LMS
 * File: public/assets/js/pages/student/classroom.js
 */
document.addEventListener('DOMContentLoaded', function () {
	'use strict';

	const rootEl = document.getElementById('classroom-root');
	if (!rootEl) {
		return;
	}

	const lessonId = parseInt(rootEl.dataset.lessonId || '0', 10);
	const toggleUrl = rootEl.dataset.toggleUrl || '';
	const noteUrl = rootEl.dataset.noteUrl || '';
	const progressUrl = rootEl.dataset.progressUrl || '';
	const initialWatchedSeconds = parseInt(rootEl.dataset.watchedSeconds || '0', 10);

	let isCompleted = rootEl.dataset.isCompleted === '1';
	let videojsPlayer = null;
	let lastSyncedSecond = initialWatchedSeconds;
	let lastSyncTimestamp = 0;

	/**
	 * Format seconds into MM:SS or HH:MM:SS.
	 *
	 * @param {number} totalSeconds
	 * @returns {string}
	 */
	function formatTimecode(totalSeconds) {
		const safeSeconds = Math.max(0, Math.floor(Number(totalSeconds) || 0));
		const hours = Math.floor(safeSeconds / 3600);
		const minutes = Math.floor((safeSeconds % 3600) / 60);
		const seconds = safeSeconds % 60;
		const pad = (value) => String(value).padStart(2, '0');

		if (hours > 0) {
			return `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
		}
		return `${pad(minutes)}:${pad(seconds)}`;
	}

	/**
	 * Synchronize completion UI across header, action button, and playlist sidebar.
	 *
	 * @param {Object} data
	 */
	function applyProgressUpdate(data) {
		if (!data) {
			return;
		}

		if (typeof data.is_completed === 'boolean') {
			isCompleted = data.is_completed;
			rootEl.dataset.isCompleted = isCompleted ? '1' : '0';
		}

		const progressPercentEl = document.getElementById('classroom-progress-percent');
		if (progressPercentEl && typeof data.progress_percentage === 'number') {
			progressPercentEl.textContent = `${data.progress_percentage}% Concluído`;
		}

		const progressCountEl = document.getElementById('classroom-progress-count');
		if (progressCountEl && typeof data.completed_lessons === 'number' && typeof data.total_lessons === 'number') {
			progressCountEl.textContent = `${data.completed_lessons} de ${data.total_lessons} concluídas`;
		}

		const markBtn = document.getElementById('btn-mark-completed');
		if (markBtn) {
			markBtn.setAttribute('aria-pressed', isCompleted ? 'true' : 'false');
			markBtn.classList.toggle('edu-btn-outline', isCompleted);
			markBtn.classList.toggle('edu-btn-success', !isCompleted);
			markBtn.innerHTML = isCompleted
				? '<i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i> <span id="btn-mark-completed-label">Aula Concluída</span>'
				: '<i class="bi bi-check2-circle" aria-hidden="true"></i> <span id="btn-mark-completed-label">Marcar como Concluída</span>';
		}

		const lessonLink = document.querySelector(`[data-lesson-item-id="${lessonId}"]`);
		if (lessonLink) {
			const statusIcon = lessonLink.querySelector('.js-lesson-status-icon');
			if (statusIcon) {
				if (isCompleted) {
					statusIcon.className = 'bi bi-check-circle-fill edu-lesson-status-completed js-lesson-status-icon';
				} else if (lessonLink.classList.contains('active')) {
					statusIcon.className = 'bi bi-play-circle-fill edu-lesson-status-active js-lesson-status-icon';
				} else {
					statusIcon.className = 'bi bi-circle text-edu-muted js-lesson-status-icon';
				}
			}
		}

		if (data.module_id && typeof data.module_completed_lessons === 'number' && typeof data.module_total_lessons === 'number') {
			const moduleBadge = document.querySelector(`.js-module-badge[data-module-id="${data.module_id}"]`);
			if (moduleBadge) {
				const isModuleComplete = data.module_total_lessons > 0 && data.module_completed_lessons === data.module_total_lessons;
				const isActiveModule = moduleBadge.dataset.isActiveModule === '1';

				moduleBadge.classList.remove('edu-badge-success', 'edu-badge-primary', 'edu-badge-neutral');
				if (isModuleComplete) {
					moduleBadge.classList.add('edu-badge-success');
					moduleBadge.textContent = '100%';
				} else if (isActiveModule) {
					moduleBadge.classList.add('edu-badge-primary');
					moduleBadge.textContent = 'Em Curso';
				} else {
					moduleBadge.classList.add('edu-badge-neutral');
					moduleBadge.textContent = `${data.module_completed_lessons}/${data.module_total_lessons}`;
				}
			}
		}
	}

	/**
	 * Dispose current Video.js player instance safely.
	 */
	function disposeVideoPlayer() {
		if (!videojsPlayer) {
			return;
		}
		try {
			videojsPlayer.dispose();
		} catch (error) {
			console.warn('Falha ao destruir instância anterior do Video.js:', error);
		}
		videojsPlayer = null;
	}

	/**
	 * Render friendly error state inside the video stage without blocking lesson controls.
	 */
	function renderVideoErrorFallback() {
		const stage = document.getElementById('classroom-video-stage');
		if (!stage || stage.querySelector('.edu-video-error-fallback')) {
			return;
		}
		const fallbackEl = document.createElement('div');
		fallbackEl.className = 'edu-video-error-fallback';
		fallbackEl.innerHTML = ''
			+ '<i class="bi bi-exclamation-triangle fs-2 text-warning mb-2" aria-hidden="true"></i>'
			+ '<div class="fw-semibold text-edu-heading mb-1">Não foi possível carregar este vídeo</div>'
			+ '<div class="fs-7 text-edu-muted">Verifique sua conexão ou desative bloqueadores de conteúdo. Você ainda pode concluir a aula e acessar os materiais.</div>';
		stage.appendChild(fallbackEl);
	}

	/**
	 * Send playback progress to backend (throttled unless forced).
	 *
	 * @param {boolean} force
	 * @param {number|null} [overrideWatchedSeconds=null]
	 * @param {boolean} [keepalive=false]
	 */
	async function syncPlaybackProgress(force, overrideWatchedSeconds = null, keepalive = false) {
		if (!videojsPlayer || !progressUrl || lessonId <= 0) {
			return;
		}

		const rawCurrentTime = Math.floor(Number(videojsPlayer.currentTime()) || 0);
		const duration = Math.floor(Number(videojsPlayer.duration()) || 0);
		const currentTime = overrideWatchedSeconds !== null
			? Math.max(0, Math.floor(Number(overrideWatchedSeconds) || 0))
			: rawCurrentTime;
		const now = Date.now();

		if (!force && (Math.abs(currentTime - lastSyncedSecond) < 10 || (now - lastSyncTimestamp) < 15000)) {
			return;
		}

		lastSyncedSecond = currentTime;
		lastSyncTimestamp = now;

		try {
			const response = await Http.post(
				progressUrl,
				{
					watched_seconds: currentTime,
					duration_seconds: duration,
				},
				keepalive ? { keepalive: true } : {}
			);
			if (response && response.success && response.data) {
				applyProgressUpdate(response.data);
			}
		} catch (error) {
			console.error('Erro ao salvar progresso da aula:', error);
		}
	}

	/**
	 * Initialize Video.js on the current player target element.
	 *
	 * @param {number} seekSeconds
	 */
	function initVideoPlayer(seekSeconds) {
		const targetEl = document.getElementById('classroom-video-player');
		if (!targetEl || typeof videojs === 'undefined') {
			return;
		}

		disposeVideoPlayer();

		const provider = (targetEl.dataset.provider || 'custom').toLowerCase();
		const source = targetEl.dataset.source || '';
		const sources = [];

		if (provider === 'youtube' && source) {
			sources.push({
				type: 'video/youtube',
				src: `https://www.youtube.com/watch?v=${source}`,
			});
		} else if (source) {
			sources.push({
				src: source,
				type: 'video/mp4',
			});
		}

		videojsPlayer = videojs(targetEl, {
			techOrder: provider === 'youtube' ? ['youtube', 'html5'] : ['html5', 'youtube'],
			controls: true,
			fluid: false,
			responsive: true,
			playbackRates: [0.75, 1, 1.25, 1.5, 2],
			sources: sources,
			youtube: {
				ytControls: 0,
				enablePrivacyEnhancedMode: true,
				rel: 0,
				iv_load_policy: 3,
				disablekb: 1,
			},
		});

		const playTriggerBtn = document.getElementById('btn-play-trigger');
		const timecodeEl = document.getElementById('classroom-timecode');
		let hasAppliedInitialSeek = false;

		function updatePlayButton(isPlaying) {
			if (!playTriggerBtn) {
				return;
			}
			playTriggerBtn.innerHTML = isPlaying
				? '<i class="bi bi-pause-fill" aria-hidden="true"></i> Pausar'
				: '<i class="bi bi-play-fill" aria-hidden="true"></i> Reproduzir';
		}

		function updateTimecode() {
			if (!timecodeEl || !videojsPlayer) {
				return;
			}
			const current = Math.floor(Number(videojsPlayer.currentTime()) || 0);
			const duration = Math.floor(Number(videojsPlayer.duration()) || 0);
			const durationText = duration > 0 ? formatTimecode(duration) : '--:--';
			timecodeEl.textContent = `${formatTimecode(current)} / ${durationText}`;
		}

		function applyInitialSeek() {
			if (hasAppliedInitialSeek || !videojsPlayer || seekSeconds <= 0) {
				return;
			}
			const duration = Number(videojsPlayer.duration()) || 0;
			if (duration > 0) {
				hasAppliedInitialSeek = true;
				videojsPlayer.off('durationchange', applyInitialSeek);
				if (seekSeconds < duration - 5) {
					videojsPlayer.currentTime(seekSeconds);
				}
				updateTimecode();
			}
		}

		videojsPlayer.ready(function () {
			applyInitialSeek();
			if (!hasAppliedInitialSeek && seekSeconds > 0) {
				videojsPlayer.on('durationchange', applyInitialSeek);
			}
			updateTimecode();
		});

		videojsPlayer.on('play', function () {
			updatePlayButton(true);
		});

		videojsPlayer.on('pause', function () {
			updatePlayButton(false);
			syncPlaybackProgress(true);
		});

		videojsPlayer.on('seeked', function () {
			if (!videojsPlayer) {
				return;
			}
			const currentTime = Math.floor(Number(videojsPlayer.currentTime()) || 0);
			if (Math.abs(currentTime - lastSyncedSecond) >= 2) {
				syncPlaybackProgress(true);
			}
			updateTimecode();
		});

		videojsPlayer.on('ended', function () {
			updatePlayButton(false);
			const duration = videojsPlayer ? Math.floor(Number(videojsPlayer.duration()) || 0) : 0;
			syncPlaybackProgress(true, duration > 0 ? duration : null);
		});

		videojsPlayer.on('timeupdate', function () {
			updateTimecode();
			syncPlaybackProgress(false);
		});

		videojsPlayer.on('error', function () {
			renderVideoErrorFallback();
		});
	}

	// 1. Initialize primary video player
	initVideoPlayer(initialWatchedSeconds);

	// Persist progress when tab is hidden or page is unloaded
	function syncOnPageLeave() {
		if (!videojsPlayer) {
			return;
		}
		const currentTime = Math.floor(Number(videojsPlayer.currentTime()) || 0);
		if (Math.abs(currentTime - lastSyncedSecond) >= 3) {
			syncPlaybackProgress(true, null, true);
		}
	}

	document.addEventListener('visibilitychange', function () {
		if (document.visibilityState === 'hidden') {
			syncOnPageLeave();
		}
	});
	window.addEventListener('pagehide', syncOnPageLeave);

	// 2. Play/Pause control bar trigger
	const playTriggerBtn = document.getElementById('btn-play-trigger');
	if (playTriggerBtn) {
		playTriggerBtn.addEventListener('click', function () {
			if (!videojsPlayer) {
				return;
			}
			if (videojsPlayer.paused()) {
				videojsPlayer.play();
			} else {
				videojsPlayer.pause();
			}
		});
	}

	// 3. Multi-video switcher within a lesson
	const videoSwitchers = document.querySelectorAll('.js-video-switcher');
	videoSwitchers.forEach(function (button) {
		button.addEventListener('click', function () {
			const stage = document.getElementById('classroom-video-stage');
			if (!stage) {
				return;
			}

			const provider = (button.dataset.provider || 'youtube').toLowerCase();
			const source = button.dataset.source || '';

			videoSwitchers.forEach(function (otherBtn) {
				otherBtn.classList.remove('edu-btn-primary');
				otherBtn.classList.add('edu-btn-outline');
			});
			button.classList.remove('edu-btn-outline');
			button.classList.add('edu-btn-primary');

			disposeVideoPlayer();
			stage.innerHTML = '';

			if (provider === 'vimeo') {
				const iframeEl = document.createElement('iframe');
				iframeEl.id = 'classroom-vimeo-iframe';
				iframeEl.src = `https://player.vimeo.com/video/${encodeURIComponent(source)}`;
				iframeEl.allow = 'autoplay; fullscreen; picture-in-picture';
				iframeEl.allowFullscreen = true;
				stage.appendChild(iframeEl);
				return;
			}

			const videoEl = document.createElement('video');
			videoEl.id = 'classroom-video-player';
			videoEl.className = 'video-js vjs-edu-theme vjs-big-play-centered';
			videoEl.playsInline = true;
			videoEl.dataset.provider = provider;
			videoEl.dataset.source = source;

			if (provider !== 'youtube') {
				videoEl.controls = true;
				const sourceEl = document.createElement('source');
				sourceEl.src = source;
				sourceEl.type = 'video/mp4';
				videoEl.appendChild(sourceEl);
			}

			stage.appendChild(videoEl);
			initVideoPlayer(0);
		});
	});

	// 4. Playlist sidebar toggle
	const togglePlaylistBtn = document.getElementById('btn-toggle-playlist');
	const playerCol = document.getElementById('classroom-player-col');
	const playlistCol = document.getElementById('classroom-playlist-col');

	if (togglePlaylistBtn && playerCol && playlistCol) {
		togglePlaylistBtn.addEventListener('click', function () {
			const isHidden = playlistCol.classList.toggle('d-none');
			playerCol.classList.toggle('col-lg-12', isHidden);
			playerCol.classList.toggle('col-lg-8', !isHidden);
			togglePlaylistBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
		});
	}

	// 5. Mark lesson as completed / incomplete
	const markCompletedBtn = document.getElementById('btn-mark-completed');
	if (markCompletedBtn && toggleUrl) {
		markCompletedBtn.addEventListener('click', async function () {
			try {
				const response = await Http.post(toggleUrl, { completed: !isCompleted }, markCompletedBtn);
				if (response && response.success && response.data) {
					applyProgressUpdate(response.data);
				}
			} catch (error) {
				console.error('Erro ao atualizar conclusão da aula:', error);
				alert(error.message || 'Não foi possível atualizar o status da aula.');
			}
		});
	}

	// 6. Save student personal notes
	const saveNotesBtn = document.getElementById('btn-save-notes');
	const notesTextarea = document.getElementById('classroom-notes-textarea');
	const notesStatusEl = document.getElementById('classroom-notes-status');

	if (saveNotesBtn && notesTextarea && noteUrl) {
		saveNotesBtn.addEventListener('click', async function () {
			if (notesStatusEl) {
				notesStatusEl.textContent = 'Salvando...';
				notesStatusEl.classList.remove('text-danger', 'text-success');
				notesStatusEl.classList.add('text-edu-muted');
			}

			try {
				const response = await Http.post(noteUrl, { content: notesTextarea.value }, saveNotesBtn);
				if (response && response.success && notesStatusEl) {
					const updatedLabel = response.data && response.data.updated_at
						? `Salvo em ${response.data.updated_at}`
						: 'Anotações salvas com sucesso!';
					notesStatusEl.textContent = updatedLabel;
					notesStatusEl.classList.remove('text-edu-muted', 'text-danger');
					notesStatusEl.classList.add('text-success');
				}
			} catch (error) {
				console.error('Erro ao salvar anotações:', error);
				if (notesStatusEl) {
					notesStatusEl.textContent = error.message || 'Erro ao salvar anotações.';
					notesStatusEl.classList.remove('text-edu-muted', 'text-success');
					notesStatusEl.classList.add('text-danger');
				}
			}
		});
	}

	// 7. Interactive Quiz Block feedback
	document.querySelectorAll('.js-quiz-card').forEach(function (quizCard) {
		const checkBtn = quizCard.querySelector('.js-quiz-check-btn');
		const feedbackEl = quizCard.querySelector('.js-quiz-feedback');
		const explanationEl = quizCard.querySelector('.js-quiz-explanation');

		if (!checkBtn) {
			return;
		}

		checkBtn.addEventListener('click', function () {
			const questions = quizCard.querySelectorAll('.js-quiz-question');
			let totalQuestions = questions.length;
			let answeredCount = 0;
			let correctCount = 0;

			questions.forEach(function (questionEl) {
				const checked = questionEl.querySelector('.js-quiz-option:checked');
				if (checked) {
					answeredCount++;
					if (checked.dataset.correct === '1') {
						correctCount++;
					}
				}
			});

			if (answeredCount < totalQuestions) {
				if (feedbackEl) {
					feedbackEl.textContent = 'Selecione uma opção para todas as perguntas.';
					feedbackEl.className = 'fs-7 fw-semibold text-warning js-quiz-feedback';
				}
				return;
			}

			if (feedbackEl) {
				if (correctCount === totalQuestions) {
					feedbackEl.textContent = `Excelente! Você acertou ${correctCount} de ${totalQuestions}.`;
					feedbackEl.className = 'fs-7 fw-semibold text-success js-quiz-feedback';
				} else {
					feedbackEl.textContent = `Você acertou ${correctCount} de ${totalQuestions}. Tente novamente!`;
					feedbackEl.className = 'fs-7 fw-semibold text-danger js-quiz-feedback';
				}
			}

			if (explanationEl) {
				explanationEl.classList.remove('d-none');
			}
		});
	});
});
