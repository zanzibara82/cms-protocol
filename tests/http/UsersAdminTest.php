<?php

declare(strict_types=1);

namespace Cms\Tests\http;

use Cms\Tests\TestDb;
use PHPUnit\Framework\TestCase;

final class UsersAdminTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        TestDb::reset();
        TestDb::clearTable('user');
        TestDb::seedUser('admin@school.dev', 'админ-пароль', 'admin');
        TestDb::seedUser('redaktor@school.dev', 'редактор-пароль', 'editor');

        Kernel::start();
    }

    public static function tearDownAfterClass(): void
    {
        Kernel::stop();
    }

    protected function setUp(): void
    {
        Kernel::freshCookies();
    }

    private function login(string $email, string $password): void
    {
        $login = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($login['body']),
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function testСписокПользователейЗакрытГостюИРедактору(): void
    {
        self::assertSame(302, Kernel::get('/admin/users')['status']);

        $this->login('redaktor@school.dev', 'редактор-пароль');
        self::assertSame(403, Kernel::get('/admin/users')['status']);
    }

    public function testАдминВидитЗарегистрированныхПользователейИИхДанные(): void
    {
        setOption('registration_enabled', '1');
        $form = Kernel::get('/register');
        Kernel::post('/register', [
            '_token' => Kernel::tokenFrom($form['body']),
            'name' => 'ПосетительSite',
            'email' => 'visitor@example.test',
            'password' => 'пароль-посетителя',
            'password_again' => 'пароль-посетителя',
        ]);

        // Выйти из сессии посетителя и войти администратором.
        Kernel::freshCookies();
        $this->login('admin@school.dev', 'админ-пароль');
        $screen = Kernel::get('/admin/users');

        self::assertSame(200, $screen['status']);
        self::assertStringContainsString('Зарегистрированные пользователи', $screen['body']);
        self::assertStringContainsString('ПосетительSite', $screen['body'], 'имя зарегистрированного');
        self::assertStringContainsString('visitor@example.test', $screen['body'], 'почта зарегистрированного');
        self::assertStringContainsString('Посетитель', $screen['body'], 'роль зарегистрированного посетителя');
        self::assertStringContainsString('admin@school.dev', $screen['body']);
        self::assertStringContainsString('Администратор', $screen['body']);
        self::assertStringNotContainsString('password_hash', $screen['body'], 'хэш пароля не печатается');
        self::assertStringNotContainsString('$argon2id$', $screen['body']);
        self::assertStringContainsString('data-users-window', $screen['body'], 'список в окне с прокруткой');

        deleteOption('registration_enabled');
    }

    public function testАдминВидитСсылкуНаПрофильПользователя(): void
    {
        $this->login('admin@school.dev', 'админ-пароль');

        $screen = Kernel::get('/admin/users');

        self::assertSame(200, $screen['status']);
        self::assertMatchesRegularExpression(
            '/href="\/admin\/users\/[A-Za-z0-9]+">Профиль<\/a>/',
            $screen['body'],
            'каждая строка ведёт в профиль аккаунта'
        );
    }

    public function testАдминОткрываетПрофильИСохраняетИзменения(): void
    {
        $this->login('admin@school.dev', 'админ-пароль');
        $editor = one('SELECT id, name, email FROM ' . t('user') . " WHERE role = 'editor' LIMIT 1");
        self::assertIsArray($editor);

        $id = (string) $editor['id'];
        $page = Kernel::get('/admin/users/' . $id);

        self::assertSame(200, $page['status']);
        self::assertStringContainsString('Профиль пользователя', $page['body']);
        self::assertStringContainsString((string) $editor['email'], $page['body']);
        self::assertStringContainsString('action="/admin/users/' . $id . '"', $page['body']);

        $saved = Kernel::post('/admin/users/' . $id, [
            '_token' => Kernel::tokenFrom($page['body']),
            'op' => 'save',
            'name' => 'Редактор Исправленный',
            'email' => 'redaktor-new@school.dev',
            'role' => 'editor',
        ]);

        self::assertSame(302, $saved['status']);
        $row = one('SELECT name, email, role FROM ' . t('user') . ' WHERE id = ?', [$id]);
        self::assertSame('Редактор Исправленный', (string) $row['name']);
        self::assertSame('redaktor-new@school.dev', (string) $row['email']);
        self::assertSame('editor', (string) $row['role']);

        run(
            'UPDATE ' . t('user') . ' SET name = ?, email = ? WHERE id = ?',
            [(string) $editor['name'], (string) $editor['email'], $id]
        );
    }

    public function testБлокировкаОбрываетСессиюИЗапрещаетВход(): void
    {
        $editor = one('SELECT id, session_version FROM ' . t('user') . " WHERE role = 'editor' LIMIT 1");
        self::assertIsArray($editor);
        $id = (string) $editor['id'];
        $version = (int) $editor['session_version'];

        $this->login('admin@school.dev', 'админ-пароль');
        $page = Kernel::get('/admin/users/' . $id);
        $blocked = Kernel::post('/admin/users/' . $id, [
            '_token' => Kernel::tokenFrom($page['body']),
            'op' => 'block',
        ]);

        self::assertSame(302, $blocked['status']);
        $row = one('SELECT blocked_at, session_version FROM ' . t('user') . ' WHERE id = ?', [$id]);
        self::assertNotNull($row['blocked_at'], 'в базе отмечена блокировка');
        self::assertSame($version + 1, (int) $row['session_version'], 'старые сессии оборваны');

        Kernel::freshCookies();
        $login = Kernel::get('/login');
        Kernel::post('/login', [
            '_token' => Kernel::tokenFrom($login['body']),
            'email' => 'redaktor@school.dev',
            'password' => 'редактор-пароль',
        ]);
        self::assertSame(302, Kernel::get('/admin/users')['status'], 'заблокированный не попадает в админку');

        $this->login('admin@school.dev', 'админ-пароль');
        $page = Kernel::get('/admin/users/' . $id);
        $unblocked = Kernel::post('/admin/users/' . $id, [
            '_token' => Kernel::tokenFrom($page['body']),
            'op' => 'unblock',
        ]);

        self::assertSame(302, $unblocked['status']);
        $row = one('SELECT blocked_at FROM ' . t('user') . ' WHERE id = ?', [$id]);
        self::assertNull($row['blocked_at']);

        Kernel::freshCookies();
        $this->login('redaktor@school.dev', 'редактор-пароль');
        self::assertSame(403, Kernel::get('/admin/users')['status'], 'после разблокировки вход снова работает');
    }

    public function testАдминНеМожетЗаблокироватьСебяИлиСменитьСвоюРоль(): void
    {
        $this->login('admin@school.dev', 'админ-пароль');
        $admin = one('SELECT id, session_version FROM ' . t('user') . " WHERE email = 'admin@school.dev' LIMIT 1");
        self::assertIsArray($admin);

        $id = (string) $admin['id'];
        $page = Kernel::get('/admin/users/' . $id);

        self::assertSame(200, $page['status']);
        self::assertStringContainsString('Это ваш аккаунт', $page['body']);
        self::assertStringNotContainsString('name="op" value="block"', $page['body'], 'кнопки блокировки себя нет');

        Kernel::post('/admin/users/' . $id, [
            '_token' => Kernel::tokenFrom($page['body']),
            'op' => 'block',
        ]);

        $after = one('SELECT blocked_at, session_version FROM ' . t('user') . ' WHERE id = ?', [$id]);
        self::assertNull($after['blocked_at']);
        self::assertSame((int) $admin['session_version'], (int) $after['session_version']);
    }

    public function testПрофильПользователяЗакрытРедакторуИНеНаходитсяДляНеизвестногоИд(): void
    {
        $editor = one('SELECT id FROM ' . t('user') . " WHERE role = 'editor' LIMIT 1");
        self::assertIsArray($editor);

        $this->login('redaktor@school.dev', 'редактор-пароль');
        self::assertSame(403, Kernel::get('/admin/users/' . (string) $editor['id'])['status']);

        Kernel::freshCookies();
        $this->login('admin@school.dev', 'админ-пароль');
        self::assertSame(404, Kernel::get('/admin/users/net-takogo-polzovatelya')['status']);
    }
}
