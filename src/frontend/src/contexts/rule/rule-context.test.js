import { rulesReducer } from './rule-context';

const customRule = {
  table: 'customer',
  method: 'custom',
  status: 'ready',
  conditions: [{ column: 'id', operator: 'gt', value: '10' }],
  conditionOperator: 'and',
  columns: [
    {
      index: 'customer_row_1',
      name: 'email',
      method: 'fake',
      value: 'email',
      conditions: [{ column: 'id', operator: 'eq', value: '1' }],
    },
  ],
};

const otherRule = { table: 'order', method: 'truncate', columns: [] };

describe('rulesReducer', () => {
  test('clearing the method removes the table rule and keeps other tables', () => {
    const result = rulesReducer([customRule, otherRule], { type: 'setMethod', table: 'customer', method: '' });

    expect(result).toEqual([otherRule]);
  });

  test('setting a method on a table without a rule creates one with no columns', () => {
    const result = rulesReducer([otherRule], { type: 'setMethod', table: 'customer', method: 'custom' });

    expect(result).toEqual([otherRule, { table: 'customer', method: 'custom', columns: [] }]);
  });

  test('switching an existing rule to truncate drops its column config, conditions and status', () => {
    const [result] = rulesReducer([customRule], { type: 'setMethod', table: 'customer', method: 'truncate' });

    expect(result).toEqual({ table: 'customer', method: 'truncate', columns: [] });
  });

  test('switching an existing rule to custom resets columns to a single empty row', () => {
    const [result] = rulesReducer([customRule], { type: 'setMethod', table: 'customer', method: 'custom' });

    expect(result).toEqual({ table: 'customer', method: 'custom', columns: [{ index: 'customer_row_0' }] });
  });

  test('updateColumn merges into the column with the same index and keeps its other fields', () => {
    const [result] = rulesReducer([customRule], {
      type: 'updateColumn',
      table: 'customer',
      index: 'customer_row_1',
      columnName: 'email',
      method: 'fake',
      value: { value: 'safeEmail' },
    });

    expect(result.columns).toEqual([{ ...customRule.columns[0], value: 'safeEmail' }]);
  });

  test('updateColumn with a new index appends a column instead of overwriting', () => {
    const [result] = rulesReducer([customRule], {
      type: 'updateColumn',
      table: 'customer',
      index: 'customer_row_2',
      columnName: 'firstname',
      method: 'update',
      value: { value: 'John' },
    });

    expect(result.columns.map((column) => column.index)).toEqual(['customer_row_1', 'customer_row_2']);
    expect(result.columns[1]).toEqual({
      index: 'customer_row_2', name: 'firstname', method: 'update', value: 'John',
    });
  });

  test('updateColumn on a table without a rule creates the rule with that column', () => {
    const result = rulesReducer([], {
      type: 'updateColumn',
      table: 'order',
      index: 'order_row_1',
      columnName: 'note',
      method: 'update',
      value: { value: '' },
    });

    expect(result).toEqual([{
      table: 'order',
      method: '',
      columns: [{
        index: 'order_row_1', name: 'note', method: 'update', value: '',
      }],
    }]);
  });

  test('deleteColumn removes only the matching column of the matching table', () => {
    const sameIndexElsewhere = { table: 'order', method: 'custom', columns: [{ index: 'customer_row_1', name: 'x' }] };

    const result = rulesReducer([customRule, sameIndexElsewhere], {
      type: 'deleteColumn',
      table: 'customer',
      index: 'customer_row_1',
    });

    expect(result[0].columns).toEqual([]);
    expect(result[1]).toBe(sameIndexElsewhere);
  });

  test('table-level updates do not touch other fields of the rule', () => {
    const conditions = [{ column: 'id', operator: 'lt', value: '5' }];

    const [result] = rulesReducer([customRule], { type: 'updateConditions', table: 'customer', conditions });

    expect(result).toEqual({ ...customRule, conditions });
  });
});
