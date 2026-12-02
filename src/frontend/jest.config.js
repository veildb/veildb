const nextJest = require('next/jest');

// A fixed non-UTC zone so date-only conversions that leak through UTC fail in tests.
// Must be set here: test files get a sandboxed process.env, so changing TZ there has no effect.
process.env.TZ = 'Asia/Tokyo';

const createJestConfig = nextJest({ dir: './' });

module.exports = createJestConfig({
  testEnvironment: 'node',
  moduleNameMapper: {
    '^src/(.*)$': '<rootDir>/src/$1',
  },
  testPathIgnorePatterns: ['<rootDir>/node_modules/', '<rootDir>/.next/'],
});
