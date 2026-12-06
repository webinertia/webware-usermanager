<?php

declare(strict_types=1);

namespace Webware\UserManager\Http\Handler\Container;

use Mezzio\Template\TemplateRendererInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Webware\UserManager\Http\Handler\UserListHandler;

final class UserListHandlerFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): UserListHandler
    {
        return new UserListHandler(
            template: $container->get(TemplateRendererInterface::class),
        );
    }
}
