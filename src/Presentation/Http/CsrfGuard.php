<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Http;

use Biblioteca\Domain\Shared\Exception\AuthorizationException;

final class CsrfGuard
{
    public function __construct(private readonly PhpSessionStore $session)
    {
    }

    public function verificar(Request $request): void
    {
        $token = $request->postCrudo('_csrf');
        if ($token === '' || !hash_equals($this->session->csrfToken(), $token)) {
            throw new AuthorizationException('La sesión del formulario expiró. Vuelva atrás, recargue la página e intente de nuevo.');
        }
    }
}
