<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/support.php');
require_support_agent();

$pageTitle = 'Консоль поддержки — DeepWorld';
$pageDescription = 'Очередь обращений и чат сотрудников поддержки DeepWorld.';
$pageRobots = 'noindex,nofollow';

$agents = [];
try {
    $stmt = db()->query("SELECT id,username,role FROM users WHERE role IN ('support','moderator','admin') AND is_active=1 ORDER BY FIELD(role,'admin','support','moderator'),username");
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Support agents: ' . $e->getMessage());
}

require_once app_path('includes/header.php');
?>
<main class="dw-support-console-page" data-support-console>
    <div class="container">
        <section class="dw-account-hero dw-support-hero">
            <div>
                <span class="dw-eyebrow"><i class="fas fa-headset"></i> Рабочее место агента</span>
                <h1 class="dw-account-title">Техническая поддержка</h1>
                <p class="dw-account-email">Очередь обращений, переписка с игроками и управление статусами.</p>
            </div>
            <div class="dw-public-actions">
                <?php if (is_admin()): ?><a class="btn btn-outline" href="/pages/admin.php"><i class="fas fa-arrow-left"></i> К панели</a><?php endif; ?>
            </div>
        </section>

        <section class="dw-support-console" aria-label="Консоль технической поддержки">
            <aside class="dw-support-inbox">
                <header class="dw-support-inbox-head">
                    <div>
                        <span>Входящие</span>
                        <strong>Обращения игроков</strong>
                    </div>
                    <button class="dw-icon-button" type="button" data-support-refresh aria-label="Обновить очередь" title="Обновить очередь">
                        <i class="fas fa-rotate"></i>
                    </button>
                </header>

                <div class="dw-support-inbox-toolbar">
                    <label class="dw-support-search" for="supportConsoleSearch">
                        <i class="fas fa-search"></i>
                        <input id="supportConsoleSearch" type="search" placeholder="Номер, игрок или тема" data-support-search autocomplete="off">
                    </label>
                    <label class="dw-support-filter" for="supportConsoleStatus">
                        <span class="sr-only">Статус</span>
                        <select id="supportConsoleStatus" data-support-status-filter>
                            <option value="">Все статусы</option>
                            <?php foreach (support_status_labels() as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <div class="dw-support-inbox-summary" data-support-inbox-summary>Загрузка очереди…</div>
                <div class="dw-support-inbox-list" data-support-inbox-list></div>
            </aside>

            <section class="dw-support-workspace">
                <div class="dw-support-empty" data-support-empty>
                    <span class="dw-support-empty-icon"><i class="fas fa-message"></i></span>
                    <h2>Выберите обращение</h2>
                    <p>Откройте заявку слева, чтобы увидеть диалог и ответить игроку.</p>
                </div>

                <div class="dw-support-ticket-view" data-support-ticket-view hidden>
                    <header class="dw-support-ticket-header">
                        <div class="dw-support-requester">
                            <span class="dw-support-requester-avatar" data-support-requester-avatar>DW</span>
                            <div class="dw-support-requester-copy">
                                <div class="dw-support-requester-line">
                                    <strong data-support-requester-name>Игрок</strong>
                                    <span class="dw-section-kicker" data-support-ticket-number></span>
                                </div>
                                <h2 data-support-ticket-subject></h2>
                                <p><span data-support-ticket-meta></span><span class="dw-support-meta-separator">•</span><span data-support-requester-email></span></p>
                            </div>
                        </div>
                        <span class="dw-status-badge" data-support-ticket-status></span>
                    </header>

                    <div class="dw-support-agent-controls">
                        <label class="dw-support-control">
                            <span>Статус</span>
                            <select data-support-agent-status><?php foreach (support_status_labels() as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
                        </label>
                        <label class="dw-support-control">
                            <span>Приоритет</span>
                            <select data-support-agent-priority><?php foreach (support_priority_labels() as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
                        </label>
                        <label class="dw-support-control dw-support-control-assignee">
                            <span>Ответственный</span>
                            <select data-support-agent-assignee>
                                <option value="0">Не назначен</option>
                                <?php foreach ($agents as $agent): ?><option value="<?= (int)$agent['id'] ?>"><?= e($agent['username']) ?> · <?= e($agent['role']) ?></option><?php endforeach; ?>
                            </select>
                        </label>
                        <button class="btn btn-outline dw-support-save" type="button" data-support-save-ticket><i class="fas fa-floppy-disk"></i> Сохранить</button>
                    </div>

                    <section class="dw-support-conversation" aria-label="Диалог с игроком">
                        <div class="dw-support-conversation-head">
                            <span><i class="fas fa-comments"></i> Диалог</span>
                            <span data-support-message-count>0 сообщений</span>
                        </div>
                        <div class="dw-support-messages" data-support-agent-messages aria-live="polite"></div>
                    </section>

                    <form class="dw-support-agent-reply" data-support-agent-reply autocomplete="off">
                        <div class="dw-support-reply-head">
                            <div>
                                <strong><i class="fas fa-reply"></i> Ответ игроку</strong>
                                <span>Сообщение появится в чате пользователя сразу после отправки.</span>
                            </div>
                            <span class="dw-support-reply-counter" data-support-reply-counter>0 / 5000</span>
                        </div>

                        <div class="dw-support-quick-replies" aria-label="Быстрые ответы">
                            <button type="button" data-support-quick-reply="Здравствуйте! Уточните, пожалуйста, версию лаунчера и приложите текст ошибки.">Нужны детали</button>
                            <button type="button" data-support-quick-reply="Здравствуйте! Мы приняли обращение в работу. Сообщим результат в этом чате.">Принято в работу</button>
                            <button type="button" data-support-quick-reply="Проблема устранена. Проверьте, пожалуйста, ещё раз и сообщите, если ошибка повторится.">Проблема решена</button>
                        </div>

                        <div class="dw-support-reply-editor">
                            <textarea id="supportAgentReply" rows="3" maxlength="5000" placeholder="Напишите понятный и конкретный ответ…" required data-support-agent-message></textarea>
                            <button class="dw-support-send-button" type="submit" data-support-agent-send disabled>
                                <i class="fas fa-paper-plane"></i>
                                <span>Отправить</span>
                            </button>
                        </div>

                        <div class="dw-support-reply-actions">
                            <span data-support-reply-hint><i class="fas fa-keyboard"></i> Ctrl + Enter — отправить</span>
                            <span class="dw-support-reply-state" data-support-reply-state aria-live="polite"></span>
                        </div>
                    </form>
                </div>
            </section>
        </section>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
