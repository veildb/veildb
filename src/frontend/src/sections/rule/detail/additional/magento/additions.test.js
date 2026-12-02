import { findAddition, removeAddition, upsertAddition } from './additions';

const productName = { attribute_code: 'name', entity_type_code: 'catalog_product' };
const categoryName = { attribute_code: 'name', entity_type_code: 'catalog_category' };

describe('magento rule additions', () => {
  test('adds a rule for an attribute whose code is already used by another entity type', () => {
    const additions = upsertAddition([], productName, { method: 'fake', value: 'word' });

    const result = upsertAddition(additions, categoryName, { method: 'update', value: 'Category' });

    expect(result).toEqual([
      { ...productName, method: 'fake', value: 'word' },
      { ...categoryName, method: 'update', value: 'Category' },
    ]);
  });

  test('updates the existing rule of the same attribute instead of duplicating it', () => {
    const additions = upsertAddition([], productName, { method: 'fake', value: 'word' });

    const result = upsertAddition(additions, productName, { method: 'update', value: 'X' });

    expect(result).toEqual([{ ...productName, method: 'update', value: 'X' }]);
  });

  test('reset removes only the rule of that entity type', () => {
    const additions = [
      { ...productName, method: 'fake', value: 'word' },
      { ...categoryName, method: 'update', value: 'Category' },
    ];

    expect(removeAddition(additions, productName)).toEqual([additions[1]]);
    expect(findAddition(additions, categoryName)).toBe(additions[1]);
  });
});
