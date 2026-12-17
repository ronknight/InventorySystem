# Spec: inventory-core (behaviour every version must keep)

## Requirement: Sign in with email and password
The system SHALL sign a user in when the email exists and `password_verify` matches, and SHALL give the same error for an unknown email and a wrong password.

#### Scenario: Correct credentials
- **WHEN** a user posts a known email and the right password to `/auth/login`
- **THEN** the session id is regenerated, the user is signed in and redirected to `/dashboard`

#### Scenario: Wrong credentials
- **WHEN** the email is unknown or the password is wrong
- **THEN** the login page shows "Incorrect username/password combination"

## Requirement: Every action checks a permission key
The system SHALL allow an action only when the signed-in user's group lists its permission key (for example `createBrand`).

#### Scenario: Page without permission
- **WHEN** a user without `viewBrand` opens `/brands`
- **THEN** they are redirected to `/dashboard`

#### Scenario: AJAX endpoint without permission
- **WHEN** a user without `viewBrand` calls `/brands/fetchBrandData`
- **THEN** the response is HTTP 403 with JSON `{"success": false, "messages": "You do not have permission to do that."}`

## Requirement: Only administrators manage administrators
The system SHALL let only members of group 1 edit or delete user 1, put a user into group 1, or edit or delete group 1.

#### Scenario: Non-admin edits user 1
- **WHEN** a user outside group 1 opens `/users/edit/1`
- **THEN** they are redirected to `/users` with "Only an administrator can change administrator accounts."

## Requirement: Order totals are computed on the server
The system SHALL price each line from the `products` table (or, when editing, keep the rate already on the order), and compute gross, service charge, VAT, discount and net on the server.

#### Scenario: Tampered price
- **WHEN** a browser posts a lower `rate` for a line
- **THEN** the stored line uses the product's price from the database

#### Scenario: Invalid discount
- **WHEN** the discount is negative or not a number
- **THEN** the order is not saved and "Error occurred!!" is shown

#### Scenario: Discount above total
- **WHEN** the discount is larger than gross + service + VAT
- **THEN** the discount is capped at that total and net is 0.00

## Requirement: Orders change stock atomically
The system SHALL insert the order, its lines and the stock changes in one database transaction.

#### Scenario: Edit an order
- **WHEN** an order's lines are changed
- **THEN** the old line quantities are returned to stock, the new ones are taken out, and either all of it is saved or none of it

## Requirement: Product images are real images
The system SHALL accept only gif, jpg, jpeg or png uploads up to 1000 KB that `getimagesize()` can read, saved under a random name.
