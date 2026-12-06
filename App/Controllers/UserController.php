<?php

namespace App\Controllers;

use App\Models\Location;
use App\Models\Report;
use App\Models\User;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

class UserController extends BaseController
{
    /**
     * Only administrators have access.
     */
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn() && $this->user->isAdmin();
    }

    public function index(Request $request): Response
    {
        return $this->html(['users' => User::getAll(orderBy: 'username')]);
    }

    public function detail(Request $request): Response
    {
        $user = $this->findUser($request->value('id'));
        return $this->html([
            'account' => $user,
            'locations' => $user->getLocations(),
            'reports' => Report::getAll('user_id = ?', [$user->id], 'id DESC'),
        ]);
    }

    public function create(Request $request): Response
    {
        $user = new User();
        $message = null;
        if ($request->isPost()) {
            $message = $this->saveFromRequest($user, $request);
            if ($message === null) {
                return $this->redirect($this->url('user.index'));
            }
        }
        return $this->form($user, 'Nový používateľ', $this->url('user.create'), $message);
    }

    public function edit(Request $request): Response
    {
        $id = $request->value('id');
        $user = $this->findUser($id);
        $message = null;
        if ($request->isPost()) {
            $message = $this->saveFromRequest($user, $request);
            if ($message === null) {
                return $this->redirect($this->url('user.index'));
            }
        }
        return $this->form($user, 'Upraviť používateľa', $this->url('user.edit', ['id' => $id]), $message);
    }

    public function delete(Request $request): Response
    {
        if ($request->isPost()) {
            $user = $this->findUser($request->post('id'));
            if ($user->id === $this->user->getId()) {
                throw new HttpException(403, 'Nemôžete zmazať vlastný účet.');
            }
            // FK: user_locations rows are cascaded, reports.user_id is set to NULL
            $user->delete();
        }
        return $this->redirect($this->url('user.index'));
    }

    /**
     * Validates and saves the posted user. An empty password keeps the current one.
     *
     * @return string|null Validation error, or null if the user was saved.
     */
    private function saveFromRequest(User $user, Request $request): ?string
    {
        $username = trim((string)$request->post('username'));
        $password = (string)$request->post('password');
        $isSelf = $user->id !== null && $user->id === $this->user->getId();

        $user->username = $username;
        // administrators cannot take the role away from themselves
        $user->role = $isSelf || $request->post('role') === 'admin' ? 'admin' : 'user';

        $existing = User::findByUsername($username);
        if ($username === '' || mb_strlen($username) > 50) {
            return 'Meno musí mať 1 až 50 znakov.';
        }
        if ($existing !== null && $existing->id !== $user->id) {
            return 'Používateľ s týmto menom už existuje.';
        }
        if (($user->id === null || $password !== '') && strlen($password) < User::MIN_PASSWORD_LENGTH) {
            return 'Heslo musí mať aspoň ' . User::MIN_PASSWORD_LENGTH . ' znakov.';
        }
        if ($password !== '') {
            $user->setPassword($password);
        }
        $user->save();
        $user->setLocations($this->postedLocationIds($request));
        return null;
    }

    private function form(User $user, string $title, string $action, ?string $message): Response
    {
        return $this->html([
            'account' => $user,
            'title' => $title,
            'action' => $action,
            'message' => $message,
            'allLocations' => Location::getAll(orderBy: 'name'),
            'selectedIds' => array_map(fn(Location $l) => $l->id, $user->getLocations()),
        ], 'form');
    }

    private function findUser(mixed $id): User
    {
        $user = User::getOne($id);
        if ($user === null) {
            throw new HttpException(404, 'Používateľ neexistuje.');
        }
        return $user;
    }

    private function postedLocationIds(Request $request): array
    {
        $ids = $request->post('locations');
        return is_array($ids) ? $ids : [];
    }
}
