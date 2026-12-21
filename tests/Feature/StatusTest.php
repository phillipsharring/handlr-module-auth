<?php

declare(strict_types=1);

use Handlr\Module\Auth\Status\AuthStatusExtras;
use Handlr\Module\Auth\Status\GetAuthStatus;
use Handlr\Module\Auth\Status\GetPublicConfig;
use Handlr\Module\Auth\Users\UserRecord;

it('says nobody is signed in', function () {
    $json = $this->json($this->runPipe(GetAuthStatus::class, $this->request()));

    expect($json['data'])->toBe(['authenticated' => false]);
});

it('describes the signed-in user, their permissions and an app\'s extras', function () {
    $user = $this->makeUser(['username' => 'ada']);
    $this->db()->execute("INSERT INTO `roles` (`name`) VALUES ('admin')");
    $this->db()->execute("INSERT INTO `permissions` (`name`) VALUES ('admin.access')");
    $this->db()->execute('INSERT INTO `permission_role` (`permission_id`, `role_id`) SELECT `p`.`id`, `r`.`id` FROM `permissions` AS `p`, `roles` AS `r`');
    $this->db()->execute('INSERT INTO `role_user` (`role_id`, `user_id`) SELECT `id`, UUID_TO_BIN(?) FROM `roles`', [$user->id]);
    $this->container()->bind(AuthStatusExtras::class, new class implements AuthStatusExtras {
        public function meta(UserRecord $user): array
        {
            return ['plan' => 'pro'];
        }
    });
    $this->actingAs($user->id);

    $json = $this->json($this->runPipe(GetAuthStatus::class, $this->request()));

    expect($json['data']['authenticated'])->toBeTrue();
    expect($json['data']['user'])->toBe(['id' => $user->id, 'name' => 'Ada', 'username' => 'ada', 'email_verified' => false]);
    expect($json['meta'])->toBe(['permissions' => ['admin.access'], 'plan' => 'pro']);
});

it('publishes what the forms need, and no secrets', function () {
    $this->withConfig(['turnstile.site_key' => 'site-key', 'turnstile.secret_key' => 'secret', 'auth.signup.turnstile' => true]);

    $data = $this->json($this->runPipe(GetPublicConfig::class, $this->request()))['data'];

    expect($data)->toBe([
        'turnstile_site_key' => 'site-key',
        'turnstile' => ['signup' => true, 'forgot_password' => false],
        'username_required' => true,
    ]);
});
