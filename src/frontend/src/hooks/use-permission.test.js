import { getEffectivePermission, hasPermission } from './use-permission';

const OWNER = 1;
const ADMIN = 2;
const READ = 3;
const EDIT = 4;
const READ_ALL = 5;
const EDIT_ALL = 6;

const groups = (...permissions) => permissions.map((permission) => ({ permission }));

describe('getEffectivePermission', () => {
  test.each([
    [[READ, EDIT], EDIT],
    [[EDIT, READ], EDIT],
    [[READ, EDIT_ALL], EDIT_ALL],
    [[EDIT, EDIT_ALL], EDIT_ALL],
    [[READ_ALL, READ], READ_ALL],
    [[EDIT_ALL, ADMIN, READ], ADMIN],
    [[ADMIN, OWNER], OWNER],
  ])('groups %j resolve to the strongest permission %i', (permissions, expected) => {
    expect(getEffectivePermission(groups(...permissions))).toBe(expected);
  });

  test('a user without groups has no permission', () => {
    expect(getEffectivePermission([])).toBeNull();
  });
});

describe('hasPermission', () => {
  test('read-only users can view but not edit databases', () => {
    expect(hasPermission(READ, 'database.view')).toBe(true);
    expect(hasPermission(READ_ALL, 'database.view')).toBe(true);
    expect(hasPermission(READ, 'database.edit')).toBe(false);
    expect(hasPermission(READ_ALL, 'database.edit')).toBe(false);
  });

  test('servers are admin-only even for edit-all users', () => {
    expect(hasPermission(EDIT_ALL, 'server.view')).toBe(false);
    expect(hasPermission(ADMIN, 'server.view')).toBe(true);
  });

  test('only the owner can edit the workspace', () => {
    expect(hasPermission(ADMIN, 'workspace.edit')).toBe(false);
    expect(hasPermission(OWNER, 'workspace.edit')).toBe(true);
  });

  test('a user without permission sees nothing', () => {
    expect(hasPermission(null, 'database.view')).toBe(false);
  });
});
