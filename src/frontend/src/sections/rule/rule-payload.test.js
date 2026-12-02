import { purifyRules } from './rule-payload';

const complete = { column: 'id', operator: 'gt', value: '10' };

describe('purifyRules', () => {
  test.each([
    ['operator', { ...complete, operator: '' }],
    ['column', { ...complete, column: '' }],
    ['value', { ...complete, value: '' }],
  ])('drops column conditions missing %s', (_, incomplete) => {
    const [rule] = purifyRules([{
      table: 'customer',
      method: 'custom',
      columns: [{
        index: 'customer_row_1', name: 'email', value: 'email', conditions: [complete, incomplete],
      }],
    }]);

    expect(rule.columns[0].conditions).toEqual([complete]);
  });

  test('drops incomplete table-level conditions of truncate rules', () => {
    const [rule] = purifyRules([{
      table: 'log',
      method: 'truncate',
      columns: [],
      conditions: [complete, {
        index: 1, operator: '', column: '', value: ''
      }],
      conditionOperator: 'or',
    }]);

    expect(rule).toEqual({
      table: 'log', method: 'truncate', columns: [], conditions: [complete], conditionOperator: 'or',
    });
  });

  test('keeps null-check conditions, whose value is the operator itself', () => {
    const isNull = { column: 'deleted_at', operator: 'null', value: 'null' };

    const [rule] = purifyRules([{
      table: 'customer', method: 'truncate', columns: [], conditions: [isNull]
    }]);

    expect(rule.conditions).toEqual([isNull]);
  });

  test('preserves column config other than conditions', () => {
    const column = {
      index: 'customer_row_1',
      name: 'dob',
      method: 'fake',
      value: 'dateTimeBetween',
      options: { date1: '2020-01-01', date2: '2020-12-31' },
      conditionOperator: 'and',
    };

    const [rule] = purifyRules([{ table: 'customer', method: 'custom', columns: [column] }]);

    expect(rule.columns[0]).toEqual({ ...column, conditions: undefined });
  });
});
