<?php

namespace App\Controllers;

use App\Configuration;
use App\Models\User;
use Exception;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use Framework\Http\Responses\ViewResponse;

/**
 * Class AuthController
 *
 * This controller handles authentication actions such as login, logout, and redirection to the login page. It manages
 * user sessions and interactions with the authentication system.
 *
 * @package App\Controllers
 */
class AuthController extends BaseController
{
    /**
     * Redirects to the login page.
     *
     * This action serves as the default landing point for the authentication section of the application, directing
     * users to the login URL specified in the configuration.
     *
     * @return Response The response object for the redirection to the login page.
     */
    public function index(Request $request): Response
    {
        return $this->redirect(Configuration::LOGIN_URL);
    }

    /**
     * Authenticates a user and processes the login request.
     *
     * This action handles user login attempts. If the login form is submitted, it attempts to authenticate the user
     * with the provided credentials. Upon successful login, the user is redirected to their reports.
     * If authentication fails, an error message is displayed on the login page.
     *
     * @return Response The response object which can either redirect on success or render the login view with
     *                  an error message on failure.
     * @throws Exception If the parameter for the URL generator is invalid throws an exception.
     */
    public function login(Request $request): Response
    {
        $message = null;
        if ($request->isPost()) {
            $username = $this->postedString($request, 'username');
            $password = $this->postedString($request, 'password');
            if ($this->app->getAuthenticator()->login($username, $password)) {
                return $this->redirect($this->url('report.index'));
            }
            $message = 'Nesprávne meno alebo heslo.';
        }
        return $this->html(compact('message'));
    }

    /**
     * Registers a new account with the role "user" and logs it in.
     */
    public function register(Request $request): Response
    {
        $username = '';
        $message = null;
        if ($request->isPost()) {
            $username = trim($this->postedString($request, 'username'));
            $password = $this->postedString($request, 'password');

            if ($username === '' || mb_strlen($username) > 50) {
                $message = 'Meno musí mať 1 až 50 znakov.';
            } elseif (strlen($password) < User::MIN_PASSWORD_LENGTH) {
                $message = 'Heslo musí mať aspoň ' . User::MIN_PASSWORD_LENGTH . ' znakov.';
            } elseif ($password !== $this->postedString($request, 'passwordConfirm')) {
                $message = 'Heslá sa nezhodujú.';
            } elseif (User::findByUsername($username) !== null) {
                $message = 'Používateľ s týmto menom už existuje.';
            } else {
                // only the listed fields are taken from the request, the role cannot be chosen
                $user = new User();
                $user->username = $username;
                $user->setPassword($password);
                $user->save();
                $this->app->getAuthenticator()->login($username, $password);
                return $this->redirect($this->url('report.index'));
            }
        }
        return $this->html(compact('username', 'message'));
    }

    /**
     * Logs out the current user.
     *
     * This action terminates the user's session and redirects them to a view. It effectively clears any authentication
     * tokens or session data associated with the user.
     *
     * @return ViewResponse The response object that renders the logout view.
     */
    public function logout(Request $request): Response
    {
        $this->app->getAuthenticator()->logout();
        return $this->html();
    }

    private function postedString(Request $request, string $key): string
    {
        $value = $request->post($key);
        return is_string($value) ? $value : '';
    }
}
