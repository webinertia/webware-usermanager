<?php

declare(strict_types=1);

namespace WebwareTest\UserManager\CommandHandler;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Webware\MessageBus\Command\CommandResultInterface;
use Webware\MessageBus\MessageStatus;
use Webware\UserManager\Command\CreateUserCommand;
use Webware\UserManager\CommandHandler\CreateUserHandler;
use Webware\UserManager\Event\SendVerificationEmailEvent;
use Webware\UserManager\Repository\UserRepositoryInterface;

use function bin2hex;
use function random_bytes;

#[CoversClass(CreateUserHandler::class)]
#[CoversMethod(CreateUserHandler::class, '__construct')]
#[CoversMethod(CreateUserHandler::class, 'handle')]
final class CreateUserHandlerTest extends TestCase
{
    /** @var EventDispatcherInterface&MockObject */
    private EventDispatcherInterface&MockObject $dispatcher;

    #[Test]
    public function failedSaveReturnsFailureWithoutDispatching(): void
    {
        $command = $this->createCommand();

        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('save')->willReturn(0);

        $this->dispatcher->expects($this->never())->method('dispatch');

        $handler = new CreateUserHandler($users, $this->dispatcher);

        $result = $handler->handle($command);

        static::assertSame(MessageStatus::Failure, $result->getStatus());
        static::assertSame('Failed to save user.', $result->getResult());
    }

    #[Test]
    public function successfulSaveDispatchesVerificationEmailEvent(): void
    {
        $command = $this->createCommand();

        $users = $this->createMock(UserRepositoryInterface::class);
        $users
            ->expects($this->once())
            ->method('save')
            ->with([
                'firstName'           => $command->firstName,
                'lastName'            => $command->lastName,
                'passwordHash'        => $command->passwordHash,
                'email'               => $command->email,
                'roleId'              => $command->roleId,
                'verificationToken'   => $command->verificationToken,
                'active'              => $command->active,
                'passwordSetRequired' => $command->passwordSetRequired,
                'tokenCreatedAt'      => $command->tokenCreatedAt,
                'createdAt'           => $command->createdAt,
            ])
            ->willReturn(1);

        $this->dispatcher
            ->expects($this->once())
            ->method('dispatch')
            ->with(
                static::callback(
                    static fn(object $event): bool => (
                        $event instanceof SendVerificationEmailEvent
                        && $event->getTarget() === $command
                    ),
                ),
            );

        $handler = new CreateUserHandler($users, $this->dispatcher);

        $result = $handler->handle($command);

        static::assertInstanceOf(CommandResultInterface::class, $result);
        static::assertSame(MessageStatus::Success, $result->getStatus());
        static::assertSame(1, $result->getResult());
    }

    #[Test]
    public function successfulSaveOfAnActiveUserSkipsTheVerificationEmail(): void
    {
        $command = $this->createCommand(
            active: true,
        );

        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('save')->willReturn(1);

        $this->dispatcher->expects($this->never())->method('dispatch');

        $handler = new CreateUserHandler($users, $this->dispatcher);

        $result = $handler->handle($command);

        static::assertSame(MessageStatus::Success, $result->getStatus());
    }

    protected function setUp(): void
    {
        $this->dispatcher = $this->createMock(EventDispatcherInterface::class);
    }

    private function createCommand(bool $active = false): CreateUserCommand
    {
        return new CreateUserCommand(
            firstName        : 'Jane',
            lastName         : 'Doe',
            passwordHash     : bin2hex(random_bytes(16)),
            email            : 'JANE@EXAMPLE.COM',
            roleId           : 'Member',
            verificationToken: bin2hex(random_bytes(16)),
            active           : $active,
        );
    }
}
