<?php
/**
 * Virtual Classroom View (Student Area)
 *
 * @var int $course_id
 * @var \app\domain\course\Course $course
 * @var \app\domain\enrollment\Enrollment $enrollment
 * @var array<\app\domain\course\CourseModule> $modules
 * @var \app\domain\course\CourseModule|null $active_module
 * @var int $active_module_number
 * @var \app\domain\course\CourseLesson|null $active_lesson
 * @var int $active_lesson_number
 * @var \app\domain\course\CourseLesson|null $previous_lesson
 * @var \app\domain\course\CourseLesson|null $next_lesson
 * @var \app\domain\enrollment\EnrollmentLessonProgress|null $active_lesson_progress
 * @var \app\domain\enrollment\EnrollmentLessonNote|null $active_lesson_note
 * @var array<\app\domain\course\blocks\VideoBlock> $video_blocks
 * @var array<\app\domain\course\blocks\TextBlock> $text_blocks
 * @var array<\app\domain\course\blocks\AttachmentBlock> $attachment_blocks
 * @var array<\app\domain\course\blocks\QuizBlock> $quiz_blocks
 * @var array<int, bool> $completed_lesson_ids
 * @var array<int, array{total_lessons: int, completed_lessons: int, percentage: int, is_active_module: bool}> $module_stats
 * @var array{total_lessons: int, completed_lessons: int, progress_percentage: int} $progress
 */

$format_duration_label = static function (int $seconds): string {
	if ($seconds <= 0) {
		return '—';
	}
	if ($seconds < 60) {
		return $seconds . ' seg';
	}
	$minutes = (int) ceil($seconds / 60);
	return $minutes . ' min';
};

$format_timecode = static function (int $seconds): string {
	$safe_seconds = max(0, $seconds);
	$hours = (int) floor($safe_seconds / 3600);
	$minutes = (int) floor(($safe_seconds % 3600) / 60);
	$remaining_seconds = $safe_seconds % 60;
	if ($hours > 0) {
		return sprintf('%02d:%02d:%02d', $hours, $minutes, $remaining_seconds);
	}
	return sprintf('%02d:%02d', $minutes, $remaining_seconds);
};

$format_file_size = static function (int $bytes): string {
	if ($bytes <= 0) {
		return 'Arquivo disponível';
	}
	if ($bytes >= 1048576) {
		return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
	}
	if ($bytes >= 1024) {
		return number_format($bytes / 1024, 0, ',', '.') . ' KB';
	}
	return $bytes . ' B';
};

$extract_youtube_id = static function (string $url): string {
	$trimmed = trim($url);
	if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $trimmed)) {
		return $trimmed;
	}
	if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $trimmed, $matches)) {
		return $matches[1];
	}
	return $trimmed;
};

$extract_vimeo_id = static function (string $url): string {
	$trimmed = trim($url);
	if (preg_match('/^\d+$/', $trimmed)) {
		return $trimmed;
	}
	if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $trimmed, $matches)) {
		return $matches[1];
	}
	return $trimmed;
};

$resolve_attachment_icon = static function (string $filename, string $file_type): array {
	$extension = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
	$type_lower = strtolower($file_type);

	if ($extension === 'pdf' || str_contains($type_lower, 'pdf')) {
		return ['bi-file-earmark-pdf', 'text-danger'];
	}
	if (in_array($extension, ['zip', 'rar', '7z', 'tar', 'gz'], true) || str_contains($type_lower, 'zip')) {
		return ['bi-file-earmark-zip', 'text-warning'];
	}
	if (in_array($extension, ['doc', 'docx', 'odt'], true)) {
		return ['bi-file-earmark-word', 'text-edu-primary'];
	}
	if (in_array($extension, ['xls', 'xlsx', 'csv'], true)) {
		return ['bi-file-earmark-excel', 'text-success'];
	}
	if (in_array($extension, ['ppt', 'pptx'], true)) {
		return ['bi-file-earmark-slides', 'text-warning'];
	}
	if (in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'], true) || str_contains($type_lower, 'image')) {
		return ['bi-file-earmark-image', 'text-info'];
	}
	return ['bi-file-earmark-text', 'text-edu-primary'];
};

