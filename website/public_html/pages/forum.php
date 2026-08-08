<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';
require_once app_path('includes/forum.php');

$pageTitle = 'Форум сообщества — DeepWorld';
$pageDescription = 'Обсуждения, помощь, гайды и новости сообщества DeepWorld.';
$link = is_authenticated() ? forum_account_link((int) current_user_id()) : null;
$topics = forum_api_configured() ? forum_recent_topics(6) : [];
$status = (string) ($_GET['status'] ?? '');

require_once app_path('includes/header.php');
?>
<main class="dw-public-page dw-forum-page">
    <section class="dw-public-hero">
        <div class="container dw-public-hero-inner">
            <span class="dw-eyebrow"><i class="fas fa-comments"></i> Сообщество DeepWorld</span>
            <h1>Форум игроков</h1>
            <p>Гайды, вопросы по модпакам, предложения, отчёты об ошибках и общение с командой проекта.</p>
            <div class="dw-public-actions">
                <?php if (forum_is_configured()): ?>
                    <a class="btn btn-primary" href="<?= e(FORUM_URL) ?>"><i class="fas fa-comments"></i> Открыть форум</a>
                    <?php if (is_authenticated() && !$link && forum_oauth_configured()): ?>
                        <a class="btn btn-outline" href="/api/forum_oauth.php?action=start"><i class="fas fa-link"></i> Связать аккаунты</a>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="btn btn-outline is-disabled"><i class="fas fa-hourglass-half"></i> Форум готовится к запуску</span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="container dw-public-content">
        <?php if ($status === 'linked'): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div>Аккаунт форума успешно связан с DeepWorld ID.</div></div><?php endif; ?>
        <?php if ($status === 'unlinked'): ?><div class="dw-alert dw-alert-success"><i class="fas fa-circle-check"></i><div>Аккаунт форума отвязан.</div></div><?php endif; ?>
        <?php if ($status === 'not_configured'): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div>Интеграция форума ещё не настроена администратором.</div></div><?php endif; ?>
        <?php if (in_array($status, ['token_error','profile_error','store_error','invalid_state','cancelled','no_code'], true)): ?><div class="dw-alert dw-alert-error"><i class="fas fa-circle-exclamation"></i><div>Не удалось связать аккаунт форума. Проверьте настройки интеграции или повторите позже.</div></div><?php endif; ?>

        <section class="dw-public-section">
            <div class="dw-section-heading"><div><span class="dw-section-kicker">Структура</span><h2><?= forum_is_configured() ? 'Разделы сообщества' : 'Что появится на форуме' ?></h2></div></div>
            <div class="dw-public-grid dw-public-grid-3">
                <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-cubes"></i></span><h3>Разделы модпаков</h3><p>Отдельные обсуждения, FAQ, сборки и технические вопросы каждого сервера.</p></article>
                <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-lightbulb"></i></span><h3>Идеи и голосования</h3><p>Предложения игроков, публичный статус рассмотрения и голосование сообщества.</p></article>
                <article class="dw-content-card"><span class="dw-card-icon"><i class="fas fa-shield-halved"></i></span><h3>Апелляции и поддержка</h3><p>Прозрачные правила, обращения к администрации и история решений.</p></article>
            </div>
        </section>

        <?php if ($link): ?>
            <section class="dw-content-card dw-forum-link-card">
                <div><span class="dw-section-kicker">Связанный аккаунт</span><h2><?= e((string) ($link['forum_name'] ?: 'Участник форума')) ?></h2><p><?= e((string) ($link['forum_email'] ?? '')) ?></p></div>
                <form method="post" action="/api/forum_oauth.php?action=unlink" onsubmit="return confirm('Отвязать аккаунт форума?')"><?= csrf_field() ?><button class="btn btn-outline" type="submit"><i class="fas fa-link-slash"></i> Отвязать</button></form>
            </section>
        <?php endif; ?>

        <?php if ($topics): ?>
            <section class="dw-public-section">
                <div class="dw-section-heading"><div><span class="dw-section-kicker">Последние обсуждения</span><h2>Сейчас на форуме</h2></div><a href="<?= e(FORUM_URL) ?>">Все темы <i class="fas fa-arrow-right"></i></a></div>
                <div class="dw-forum-topic-list">
                    <?php foreach ($topics as $topic): ?>
                        <a class="dw-forum-topic" href="<?= e((string) ($topic['url'] ?? FORUM_URL)) ?>">
                            <div><strong><?= e((string) ($topic['title'] ?? 'Обсуждение')) ?></strong><span><?= e((string) ($topic['forum']['name'] ?? $topic['forumName'] ?? 'Форум')) ?></span></div>
                            <span><i class="fas fa-message"></i> <?= (int) ($topic['posts'] ?? $topic['replies'] ?? 0) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php require_once app_path('includes/footer.php'); ?>
