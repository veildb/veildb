<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Entity\Database\Database;
use App\Entity\Server;
use App\Entity\Workspace\Group;
use App\Entity\Workspace\User;
use App\Entity\Workspace\Workspace;
use App\Enums\Workspace\UserGroupPermissionEnum as Permission;
use App\Enums\Workspace\UserRoleEnum as Role;
use App\Security\ValidatePermissions;
use App\Service\Workspace\GetSelectedWorkspace;
use PHPUnit\Framework\TestCase;

class ValidatePermissionsTest extends TestCase
{
    private Workspace $workspace;
    private Database $permittedDb;
    private Database $otherDb;

    protected function setUp(): void
    {
        $this->workspace = $this->withId(new Workspace(), 1)->setCode('acme');
        $this->permittedDb = $this->withId(new Database(), 10);
        $this->otherDb = $this->withId(new Database(), 20);
    }

    /**
     * Entities get IDs from Doctrine; comparisons in the validator rely on them.
     */
    private function withId(object $entity, int $id): object
    {
        (new \ReflectionProperty($entity, 'id'))->setValue($entity, $id);

        return $entity;
    }

    private function validator(?Workspace $selected = null): ValidatePermissions
    {
        $getSelected = $this->createStub(GetSelectedWorkspace::class);
        $getSelected->method('execute')->willReturn($selected ?? $this->workspace);

        return new ValidatePermissions($getSelected);
    }

    private function memberWith(Permission $permission, array $databases = [], ?Workspace $groupWorkspace = null): User
    {
        $user = (new User())->addWorkspace($this->workspace);
        $group = $this->withId(new Group(), random_int(1, PHP_INT_MAX))
            ->setWorkspace($groupWorkspace ?? $this->workspace)
            ->setPermission($permission->value);
        foreach ($databases as $database) {
            $group->addDatabase($database);
        }
        $user->addGroup($group);

        return $user;
    }

    /**
     * @dataProvider permissionMatrix
     */
    public function testWorkspaceWidePermissions(Permission $permission, Role $action, bool $expected): void
    {
        $user = $this->memberWith($permission);

        $this->assertSame($expected, $this->validator()->validate($user, $this->otherDb, $action->value));
    }

    public static function permissionMatrix(): iterable
    {
        yield 'owner can do anything' => [Permission::OWNER, Role::DBM_OWNER, true];
        yield 'admin is not owner' => [Permission::ADMIN, Role::DBM_OWNER, false];
        yield 'admin can admin' => [Permission::ADMIN, Role::DBM_ADMIN, true];
        yield 'admin can edit' => [Permission::ADMIN, Role::DBM_EDIT, true];
        yield 'edit-all can edit' => [Permission::EDIT_ALL, Role::DBM_EDIT, true];
        yield 'edit-all can read' => [Permission::EDIT_ALL, Role::DBM_READ, true];
        yield 'edit-all cannot admin' => [Permission::EDIT_ALL, Role::DBM_ADMIN, false];
        yield 'read-all can read' => [Permission::READ_ALL, Role::DBM_READ, true];
        yield 'read-all cannot edit' => [Permission::READ_ALL, Role::DBM_EDIT, false];
    }

    public function testScopedEditIsLimitedToGroupDatabases(): void
    {
        $user = $this->memberWith(Permission::EDIT, [$this->permittedDb]);
        $validator = $this->validator();

        $this->assertTrue($validator->validate($user, $this->permittedDb, Role::DBM_EDIT->value));
        $this->assertTrue($validator->validate($user, $this->permittedDb, Role::DBM_READ->value));
        $this->assertFalse($validator->validate($user, $this->otherDb, Role::DBM_EDIT->value));
    }

    public function testScopedReadCannotEdit(): void
    {
        $user = $this->memberWith(Permission::READ, [$this->permittedDb]);
        $validator = $this->validator();

        $this->assertTrue($validator->validate($user, $this->permittedDb, Role::DBM_READ->value));
        $this->assertFalse($validator->validate($user, $this->permittedDb, Role::DBM_EDIT->value));
    }

    public function testCollectionAccessRequiresExactlyThePermittedDatabases(): void
    {
        $user = $this->memberWith(Permission::READ, [$this->permittedDb]);
        $validator = $this->validator();

        $this->assertTrue($validator->validate($user, [$this->permittedDb], Role::DBM_READ->value));
        $this->assertFalse($validator->validate($user, [$this->permittedDb, $this->otherDb], Role::DBM_READ->value));
    }

    public function testGroupFromAnotherWorkspaceGrantsNothing(): void
    {
        $foreign = $this->withId(new Workspace(), 2)->setCode('other');
        $user = $this->memberWith(Permission::OWNER, [], $foreign);

        $this->assertFalse($this->validator()->validate($user, $this->otherDb, Role::DBM_READ->value));
    }

    public function testNonMemberOfSelectedWorkspaceIsDenied(): void
    {
        $user = $this->memberWith(Permission::OWNER);
        $foreign = $this->withId(new Workspace(), 2)->setCode('other');

        $this->assertFalse($this->validator($foreign)->validate($user, $this->otherDb, Role::DBM_READ->value));
    }

    public function testServerApiUserIsLimitedToItsOwnWorkspace(): void
    {
        $apiUser = (new User())->setApiWorkspaceCode('acme');
        $ownServer = (new Server())->setWorkspace($this->workspace);
        $foreignServer = (new Server())->setWorkspace((new Workspace())->setCode('other'));

        $this->assertTrue($this->validator()->validate($apiUser, $ownServer, Role::DBM_ADMIN->value));
        $this->assertFalse($this->validator()->validate($apiUser, $foreignServer, Role::DBM_ADMIN->value));
    }

    public function testPermittedDatabasesSkipFilteringForWorkspaceWideGroups(): void
    {
        $validator = $this->validator();

        $this->assertFalse($validator->getPermittedDatabases($this->memberWith(Permission::READ_ALL), $this->workspace));
        $this->assertSame(
            [10],
            $validator->getPermittedDatabases($this->memberWith(Permission::READ, [$this->permittedDb]), $this->workspace)
        );
    }
}
