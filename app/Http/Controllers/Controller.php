<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\UserError;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

abstract class Controller
{
    protected function user(): User
    {
        return auth()->user();
    }

    /** Pages: only these roles (others get "page not found", like the original app). */
    protected function need(string ...$roles): User
    {
        $u = $this->user();
        $allowed = in_array('ADMIN', $roles, true) ? array_merge($roles, ['SUPER_ADMIN']) : $roles;
        if (!in_array($u->role, $allowed, true)) abort(404);
        return $u;
    }

    protected function admin(): User { return $this->need('ADMIN'); }

    /**
     * Runs a form action. A returned string becomes the success message (shown under the form that was sent);
     * a returned Response (e.g. a redirect) is used as is. Validation and permission problems come back as a
     * message, and what the user typed is kept.
     */
    protected function act(callable $fn)
    {
        $form = request('_form');
        try {
            $r = $fn();
            if ($r instanceof Response) return $r;
            return back()->with(['ok' => is_string($r) ? $r : 'Saved.', 'form' => $form]);
        } catch (UserError $e) {
            return back()->withInput(request()->except(['password', 'current', 'next']))->with(['error' => $e->getMessage(), 'form' => $form]);
        } catch (ValidationException $e) {
            return back()->withInput(request()->except(['password', 'current', 'next']))->with(['error' => implode(' ', $e->validator->errors()->all()), 'form' => $form]);
        } catch (HttpExceptionInterface $e) {
            if (!in_array($e->getStatusCode(), [403, 404], true)) throw $e;
            return back()->with(['error' => $e->getMessage() ?: 'Not allowed.', 'form' => $form]);
        }
    }

    protected function fail(string $message): never
    {
        throw new UserError($message);
    }
}
