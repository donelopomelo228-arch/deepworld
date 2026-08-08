-- Run once on production MySQL (deepworld.site) to bootstrap / ensure site admin.
-- Then rejoin the game so Core can sync OP (LP admin already granted on dedicated).
UPDATE users
SET role = 'admin', is_active = 1, updated_at = NOW()
WHERE username = 'donelopomelo';

SELECT id, username, role, is_active FROM users WHERE username = 'donelopomelo';
