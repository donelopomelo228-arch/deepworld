<footer class="site-footer">
    <div class="container">
        <div class="footer-top">
            <div class="footer-brand">
                <a href="/index.php" class="logo dw-logo">
                    <span class="logo-icon"><img src="/assets/logo-clean.png?v=1" alt="" width="48" height="48"></span>
                    <span class="logo-text"><strong>DeepWorld</strong><small>Модовые миры Minecraft</small></span>
                </a>
                <p class="footer-description">Единая платформа для сайта, лаунчера, модовых серверов и сообщества.</p>
                <div class="social-links">
                    <a href="https://vk.com/deepworldsite" target="_blank" rel="noopener" aria-label="ВКонтакте"><i class="fab fa-vk"></i></a>
                    <a href="https://t.me/deepworldsite" target="_blank" rel="noopener" aria-label="Telegram"><i class="fab fa-telegram"></i></a>
                    <a href="https://discord.gg/vY74HJS2Sw" target="_blank" rel="noopener" aria-label="Discord"><i class="fab fa-discord"></i></a>
                </div>
            </div>

            <div class="footer-links">
                <div class="links-column">
                    <h4>Проект</h4>
                    <ul>
                        <li><a href="/pages/about.php">О проекте</a></li>
                        <li><a href="/pages/team.php">Команда</a></li>
                        <li><a href="/pages/news.php">Новости</a></li>
                        <li><a href="/pages/forum.php">Форум</a></li>
                        <li><a href="/pages/servers.php">Серверы</a></li>
                        <li><a href="/pages/monitoring.php">Мониторинг</a></li>
                        <li><a href="/pages/donate.php">Магазин</a></li>
                    </ul>
                </div>
                <div class="links-column">
                    <h4>Сервисы</h4>
                    <ul>
                        <li><a href="/pages/launcher.php">Лаунчер</a></li>
                        <li><a href="/pages/leaderboard.php">Топы игроков</a></li>
                        <li><a href="/pages/punishments.php">Проверка наказаний</a></li>
                        <li><a href="/pages/faq.php">Частые вопросы</a></li>
                        <li><a href="/pages/guides.php">Гайды</a></li>
                    </ul>
                </div>
                <div class="links-column">
                    <h4>Помощь</h4>
                    <ul>
                        <li><a href="/pages/support.php">Поддержка</a></li>
                        <li><a href="/pages/rules.php">Правила</a></li>
                        <li><a href="/pages/terms.php">Условия</a></li>
                        <li><a href="/pages/offer.php">Оферта</a></li>
                        <li><a href="/pages/privacy.php">Конфиденциальность</a></li>
                        <?php if (is_authenticated()): ?><li><a href="/pages/account_settings.php">Настройки аккаунта</a></li><?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>© <?= date('Y') ?> DeepWorld. Все права защищены.</p>
            <p class="disclaimer">DeepWorld — неофициальный Minecraft-проект и не связан с Mojang Studios или Microsoft.</p>
        </div>
    </div>
</footer>

