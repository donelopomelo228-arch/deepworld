<footer class="site-footer">
    <div class="container">
        <div class="footer-top">
            <div class="footer-brand">
                <a href="/index.php" class="logo dw-logo">
                    <span class="logo-icon">⚔️</span>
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
                        <li><a href="/pages/donate.php">Поддержать</a></li>
                    </ul>
                </div>
                <div class="links-column">
                    <h4>Игрокам</h4>
                    <ul>
                        <li><a href="/pages/launcher.php">Лаунчер</a></li>
                        <li><a href="/pages/mods.php">Список модов</a></li>
                        <li><a href="/pages/map.php">Карта мира</a></li>
                        <li><a href="/pages/guides.php">Гайды</a></li>
                        <li><a href="/pages/faq.php">Частые вопросы</a></li>
                    </ul>
                </div>
                <div class="links-column">
                    <h4>Помощь</h4>
                    <ul>
                        <li><a href="/pages/support.php">Поддержка</a></li>
                        <li><a href="/pages/rules.php">Правила</a></li>
                        <li><a href="/pages/terms.php">Условия</a></li>
                        <li><a href="/pages/privacy.php">Конфиденциальность</a></li>
                        <?php if (is_authenticated()): ?><li><a href="/pages/account_settings.php">Настройки аккаунта</a></li><?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
        <section class="dw-footer-monitoring" data-mini-monitor aria-label="Мониторинг модовых серверов">
            <span class="dw-footer-monitoring-glow" aria-hidden="true"></span>
            <div class="dw-footer-monitoring-head">
                <div class="dw-footer-monitoring-title">
                    <span class="dw-footer-monitoring-icon"><i class="fas fa-server"></i></span>
                    <div>
                        <span class="dw-section-kicker"><i></i> Мониторинг в реальном времени</span>
                        <h3>Модовые серверы DeepWorld</h3>
                        <p>Статус, текущий онлайн и готовность каждой сборки.</p>
                    </div>
                </div>
                <div class="dw-footer-monitoring-total" data-mini-monitor-ring>
                    <span class="dw-footer-monitor-ring"><strong data-mini-monitor-total>0</strong></span>
                    <div><b>игроков сейчас</b><small data-mini-monitor-capacity>из 0 доступных мест</small></div>
                </div>
            </div>
            <div class="dw-footer-monitoring-list" data-mini-monitor-list>
                <span class="dw-monitor-skeleton"></span><span class="dw-monitor-skeleton"></span><span class="dw-monitor-skeleton"></span>
            </div>
            <div class="dw-footer-monitoring-bottom">
                <span><i class="fas fa-arrows-rotate"></i> Обновлено <time data-mini-monitor-updated>только что</time></span>
                <a class="dw-footer-monitoring-link" href="/pages/monitoring.php">Открыть полный мониторинг <i class="fas fa-arrow-right"></i></a>
            </div>
        </section>

        <div class="footer-bottom">
            <p>© <?= date('Y') ?> DeepWorld. Все права защищены.</p>
            <p class="disclaimer">DeepWorld — неофициальный Minecraft-проект и не связан с Mojang Studios или Microsoft.</p>
        </div>
    </div>
</footer>

<?php if (($uri ?? '') !== '/pages/admin_support.php'): ?>
<div class="dw-support-widget" data-support-widget data-authenticated="<?= is_authenticated() ? '1' : '0' ?>">
    <button class="dw-support-launcher" type="button" aria-label="Открыть техническую поддержку" aria-expanded="false" data-support-toggle>
        <span class="dw-support-launcher-icon"><i class="fas fa-message"></i></span>
        <span class="dw-support-launcher-text"><strong>Нужна помощь?</strong><small>Напишите нам</small></span>
        <span class="dw-support-unread" data-support-unread hidden>0</span>
    </button>
    <section class="dw-support-widget-panel" aria-label="Чат технической поддержки" aria-hidden="true" data-support-panel>
        <header class="dw-support-widget-header">
            <div class="dw-support-agent-avatar"><i class="fas fa-headset"></i><span></span></div>
            <div><strong>Поддержка DeepWorld</strong><span><i></i> Обычно отвечаем в течение дня</span></div>
            <button type="button" aria-label="Закрыть чат" data-support-close><i class="fas fa-xmark"></i></button>
        </header>
        <div class="dw-support-widget-body">
            <div class="dw-support-widget-start" data-support-start>
                <div class="dw-support-welcome">
                    <span><i class="fas fa-sparkles"></i></span>
                    <h3>Здравствуйте!</h3>
                    <p>Опишите вопрос — обращение сразу попадёт в очередь сотрудников поддержки.</p>
                </div>
                <form data-support-create-form>
                    <?php if (!is_authenticated()): ?>
                    <div class="dw-support-widget-fields">
                        <input name="name" maxlength="80" placeholder="Ваше имя" autocomplete="name" required>
                        <input type="email" name="email" maxlength="190" placeholder="Email для ответа" autocomplete="email" required>
                    </div>
                    <?php endif; ?>
                    <select name="category" aria-label="Категория обращения">
                        <option value="launcher">Лаунчер и установка</option>
                        <option value="server">Игровой сервер</option>
                        <option value="account">Аккаунт и авторизация</option>
                        <option value="payment">Платежи и покупки</option>
                        <option value="bug">Ошибка сайта или лаунчера</option>
                        <option value="other">Другое</option>
                    </select>
                    <input name="subject" maxlength="150" placeholder="Краткая тема вопроса" required>
                    <textarea name="message" rows="4" maxlength="5000" placeholder="Напишите сообщение…" required></textarea>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i> Начать диалог</button>
                </form>
                <div class="dw-support-quick-help">
                    <span>Возможно, ответ уже есть:</span>
                    <a href="/pages/faq.php">Частые вопросы</a>
                    <a href="/pages/guides.php">Гайды по запуску</a>
                </div>
            </div>
            <div class="dw-support-widget-chat" data-support-chat hidden>
                <div class="dw-support-chat-ticket">
                    <button type="button" data-support-new-chat><i class="fas fa-arrow-left"></i></button>
                    <div><strong data-support-chat-number></strong><span data-support-chat-subject></span></div>
                    <span class="dw-status-badge" data-support-chat-status></span>
                </div>
                <div class="dw-support-chat-messages" data-support-messages aria-live="polite"></div>
                <form class="dw-support-chat-form" data-support-reply-form>
                    <textarea name="message" rows="2" maxlength="5000" placeholder="Введите сообщение…" required></textarea>
                    <button type="submit" aria-label="Отправить"><i class="fas fa-paper-plane"></i></button>
                </form>
                <button class="dw-support-close-ticket" type="button" data-support-close-ticket><i class="fas fa-check"></i> Вопрос решён — закрыть обращение</button>
            </div>
        </div>
        <footer class="dw-support-widget-footer"><i class="fas fa-shield-halved"></i> История диалога хранится в DeepWorld</footer>
    </section>
</div>
<?php endif; ?>

<div id="notificationContainer" class="notification-container" aria-live="polite" aria-atomic="true"></div>
<script>window.DeepWorld = Object.assign(window.DeepWorld || {}, {csrfToken: <?= json_encode(function_exists('csrf_token') ? csrf_token() : '', JSON_UNESCAPED_UNICODE) ?>});</script>
<script src="/script.js?v=22" defer></script>
<?php if (defined('DEEPWORLD_LAYOUT_STARTED')): ?>
</body>
</html>
<?php endif; ?>