$active_lesson_id = $active_lesson ? (int) $active_lesson->get_id() : 0;
$active_module_id = $active_module ? (int) $active_module->get_id() : 0;
$is_active_lesson_completed = $active_lesson_id > 0 && isset($completed_lesson_ids[$active_lesson_id]);
$watched_seconds = $active_lesson_progress ? $active_lesson_progress->get_watched_seconds() : 0;
$primary_video = !empty($video_blocks) ? $video_blocks[0] : null;
$primary_video_duration = $primary_video ? $primary_video->get_duration_in_seconds() : 0;
$active_lesson_duration = $active_lesson ? $active_lesson->get_total_duration_in_seconds() : 0;
$total_lessons_count = (int) ($progress['total_lessons'] ?? 0);
$completed_lessons_count = (int) ($progress['completed_lessons'] ?? 0);
$progress_percentage = (int) ($progress['progress_percentage'] ?? 0);
?>

<div
	id="classroom-root"
	data-course-id="<?= (int) $course_id ?>"
	data-lesson-id="<?= $active_lesson_id ?>"
	data-module-id="<?= $active_module_id ?>"
	data-is-completed="<?= $is_active_lesson_completed ? '1' : '0' ?>"
	data-watched-seconds="<?= $watched_seconds ?>"
	data-toggle-url="<?= $active_lesson_id > 0 ? html_escape(base_url('aluno/aula/' . (int) $course_id . '/licao/' . $active_lesson_id . '/concluir')) : '' ?>"
	data-note-url="<?= $active_lesson_id > 0 ? html_escape(base_url('aluno/aula/' . (int) $course_id . '/licao/' . $active_lesson_id . '/anotacoes')) : '' ?>"
	data-progress-url="<?= $active_lesson_id > 0 ? html_escape(base_url('aluno/aula/' . (int) $course_id . '/licao/' . $active_lesson_id . '/progresso')) : '' ?>"
