<?php

declare(strict_types=1);

namespace Webware\UserManager\Http\Admin\Handler\Container;

use Mezzio\Template\TemplateRendererInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\UserManager\Http\Admin\AssignableRolesProvider;
use Webware\UserManager\Http\Admin\Handler\CreateUserModalHandler;

final class CreateUserModalHandlerFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): CreateUserModalHandler
    {
        return new CreateUserModalHandler(
            template       : $container->get(TemplateRendererInterface::class),
            assignableRoles: $container->get(AssignableRolesProvider::class),
        );
    }
}