<?php if (($uri ?? '') !== '/pages/admin_support.php'): ?>
<div class="dw-support-widget" data-support-widget data-authenticated="<?= is_authenticated() ? '1' : '0' ?>">
    <button class="dw-support-launcher" type="button" aria-label="Открыть техническую поддержку" aria-expanded="false" data-support-toggle>
        <span class="dw-support-launcher-icon"><i class="fas fa-headset"></i></span>
        <span class="dw-support-launcher-text"><strong>Поддержка</strong><small>Ответим в течение дня</small></span>
        <span class="dw-support-unread" data-support-unread hidden>0</span>
    </button>
    <section class="dw-support-widget-panel is-start" aria-label="Чат технической поддержки" aria-hidden="true" data-support-panel>
        <header class="dw-support-widget-header" data-support-brand-header>
            <div class="dw-support-agent-avatar" aria-hidden="true"><i class="fas fa-headset"></i></div>
            <div class="dw-support-widget-heading">
                <strong>Поддержка DeepWorld</strong>
                <span>Обычно отвечаем в течение дня</span>
            </div>
            <button type="button" class="dw-support-icon-btn" aria-label="Закрыть чат" data-support-close><i class="fas fa-xmark"></i></button>
        </header>
        <div class="dw-support-widget-body">
            <div class="dw-support-widget-start" data-support-start>
                <form data-support-create-form>
                    <?php if (!is_authenticated()): ?>
                    <div class="dw-support-widget-fields">
                        <label class="dw-support-field">
                            <span>Имя</span>
                            <input name="name" maxlength="80" placeholder="Как к вам обращаться" autocomplete="name" required>
                        </label>
                        <label class="dw-support-field">
                            <span>Email</span>
                            <input type="email" name="email" maxlength="190" placeholder="для ответа" autocomplete="email" required>
                        </label>
                    </div>
                    <?php endif; ?>
                    <label class="dw-support-field">
                        <span>Категория</span>
                        <select name="category" aria-label="Категория обращения">
                            <option value="launcher">Лаунчер и установка</option>
                            <option value="server">Игровой сервер</option>
                            <option value="account">Аккаунт и авторизация</option>
                            <option value="payment">Платежи и покупки</option>
                            <option value="bug">Ошибка сайта или лаунчера</option>
                            <option value="other">Другое</option>
                        </select>
                    </label>
                    <label class="dw-support-field">
                        <span>Тема</span>
                        <input name="subject" maxlength="150" placeholder="Кратко, о чём вопрос" required>
                    </label>
                    <label class="dw-support-field dw-support-field-message">
                        <span>Сообщение</span>
                        <textarea name="message" rows="4" maxlength="5000" placeholder="Что произошло и что уже пробовали…" required></textarea>
                    </label>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i> Отправить</button>
                </form>
                <div class="dw-support-quick-help">
                    <a href="/pages/faq.php">FAQ</a>
                    <a href="/pages/guides.php">Гайды</a>
                </div>
            </div>
            <div class="dw-support-widget-chat" data-support-chat hidden>
                <div class="dw-support-chat-ticket">
                    <button type="button" class="dw-support-icon-btn" aria-label="Новое обращение" data-support-new-chat><i class="fas fa-arrow-left"></i></button>
                    <div class="dw-support-chat-meta">
                        <div class="dw-support-chat-meta-top">
                            <strong data-support-chat-number></strong>
                            <span class="dw-status-badge" data-support-chat-status></span>
                        </div>
                        <span data-support-chat-subject></span>
                    </div>
                    <button type="button" class="dw-support-icon-btn" aria-label="Закрыть чат" data-support-close><i class="fas fa-xmark"></i></button>
                </div>
                <div class="dw-support-chat-messages" data-support-messages aria-live="polite"></div>
                <div class="dw-support-composer" data-support-composer>
                    <form class="dw-support-chat-form" data-support-reply-form>
                        <textarea name="message" rows="2" maxlength="5000" placeholder="Напишите сообщение…" required></textarea>
                        <button type="submit" aria-label="Отправить"><i class="fas fa-paper-plane"></i></button>
                    </form>
                    <button class="dw-support-close-ticket" type="button" data-support-close-ticket>
                        <i class="fas fa-check-circle"></i> Вопрос решён — закрыть
                    </button>
                </div>
                <div class="dw-support-closed-note" data-support-closed-note hidden>
                    <div>
                        <strong>Обращение закрыто</strong>
                        <span>Создайте новое через стрелку назад</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<?php endif; ?>

<div id="notificationContainer" class="notification-container" aria-live="polite" aria-atomic="true"></div>
<script>window.DeepWorld = Object.assign(window.DeepWorld || {}, {csrfToken: <?= json_encode(function_exists('csrf_token') ? csrf_token() : '', JSON_UNESCAPED_UNICODE) ?>});</script>
<script src="/script.js?v=34" defer></script>
<?php if (defined('DEEPWORLD_LAYOUT_STARTED')): ?>
</body>
</html>
<?php endif; ?>
