import { defineConfig } from "vitest/config";

/**
 * JS unit tests. The e2e/ specs are Playwright tests - they must not be
 * picked up by the unit runner (yarn test:e2e runs them). The proof helper is
 * plain Node code with its own unit test, so it is included here.
 */
export default defineConfig({
  test: {
    include: [
      "src/**/*.{test,spec}.{js,jsx,ts,tsx}",
      "tests/e2e/helpers/**/*.test.ts",
    ],
    exclude: [
      "**/node_modules/**",
      "**/build/**",
      "tests/e2e/specs/**",
      "tests/e2e-proof/**",
    ],
  },
});
