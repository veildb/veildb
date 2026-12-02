import { getFakersForColumnType } from './column-type';

const fakers = [
  { value: 'email', field_types: ['varchar', 'text'] },
  { value: 'words', field_types: ['_text', '_varchar'] },
  { value: 'numberBetween', field_types: ['int'] },
];

const values = (list) => list.map((faker) => faker.value);

describe('getFakersForColumnType', () => {
  test('matches SQL array notation against PostgreSQL internal array types', () => {
    expect(values(getFakersForColumnType(fakers, 'text[]'))).toEqual(['words']);
    expect(values(getFakersForColumnType(fakers, '_text'))).toEqual(['words']);
  });

  test('offers only fakers declared for the column type', () => {
    expect(values(getFakersForColumnType(fakers, 'varchar'))).toEqual(['email']);
  });

  test('offers nothing for a type no faker supports', () => {
    expect(getFakersForColumnType(fakers, 'geometry')).toEqual([]);
  });

  test('offers every faker when the column type is unknown', () => {
    expect(getFakersForColumnType(fakers, undefined)).toBe(fakers);
  });
});
