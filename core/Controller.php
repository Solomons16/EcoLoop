<?php
/**
 * Controlador base: acceso al usuario autenticado.
 */
abstract class Controller
{
    protected function user(): ?array
    {
        return Autenticacion::usuario();
    }

    protected function requireUser(array $roles = []): array
    {
        return Autenticacion::require($roles);
    }
}
