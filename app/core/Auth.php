<?php
/**
 * Signed-in user, and access by menu: a role may open a route only if it has
 * a tbl_menus row for it. Checked on the server for every request.
 */
class Auth
{
    // tbl_role ids created by the installer
    const ADMIN = 1;
    const DENTIST = 2;
    const PATIENT = 3;
    const SYSADMIN = 4;

    private static ?array $user = null;
    private static ?array $links = null;

    public static function user(): ?array
    {
        if (self::$user === null && !empty($_SESSION['user_id'])) {
            // sign out after a period of inactivity
            if (time() - ($_SESSION['last_seen'] ?? time()) > SESSION_TIMEOUT) {
                self::logout();
                flash('warning', 'You were signed out after a period of inactivity.');
                return null;
            }
            $_SESSION['last_seen'] = time();
            self::$user = DB::one(
                "SELECT u.*, r.role_name FROM tbl_users u JOIN tbl_role r ON r.role_id = u.role_id
                 WHERE u.user_id = ? AND u.status = 'active'",
                [$_SESSION['user_id']]
            );
            if (!self::$user) {
                self::logout();
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['user_id'] : null;
    }

    public static function role(): ?int
    {
        return self::user() ? (int) self::user()['role_id'] : null;
    }

    public static function is(int ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['user_id'];
        $_SESSION['last_seen'] = time();
        self::$user = null;
        self::$links = null;
        DB::run('UPDATE tbl_users SET last_login = NOW() WHERE user_id = ?', [$user['user_id']]);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$user = null;
        self::$links = null;
    }

    /** Menus of the signed-in user's role (sidebar), in display order */
    public static function menus(): array
    {
        if (!self::user()) {
            return [];
        }
        return DB::all('SELECT * FROM tbl_menus WHERE role_id = ? ORDER BY sort_order, menu_id', [self::role()]);
    }

    /** May the signed-in user open this route? */
    public static function can(string $link): bool
    {
        if (!self::user()) {
            return false;
        }
        if (self::$links === null) {
            self::$links = array_column(
                DB::all('SELECT menu_link FROM tbl_menus WHERE role_id = ?', [self::role()]),
                'menu_link'
            );
        }
        return in_array($link, self::$links, true);
    }

    /** Patient row of the signed-in patient */
    public static function patient(): ?array
    {
        return self::user() ? DB::one('SELECT * FROM tbl_patients WHERE user_id = ?', [self::id()]) : null;
    }

    /** Staff row (dentist profile) of the signed-in staff member */
    public static function staff(): ?array
    {
        return self::user() ? DB::one('SELECT * FROM tbl_staff WHERE user_id = ?', [self::id()]) : null;
    }
}
