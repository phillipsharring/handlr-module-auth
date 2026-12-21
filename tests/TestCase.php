<?php

declare(strict_types=1);

namespace Tests;

use Handlr\Core\Application;
use Handlr\Module\Auth\Passwords;
use Handlr\Module\Auth\Users\UserRecord;
use Handlr\Module\Auth\Users\UsersTable;
use Handlr\Testing\TestCase as HandlrTestCase;

/**
 * The fixture app, fresh for each test, with each test in a transaction that's
 * rolled back. The mail the log transport writes is kept in `mailLog`.
 */
abstract class TestCase extends HandlrTestCase
{
    protected bool $usesDatabase = true;

    protected MemoryLogger $mailLog;

    /** @var array<string, mixed> Config the test sets before the app boots, by dotted key. */
    protected array $config = [];

    protected function createApplication(): Application
    {
        $this->mailLog = new MemoryLogger();
        $app = (new TestApp($this->mailLog))->build();
        foreach ($this->config as $key => $value) {
            $app->config->dot->set($key, $value);
        }

        return $app;
    }

    /** Boot again with these settings, keeping nothing from the first app. */
    public function withConfig(array $config): static
    {
        $this->tearDown();
        $this->config = $config;
        $this->setUp();

        return $this;
    }

    public function makeUser(array $attributes = [], string $password = 'correct horse'): UserRecord
    {
        $user = new UserRecord([
            'name' => 'Ada',
            'username' => null,
            'email' => 'ada@example.test',
            ...$attributes,
            'password' => $this->container()->get(Passwords::class)->hash($password),
        ]);
        $this->users()->insert($user);

        return $this->users()->findById($user->id);
    }

    public function users(): UsersTable
    {
        return $this->container()->get(UsersTable::class);
    }

    public function freshUser(UserRecord $user): UserRecord
    {
        return $this->users()->findById($user->id);
    }

    /** The token in the last link mailed to this path (`/verify-email/`, `/reset-password/`), or null. */
    public function mailedToken(string $path): ?string
    {
        preg_match_all('#' . preg_quote($path, '#') . '\?token=([0-9a-f]{64})#', $this->mailLog->text(), $matches);

        return $matches[1] === [] ? null : end($matches[1]);
    }
}
