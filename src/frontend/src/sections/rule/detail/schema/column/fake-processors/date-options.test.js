import { fromDateOption, toDateOption } from './date-options';

// Runs in a non-UTC zone (see jest.config.js); the picker works with local-midnight dates.
describe('date-between faker options', () => {
  test('a picked calendar day is stored as that same day', () => {
    expect(toDateOption(new Date(2024, 0, 1))).toBe('2024-01-01');
  });

  test('a stored day is loaded as local midnight of that same day', () => {
    const date = fromDateOption('2024-01-01');

    expect([date.getFullYear(), date.getMonth(), date.getDate(), date.getHours()]).toEqual([2024, 0, 1, 0]);
  });

  test('a cleared picker stores an empty option and an empty option clears the picker', () => {
    expect(toDateOption(null)).toBe('');
    expect(fromDateOption('')).toBeNull();
  });

  test('a half-typed date is reported as invalid instead of throwing', () => {
    expect(toDateOption(new Date('not a date'))).toBeNull();
  });
});
