<?php
/**
 * Roles (tbl_role) and the menus each role holds (tbl_menus).
 * Holding a menu = permission to open that page; checked on the server on every request.
 */
class RolesController extends Controller
{
    public function index()
    {
        $this->authorize('roles');
        $this->view('roles/index', [
            'title' => 'Roles & Menus',
            'roles' => DB::all(
                'SELECT r.*, (SELECT COUNT(*) FROM tbl_menus m WHERE m.role_id = r.role_id) AS menus,
                        (SELECT COUNT(*) FROM tbl_users u WHERE u.role_id = r.role_id AND u.status <> \'deleted\') AS users
                 FROM tbl_role r ORDER BY r.role_id'
            ),
        ]);
    }

    public function create()
    {
        $this->authorize('roles');
        $this->requirePost();
        $name = input('role_name');
        if ($name === '' || DB::value('SELECT 1 FROM tbl_role WHERE role_name = ?', [$name])) {
            $this->fail('roles', ['Enter a new, unique role name.']);
        }
        $id = DB::insert('tbl_role', ['role_name' => $name]);
        Menu::grant($id, 'dashboard');
        Audit::log('role_created', 'role', $id, $name);
        flash('success', 'Role created. Now choose its menus.');
        redirect('roles/edit/' . $id);
    }

    public function edit($id = 0)
    {
        $this->authorize('roles');
        $role = DB::one('SELECT * FROM tbl_role WHERE role_id = ?', [(int) $id]) ?: $this->notFound();
        $held = array_column(DB::all('SELECT menu_link FROM tbl_menus WHERE role_id = ?', [$role['role_id']]), 'menu_link');

        if (is_post()) {
            csrf_check();
            $chosen = array_values(array_intersect((array) ($_POST['menus'] ?? []), array_keys(Menu::catalog())));
            if (input('all')) {
                $chosen = array_keys(Menu::catalog());
            }
            // never lock yourself out of this screen
            if ((int) $role['role_id'] === Auth::role() && !in_array('roles', $chosen, true)) {
                $chosen[] = 'roles';
            }
            $name = input('role_name') ?: $role['role_name'];
            DB::transaction(function () use ($role, $chosen, $name) {
                DB::update('tbl_role', ['role_name' => $name], 'role_id = ?', [$role['role_id']]);
                $keep = $chosen ?: ['__none__'];
                DB::run('DELETE FROM tbl_menus WHERE role_id = ? AND menu_link NOT IN (' . implode(',', array_fill(0, count($keep), '?')) . ')', array_merge([$role['role_id']], $keep));
                foreach ($chosen as $link) {
                    Menu::grant((int) $role['role_id'], $link);
                }
            });
            Audit::log('role_menus_changed', 'role', (int) $role['role_id'],
                'added: ' . implode(',', array_diff($chosen, $held)) . ' | removed: ' . implode(',', array_diff($held, $chosen)));
            flash('success', 'Menus saved for ' . $name . '.');
            redirect('roles');
        }
        $groups = [];
        foreach (Menu::catalog() as $link => $m) {
            $groups[$m[2]][$link] = $m;
        }
        $this->view('roles/edit', ['title' => 'Menus of ' . $role['role_name'], 'role' => $role, 'held' => $held, 'groups' => $groups]);
    }

    /** Put back the default menus of a role */
    public function defaults($id = 0)
    {
        $this->authorize('roles');
        $this->requirePost();
        $id = (int) $id;
        DB::run('DELETE FROM tbl_menus WHERE role_id = ? AND menu_link <> ?', [$id, $id === Auth::role() ? 'roles' : '']);
        Menu::seedDefaults($id);
        Audit::log('role_menus_reset', 'role', $id);
        flash('success', 'Default menus restored.');
        redirect('roles/edit/' . $id);
    }
}
