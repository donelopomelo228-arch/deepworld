import { openUrl } from '@tauri-apps/plugin-opener';
import type { AccountSummary, LauncherIdentity } from '../types';
import logo from '../assets/launcher-icon.png';

type Props = {
  identity: LauncherIdentity | null;
  accounts: AccountSummary[];
  login: string;
  password: string;
  busy: boolean;
  message: string;
  onLoginChange: (value: string) => void;
  onPasswordChange: (value: string) => void;
  onSubmit: (event: React.FormEvent) => void;
  onSelectAccount: (userId: number) => void;
  onRemoveAccount: (userId: number) => void;
};

export function LoginView(props: Props) {
  return <main className="login-screen">
    <div className="login-background"><i/><i/><i/></div>
    <section className="login-window">
      <div className="login-brand-column">
        <div className="launcher-brand large">
          <img src={logo} alt="" />
          <div><strong>DeepWorld</strong><span>Официальный лаунчер</span></div>
        </div>
        <div className="login-copy">
          <span className="eyebrow">DEEPWORLD ID</span>
          <h1>Все модовые миры в одном приложении</h1>
          <p>Установка Java, обновление сборок, восстановление файлов и быстрый вход на сервер — автоматически.</p>
          <ul className="login-benefits">
            <li><span>✓</span> Загружаются только изменённые файлы</li>
            <li><span>✓</span> До пяти аккаунтов на одном компьютере</li>
            <li><span>✓</span> Безопасные одноразовые игровые сессии</li>
          </ul>
        </div>
        <div className="login-platform">
          <span>{props.identity?.platform || 'Определяем платформу…'}</span>
          <small>Launcher 1.0.0</small>
        </div>
      </div>

      <div className="login-form-column">
        {props.accounts.length > 0 && <section className="saved-accounts">
          <header><strong>Сохранённые аккаунты</strong><span>{props.accounts.length} / 5</span></header>
          <div className="saved-account-list">
            {props.accounts.map((account) => <article key={account.user_id}>
              <button className="saved-account-main" type="button" onClick={() => props.onSelectAccount(account.user_id)} disabled={props.busy}>
                <img src={account.avatar_url || logo} alt="" onError={(event) => { event.currentTarget.src = logo; }} />
                <span><strong>{account.username}</strong><small>Продолжить сессию</small></span>
                <b>→</b>
              </button>
              <button className="saved-account-remove" type="button" onClick={() => props.onRemoveAccount(account.user_id)} aria-label="Удалить сохранённый аккаунт">×</button>
            </article>)}
          </div>
          <div className="login-divider"><span>или войдите в другой аккаунт</span></div>
        </section>}

        <form className="login-form" onSubmit={props.onSubmit}>
          <header><span className="eyebrow">Авторизация</span><h2>Вход в DeepWorld</h2><p>Пароль не сохраняется на компьютере.</p></header>
          <label>
            <span>Логин или email</span>
            <input value={props.login} onChange={(event) => props.onLoginChange(event.target.value)} autoComplete="username" placeholder="Введите логин" required />
          </label>
          <label>
            <span>Пароль</span>
            <input type="password" value={props.password} onChange={(event) => props.onPasswordChange(event.target.value)} autoComplete="current-password" placeholder="Введите пароль" required />
          </label>
          {props.message && <div className="launcher-alert error">{props.message}</div>}
          <button className="primary-button" type="submit" disabled={props.busy || !props.identity || !props.login.trim() || !props.password}>
            {props.busy ? <><i className="spinner"/> Подключаемся…</> : <>Войти в лаунчер <span>→</span></>}
          </button>
          <div className="login-links">
            <button type="button" onClick={() => openUrl('https://deepworld.site/pages/forgot_password.php')}>Забыли пароль?</button>
            <button type="button" onClick={() => openUrl('https://deepworld.site/api/register.php')}>Создать аккаунт</button>
          </div>
        </form>
      </div>
    </section>
  </main>;
}
