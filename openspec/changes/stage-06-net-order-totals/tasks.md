## Completion Status

- [x] Task 1: Tests from the PHP cases
- [x] Task 2: `OrderCalculator`
- [x] Task 3: Rounding tests

## Checks
- Every case in `OrderTotalsTest.php` gives the same numbers.
- A discount above the total is capped and net is 0; a negative discount is refused.

## Check your understanding
1. Why is each step rounded, not just the final net?
2. What is 2.5 rounded with `Math.Round(2.5)`, and why?
3. What makes a function "pure", and why does that make it easy to test?
