# AGENTS.md — MONOKOTIL

## 1. Project Overview

Monokotil is a specialty coffee e-commerce platform using a Direct-to-Consumer (D2C) business model.

The application must be developed as a production-oriented e-commerce website, not merely a visual prototype.

Read `SPESIFIKASI_MONOKOTIL.md` before implementing any feature. This file is the primary functional specification.

## 2. Technology Stack

Mandatory technologies:

- Backend: Laravel
- Frontend: Laravel Blade
- CSS: Tailwind CSS
- Database: MySQL
- Payment Gateway: Midtrans
- Shipping API: Biteship (subject to integration verification)
- Local Development: Laragon
- Version Control: Git

Do not introduce React, Vue, or another frontend framework unless explicitly requested.

## 3. Design Guidelines

- Follow the existing Monokotil Figma design.
- Maintain consistent branding, typography, spacing, colors, and components.
- Create responsive layouts for desktop, tablet, and mobile.
- Avoid generic dashboard templates that do not match the brand.
- Preserve the visual identity of Monokotil across all pages.

## 4. Development Rules

1. Inspect the existing Laravel project before making changes.
2. Read the complete system specification.
3. Plan the implementation before modifying files.
4. Work in small, manageable development phases.
5. Do not implement unrelated features.
6. Do not create unnecessary pages, tables, or components.
7. Do not overwrite existing working code without checking its purpose.
8. Use Laravel conventions and maintain clean code.
9. Reuse Blade components where appropriate.
10. Keep business logic out of Blade templates.

## 5. Database Guidelines

- Use Laravel migrations.
- Use Eloquent ORM.
- Define relationships between models.
- Use database transactions for critical operations.
- Validate all incoming data.
- Store monetary values using appropriate decimal or integer representations.
- Preserve historical order and payment information.
- Never rely on frontend calculations for authoritative transaction totals.

## 6. Security Guidelines

- Hash passwords.
- Implement authentication and authorization.
- Separate customer and admin permissions.
- Protect administrative routes.
- Validate requests on the server.
- Protect against CSRF.
- Store API credentials in environment variables.
- Never expose secret keys in frontend code.
- Verify payment gateway notifications on the server.
- Prevent duplicate payment processing.
- Validate prices, quantities, and stock on the server.

## 7. Payment Integration

- Use Midtrans official integration documentation.
- Begin with Sandbox credentials.
- Create payment transactions on the server.
- Verify webhook signatures and transaction details.
- Handle successful, pending, failed, expired, and refunded transactions.
- Never mark an order as paid based only on a frontend redirect.
- Keep payment processing idempotent.
- Never use real production credentials during local development.

## 8. Shipping Integration

- Use the selected shipping provider API.
- The initial shipping origin is Medan, North Sumatra, Indonesia.
- Shipping origin address must be configurable.
- Calculate shipping fees using server-side API requests.
- Validate shipping services and prices.
- Save shipping information as part of the order.
- Do not invent shipping rates or tracking information.
- Use test or mock responses during development when production credentials are unavailable.

## 9. Responsive Requirements

Every customer-facing page must support:

- Desktop
- Laptop
- Tablet
- Mobile

Ensure navigation, product cards, checkout forms, and admin interfaces remain usable on smaller screens.

## 10. Testing Requirements

- Test authentication and authorization.
- Test product and stock management.
- Test cart and checkout calculations.
- Test order creation.
- Test payment notification processing.
- Test shipping calculations.
- Test mobile and desktop layouts.
- Do not claim a feature is complete without testing it.

## 11. Codex Working Procedure

For every development phase:

1. Explain the planned changes.
2. Inspect related files.
3. Implement only the requested scope.
4. Run relevant tests.
5. Fix errors before proceeding.
6. Report modified files and test results.
7. Identify any remaining limitations.

Do not proceed to the next major phase without reporting the current phase results.

## 12. Important Principle

Build Monokotil as a maintainable, secure, and functional e-commerce business platform.

Prioritize correctness, simplicity, usability, and reliability over unnecessary complexity.