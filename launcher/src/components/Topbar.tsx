import type { AccountSummary, StoredAccount } from '../types';
import logo from '../assets/launcher-icon.png';

type Props = {
  account: StoredAccount;
  accounts: AccountSummary[];
  title: string;
  subtitle: string;
  updateAvailable: boolean;
  onSwitchAccount: (id: number) => void;
  onAddAccount: () => void;
  onLogout: () => void;
  onUpdate: () => void;
};

export function Topbar(props: Props) {
  return <header className="launcher-topbar">
    <div className="topbar-title"><span>{props.subtitle}</span><strong>{props.title}</strong></div>
    <div className="topbar-actions">
      {props.updateAvailable && <button className="update-pill" type="button" onClick={props.onUpdate}><i/> Доступно обновление</button>}
      {props.accounts.length > 1 && <select className="account-select" value={props.account.user.id} onChange={(event) => props.onSwitchAccount(Number(event.target.value))}>
        {props.accounts.map((item) => <option key={item.user_id} value={item.user_id}>{item.username}</option>)}
      </select>}
      <button className="account-chip" type="button" title={props.account.user.email}>
        <img src={props.account.user.avatar_url || logo} alt="" onError={(event) => { event.currentTarget.src = logo; }} />
        <span><strong>{props.account.user.username}</strong><small>{props.account.user.balance} DW</small></span>
      </button>
      <button className="icon-action" type="button" onClick={props.onAddAccount} title="Добавить аккаунт">＋</button>
      <button className="icon-action" type="button" onClick={props.onLogout} title="Выйти">⎋</button>
    </div>
  </header>;
}