>
	<!-- Classroom Header Nav -->
	<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3 animate-fade-up">
		<div>
			<div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
				<a href="<?= base_url('aluno/painel') ?>" class="text-edu-muted text-decoration-none fs-7">
					<i class="bi bi-chevron-left" aria-hidden="true"></i> Voltar ao Meu Painel
				</a>
				<?php if ($active_module !== null): ?>
					<span class="text-edu-muted">·</span>
					<span class="edu-badge edu-badge-primary">Módulo <?= (int) $active_module_number ?></span>
				<?php endif; ?>
			</div>
			<h1 class="h4 fw-bold text-edu-heading mb-0"><?= html_escape($course->get_title()) ?></h1>
		</div>
		<div class="d-flex align-items-center gap-3">
			<div class="d-none d-md-block text-end">
				<span class="fs-7 text-edu-muted d-block">Progresso Geral</span>
				<span class="fs-6 fw-bold text-edu-heading" id="classroom-progress-percent"><?= $progress_percentage ?>% Concluído</span>
			</div>
			<button type="button" class="edu-btn edu-btn-outline edu-btn-sm" id="btn-toggle-playlist" aria-expanded="true" aria-controls="classroom-playlist-col" aria-label="Alternar exibição da playlist">
				<i class="bi bi-layout-sidebar-reverse" aria-hidden="true"></i>
				<span class="d-none d-sm-inline">Playlist</span>
			</button>
		</div>
	</div>

	<?php if ($active_lesson === null): ?>
		<!-- Empty Curriculum State -->
		<div class="edu-card p-5 text-center animate-fade-up animate-delay-1">
			<i class="bi bi-collection-play fs-1 text-edu-muted d-block mb-3" aria-hidden="true"></i>
			<h2 class="h5 fw-bold text-edu-heading mb-2">Conteúdo em preparação</h2>
			<p class="text-edu-muted fs-7 mb-4">Este curso ainda não possui aulas publicadas disponíveis na sala de aula virtual.</p>
			<a href="<?= base_url('aluno/painel') ?>" class="edu-btn edu-btn-primary">
				<i class="bi bi-arrow-left" aria-hidden="true"></i> Voltar ao Meu Painel
			</a>
		</div>
	<?php else: ?>
		<!-- Main Classroom Grid -->
		<div class="row g-4 animate-fade-up animate-delay-1">
			<!-- Left Player Column -->
			<div class="col-lg-8" id="classroom-player-col">
				<div class="edu-card overflow-hidden mb-4">
					<?php if ($primary_video !== null): ?>
						<?php
							$provider = strtolower($primary_video->get_provider());
							$video_url = $primary_video->get_url();
						?>
						<!-- 16:9 Player Viewport -->
						<div class="edu-video-player-frame position-relative" id="classroom-video-stage">
							<?php if ($provider === 'youtube'): ?>
								<video
									id="classroom-video-player"
									class="video-js vjs-edu-theme vjs-big-play-centered"
									playsinline
									data-provider="youtube"
									data-source="<?= html_escape($extract_youtube_id($video_url)) ?>"
								></video>
							<?php elseif ($provider === 'vimeo'): ?>
								<iframe
									id="classroom-vimeo-iframe"
									src="https://player.vimeo.com/video/<?= html_escape($extract_vimeo_id($video_url)) ?>"
									title="<?= html_escape($active_lesson->get_title()) ?>"
									allow="autoplay; fullscreen; picture-in-picture"
									allowfullscreen
								></iframe>
							<?php else: ?>
								<video
									id="classroom-video-player"
									class="video-js vjs-edu-theme vjs-big-play-centered"
									playsinline
									controls
									data-provider="<?= html_escape($provider) ?>"
									data-source="<?= html_escape($video_url) ?>"
								>
									<source src="<?= html_escape($video_url) ?>" type="video/mp4">
								</video>
							<?php endif; ?>
						</div>

						<?php if (count($video_blocks) > 1): ?>
							<div class="px-3 py-2 border-top border-edu bg-edu-subtle d-flex align-items-center gap-2 flex-wrap">
								<span class="fs-8 fw-semibold text-edu-muted">Vídeos desta aula:</span>
								<?php foreach ($video_blocks as $video_index => $video_block): ?>
									<?php
										$item_provider = strtolower($video_block->get_provider());
										$item_source = $item_provider === 'youtube'
											? $extract_youtube_id($video_block->get_url())
											: ($item_provider === 'vimeo' ? $extract_vimeo_id($video_block->get_url()) : $video_block->get_url());
									?>
									<button
										type="button"
										class="edu-btn <?= $video_index === 0 ? 'edu-btn-primary' : 'edu-btn-outline' ?> edu-btn-sm js-video-switcher"
										data-provider="<?= html_escape($item_provider) ?>"
										data-source="<?= html_escape($item_source) ?>"
										data-duration="<?= (int) $video_block->get_duration_in_seconds() ?>"
									>
										<i class="bi bi-play-circle" aria-hidden="true"></i>
										Vídeo <?= $video_index + 1 ?>
										<?php if ($video_block->get_duration_in_seconds() > 0): ?>
											<span class="opacity-75">(<?= $format_timecode($video_block->get_duration_in_seconds()) ?>)</span>
										<?php endif; ?>
									</button>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					<?php else: ?>
						<!-- Reading / Non-Video Lesson Stage -->
						<div class="edu-classroom-text-stage">
							<div class="d-flex align-items-center gap-2 mb-2">
								<span class="edu-badge edu-badge-primary">Aula <?= (int) $active_lesson_number ?></span>
								<?php if (!empty($text_blocks)): ?>
									<span class="edu-badge edu-badge-neutral">Leitura</span>
								<?php elseif (!empty($attachment_blocks)): ?>
									<span class="edu-badge edu-badge-neutral">Material de Apoio</span>
								<?php elseif (!empty($quiz_blocks)): ?>
									<span class="edu-badge edu-badge-neutral">Atividade</span>
								<?php endif; ?>
							</div>
							<h2 class="h4 fw-bold text-edu-heading mb-3"><?= html_escape($active_lesson->get_title()) ?></h2>
							<?php if (!empty($text_blocks)): ?>
								<div class="edu-classroom-prose">
									<?php foreach ($text_blocks as $text_block): ?>
										<div class="mb-3"><?= $text_block->get_content() ?></div>
									<?php endforeach; ?>
								</div>
							<?php elseif ($active_lesson->get_description() !== null): ?>
								<p class="text-edu-main fs-7 mb-0 leading-relaxed"><?= nl2br(html_escape($active_lesson->get_description())) ?></p>
							<?php else: ?>
								<p class="text-edu-muted fs-7 mb-0">Confira os materiais e recursos desta aula nas abas abaixo.</p>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<!-- Player Control Bar & Next Step -->
					<div class="edu-card-body p-3 bg-edu-subtle border-top border-edu d-flex align-items-center justify-content-between flex-wrap gap-2">
						<div class="d-flex align-items-center gap-2 flex-wrap">
							<?php if ($previous_lesson !== null): ?>
								<a
									href="<?= base_url('aluno/aula/' . (int) $course_id . '/' . (int) $previous_lesson->get_id()) ?>"
									class="edu-btn edu-btn-secondary edu-btn-sm"
									aria-label="Aula anterior: <?= html_escape($previous_lesson->get_title()) ?>"
									title="Aula anterior: <?= html_escape($previous_lesson->get_title()) ?>"
								>
									<i class="bi bi-skip-backward-fill" aria-hidden="true"></i>
								</a>
							<?php else: ?>
								<button type="button" class="edu-btn edu-btn-secondary edu-btn-sm" disabled aria-label="Sem aula anterior" title="Primeira aula">
									<i class="bi bi-skip-backward-fill" aria-hidden="true"></i>
								</button>
							<?php endif; ?>

							<?php if ($primary_video !== null): ?>
								<button type="button" class="edu-btn edu-btn-primary edu-btn-sm" id="btn-play-trigger">
									<i class="bi bi-play-fill" aria-hidden="true"></i> Reproduzir
								</button>
							<?php endif; ?>

							<?php if ($next_lesson !== null): ?>
								<a
									href="<?= base_url('aluno/aula/' . (int) $course_id . '/' . (int) $next_lesson->get_id()) ?>"
									class="edu-btn edu-btn-secondary edu-btn-sm"
									aria-label="Próxima aula: <?= html_escape($next_lesson->get_title()) ?>"
									title="Próxima aula: <?= html_escape($next_lesson->get_title()) ?>"
								>
									<i class="bi bi-skip-forward-fill" aria-hidden="true"></i>
								</a>
							<?php else: ?>
								<button type="button" class="edu-btn edu-btn-secondary edu-btn-sm" disabled aria-label="Sem próxima aula" title="Última aula">
									<i class="bi bi-skip-forward-fill" aria-hidden="true"></i>
								</button>
							<?php endif; ?>

							<?php if ($primary_video !== null): ?>
								<span class="fs-7 text-edu-muted ms-2 tabular-nums" id="classroom-timecode">
									<?= $format_timecode($watched_seconds) ?> / <?= $primary_video_duration > 0 ? $format_timecode($primary_video_duration) : '--:--' ?>
								</span>
							<?php elseif ($active_lesson_duration > 0): ?>
								<span class="fs-7 text-edu-muted ms-2 tabular-nums">
									<i class="bi bi-clock me-1" aria-hidden="true"></i><?= $format_duration_label($active_lesson_duration) ?>
								</span>
							<?php endif; ?>
						</div>
						<div class="d-flex align-items-center gap-2">
							<button
								type="button"
								class="edu-btn <?= $is_active_lesson_completed ? 'edu-btn-outline' : 'edu-btn-success' ?> edu-btn-sm"
								id="btn-mark-completed"
								aria-pressed="<?= $is_active_lesson_completed ? 'true' : 'false' ?>"
							>
								<i class="bi <?= $is_active_lesson_completed ? 'bi-check-circle-fill text-success' : 'bi-check2-circle' ?>" aria-hidden="true"></i>
								<span id="btn-mark-completed-label"><?= $is_active_lesson_completed ? 'Aula Concluída' : 'Marcar como Concluída' ?></span>
							</button>
						</div>
					</div>
				</div>

				<!-- Lesson Resource Tabs -->
				<div class="edu-card">
					<div class="edu-card-header p-0">
						<ul class="nav nav-tabs border-0 px-3 pt-2" id="lessonTabs" role="tablist">
							<li class="nav-item" role="presentation">
								<button class="nav-link active fw-semibold fs-7 py-2" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab" aria-controls="overview" aria-selected="true">
									<i class="bi bi-info-circle me-1" aria-hidden="true"></i> Visão Geral
								</button>
							</li>
							<li class="nav-item" role="presentation">
								<button class="nav-link fw-semibold fs-7 py-2" id="materials-tab" data-bs-toggle="tab" data-bs-target="#materials" type="button" role="tab" aria-controls="materials" aria-selected="false">
									<i class="bi bi-paperclip me-1" aria-hidden="true"></i> Materiais de Apoio
									<?php if (!empty($attachment_blocks)): ?>
										<span class="edu-badge edu-badge-neutral fs-8 ms-1"><?= count($attachment_blocks) ?></span>
									<?php endif; ?>
								</button>
							</li>
							<li class="nav-item" role="presentation">
								<button class="nav-link fw-semibold fs-7 py-2" id="notes-tab" data-bs-toggle="tab" data-bs-target="#notes" type="button" role="tab" aria-controls="notes" aria-selected="false">
									<i class="bi bi-journal-text me-1" aria-hidden="true"></i> Minhas Anotações
								</button>
							</li>
						</ul>
					</div>
					<div class="edu-card-body">
						<div class="tab-content" id="lessonTabsContent">
							<!-- Overview -->
							<div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">
								<h2 class="h6 fw-bold text-edu-heading mb-2">
									Aula <?= (int) $active_lesson_number ?>: <?= html_escape($active_lesson->get_title()) ?>
								</h2>

								<?php if ($active_lesson->get_description() !== null): ?>
									<p class="text-edu-main fs-7 mb-3 leading-relaxed">
										<?= nl2br(html_escape($active_lesson->get_description())) ?>
									</p>
								<?php elseif ($course->get_short_description() !== null): ?>
									<p class="text-edu-main fs-7 mb-3 leading-relaxed">
										<?= nl2br(html_escape($course->get_short_description())) ?>
									</p>
								<?php endif; ?>

								<?php if ($primary_video !== null && !empty($text_blocks)): ?>
									<hr class="border-edu my-3">
									<div class="edu-classroom-prose mb-3">
										<?php foreach ($text_blocks as $text_block): ?>
											<div class="mb-3"><?= $text_block->get_content() ?></div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>

								<?php if (!empty($quiz_blocks)): ?>
									<hr class="border-edu my-3">
									<h3 class="h6 fw-bold text-edu-heading mb-3">
										<i class="bi bi-patch-question me-1 text-edu-primary" aria-hidden="true"></i> Verificação de Aprendizado
									</h3>
									<div class="d-flex flex-column gap-3">
										<?php foreach ($quiz_blocks as $quiz_index => $quiz_block): ?>
											<?php $quiz_questions = $quiz_block->get_questions(); ?>
											<div class="edu-card p-3 bg-edu-subtle js-quiz-card" data-quiz-index="<?= $quiz_index ?>">
												<p class="fw-semibold text-edu-heading fs-7 mb-2">
													<?= html_escape($quiz_block->get_question()) ?>
												</p>
												<?php if (!empty($quiz_questions)): ?>
													<?php foreach ($quiz_questions as $question_index => $question_item): ?>
														<?php
															$options = is_array($question_item['options'] ?? null) ? $question_item['options'] : [];
															$question_text = (string) ($question_item['text'] ?? '');
														?>
														<div class="mb-3 js-quiz-question">
															<?php if ($question_text !== '' && $question_text !== $quiz_block->get_question()): ?>
																<p class="fs-7 fw-medium text-edu-heading mb-2"><?= html_escape($question_text) ?></p>
															<?php endif; ?>
															<div class="d-flex flex-column gap-2">
																<?php foreach ($options as $option_index => $option_item): ?>
																	<?php
																		$option_label = is_array($option_item) ? (string) ($option_item['text'] ?? '') : (string) $option_item;
																		$is_correct = is_array($option_item) ? !empty($option_item['is_correct']) : false;
																		$input_id = 'quiz-' . $quiz_index . '-q-' . $question_index . '-opt-' . $option_index;
																	?>
																	<label class="d-flex align-items-center gap-2 fs-7 text-edu-main p-2 rounded border border-edu bg-edu-surface cursor-pointer" for="<?= $input_id ?>">
																		<input
																			class="form-check-input m-0 js-quiz-option"
																			type="radio"
																			name="quiz_<?= $quiz_index ?>_q_<?= $question_index ?>"
																			id="<?= $input_id ?>"
																			value="<?= $option_index ?>"
																			data-correct="<?= $is_correct ? '1' : '0' ?>"
																		>
																		<span><?= html_escape($option_label) ?></span>
																	</label>
																<?php endforeach; ?>
															</div>
														</div>
													<?php endforeach; ?>
													<div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
														<button type="button" class="edu-btn edu-btn-primary edu-btn-sm js-quiz-check-btn">
															<i class="bi bi-check2-all" aria-hidden="true"></i> Conferir Resposta
														</button>
														<span class="fs-7 fw-semibold js-quiz-feedback" aria-live="polite"></span>
													</div>
												<?php endif; ?>
												<?php if ($quiz_block->get_explanation() !== ''): ?>
													<div class="mt-2 pt-2 border-top border-edu fs-8 text-edu-muted d-none js-quiz-explanation">
														<strong>Explicação:</strong> <?= nl2br(html_escape($quiz_block->get_explanation())) ?>
													</div>
												<?php endif; ?>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>

								<div class="d-flex align-items-center gap-3 fs-7 text-edu-muted flex-wrap mt-3 pt-2 border-top border-edu">
									<?php if ($active_module !== null): ?>
										<span><i class="bi bi-folder2-open me-1" aria-hidden="true"></i> Módulo: <strong><?= html_escape($active_module->get_title()) ?></strong></span>
									<?php endif; ?>
									<?php if ($active_lesson_duration > 0): ?>
										<span>·</span>
										<span><i class="bi bi-clock me-1" aria-hidden="true"></i> Duração estimada: <?= $format_duration_label($active_lesson_duration) ?></span>
									<?php endif; ?>
									<?php if ($course->get_workload() !== null): ?>
										<span>·</span>
										<span><i class="bi bi-award me-1" aria-hidden="true"></i> Carga horária do curso: <?= (int) $course->get_workload()->get_hours() ?>h</span>
									<?php endif; ?>
								</div>
							</div>

							<!-- Materials -->
							<div class="tab-pane fade" id="materials" role="tabpanel" aria-labelledby="materials-tab">
								<h3 class="h6 fw-bold text-edu-heading mb-3">Arquivos e Leituras Complementares</h3>
								<?php if (empty($attachment_blocks)): ?>
									<div class="text-center py-4">
										<i class="bi bi-folder2 fs-2 text-edu-muted d-block mb-2" aria-hidden="true"></i>
										<p class="text-edu-muted fs-7 mb-0">Nenhum material complementar cadastrado para esta aula.</p>
									</div>
								<?php else: ?>
									<div class="d-flex flex-column gap-2">
										<?php foreach ($attachment_blocks as $attachment): ?>
											<?php
												[$icon_class, $icon_color] = $resolve_attachment_icon(
													$attachment->get_filename(),
													$attachment->get_file_type()
												);
												$raw_path = $attachment->get_filepath();
												$download_url = preg_match('/^https?:\/\//i', $raw_path) ? $raw_path : base_url($raw_path);
											?>
											<a
												href="<?= html_escape($download_url) ?>"
												target="_blank"
												rel="noopener noreferrer"
												class="edu-card p-3 d-flex align-items-center justify-content-between text-decoration-none edu-card-interactive"
											>
												<div class="d-flex align-items-center gap-3">
													<i class="bi <?= $icon_class ?> <?= $icon_color ?> fs-3" aria-hidden="true"></i>
													<div>
														<h4 class="fs-7 fw-bold text-edu-heading mb-0"><?= html_escape($attachment->get_filename()) ?></h4>
														<span class="fs-8 text-edu-muted">
															<?= html_escape($format_file_size($attachment->get_file_size())) ?>
															<?php if ($attachment->get_min_reading_time_in_minutes() > 0): ?>
																· Leitura estimada: <?= (int) $attachment->get_min_reading_time_in_minutes() ?> min
															<?php endif; ?>
														</span>
													</div>
												</div>
												<i class="bi bi-download text-edu-primary" aria-hidden="true"></i>
											</a>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>

							<!-- Notes -->
							<div class="tab-pane fade" id="notes" role="tabpanel" aria-labelledby="notes-tab">
								<h3 class="h6 fw-bold text-edu-heading mb-2">Caderno Digital do Aluno</h3>
								<p class="text-edu-muted fs-7 mb-3">Suas anotações ficam salvas na sua conta e vinculadas a esta aula.</p>
								<div class="edu-form-group mb-3">
									<label for="classroom-notes-textarea" class="visually-hidden">Anotações da aula</label>
									<textarea
										id="classroom-notes-textarea"
										class="edu-form-control"
										rows="5"
										placeholder="Escreva seus apontamentos sobre esta aula aqui..."
									><?= html_escape($active_lesson_note ? $active_lesson_note->get_content() : '') ?></textarea>
								</div>
								<div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
									<button type="button" class="edu-btn edu-btn-secondary edu-btn-sm" id="btn-save-notes">
										<i class="bi bi-save" aria-hidden="true"></i> Salvar Anotações
									</button>
									<span class="fs-8 text-edu-muted" id="classroom-notes-status" aria-live="polite">
										<?php if ($active_lesson_note !== null && $active_lesson_note->get_updated_at() !== null): ?>
											Última atualização em <?= html_escape($active_lesson_note->get_updated_at()->format('d/m/Y H:i')) ?>
										<?php endif; ?>
									</span>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Right Playlist Column -->
			<div class="col-lg-4" id="classroom-playlist-col">
				<div class="edu-card h-100">
					<div class="edu-card-header">
						<h2 class="h6 fw-bold text-edu-heading mb-0">Grade de Conteúdo</h2>
						<span class="fs-8 text-edu-muted" id="classroom-progress-count">
							<?= $completed_lessons_count ?> de <?= $total_lessons_count ?> concluídas
						</span>
					</div>
					<div class="edu-card-body p-0">
						<?php $lesson_counter = 0; ?>
						<?php foreach ($modules as $module_index => $module): ?>
							<?php
								$module_id = (int) $module->get_id();
								$stats = $module_stats[$module_id] ?? [
									'total_lessons' => 0,
									'completed_lessons' => 0,
									'percentage' => 0,
									'is_active_module' => false,
								];
								$module_lessons = $module->get_lessons();
								if (empty($module_lessons)) {
									continue;
								}
								$is_module_complete = $stats['total_lessons'] > 0 && $stats['completed_lessons'] === $stats['total_lessons'];
								$badge_class = $is_module_complete
									? 'edu-badge-success'
									: ($stats['is_active_module'] ? 'edu-badge-primary' : 'edu-badge-neutral');
								$badge_label = $is_module_complete
									? '100%'
									: ($stats['is_active_module'] ? 'Em Curso' : $stats['completed_lessons'] . '/' . $stats['total_lessons']);
							?>
							<div class="p-3 border-bottom <?= $module_index > 0 ? 'border-top' : '' ?> border-edu bg-edu-subtle">
								<div class="d-flex align-items-center justify-content-between gap-2">
									<span class="fw-bold fs-7 text-edu-heading">
										Módulo <?= $module_index + 1 ?>: <?= html_escape($module->get_title()) ?>
									</span>
									<span
										class="edu-badge <?= $badge_class ?> fs-8 flex-shrink-0 js-module-badge"
										data-module-id="<?= $module_id ?>"
										data-is-active-module="<?= $stats['is_active_module'] ? '1' : '0' ?>"
									>
										<?= html_escape($badge_label) ?>
									</span>
								</div>
							</div>
							<ul class="edu-curriculum-list mb-0">
								<?php foreach ($module_lessons as $lesson): ?>
									<?php
										$lesson_counter++;
										$lesson_id = (int) $lesson->get_id();
										$is_current = $lesson_id === $active_lesson_id;
										$is_done = isset($completed_lesson_ids[$lesson_id]);
										$lesson_duration = $lesson->get_total_duration_in_seconds();
									?>
									<li>
										<a
											href="<?= base_url('aluno/aula/' . (int) $course_id . '/' . $lesson_id) ?>"
											class="edu-curriculum-item <?= $is_current ? 'active' : '' ?>"
											data-lesson-item-id="<?= $lesson_id ?>"
											<?= $is_current ? 'aria-current="page"' : '' ?>
										>
											<div class="edu-lesson-info">
												<?php if ($is_done): ?>
													<i class="bi bi-check-circle-fill edu-lesson-status-completed js-lesson-status-icon" aria-hidden="true"></i>
												<?php elseif ($is_current): ?>
													<i class="bi bi-play-circle-fill edu-lesson-status-active js-lesson-status-icon" aria-hidden="true"></i>
												<?php else: ?>
													<i class="bi bi-circle text-edu-muted js-lesson-status-icon" aria-hidden="true"></i>
												<?php endif; ?>
												<span><?= $lesson_counter ?>. <?= html_escape($lesson->get_title()) ?></span>
											</div>
											<span class="edu-lesson-duration"><?= html_escape($format_duration_label($lesson_duration)) ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>
</div>
